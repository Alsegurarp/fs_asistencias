package mx.fastsolution.zenit.mobile.capture

/**
 * Lo que la terminal muestra en grande justo después de acercar una tarjeta:
 * a quién se registró y cómo, por qué quedó en revisión o por qué se rechazó.
 */
data class ScanResult(val tone: Tone, val title: String, val detail: String) {
    enum class Tone { ACCEPTED, REVIEW, REJECTED, SAVED, RETRY }

    companion object {
        /** El recibo del servidor para el marcaje recién enviado. */
        fun fromReceipt(
            outcome: String,
            type: String?,
            employeeName: String?,
            time: String,
            incidentType: String?,
            locationVerdict: String?,
            rejectionCode: String?,
            rejectionMessage: String?,
        ): ScanResult {
            val name = employeeName?.takeIf { it.isNotBlank() }
            if (outcome == "rejected") {
                val reason = rejections[rejectionCode] ?: rejectionMessage?.takeIf { it.isNotBlank() } ?: "El servidor no aceptó el registro."
                return ScanResult(Tone.REJECTED, name?.let { "Registro rechazado: $it" } ?: "Registro rechazado", "$reason · $time")
            }
            val what = "${types[type] ?: "Registro guardado"} a las $time"
            if (outcome == "accepted_with_incident") {
                val why = incidents[incidentType] ?: if (locationVerdict == "outside") "fuera de la sede" else "el registro tiene una observación"
                return ScanResult(Tone.REVIEW, name ?: "Registro en revisión", "$what. Requiere revisión: $why.")
            }
            return ScanResult(Tone.ACCEPTED, name ?: "Registro confirmado", "$what.")
        }

        /** Guardado y firmado, pero sin respuesta del servidor todavía. */
        fun saved(withoutLocation: Boolean) = ScanResult(Tone.SAVED, "Registro guardado",
            "Sin conexión con el servidor. Se enviará y confirmará automáticamente${if (withoutLocation) "; se guardó sin ubicación" else ""}.")

        /** La tarjeta no se pudo leer o no sirve; no se guardó nada. */
        fun unreadable(message: String?, retry: Boolean) = ScanResult(if (retry) Tone.RETRY else Tone.REJECTED,
            if (retry) "Vuelva a acercar la tarjeta" else "No se registró", message ?: "No se pudo leer la tarjeta.")

        private val types = mapOf(
            "clock_in" to "Entrada registrada",
            "clock_out" to "Salida registrada",
            "break_start" to "Inicio de descanso registrado",
            "break_end" to "Fin de descanso registrado",
        )

        private val incidents = mapOf(
            "duplicate" to "ya había un registro igual hace poco",
            "missing_pair" to "falta su entrada o su salida",
            "outside_window" to "fuera del horario asignado",
            "location_inconclusive" to "no se pudo confirmar la ubicación",
            "clock_anomaly" to "la hora del teléfono no coincide con la del servidor",
            "foreign_site" to "se registró en otra sede",
            "late_sync" to "se envió con retraso",
        )

        private val rejections = mapOf(
            "card_unknown" to "La tarjeta no está registrada o no tiene una persona asignada.",
            "card_revoked" to "La tarjeta está fuera de uso o la persona fue dada de baja.",
            "card_not_owner" to "Esta tarjeta pertenece a otra persona.",
            "session_invalid" to "La sesión de este dispositivo no es válida. Renueve la sesión.",
            "too_old" to "El registro tiene más de 72 horas.",
            "signature_invalid" to "Este dispositivo no está autorizado para registrar.",
            "payload_invalid" to "El registro llegó incompleto.",
        )
    }
}
