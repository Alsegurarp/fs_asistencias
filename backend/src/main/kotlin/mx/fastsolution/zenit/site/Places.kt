package mx.fastsolution.zenit.site

import mx.fastsolution.zenit.api.ApiException
import mx.fastsolution.zenit.api.Checks
import mx.fastsolution.zenit.api.Problems
import mx.fastsolution.zenit.capture.FixedWindowLimiter
import mx.fastsolution.zenit.identity.CurrentPerson
import org.slf4j.LoggerFactory
import org.springframework.beans.factory.annotation.Value
import org.springframework.http.HttpStatus
import org.springframework.security.core.annotation.AuthenticationPrincipal
import org.springframework.stereotype.Service
import org.springframework.web.bind.annotation.GetMapping
import org.springframework.web.bind.annotation.RequestMapping
import org.springframework.web.bind.annotation.RequestParam
import org.springframework.web.bind.annotation.RestController
import tools.jackson.databind.JsonNode
import tools.jackson.databind.json.JsonMapper
import java.math.BigDecimal
import java.math.RoundingMode
import java.net.URI
import java.net.URLEncoder
import java.net.http.HttpClient
import java.net.http.HttpRequest
import java.net.http.HttpResponse
import java.time.Duration
import java.util.concurrent.TimeUnit
import java.util.concurrent.locks.ReentrantLock

/** Un lugar encontrado: su dirección completa y su punto. */
data class PlaceView(val label: String, val latitude: Double, val longitude: Double)

data class PlaceList(val items: List<PlaceView>)

/**
 * Busca direcciones con Nominatim, el buscador de OpenStreetMap, para poner el
 * punto de una sede sin escribir coordenadas.
 *
 * Pasa por el backend para cumplir su política de uso: una petición por
 * segundo como máximo **en toda la aplicación**, identificarse, guardar los
 * resultados y poder cambiar de servicio sin publicar otra versión. Sólo sale
 * el texto buscado: ni la empresa ni la persona.
 *
 * El ritmo y lo guardado viven en memoria: valen mientras el backend corra en
 * una sola instancia.
 */
@Service
class PlaceSearch(
    private val json: JsonMapper,
    @Value("\${zenit.geocoding.url}") private val endpoint: String,
    @Value("\${zenit.geocoding.user-agent}") private val userAgent: String,
    @Value("\${zenit.geocoding.countries}") private val countries: String,
) {
    private val log = LoggerFactory.getLogger(PlaceSearch::class.java)
    private val http = HttpClient.newBuilder().connectTimeout(Duration.ofSeconds(4))
        .followRedirects(HttpClient.Redirect.NEVER).build()
    private val people = FixedWindowLimiter(Duration.ofMinutes(1))
    private val turn = ReentrantLock(true)
    private var lastCall = System.nanoTime() - INTERVAL_NANOS

    private class Saved(val places: List<PlaceView>, val at: Long)

    private val saved = object : LinkedHashMap<String, Saved>(16, 0.75f, true) {
        override fun removeEldestEntry(eldest: MutableMap.MutableEntry<String, Saved>) = size > MAX_SAVED
    }

    fun search(person: CurrentPerson, text: String?): List<PlaceView> {
        person.requireTenant()
        val checks = Checks()
        val clean = checks.text("text", text, MAX_TEXT, required = true)?.replace(SPACES, " ")
        if (!clean.isNullOrEmpty() && clean.length < MIN_TEXT) checks.fail("text", "too_short", "Escribe al menos $MIN_TEXT letras.")
        checks.done()
        if (endpoint.isBlank()) throw unavailable()

        val key = clean!!.lowercase()
        remembered(key)?.let { return it }
        if (!people.tryAcquire(person.subject, PER_PERSON)) throw Problems.rateLimited()
        // Quien no alcanza turno en unos segundos recibe 429, en vez de retener la petición.
        if (!turn.tryLock(MAX_WAIT_SECONDS, TimeUnit.SECONDS)) throw Problems.rateLimited()
        try {
            // Otra persona pudo buscar lo mismo mientras se esperaba el turno.
            remembered(key)?.let { return it }
            val wait = INTERVAL_NANOS - (System.nanoTime() - lastCall)
            if (wait > 0) TimeUnit.NANOSECONDS.sleep(wait)
            val found = try {
                ask(clean)
            } finally {
                lastCall = System.nanoTime()
            }
            synchronized(saved) { saved[key] = Saved(found, System.nanoTime()) }
            return found
        } finally {
            turn.unlock()
        }
    }

    private fun remembered(key: String): List<PlaceView>? = synchronized(saved) {
        saved[key]?.takeIf { System.nanoTime() - it.at < KEEP_NANOS }?.places
    }

    private fun ask(text: String): List<PlaceView> {
        val query = mutableMapOf("q" to text, "format" to "jsonv2", "limit" to "$MAX_PLACES", "accept-language" to "es")
        if (countries.isNotBlank()) query["countrycodes"] = countries.trim()
        val uri = URI.create(endpoint + "?" + query.entries.joinToString("&") { "${it.key}=${URLEncoder.encode(it.value, Charsets.UTF_8).replace("+", "%20")}" })
        try {
            val response = http.send(
                HttpRequest.newBuilder(uri).timeout(Duration.ofSeconds(6)).header("User-Agent", userAgent)
                    .header("Accept", "application/json").GET().build(),
                HttpResponse.BodyHandlers.ofString(),
            )
            if (response.statusCode() != 200) {
                log.warn("El buscador de direcciones respondió {}", response.statusCode())
                throw unavailable()
            }
            val body = json.readTree(response.body())
            if (!body.isArray) throw unavailable()
            return body.mapNotNull(::place).take(MAX_PLACES)
        } catch (e: ApiException) {
            throw e
        } catch (e: InterruptedException) {
            Thread.currentThread().interrupt()
            throw unavailable()
        } catch (e: Exception) {
            // Sólo el tipo: el mensaje podría repetir lo que se buscó.
            log.warn("El buscador de direcciones no respondió: {}", e.javaClass.simpleName)
            throw unavailable()
        }
    }

    /** Nominatim manda las coordenadas como texto; lo que venga incompleto o fuera de rango se descarta. */
    private fun place(node: JsonNode): PlaceView? {
        val label = node.get("display_name")?.asString()?.trim()?.takeIf { it.isNotEmpty() } ?: return null
        val latitude = degrees(node.get("lat"), 90) ?: return null
        val longitude = degrees(node.get("lon"), 180) ?: return null
        return PlaceView(label, latitude, longitude)
    }

    private fun degrees(node: JsonNode?, limit: Int): Double? =
        node?.asString()?.toBigDecimalOrNull()?.takeIf { it.abs() <= BigDecimal(limit) }?.setScale(6, RoundingMode.HALF_UP)?.toDouble()

    private fun unavailable() = ApiException(
        HttpStatus.SERVICE_UNAVAILABLE, "unavailable", "geocoding_unavailable", "Buscador no disponible",
        "No se pudo buscar la dirección. Coloca el punto en el mapa.",
    )

    private companion object {
        const val MIN_TEXT = 3
        const val MAX_TEXT = 200
        const val MAX_PLACES = 5
        const val MAX_SAVED = 500
        const val PER_PERSON = 20
        const val MAX_WAIT_SECONDS = 4L
        val INTERVAL_NANOS: Long = TimeUnit.MILLISECONDS.toNanos(1_100)
        val KEEP_NANOS: Long = TimeUnit.DAYS.toNanos(1)
        val SPACES = Regex("\\s+")
    }
}

@RestController
@RequestMapping("/api/v1/places")
class PlaceController(private val places: PlaceSearch) {
    @GetMapping
    fun search(@AuthenticationPrincipal person: CurrentPerson, @RequestParam text: String?) = PlaceList(places.search(person, text))
}
