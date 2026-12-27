package mx.fastsolution.zenit.mobile.capture

import java.time.Instant
import java.time.ZoneId
import java.time.format.DateTimeFormatter
import java.util.Locale

/**
 * La hora de un marcaje como la lee cualquiera frente a la terminal: en la zona
 * de la sede donde se registró y diciendo siempre cuál es, porque quien la lee
 * puede venir de otra zona y tomarla por la suya.
 */
object MarkTime {
    private val names = mapOf(
        "America/Mexico_City" to "Ciudad de México", "America/Monterrey" to "Monterrey", "America/Merida" to "Mérida",
        "America/Cancun" to "Cancún", "America/Chihuahua" to "Chihuahua", "America/Ciudad_Juarez" to "Ciudad Juárez",
        "America/Mazatlan" to "Mazatlán", "America/Hermosillo" to "Hermosillo", "America/Tijuana" to "Tijuana",
        "America/Matamoros" to "Matamoros", "America/Ojinaga" to "Ojinaga", "America/Bahia_Banderas" to "Bahía de Banderas",
    )
    private val spanish = Locale.forLanguageTag("es-MX")

    /** «Cancún»; una zona fuera de la lista, por su ciudad. */
    fun zoneName(zone: String): String = names[zone] ?: zone.substringAfterLast('/').replace('_', ' ')

    /** La primera zona válida: la de la sede del recibo, la de la sede de la terminal o la de la empresa. */
    fun zoneOf(vararg candidates: String?): ZoneId =
        candidates.firstNotNullOfOrNull { candidate -> candidate?.takeIf { it.isNotBlank() }?.let { runCatching { ZoneId.of(it) }.getOrNull() } }
            ?: ZoneId.systemDefault()

    /** «08:02, hora de Cancún». */
    fun clock(instant: Instant, zone: ZoneId): String =
        "${DateTimeFormatter.ofPattern("HH:mm", spanish).withZone(zone).format(instant)}, hora de ${zoneName(zone.id)}"

    /** «27/12/2026 08:02, hora de Cancún». */
    fun dateAndClock(instant: Instant, zone: ZoneId): String =
        "${DateTimeFormatter.ofPattern("dd/MM/yyyy", spanish).withZone(zone).format(instant)} ${clock(instant, zone)}"
}
