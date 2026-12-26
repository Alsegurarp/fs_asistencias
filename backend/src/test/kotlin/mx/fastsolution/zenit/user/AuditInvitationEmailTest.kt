package mx.fastsolution.zenit.user

import java.time.OffsetDateTime
import kotlin.test.Test
import kotlin.test.assertContains
import kotlin.test.assertEquals
import kotlin.test.assertFalse

class AuditInvitationEmailTest {
    private val url = "https://zenit.example/auditoria/#invitacion=abc_DEF-123"
    private val expires = OffsetDateTime.parse("2026-12-20T22:43:00Z")

    @Test
    fun `the invitation names the company, links to the portal and says when it expires in the company time zone`() {
        val email = AuditInvitationEmail.of("Manufacturas Demo", "Lic. Andrea Salinas", url, expires, "America/Mexico_City")
        assertEquals("Manufacturas Demo te invitó a su portal de auditoría en Zenit", email.subject)
        assertContains(email.html, """href="$url"""")
        assertContains(email.html, "Aceptar la invitación")
        assertContains(email.html, "20/12/2026 a las 16:43")
        assertContains(email.text, "Acepta la invitación: $url")
        assertContains(email.text, "20/12/2026 a las 16:43")
    }

    @Test
    fun `names written by people cannot inject markup into the email`() {
        val email = AuditInvitationEmail.of("<script>alert(1)</script> & Cía", "\"Ana\" <a href=x>", url, expires, "Zona/Inexistente")
        assertFalse("<script>" in email.html)
        assertFalse("<a href=x>" in email.html)
        assertContains(email.html, "&lt;script&gt;alert(1)&lt;/script&gt; &amp; Cía")
        assertContains(email.html, "&quot;Ana&quot; &lt;a href=x&gt;")
        // Una zona que no existe no impide mandar la invitación.
        assertContains(email.html, "20/12/2026 a las 16:43")
    }
}
