import { timeIn } from './attendanceModel'

/**
 * Qué hora se muestra. Los cálculos (días, semanas, horas, cierres) van en la
 * hora de la empresa; cada marca se muestra en la hora de la sede donde se
 * grabó, que es la que vivió la persona, y dice su zona cuando no coincide.
 */

const zoneNames: Record<string, string> = {
  'America/Mexico_City': 'Ciudad de México', 'America/Monterrey': 'Monterrey', 'America/Merida': 'Mérida', 'America/Cancun': 'Cancún',
  'America/Chihuahua': 'Chihuahua', 'America/Ciudad_Juarez': 'Ciudad Juárez', 'America/Mazatlan': 'Mazatlán', 'America/Hermosillo': 'Hermosillo',
  'America/Tijuana': 'Tijuana', 'America/Matamoros': 'Matamoros', 'America/Ojinaga': 'Ojinaga', 'America/Bahia_Banderas': 'Bahía de Banderas',
}
/** «Ciudad de México»; una zona fuera de México, por su ciudad. */
export function zoneName(timeZone: string) {
  return zoneNames[timeZone] || (timeZone.split('/').at(-1) || timeZone).replace(/_/g, ' ')
}

/** La hora de una marca y, sólo si no coincide con la de la empresa, la zona de su sede. */
export type MarkClock = { time: string; zone: string | null }

export function markClock(instant: string, siteZone: string | undefined, companyZone: string, seconds = false): MarkClock {
  const zone = siteZone || companyZone
  const time = timeIn(instant, zone, seconds)
  return { time, zone: zone !== companyZone && time !== timeIn(instant, companyZone, seconds) ? zone : null }
}

/** «08:02» o «08:02, hora de Tijuana». */
export function markClockText(clock: MarkClock) {
  return clock.zone ? `${clock.time}, hora de ${zoneName(clock.zone)}` : clock.time
}

/** El día de una marca (AAAA-MM-DD) en la hora de su sede. */
export function markDay(instant: string, siteZone: string | undefined, companyZone: string) {
  return new Intl.DateTimeFormat('en-CA', { timeZone: siteZone || companyZone, year: 'numeric', month: '2-digit', day: '2-digit' }).format(new Date(instant))
}

/** «Horas de las marcas en la hora de su sede; lo demás, en hora de Cancún.» */
export function zoneLegend(companyZone: string) {
  return `Cada marca va en la hora de la sede donde se grabó; días, semanas y totales, en hora de ${zoneName(companyZone)}.`
}
