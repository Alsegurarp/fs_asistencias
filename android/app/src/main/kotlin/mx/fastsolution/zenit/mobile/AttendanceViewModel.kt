package mx.fastsolution.zenit.mobile

import android.app.Application
import androidx.lifecycle.AndroidViewModel
import androidx.lifecycle.viewModelScope
import java.time.Instant
import android.os.SystemClock
import android.nfc.Tag
import java.io.IOException
import kotlinx.coroutines.CancellationException
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.ExperimentalCoroutinesApi
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.SharingStarted
import kotlinx.coroutines.flow.combine
import kotlinx.coroutines.flow.catch
import kotlinx.coroutines.flow.flowOn
import kotlinx.coroutines.flow.flatMapLatest
import kotlinx.coroutines.flow.map
import kotlinx.coroutines.flow.stateIn
import kotlinx.coroutines.launch
import kotlinx.coroutines.withContext
import mx.fastsolution.zenit.mobile.data.AttendanceRepository
import mx.fastsolution.zenit.mobile.data.AttendanceSyncWorker
import mx.fastsolution.zenit.mobile.data.CaptureApiException
import mx.fastsolution.zenit.mobile.data.PreparedCard
import mx.fastsolution.zenit.mobile.capture.BreakPolicySchedule
import mx.fastsolution.zenit.mobile.capture.PilotCardException
import mx.fastsolution.zenit.mobile.capture.ScanResult
import kotlinx.coroutines.Job
import kotlinx.coroutines.delay

data class CaptureUiState(
    val pendingCount: Int = 0,
    val message: String = "Aproxime una tarjeta NFC al lector",
    val isCapturing: Boolean = false,
    val registered: Boolean = false,
    val deviceLabel: String = "",
    val serverUrl: String = "https://zenit.fastsolution.com.mx",
    val breakPolicy: String = "not_considered",
    /** Aviso del cambio de la política de comida que viene; nulo si no hay uno. */
    val breakPolicyNotice: String? = null,
    val sessionUsable: Boolean = false,
    val legacyCount: Int = 0,
    val receipts: List<String> = emptyList(),
    val personal: Boolean = false,
    /** El servidor acepta las tarjetas del piloto. */
    val pilotCards: Boolean = false,
    /** La siguiente tarjeta que se acerque se prepara en lugar de marcar. */
    val preparingCard: Boolean = false,
    /** La última tarjeta preparada en esta terminal, para abrir su asignación. */
    val preparedCard: PreparedCard? = null,
    /** El resultado de la última tarjeta acercada, para mostrarlo en grande unos segundos. */
    val lastScan: ScanResult? = null,
)

class AttendanceViewModel(application: Application) : AndroidViewModel(application) {
    private val repository = AttendanceRepository(application)
    private val captureState = MutableStateFlow(CaptureUiState(message = ""))
    private var declaredType: String? = null
    @OptIn(ExperimentalCoroutinesApi::class)
    private val registration = repository.store.changes.map { repository.store.registration() }.flatMapLatest { device ->
        val effectiveAt = device?.getJSONObject("session")?.optJSONObject("upcomingBreakPolicy")?.getString("effectiveAt")?.let(Instant::parse)
        BreakPolicySchedule.updates(effectiveAt).map { device }
    }.flowOn(Dispatchers.IO)

    val state = combine(captureState, repository.pendingCount, repository.legacyCount, registration, repository.receipts) { current, pendingCount, legacyCount, device, receipts ->
        current.copy(
            pendingCount = pendingCount,
            legacyCount = legacyCount,
            registered = device != null,
            personal = device?.optString("mode") == "personal",
            pilotCards = device?.optJSONObject("session")?.optJSONObject("pilotCards") != null,
            serverUrl = device?.getString("baseUrl") ?: current.serverUrl,
            deviceLabel = device?.let {
                val label = it.optJSONObject("employee")?.optString("displayName") ?: it.optJSONObject("site")?.optString("name").orEmpty()
                "${it.getJSONObject("tenant").getString("name")} · $label"
            }.orEmpty(),
            breakPolicy = device?.getJSONObject("session")?.let { AttendanceRepository.breakPolicyAt(it) } ?: "not_considered",
            breakPolicyNotice = device?.getJSONObject("session")?.let { AttendanceRepository.breakPolicyNotice(it) },
            sessionUsable = device?.let { AttendanceRepository.sessionUsable(it) } ?: false,
            message = current.message.ifBlank { repository.store.notice() },
            receipts = receipts.filter { repository.belongsToDevice(it, device?.getString("deviceId")) }.map(repository::readReceipt),
        )
    }.flowOn(Dispatchers.IO).catch {
        emit(CaptureUiState(message = "No se pudo leer la cola o las claves locales. Los datos se conservan; solicite revisión a Recursos Humanos."))
    }.stateIn(
        scope = viewModelScope,
        started = SharingStarted.WhileSubscribed(0),
        initialValue = CaptureUiState(),
    )

    init { AttendanceSyncWorker.schedule(application) }

    val weekState = MutableStateFlow(PersonalWeekState())

    fun loadWeek(date: String) = viewModelScope.launch {
        if (weekState.value.busy || captureState.value.isCapturing) return@launch
        weekState.value = PersonalWeekState(busy = true)
        try {
            val week = repository.personalWeek(date)
            val receipt = week.optJSONObject("_localAcknowledgement")
            personalWeekReport(week, receipt) // Validar la respuesta antes de mostrarla en Compose.
            weekState.value = PersonalWeekState(week = week, acknowledgement = receipt)
        } catch (error: CancellationException) { throw error
        } catch (error: Exception) {
            weekState.value = PersonalWeekState(message = if (error is CaptureApiException) error.message.orEmpty() else "No se pudo consultar la semana. Revise la conexión y vuelva a intentarlo.")
        }
    }

    fun acknowledgeWeek(id: String, type: String, note: String) = viewModelScope.launch {
        val current = weekState.value
        if (current.busy || captureState.value.isCapturing || !current.allowAcknowledgement || current.acknowledgement != null || current.week?.optJSONObject("closure")?.optString("id") != id) return@launch
        weekState.value = current.copy(busy = true, message = "")
        try {
            val receipt = repository.acknowledgeWeek(id, type, note)
            weekState.value = current.copy(acknowledgement = receipt, message = "Respuesta confirmada por el servidor.")
        } catch (error: CancellationException) { throw error
        } catch (error: Exception) {
            // Una respuesta perdida puede haberse guardado: no se reintenta automáticamente.
            weekState.value = current.copy(allowAcknowledgement = false, message = if (error is CaptureApiException && error.status == 409)
                "Este cierre ya tiene acuse o cambió de estado. Solicite a Recursos Humanos confirmar el registro antes de responder otra vez."
                else "No se pudo confirmar la respuesta. Puede haberse guardado; consulte a Recursos Humanos antes de reenviarla.")
        }
    }

    fun activate(baseUrl: String, code: String, preservePreviousPending: Boolean) = perform {
        check(!weekState.value.busy) { "Espere a que termine la consulta o el acuse antes de cambiar de vinculación." }
        repository.activate(baseUrl, code, preservePreviousPending)
        weekState.value = PersonalWeekState()
        AttendanceSyncWorker.schedule(getApplication())
    }

    fun renewSession() = perform { repository.renewSession() }

    fun selectType(type: String?) { declaredType = type }

    fun synchronize() = perform {
        withContext(Dispatchers.IO) { repository.store.saveNotice("Sincronización solicitada. Los marcajes permanecen guardados hasta recibir confirmación.") }
        AttendanceSyncWorker.schedule(getApplication())
    }

    fun preparingCard(on: Boolean) {
        if (captureState.value.isCapturing) return
        captureState.value = captureState.value.copy(preparingCard = on, message = if (on) "Aproxime la tarjeta que va a preparar." else "",
            preparedCard = if (on) null else captureState.value.preparedCard)
    }

    /** La última tarjeta leída y cuándo: al sostenerla, Android la vuelve a detectar. */
    private var lastTag: Pair<String, Long>? = null

    fun onTag(tag: Tag) {
        val observedAt = Instant.now()
        val elapsed = SystemClock.elapsedRealtime()
        val selected = declaredType
        val id = tag.id.joinToString("") { "%02x".format(it) }
        val previous = lastTag
        if (previous != null && previous.first == id && elapsed - previous.second < SAME_TAG_MS) {
            if (!captureState.value.isCapturing) captureState.value = captureState.value.copy(message = "Esta tarjeta ya se leyó hace un momento. Retírela del lector.")
            return
        }
        lastTag = id to elapsed
        if (captureState.value.preparingCard) {
            perform {
                val prepared = repository.prepareCard(tag)
                captureState.value = captureState.value.copy(preparingCard = false, preparedCard = prepared)
            }
            return
        }
        perform {
            val evidence = try {
                repository.readCard(tag)
            } catch (error: PilotCardException) {
                // Si se retiró antes de terminar, puede volver a acercarla de inmediato.
                val retry = error.message.orEmpty().startsWith("Se retiró")
                if (retry) lastTag = null
                showScan(ScanResult.unreadable(error.message, retry))
                return@perform
            } catch (error: IllegalStateException) {
                showScan(ScanResult.unreadable(error.message, retry = false))
                return@perform
            }
            val captured = repository.capture(evidence, selected, observedAt, elapsed)
            // Con conexión, la respuesta llega en un momento: a quién se registró o por qué no.
            val result = try {
                repository.synchronize()
                repository.scanResult(captured.id)
            } catch (error: CancellationException) {
                throw error
            } catch (error: Exception) {
                null
            }
            if (result == null) AttendanceSyncWorker.schedule(getApplication())
            repository.store.saveNotice(ROUTINE)
            showScan(result ?: ScanResult.saved(captured.withoutLocation))
        }
    }

    private var scanTimeout: Job? = null

    /** Muestra el resultado y lo retira sólo, para que la terminal quede lista para la siguiente persona. */
    private fun showScan(result: ScanResult) {
        captureState.value = captureState.value.copy(lastScan = result)
        scanTimeout?.cancel()
        scanTimeout = viewModelScope.launch {
            delay(SCAN_VISIBLE_MS)
            if (captureState.value.lastScan == result) captureState.value = captureState.value.copy(lastScan = null)
        }
    }

    fun dismissScan() {
        scanTimeout?.cancel()
        captureState.value = captureState.value.copy(lastScan = null)
    }

    private companion object {
        /** La misma tarjeta dentro de este tiempo es la misma lectura; el servidor usa la misma ventana para los duplicados. */
        const val SAME_TAG_MS = 60_000L
        const val SCAN_VISIBLE_MS = 8_000L
        const val ROUTINE = "Aproxime una tarjeta NFC al lector"
    }

    private fun perform(action: suspend () -> Unit) = viewModelScope.launch {
        if (captureState.value.isCapturing) return@launch
        captureState.value = captureState.value.copy(message = "Procesando…", isCapturing = true)
        try {
            action()
            captureState.value = captureState.value.copy(message = "")
        } catch (error: CancellationException) {
            throw error
        } catch (error: Exception) {
            val message = when (error) {
                is CaptureApiException -> error.message
                is IOException -> "No se pudo conectar con el servidor. Los datos locales se conservan."
                is IllegalArgumentException, is IllegalStateException -> error.message
                else -> "No se pudo completar la operación. Los datos locales se conservan."
            }
            captureState.value = captureState.value.copy(message = message ?: "No se pudo completar la operación.")
        } finally {
            captureState.value = captureState.value.copy(isCapturing = false)
        }
    }
}
