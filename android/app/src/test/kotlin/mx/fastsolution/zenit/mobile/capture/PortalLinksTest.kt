package mx.fastsolution.zenit.mobile.capture

import org.junit.jupiter.api.Assertions.*
import org.junit.jupiter.api.Test

class PortalLinksTest {
    private val card = "0f8fad5b-d9cb-469f-a165-70867728950e"

    @Test
    fun `en el ambiente publicado el portal comparte direccion con el servidor`() {
        assertEquals("https://zenit.fastsolution.com.mx/dispositivos/tarjetas?tarjeta=$card",
            PortalLinks.cardAssignment("https://zenit.fastsolution.com.mx", card))
        assertEquals("https://zenit.fastsolution.com.mx/dispositivos/tarjetas?tarjeta=$card",
            PortalLinks.cardAssignment("https://zenit.fastsolution.com.mx/", card))
    }

    @Test
    fun `en local el portal esta en el puerto 8081`() {
        assertEquals("http://localhost:8081/dispositivos/tarjetas?tarjeta=$card", PortalLinks.cardAssignment("http://localhost:8080", card))
        assertEquals("http://10.0.2.2:8081/dispositivos/tarjetas?tarjeta=$card", PortalLinks.cardAssignment("http://10.0.2.2:18080", card))
    }

    @Test
    fun `no arma un enlace con un identificador o una base invalidos`() {
        assertNull(PortalLinks.cardAssignment("https://zenit.fastsolution.com.mx", "ZC-9BA63BCC"))
        assertNull(PortalLinks.cardAssignment("https://zenit.fastsolution.com.mx", "$card&x=1"))
        assertNull(PortalLinks.cardAssignment("ftp://zenit.fastsolution.com.mx", card))
        assertNull(PortalLinks.cardAssignment("https://usuario@zenit.fastsolution.com.mx", card))
        assertNull(PortalLinks.cardAssignment("no es una direccion", card))
    }

    @Test
    fun `solo navega dentro del servidor vinculado`() {
        val base = "https://zenit.fastsolution.com.mx"
        assertTrue(PortalLinks.allowed("https://zenit.fastsolution.com.mx/id/realms/zenit/protocol/openid-connect/auth?x=1", base))
        assertTrue(PortalLinks.allowed("https://zenit.fastsolution.com.mx/dispositivos/tarjetas", base))
        assertFalse(PortalLinks.allowed("http://zenit.fastsolution.com.mx/dispositivos", base))
        assertFalse(PortalLinks.allowed("https://zenit.fastsolution.com.mx.otro.com/", base))
        assertFalse(PortalLinks.allowed("https://zenit.fastsolution.com.mx:8443/", base))
        assertFalse(PortalLinks.allowed("https://www.openstreetmap.org/", base))
        assertFalse(PortalLinks.allowed("javascript:alert(1)", base))
    }

    @Test
    fun `en local admite el inicio de sesion en otro puerto del mismo equipo`() {
        assertTrue(PortalLinks.allowed("http://localhost:8082/realms/zenit/protocol/openid-connect/auth", "http://localhost:8080"))
        assertFalse(PortalLinks.allowed("http://127.0.0.1:8082/", "http://localhost:8080"))
    }
}
