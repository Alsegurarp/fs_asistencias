package mx.fastsolution.zenit.user

import java.time.OffsetDateTime
import java.time.ZoneId
import java.time.format.DateTimeFormatter
import java.time.format.TextStyle
import java.util.Locale

/**
 * El correo de invitación al portal de auditoría, en HTML y en texto. El HTML
 * usa tablas y estilos en línea, que es lo que respetan por igual Gmail,
 * Outlook y Apple Mail; no lleva imágenes, para verse igual si el cliente las
 * bloquea. Hasta 560 px de ancho, fluido en el teléfono.
 */
data class AuditInvitationEmail(val subject: String, val html: String, val text: String) {
    companion object {
        private val SPANISH = Locale.of("es", "MX")
        private val DATE = DateTimeFormatter.ofPattern("dd/MM/yyyy 'a las' HH:mm", SPANISH)

        fun of(company: String, greeting: String, url: String, expiresAt: OffsetDateTime, timeZone: String): AuditInvitationEmail {
            val zone = runCatching { ZoneId.of(timeZone) }.getOrDefault(ZoneId.of("America/Mexico_City"))
            val expires = "${DATE.format(expiresAt.atZoneSameInstant(zone))} (${zone.getDisplayName(TextStyle.FULL, SPANISH)})"
            val subject = "$company te invitó a su portal de auditoría en Zenit"
            val text = """
                |Hola, $greeting.
                |
                |$company te invitó a consultar sus registros de asistencia en Zenit. Tu acceso es individual y de solo lectura.
                |
                |Si es tu primera vez en Zenit, primero recibirás un correo para activar tu cuenta. Complétalo y después vuelve a este.
                |
                |Acepta la invitación: $url
                |
                |El enlace es de un solo uso y vence el $expires.
                |
                |Si no esperabas esta invitación, ignora este correo: sin aceptarla no se concede ningún acceso.
            """.trimMargin()
            return AuditInvitationEmail(subject, html(h(company), h(greeting), h(url), h(expires)), text)
        }

        /** Escapa lo que viene de las personas (nombre de la empresa, de quien recibe). */
        private fun h(value: String) = buildString {
            value.forEach {
                append(when (it) {
                    '&' -> "&amp;"; '<' -> "&lt;"; '>' -> "&gt;"; '"' -> "&quot;"; '\'' -> "&#39;"
                    else -> it
                })
            }
        }

        private const val FONT = "font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;"

        private fun html(company: String, greeting: String, url: String, expires: String) = """
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light">
<meta name="supported-color-schemes" content="light">
<title>$company te invitó a su portal de auditoría en Zenit</title>
<style>
  @media only screen and (max-width: 600px) {
    .marco { padding: 16px 8px !important; }
    .cuerpo { padding: 28px 20px !important; }
    .encabezado { padding: 20px !important; }
    .titulo { font-size: 22px !important; line-height: 30px !important; }
    .boton-celda, .boton { display: block !important; width: 100% !important; box-sizing: border-box; text-align: center !important; }
  }
</style>
</head>
<body style="margin:0;padding:0;background-color:#F3F6FB;">
<div style="display:none;max-height:0;overflow:hidden;opacity:0;color:#F3F6FB;">Acceso individual y de solo lectura a sus registros de asistencia. El enlace vence el $expires.</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#F3F6FB;">
  <tr>
    <td class="marco" align="center" style="padding:40px 16px;">
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:560px;width:100%;background-color:#FFFFFF;border:1px solid #E2E8F2;border-radius:12px;overflow:hidden;">
        <tr>
          <td class="encabezado" bgcolor="#2257BB" style="background-color:#2257BB;background-image:linear-gradient(160deg,#2C66D0 0%,#2257BB 55%,#1B4596 100%);padding:22px 32px;$FONT">
            <span style="font-size:22px;font-weight:700;color:#FFFFFF;letter-spacing:0.2px;">Zenit</span>
            <span style="font-size:14px;color:#DCE7FC;padding-left:8px;">Auditoría</span>
          </td>
        </tr>
        <tr>
          <td class="cuerpo" style="padding:36px 40px;$FONT color:#2B3B57;">
            <p style="margin:0 0 8px;font-size:14px;line-height:20px;color:#5E6E89;">Hola, $greeting</p>
            <h1 class="titulo" style="margin:0 0 16px;font-size:26px;line-height:34px;font-weight:700;color:#12233F;">$company te invitó a su portal de auditoría</h1>
            <p style="margin:0 0 24px;font-size:16px;line-height:24px;">Podrás consultar sus registros de asistencia en Zenit con un acceso individual y de solo lectura.</p>
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#EEF4FE;border-radius:8px;margin:0 0 28px;">
              <tr>
                <td style="padding:16px 20px;font-size:15px;line-height:24px;color:#2B3B57;$FONT">
                  &#10003;&nbsp; Marcajes, jornadas, incidencias y bitácora<br>
                  &#10003;&nbsp; Descargas en CSV y PDF con el detalle de la auditoría<br>
                  &#10003;&nbsp; Nadie puede modificar registros desde tu acceso
                </td>
              </tr>
            </table>
            <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 24px;">
              <tr>
                <td class="boton-celda" align="center" bgcolor="#1F4FA8" style="border-radius:8px;background-color:#1F4FA8;background-image:linear-gradient(180deg,#2C64CC 0%,#1D4A9F 100%);">
                  <a class="boton" href="$url" target="_blank" style="display:inline-block;padding:14px 32px;font-size:16px;line-height:20px;font-weight:600;color:#FFFFFF;text-decoration:none;border-radius:8px;$FONT">Aceptar la invitación</a>
                </td>
              </tr>
            </table>
            <p style="margin:0 0 8px;font-size:14px;line-height:22px;color:#4A5A75;">El enlace es de un solo uso y vence el <strong style="color:#12233F;">$expires</strong>.</p>
            <p style="margin:0 0 28px;font-size:14px;line-height:22px;color:#4A5A75;">¿Es tu primera vez en Zenit? Primero recibirás un correo para activar tu cuenta. Complétalo y después vuelve a este.</p>
            <p style="margin:0 0 6px;font-size:13px;line-height:20px;color:#5E6E89;">¿El botón no funciona? Copia este enlace en tu navegador:</p>
            <p style="margin:0;font-size:12px;line-height:18px;word-break:break-all;"><a href="$url" style="color:#1F4FA8;text-decoration:underline;">$url</a></p>
          </td>
        </tr>
        <tr>
          <td style="padding:20px 40px;border-top:1px solid #EEF2F8;background-color:#F7F9FD;font-size:12px;line-height:18px;color:#5E6E89;$FONT">
            Recibiste este correo porque $company te invitó a auditar sus registros en Zenit. Si no lo esperabas, ignóralo: sin aceptar la invitación no se concede ningún acceso.
          </td>
        </tr>
      </table>
    </td>
  </tr>
</table>
</body>
</html>
""".trimStart()
    }
}
