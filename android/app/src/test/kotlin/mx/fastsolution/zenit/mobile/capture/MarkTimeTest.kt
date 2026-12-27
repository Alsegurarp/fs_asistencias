package mx.fastsolution.zenit.mobile.capture

import java.time.Instant
import java.time.ZoneId
import org.junit.jupiter.api.Assertions.assertEquals
import org.junit.jupiter.api.Test

class MarkTimeTest {
    private val instant = Instant.parse("2026-12-27T10:37:12Z")

    @Test
    fun `the time always says whose zone it is`() {
        assertEquals("05:37, hora de Cancún", MarkTime.clock(instant, ZoneId.of("America/Cancun")))
        assertEquals("04:37, hora de Ciudad de México", MarkTime.clock(instant, ZoneId.of("America/Mexico_City")))
        assertEquals("02:37, hora de Tijuana", MarkTime.clock(instant, ZoneId.of("America/Tijuana")))
        assertEquals("27/12/2026 05:37, hora de Cancún", MarkTime.dateAndClock(instant, ZoneId.of("America/Cancun")))
        assertEquals("Bogota", MarkTime.zoneName("America/Bogota"))
    }

    @Test
    fun `the site zone wins over the company zone, and an unknown zone is skipped`() {
        assertEquals(ZoneId.of("America/Tijuana"), MarkTime.zoneOf("America/Tijuana", "America/Cancun"))
        assertEquals(ZoneId.of("America/Cancun"), MarkTime.zoneOf(null, "", "Marte/Olimpo", "America/Cancun"))
    }
}
