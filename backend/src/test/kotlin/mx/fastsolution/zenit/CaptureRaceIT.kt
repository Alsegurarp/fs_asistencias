package mx.fastsolution.zenit

import org.junit.jupiter.api.Tag
import java.sql.DriverManager
import java.time.Instant
import java.util.UUID
import java.util.concurrent.CyclicBarrier
import java.util.concurrent.Executors
import java.util.concurrent.TimeUnit
import kotlin.test.Test
import kotlin.test.assertEquals

/**
 * El mismo marcaje, o dos que chocan, llegando a la vez. Cada prueba repite
 * varias rondas: con una sola la carrera podría no darse.
 */
@Tag("integration")
class CaptureRaceIT : CaptureTestBase() {
    private fun count(statement: String, vararg values: Any): Int =
        DriverManager.getConnection(databaseUrl, "zenit_app", secret("db_app_password")).use { db ->
            db.prepareStatement(statement).use {
                values.forEachIndexed { index, value -> it.setObject(index + 1, value) }
                it.executeQuery().use { rows -> rows.next(); rows.getInt(1) }
            }
        }

    /** Lanza todas las peticiones en el mismo instante y devuelve sus respuestas en orden. */
    private fun together(requests: List<() -> Reply>): List<Reply> {
        val start = CyclicBarrier(requests.size)
        return Executors.newFixedThreadPool(requests.size).use { pool ->
            requests.map { request -> pool.submit<Reply> { start.await(10, TimeUnit.SECONDS); request() } }.map { it.get(30, TimeUnit.SECONDS) }
        }
    }

    private fun newKeyId() = UUID.randomUUID().toString()

    /** Más de 24 horas tarde: el marcaje se guarda siempre con una incidencia, `late_sync`. */
    private fun late(): Instant = Instant.now().minusSeconds(30 * 3600)

    private fun batch(p: Phone, envelopes: List<String>): Reply =
        call("POST", "/api/v1/attendance-events/batch", assertion(p), json(mapOf("envelopes" to envelopes)))

    private fun marks(c: Company) = count("select count(*) from attendance_event where tenant_id = ?", UUID.fromString(c.id))

    private fun rejections(c: Company) = count("select count(*) from attendance_rejection where tenant_id = ?", UUID.fromString(c.id))

    @Test
    fun `the same envelope sent many times at once is saved once and every sender gets its receipt`() {
        val c = company()
        val siteId = newSite(c)
        val p = terminal(c, siteId, elsewhere())
        repeat(ROUNDS) { round ->
            val key = newKeyId()
            val entry = envelope(p, newCard(c, newEmployee(c, siteId)), late(), key)
            val replies = together(List(SENDERS) { { submit(p, entry, key) } })

            assertEquals(listOf(201) + List(SENDERS - 1) { 200 }, replies.map { it.status }.sortedDescending(), "Ronda $round: $replies")
            assertEquals(1, replies.map { it.body }.toSet().size, "Ronda $round: $replies")
            assertEquals("late_sync", replies.first().at("incident.type"))
            assertEquals(round + 1, marks(c))
            assertEquals(round + 1, count("select count(*) from incident where tenant_id = ?", UUID.fromString(c.id)))
            assertEquals(round + 1, count("select count(*) from audit_log where tenant_id = ? and action = 'incident.opened'", UUID.fromString(c.id)))
        }
        assertEquals(0, rejections(c))
    }

    @Test
    fun `the same key with other content at once accepts one and answers 409 to the other`() {
        val c = company()
        val siteId = newSite(c)
        val p = terminal(c, siteId, elsewhere())
        repeat(ROUNDS) { round ->
            // Dos personas distintas: el candado de la persona no los pone en fila.
            val key = newKeyId()
            val valid = List(2) { envelope(p, newCard(c, newEmployee(c, siteId)), late(), key) }
            val replies = together(valid.map { { submit(p, it, key) } })
            assertEquals(listOf(201, 409), replies.map { it.status }.sorted(), "Ronda $round: $replies")
            assertProblem(409, "idempotency_conflict", replies.single { it.status == 409 })

            // Uno se guarda como marcaje y el otro se rechazaría, en otra tabla: también es la misma clave.
            val mixedKey = newKeyId()
            val mixed = listOf(
                envelope(p, newCard(c, newEmployee(c, siteId)), late(), mixedKey), envelope(p, fingerprint(), late(), mixedKey),
            )
            val mixedReplies = together(mixed.map { { submit(p, it, mixedKey) } })
            assertEquals(1, mixedReplies.count { it.status == 409 }, "Ronda $round: $mixedReplies")
            assertEquals(1, mixedReplies.count { it.status in 200..201 }, "Ronda $round: $mixedReplies")

            // Los dos se rechazan: sólo uno deja su recibo.
            val rejectedKey = newKeyId()
            val unknown = List(2) { envelope(p, fingerprint(), late(), rejectedKey) }
            val rejected = together(unknown.map { { submit(p, it, rejectedKey) } })
            assertEquals(listOf(200, 409), rejected.map { it.status }.sorted(), "Ronda $round: $rejected")
        }
        // Tres claves por ronda, y cada una quedó en una sola tabla.
        assertEquals(ROUNDS * 3, marks(c) + rejections(c))
    }

    @Test
    fun `a rejected envelope sent many times at once leaves one rejection and one receipt`() {
        val c = company()
        val p = terminal(c, newSite(c), elsewhere())
        repeat(ROUNDS) { round ->
            val key = newKeyId()
            val entry = envelope(p, fingerprint(), late(), key)
            val replies = together(List(SENDERS) { { submit(p, entry, key) } })
            assertEquals(List(SENDERS) { 200 }, replies.map { it.status }, "Ronda $round: $replies")
            assertEquals(1, replies.map { it.body }.toSet().size, "Ronda $round: $replies")
            assertEquals("card_unknown", replies.first().at("rejection.code"))
            assertEquals(round + 1, rejections(c))
        }
    }

    @Test
    fun `a batch and loose sends of the same envelopes at once lose none`() {
        val c = company()
        val siteId = newSite(c)
        val p = terminal(c, siteId, elsewhere())
        repeat(ROUNDS) { round ->
            val keys = List(4) { newKeyId() }
            val entries = keys.map { envelope(p, newCard(c, newEmployee(c, siteId)), late(), it) }
            // El último sobre va dos veces en el mismo lote.
            val batches = List(2) { { batch(p, entries + entries.last()) } }
            val replies = together(batches + keys.indices.map { { submit(p, entries[it], keys[it]) } })

            val (lots, loose) = replies.take(2) to replies.drop(2)
            assertEquals(listOf(200, 200), lots.map { it.status }, "Ronda $round: $lots")
            loose.forEach { assertEquals(true, it.status in 200..201, "Ronda $round: $it") }
            val expected = loose.map { it.at<String>("eventId") }
            assertEquals(keys.size, expected.toSet().size)
            lots.forEach { assertEquals(expected + expected.last(), it.list("receipts[*].eventId"), "Ronda $round: $it") }
            assertEquals((round + 1) * keys.size, marks(c))
        }
        assertEquals(0, rejections(c))
    }

    @Test
    fun `different envelopes with the same sequence at once accept one and reject the others`() {
        val c = company()
        val siteId = newSite(c)
        val p = terminal(c, siteId, elsewhere())
        repeat(ROUNDS) { round ->
            val sequence = ++p.sequence
            val sent = List(4) { newKeyId() }.map { it to envelope(p, newCard(c, newEmployee(c, siteId)), late(), it, sequence) }
            val replies = together(sent.map { (key, entry) -> { submit(p, entry, key) } })

            assertEquals(listOf(200, 200, 200, 201), replies.map { it.status }.sorted(), "Ronda $round: $replies")
            replies.filter { it.status == 200 }.forEach { assertEquals("session_invalid", it.at("rejection.code"), it.toString()) }
            // Repetir cada uno devuelve el recibo que ya tenía.
            sent.zip(replies).forEach { (one, reply) -> assertEquals(reply.body, submit(p, one.second, one.first).body) }
            assertEquals(round + 1, marks(c))
            assertEquals((round + 1) * 3, rejections(c))
        }
    }

    private companion object {
        const val ROUNDS = 8
        const val SENDERS = 8
    }
}
