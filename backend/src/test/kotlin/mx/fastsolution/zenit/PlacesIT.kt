package mx.fastsolution.zenit

import com.sun.net.httpserver.HttpServer
import org.junit.jupiter.api.Tag
import org.junit.jupiter.api.Test
import org.springframework.test.context.DynamicPropertyRegistry
import org.springframework.test.context.DynamicPropertySource
import org.springframework.test.context.TestPropertySource
import java.net.InetSocketAddress
import java.util.concurrent.CopyOnWriteArrayList
import kotlin.test.assertEquals
import kotlin.test.assertTrue

/** La búsqueda de direcciones de una sede (EMP-07), contra un buscador simulado. */
@Tag("integration")
class PlacesIT : ApiTestBase() {
    private class Asked(val query: String, val userAgent: String?, val at: Long)

    companion object {
        private val asked = CopyOnWriteArrayList<Asked>()
        private val nominatim: HttpServer by lazy {
            HttpServer.create(InetSocketAddress("127.0.0.1", 0), 0).apply {
                createContext("/search") { exchange ->
                    val query = exchange.requestURI.query
                    asked += Asked(query, exchange.requestHeaders.getFirst("User-Agent"), System.nanoTime())
                    val body = """[{"display_name":"Avenida Juárez 10, Centro, Ciudad de México","lat":"19.43472229","lon":"-99.1412"},
                        {"display_name":"Fuera de rango","lat":"200","lon":"0"},{"display_name":"Sin punto"}]""".toByteArray()
                    exchange.sendResponseHeaders(if (query.contains("averiado")) 500 else 200, body.size.toLong())
                    exchange.responseBody.use { it.write(body) }
                }
                start()
            }
        }

        @JvmStatic
        @DynamicPropertySource
        fun geocoding(registry: DynamicPropertyRegistry) {
            registry.add("zenit.geocoding.url") { "http://127.0.0.1:${nominatim.address.port}/search" }
        }
    }

    private fun search(token: String, text: String) = call("GET", "/api/v1/places?text=$text", token)

    @Test
    fun `an address becomes a point and the same search is not asked twice`() {
        val c = company()
        val reply = search(c.adminToken, "Avenida%20Juarez%2010")
        assertEquals(200, reply.status, reply.toString())
        // Lo incompleto y lo que está fuera de rango no llega al portal.
        assertEquals(1, reply.at<List<Any>>("items").size)
        assertEquals("Avenida Juárez 10, Centro, Ciudad de México", reply.at("items[0].label"))
        assertEquals(19.434722, reply.at("items[0].latitude"))
        assertEquals(200, search(c.adminToken, "%20avenida%20%20JUAREZ%2010").status)

        val sent = asked.single { it.query.contains("Juarez 10") }
        assertTrue(sent.query.contains("countrycodes=mx") && sent.query.contains("format=jsonv2"), sent.query)
        assertTrue(sent.userAgent!!.startsWith("Zenit"), sent.userAgent)
    }

    @Test
    fun `different searches leave at least one second between them`() {
        val c = company()
        listOf("ritmo%20uno", "ritmo%20dos").map { text -> Thread { search(c.adminToken, text) }.apply { start() } }.forEach { it.join() }
        val times = asked.filter { it.query.contains("ritmo") }.map { it.at }.sorted()
        assertEquals(2, times.size)
        assertTrue(times[1] - times[0] >= 1_000_000_000, "${times[1] - times[0]} ns")
    }

    @Test
    fun `it fails clearly and only administration may search`() {
        val c = company()
        assertProblem(503, "geocoding_unavailable", search(c.adminToken, "averiado"))
        assertProblem(422, "validation", search(c.adminToken, "ab"))
        assertProblem(422, "validation", call("GET", "/api/v1/places", c.adminToken))
        assertProblem(422, "validation", search(c.adminToken, "a".repeat(201)))
        for (role in listOf("rh", "supervisor", "auditor", "trabajador")) {
            assertProblem(403, "forbidden", search(member(c, role).token, "Avenida"))
        }
        assertEquals(401, call("GET", "/api/v1/places?text=Avenida").status)
    }
}

/** Sin dirección del buscador, la búsqueda queda apagada y el resto del portal sigue igual. */
@Tag("integration")
@TestPropertySource(properties = ["zenit.geocoding.url="])
class PlacesOffIT : ApiTestBase() {
    @Test
    fun `without a service it answers 503`() {
        assertProblem(503, "geocoding_unavailable", call("GET", "/api/v1/places?text=Avenida", company().adminToken))
    }
}
