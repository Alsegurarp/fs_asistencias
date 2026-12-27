package mx.fastsolution.zenit.mobile.capture

import org.junit.jupiter.api.Assertions.assertEquals
import org.junit.jupiter.api.Test

class ScanResultTest {
    private fun receipt(outcome: String, type: String? = "clock_in", name: String? = "Carlos Medina", incident: String? = null,
        verdict: String? = "inside", code: String? = null, message: String? = null) =
        ScanResult.fromReceipt(outcome, type, name, "08:02, hora de Cancún", incident, verdict, code, message)

    @Test
    fun `accepted shows who and what was registered`() {
        assertEquals(ScanResult(ScanResult.Tone.ACCEPTED, "Carlos Medina", "Entrada registrada a las 08:02, hora de Cancún."), receipt("accepted"))
        assertEquals("Fin de descanso registrado a las 08:02, hora de Cancún.", receipt("accepted", type = "break_end").detail)
    }

    @Test
    fun `accepted with incident says why it needs review`() {
        val outside = receipt("accepted_with_incident", type = "clock_out", incident = "foreign_site", verdict = "outside")
        assertEquals(ScanResult.Tone.REVIEW, outside.tone)
        assertEquals("Salida registrada a las 08:02, hora de Cancún. Requiere revisión: se registró en otra sede.", outside.detail)
        assertEquals("Entrada registrada a las 08:02, hora de Cancún. Requiere revisión: fuera de la sede.",
            receipt("accepted_with_incident", incident = null, verdict = "outside").detail)
    }

    @Test
    fun `rejected explains the reason in plain words and keeps the name when known`() {
        val revoked = receipt("rejected", type = null, code = "card_revoked", message = "card revoked")
        assertEquals(ScanResult(ScanResult.Tone.REJECTED, "Registro rechazado: Carlos Medina",
            "La tarjeta está fuera de uso o la persona fue dada de baja. · 08:02, hora de Cancún"), revoked)
        val unknown = receipt("rejected", type = null, name = null, code = "something_new", message = "Motivo del servidor.")
        assertEquals(ScanResult(ScanResult.Tone.REJECTED, "Registro rechazado", "Motivo del servidor. · 08:02, hora de Cancún"), unknown)
    }

    @Test
    fun `unread and offline cards say what to do next`() {
        assertEquals(ScanResult.Tone.RETRY, ScanResult.unreadable("Se retiró la tarjeta antes de terminar.", retry = true).tone)
        assertEquals("No se registró", ScanResult.unreadable("La tarjeta no tiene una firma válida.", retry = false).title)
        assertEquals("Sin conexión con el servidor. Se enviará y confirmará automáticamente; se guardó sin ubicación.",
            ScanResult.saved(withoutLocation = true).detail)
    }
}
