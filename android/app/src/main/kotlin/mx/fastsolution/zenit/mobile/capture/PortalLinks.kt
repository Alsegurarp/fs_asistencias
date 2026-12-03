package mx.fastsolution.zenit.mobile.capture

import java.net.URI
import java.util.UUID

/**
 * Enlaces de la terminal al portal. La terminal no asigna tarjetas: abre el
 * portal para que RH o Administración lo hagan con su propia cuenta.
 */
object PortalLinks {
    /** En local el portal no comparte puerto con el API; ver `inicio-app-android.md`. */
    private const val LOCAL_PORTAL_PORT = 8081
    private val LOCAL_HOSTS = setOf("localhost", "127.0.0.1", "10.0.2.2")

    /**
     * Dirección del detalle de la tarjeta en el portal, a partir de la base del
     * servidor con la que se vinculó el teléfono. Nula si algo no es válido.
     */
    fun cardAssignment(baseUrl: String, cardId: String): String? {
        val id = runCatching { UUID.fromString(cardId) }.getOrNull()?.takeIf { it.toString() == cardId.lowercase() } ?: return null
        val base = parse(baseUrl) ?: return null
        val port = if (base.host in LOCAL_HOSTS) LOCAL_PORTAL_PORT else base.port
        return URI(base.scheme, null, base.host, port, "/dispositivos/tarjetas", "tarjeta=$id", null).toString()
    }

    /**
     * La pantalla de asignación sólo navega dentro del servidor vinculado: el
     * portal y su inicio de sesión (`/id` en el ambiente publicado). En local,
     * el inicio de sesión está en otro puerto del mismo equipo.
     */
    fun allowed(url: String, baseUrl: String): Boolean {
        val target = parse(url) ?: return false
        val base = parse(baseUrl) ?: return false
        if (target.scheme != base.scheme || !target.host.equals(base.host, ignoreCase = true)) return false
        return base.host in LOCAL_HOSTS || target.port == base.port
    }

    private fun parse(url: String): URI? = runCatching { URI(url.trim()) }.getOrNull()
        ?.takeIf { (it.scheme == "https" || it.scheme == "http") && !it.host.isNullOrBlank() && it.userInfo == null }
}
