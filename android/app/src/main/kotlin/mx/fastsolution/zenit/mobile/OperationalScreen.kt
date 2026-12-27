package mx.fastsolution.zenit.mobile

import androidx.activity.compose.BackHandler
import androidx.compose.foundation.background
import androidx.compose.ui.Alignment
import androidx.compose.ui.draw.clip
import androidx.compose.foundation.ScrollState
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.verticalScroll
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.runtime.saveable.rememberSaveable
import androidx.compose.ui.Modifier
import androidx.compose.ui.semantics.LiveRegionMode
import androidx.compose.ui.semantics.contentDescription
import androidx.compose.ui.semantics.liveRegion
import androidx.compose.ui.semantics.semantics
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.compose.ui.graphics.Color
import mx.fastsolution.zenit.mobile.data.PreparedCard

@Composable
internal fun OperationalScreen(
    state: CaptureUiState,
    weekState: PersonalWeekState,
    onLoadWeek: (String) -> Unit,
    onAcknowledgeWeek: (String, String, String) -> Unit,
    onShareWeek: (String) -> Unit,
    nfcAvailable: Boolean,
    locationGranted: Boolean,
    onRequestLocation: () -> Unit,
    onActivate: (String, String, Boolean) -> Unit,
    onSynchronize: () -> Unit,
    onRenewSession: () -> Unit,
    onSelectType: (String?) -> Unit,
    onOpenPresentation: () -> Unit,
    onPrepareCard: (Boolean) -> Unit = {},
    onAssignCard: (PreparedCard) -> Unit = {},
    onDismissScan: () -> Unit = {},
) {
    var registering by rememberSaveable { mutableStateOf(false) }
    BackHandler(enabled = registering) { registering = false }
    var tab by rememberSaveable { mutableStateOf("Inicio") }
    var baseUrl by remember(state.serverUrl) { mutableStateOf(state.serverUrl) }
    var code by rememberSaveable { mutableStateOf("") }
    var reenrolling by rememberSaveable { mutableStateOf(false) }
    var preservePending by rememberSaveable { mutableStateOf(false) }
    var selectedType by rememberSaveable { mutableStateOf<String?>(null) }
    var chooseType by remember { mutableStateOf(false) }
    var confirmChange by remember { mutableStateOf(false) }
    val tabs = buildList {
        add("Inicio")
        if (state.registered && state.personal) add("Mi semana")
        add("Actividad")
        add("Dispositivo")
    }
    LaunchedEffect(state.breakPolicy) {
        if (state.breakPolicy != "marked" && selectedType in setOf("break_start", "break_end")) selectedType = null
        onSelectType(selectedType)
    }
    LaunchedEffect(state.registered, state.personal) {
        if (tab !in tabs) tab = "Inicio"
    }
    MaterialTheme(colorScheme = ZenitColors, shapes = ZenitShapes) {
        Scaffold(
            containerColor = MaterialTheme.colorScheme.background,
            modifier = Modifier.safeDrawingPadding().imePadding(),
            bottomBar = {
                if (!registering) NavigationBar(modifier = Modifier.clip(RoundedCornerShape(topStart = 28.dp, topEnd = 28.dp)), containerColor = MaterialTheme.colorScheme.surface) {
                    tabs.forEach { label ->
                        NavigationBarItem(
                            selected = tab == label,
                            onClick = { tab = label; registering = false },
                            icon = { NavigationGlyph(label) },
                            label = { Text(label, maxLines = 1) },
                        )
                    }
                }
            },
        ) { insets ->
            Column(Modifier.fillMaxSize().padding(insets)) {
                val employee = state.deviceLabel.substringAfter(" · ", "").trim()
                ZenitHeader(
                    title = if (registering) "Registrar asistencia" else if (tab == "Inicio" && state.registered)
                        (if (state.personal) employee.takeIf { it.isNotBlank() }?.let { "Hola, $it" } ?: "Bienvenido" else "Punto de asistencia") else tab,
                    subtitle = if (registering) null else if (state.registered) state.deviceLabel.substringBefore(" · ") else "Control de asistencia",
                    home = tab == "Inicio" && !registering,
                    onBack = if (registering) ({ registering = false }) else if (tab != "Inicio") ({ tab = "Inicio" }) else null,
                )
                Column(
                    Modifier.weight(1f).offset(y = (-24).dp).clip(ZenitBodyShape)
                        .background(MaterialTheme.colorScheme.background)
                        .verticalScroll(remember(tab, registering) { ScrollState(0) })
                        .padding(20.dp), verticalArrangement = Arrangement.spacedBy(16.dp),
                ) {
                    val routineMessage = state.message in setOf("Aproxime una tarjeta NFC al lector", "Dispositivo activado. Aproxime una tarjeta NFC al lector.",
                        "Sincronización solicitada. Los marcajes permanecen guardados hasta recibir confirmación.")
                    // Failures remain visible everywhere; routine feedback belongs in Activity.
                    if (state.message.isNotBlank() && !routineMessage) {
                        Surface(color = MaterialTheme.colorScheme.secondaryContainer, shape = RoundedCornerShape(12.dp)) {
                            Text(state.message, Modifier.fillMaxWidth().padding(14.dp),
                                style = MaterialTheme.typography.bodyMedium)
                        }
                    }
                    state.lastScan?.let { ScanResultCard(it, onDismissScan) }
                    if ((!state.registered && tab == "Inicio") || tab == "Dispositivo" && reenrolling) {
                        SectionCard("Vincula tu teléfono", "Solicita a Recursos Humanos tu código de vinculación. Sólo necesitas hacerlo una vez en este teléfono.") {
                            ExpandablePanel("Configuración de conexión", "Cambia la dirección sólo si Recursos Humanos te lo indica") {
                                OutlinedTextField(baseUrl, { baseUrl = it }, label = { Text("Servidor") },
                                    singleLine = true, enabled = !state.isCapturing, modifier = Modifier.fillMaxWidth())
                            }
                            OutlinedTextField(code, { code = it }, label = { Text("Código de vinculación") },
                                placeholder = { Text("XXXXX-XXXXX") }, singleLine = true,
                                enabled = !state.isCapturing, modifier = Modifier.fillMaxWidth())
                            if (state.pendingCount > 0) {
                                Text("Sincronice los registros antes de cambiar la vinculación o consérvelos para revisión. No se enviarán con la nueva clave.")
                                Row {
                                    Checkbox(preservePending, { preservePending = it }, enabled = !state.isCapturing,
                                        modifier = Modifier.semantics { contentDescription = "Conservar los pendientes anteriores sin enviarlos" })
                                    Text("Conservar pendientes anteriores", Modifier.padding(top = 12.dp))
                                }
                            }
                            Button(onClick = { onActivate(baseUrl, code, preservePending); reenrolling = false; preservePending = false },
                                enabled = !state.isCapturing && code.isNotBlank() && (state.pendingCount == 0 || preservePending),
                                modifier = Modifier.fillMaxWidth()) { Text("Vincular teléfono") }
                            if (state.registered) TextButton(onClick = { reenrolling = false; preservePending = false }) { Text("Cancelar") }
                        }
                    }
                    when (tab) {
                        "Inicio" -> {
                            if (state.registered) {
                                state.breakPolicyNotice?.let { notice ->
                                    Surface(color = MaterialTheme.colorScheme.tertiaryContainer, shape = RoundedCornerShape(12.dp)) {
                                        Text(notice, Modifier.fillMaxWidth().padding(14.dp).semantics { liveRegion = LiveRegionMode.Polite },
                                            style = MaterialTheme.typography.bodyMedium)
                                    }
                                }
                                if (registering) Column(Modifier.fillMaxWidth(), horizontalAlignment = Alignment.CenterHorizontally,
                                    verticalArrangement = Arrangement.spacedBy(12.dp)) {
                                    NfcIllustration()
                                    Text(if (state.isCapturing) "Registrando asistencia…" else "Aproxime su tarjeta",
                                        style = MaterialTheme.typography.headlineSmall, fontWeight = FontWeight.Bold)
                                    Text("al lector NFC del dispositivo", color = MaterialTheme.colorScheme.onSurfaceVariant)
                                    if (state.isCapturing) LinearProgressIndicator(Modifier.fillMaxWidth())
                                }
                                SectionCard(if (registering) "Tipo de registro" else "Registrar asistencia",
                                    if (registering) "Elija el tipo o permita que se determine al leer la tarjeta."
                                    else "Aproxime su tarjeta al lector NFC del dispositivo.",
                                    leading = if (!registering) ({ ZenitIconTile("NFC") }) else null) {
                                    val ready = nfcAvailable && locationGranted && state.sessionUsable
                                    if (!ready || registering) Text(when {
                                        !state.sessionUsable -> "La sesión requiere renovación"
                                        !nfcAvailable -> "El lector NFC requiere activación"
                                        !locationGranted -> "Se requiere autorización de ubicación"
                                        else -> "Lector disponible"
                                    },
                                        style = MaterialTheme.typography.bodyMedium, color = MaterialTheme.colorScheme.primary)
                                    val types = linkedMapOf<String?, String>(null to "Deducir tipo al leer tarjeta", "clock_in" to "Entrada", "clock_out" to "Salida")
                                    if (state.breakPolicy == "marked") {
                                        types["break_start"] = "Inicio de descanso"
                                        types["break_end"] = "Fin de descanso"
                                    }
                                    if (registering || selectedType != null) Text(if (selectedType == null) "El tipo de registro se determina al leer la tarjeta."
                                        else "Tipo de registro seleccionado: ${types[selectedType]}", style = MaterialTheme.typography.bodyMedium)
                                    if (registering) OutlinedButton(onClick = { chooseType = true }, enabled = !state.isCapturing,
                                        modifier = Modifier.fillMaxWidth().heightIn(min = 52.dp)) {
                                        Text(types[selectedType] ?: "Automático (Entrada o Salida)")
                                    } else {
                                        ZenitPrimaryButton("Registrar ahora", enabled = !state.isCapturing) { registering = true }
                                        TextButton(onClick = { chooseType = true }, enabled = !state.isCapturing) { Text("Seleccionar tipo de registro") }
                                    }
                                    if (!ready) Button(onClick = { tab = "Dispositivo"; registering = false }, modifier = Modifier.fillMaxWidth()) { Text("Revisar configuración") }
                                    if (chooseType) AlertDialog(onDismissRequest = { chooseType = false }, title = { Text("Tipo de registro de asistencia") },
                                        text = { Column(Modifier.verticalScroll(remember(tab) { ScrollState(0) })) {
                                            types.forEach { (value, label) ->
                                                TextButton(onClick = { selectedType = value; onSelectType(value); chooseType = false },
                                                    modifier = Modifier.fillMaxWidth()) {
                                                    Text((if (selectedType == value) "✓ " else "") + if (value == null) "Determinar el tipo de registro" else label)
                                                }
                                            }
                                        } }, confirmButton = { TextButton(onClick = { chooseType = false }) { Text("Cancelar") } })
                                }
                            }
                            if (state.registered && state.personal && !registering) ZenitLink("Mi semana", "Ver resumen de asistencias", "Mi semana") { tab = "Mi semana" }
                            if (state.registered || state.pendingCount > 0) SectionCard(if (state.pendingCount == 0) "Registros sincronizados" else "Registros pendientes de envío",
                                if (state.pendingCount == 0) "No hay registros pendientes de envío." else "${state.pendingCount} registros pendientes. Se requiere conexión a internet para completar el envío.") {
                                if (state.registered && state.pendingCount > 0) Button(onSynchronize, enabled = !state.isCapturing,
                                    modifier = Modifier.fillMaxWidth()) { Text("Enviar pendientes") }
                                TextButton(onClick = { tab = "Actividad" }) { Text("Ver mi actividad") }
                            }
                        }
                        "Mi semana" -> if (state.registered && state.personal && !reenrolling) {
                            PersonalWeekScreen(weekState, state.pendingCount, onLoadWeek, onAcknowledgeWeek, onShareWeek)
                        } else Text("Complete la vinculación para consultar el resumen semanal.")
                        "Actividad" -> {
                            SectionCard(if (state.pendingCount == 0) "Sin registros pendientes" else "Pendientes de envío",
                                if (state.pendingCount == 0) "No hay registros pendientes de sincronización." else "${state.pendingCount} registros de asistencia pendientes de recepción en el servidor.") {
                                if (state.registered && state.pendingCount > 0) Button(onSynchronize, enabled = !state.isCapturing,
                                    modifier = Modifier.fillMaxWidth()) { Text("Enviar pendientes") }
                                if (state.legacyCount > 0) Text("${state.legacyCount} registros anteriores conservados para revisión con Recursos Humanos. No se envían desde este vínculo.",
                                    color = MaterialTheme.colorScheme.error)
                            }
                            Text("Registros recientes", style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.SemiBold)
                            if (state.receipts.isEmpty()) SectionCard("Sin registros confirmados", "En esta sección se mostrarán las confirmaciones de recepción de los registros de asistencia.") {}
                            state.receipts.forEach { receipt ->
                                val detail = receipt.substringAfter(" · ")
                                val preview = if (detail.startsWith("Rechazado:")) detail.substringBeforeLast(" (") else detail
                                ExpandablePanel(receipt.substringBefore(" · "), if (preview.length > 90) preview.take(90) + "…" else preview) { Text(receipt) }
                            }
                            if (routineMessage && state.message.isNotBlank()) ExpandablePanel("Última actualización") { Text(state.message) }
                        }
                        "Dispositivo" -> {
                            SectionCard("Estado del teléfono", if (state.registered) "Vinculado a la empresa" else "Sin vincular") {
                                DetailRow("Lector NFC", if (nfcAvailable) "Disponible" else "No disponible")
                                DetailRow("Ubicación", if (locationGranted) "Permitida" else "Sin permiso")
                                if (!locationGranted) OutlinedButton(onRequestLocation, modifier = Modifier.fillMaxWidth()) { Text("Permitir ubicación") }
                                if (!nfcAvailable) Text("La consulta semanal no requiere NFC. Para registrar asistencia sin tarjeta, consulte con Recursos Humanos el método alternativo autorizado.", style = MaterialTheme.typography.bodySmall)
                                if (state.registered) {
                                    DetailRow("Sesión de captura", if (state.sessionUsable) "Vigente" else "Requiere renovación")
                                    if (!state.sessionUsable) Button(onRenewSession, enabled = !state.isCapturing && state.pendingCount == 0,
                                        modifier = Modifier.fillMaxWidth()) { Text("Renovar sesión de asistencia") }
                                    if (!state.sessionUsable && state.pendingCount > 0) Text("Envíe los registros pendientes desde Actividad antes de renovar la sesión.", style = MaterialTheme.typography.bodySmall)
                                }
                            }
                            if (state.registered && !state.personal) SectionCard("Preparar tarjetas",
                                "Escribe en la tarjeta un código firmado por el servidor, sin datos de la persona, y la deja en inventario para asignarla a una persona.") {
                                if (!state.pilotCards) {
                                    // La configuración llega en la sesión: sin ella no se esconde la sección, se explica.
                                    Text("Esta terminal no tiene la configuración de tarjetas. Si el servidor ya las activó, actualice la configuración; si no aparece, pida a quien administra el servidor que revise la clave de las tarjetas.",
                                        style = MaterialTheme.typography.bodySmall)
                                    OutlinedButton(onRenewSession, enabled = !state.isCapturing && state.pendingCount == 0,
                                        modifier = Modifier.fillMaxWidth()) { Text("Actualizar configuración") }
                                    if (state.pendingCount > 0) Text("Envíe los registros pendientes desde Actividad antes de actualizar.", style = MaterialTheme.typography.bodySmall)
                                } else if (state.preparingCard) {
                                    Text("Aproxime la tarjeta nueva y manténgala inmóvil hasta que termine.", style = MaterialTheme.typography.bodyMedium,
                                        color = MaterialTheme.colorScheme.primary)
                                    if (state.isCapturing) LinearProgressIndicator(Modifier.fillMaxWidth())
                                    TextButton(onClick = { onPrepareCard(false) }, enabled = !state.isCapturing) { Text("Cancelar") }
                                } else {
                                    Button(onClick = { onPrepareCard(true) }, enabled = !state.isCapturing && nfcAvailable,
                                        modifier = Modifier.fillMaxWidth()) { Text("Preparar una tarjeta") }
                                }
                                if (state.message.isNotBlank() && !state.isCapturing) Text(state.message, style = MaterialTheme.typography.bodySmall)
                                val prepared = state.preparedCard
                                if (prepared != null && !state.preparingCard && !state.isCapturing) {
                                    OutlinedButton(onClick = { onAssignCard(prepared) }, modifier = Modifier.fillMaxWidth()) {
                                        Text("Asignar ${prepared.label} a una persona")
                                    }
                                    Text("Lo hace RH o Administración con su cuenta. La sesión se cierra al terminar.",
                                        style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                                }
                            }
                            if (state.registered) ExpandablePanel("Opciones del teléfono", "Conexión y cambio de vinculación") {
                                Text("Servidor: ${state.serverUrl}", style = MaterialTheme.typography.bodySmall)
                                OutlinedButton(onRenewSession, enabled = !state.isCapturing && state.pendingCount == 0,
                                    modifier = Modifier.fillMaxWidth()) { Text("Renovar sesión") }
                                if (!reenrolling) TextButton(onClick = { confirmChange = true }, enabled = !state.isCapturing) { Text("Cambiar vinculación") }
                                if (BuildConfig.DEBUG) {
                                    TextButton(onOpenPresentation) { Text("Explorar con datos de ejemplo") }
                                }
                            }
                            if (!state.registered) Button(onClick = { tab = "Inicio" }, modifier = Modifier.fillMaxWidth()) { Text("Ir a vinculación") }
                            if (confirmChange) AlertDialog(onDismissRequest = { confirmChange = false },
                                title = { Text("¿Cambiar la vinculación?") },
                                text = { Text("El cambio de vinculación no es necesario para consultar el resumen semanal ni renovar la sesión. Continúe únicamente si dispone de un código nuevo proporcionado por Recursos Humanos.") },
                                confirmButton = { TextButton(onClick = { confirmChange = false; code = ""; preservePending = false; reenrolling = true }) { Text("Continuar con un código nuevo") } },
                                dismissButton = { TextButton(onClick = { confirmChange = false }) { Text("Conservar vinculación") } })
                        }
                    }
                }
            }
        }
    }
}

@Composable
private fun SectionCard(title: String, description: String, leading: (@Composable () -> Unit)? = null,
    content: @Composable ColumnScope.() -> Unit) {
    Card(Modifier.fillMaxWidth(), shape = RoundedCornerShape(28.dp),
        elevation = CardDefaults.cardElevation(defaultElevation = 1.dp),
        colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface)) {
        Column(Modifier.padding(20.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
            leading?.invoke()
            Text(title, style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.SemiBold)
            Text(description, style = MaterialTheme.typography.bodyMedium, color = MaterialTheme.colorScheme.onSurfaceVariant)
            content()
        }
    }
}

@Composable
private fun DetailRow(label: String, value: String) {
    Column(Modifier.fillMaxWidth()) {
        Text(label, style = MaterialTheme.typography.labelMedium, color = MaterialTheme.colorScheme.onSurfaceVariant)
        Text(value, style = MaterialTheme.typography.bodyLarge)
    }
}

/** El resultado de la tarjeta recién acercada: grande, con color y leído por el lector de pantalla. */
@Composable
private fun ScanResultCard(result: mx.fastsolution.zenit.mobile.capture.ScanResult, onDismiss: () -> Unit) {
    val (background, ink, mark) = when (result.tone) {
        mx.fastsolution.zenit.mobile.capture.ScanResult.Tone.ACCEPTED -> Triple(Color(0xFFE6F4EA), Color(0xFF14532D), "✓")
        mx.fastsolution.zenit.mobile.capture.ScanResult.Tone.REVIEW -> Triple(Color(0xFFFFF4DE), Color(0xFF7A4B00), "!")
        mx.fastsolution.zenit.mobile.capture.ScanResult.Tone.REJECTED -> Triple(Color(0xFFFDECEA), Color(0xFF8C1D18), "✕")
        mx.fastsolution.zenit.mobile.capture.ScanResult.Tone.SAVED -> Triple(Color(0xFFEEF4FE), Color(0xFF1C4A9C), "↑")
        mx.fastsolution.zenit.mobile.capture.ScanResult.Tone.RETRY -> Triple(Color(0xFFEEF4FE), Color(0xFF1C4A9C), "↻")
    }
    Surface(color = background, shape = RoundedCornerShape(16.dp), onClick = onDismiss,
        modifier = Modifier.fillMaxWidth().semantics { liveRegion = LiveRegionMode.Assertive }) {
        Row(Modifier.padding(18.dp), horizontalArrangement = Arrangement.spacedBy(14.dp), verticalAlignment = Alignment.CenterVertically) {
            Box(Modifier.size(44.dp).clip(RoundedCornerShape(22.dp)).background(ink), contentAlignment = Alignment.Center) {
                Text(mark, color = Color.White, fontSize = 22.sp, fontWeight = FontWeight.Bold)
            }
            Column(verticalArrangement = Arrangement.spacedBy(4.dp)) {
                Text(result.title, color = ink, style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.Bold)
                Text(result.detail, color = ink, style = MaterialTheme.typography.bodyLarge)
            }
        }
    }
}
