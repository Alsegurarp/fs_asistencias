import { expect, it } from 'vitest'
import { markClock, markClockText, markDay, zoneLegend, zoneName } from './zones'

const instant = '2026-12-27T10:37:12Z'

it('una marca se muestra en la hora de la sede donde se grabó y dice su zona sólo si no coincide con la de la empresa', () => {
  expect(markClock(instant, 'America/Tijuana', 'America/Cancun')).toEqual({ time: '02:37', zone: 'America/Tijuana' })
  expect(markClockText(markClock(instant, 'America/Tijuana', 'America/Cancun'))).toBe('02:37, hora de Tijuana')
  expect(markClock(instant, 'America/Cancun', 'America/Cancun')).toEqual({ time: '05:37', zone: null })
  // Monterrey y Ciudad de México marcan la misma hora: no hace falta decir la zona.
  expect(markClock(instant, 'America/Monterrey', 'America/Mexico_City')).toEqual({ time: '04:37', zone: null })
  // Sin sede conocida, la de la empresa.
  expect(markClock(instant, undefined, 'America/Cancun', true)).toEqual({ time: '05:37:12', zone: null })
})

it('el día de una marca cerca de la medianoche es el de su sede', () => {
  expect(markDay('2026-12-27T07:30:00Z', 'America/Tijuana', 'America/Cancun')).toBe('2026-12-26')
  expect(markDay('2026-12-27T07:30:00Z', undefined, 'America/Cancun')).toBe('2026-12-27')
})

it('la leyenda dice qué hora usa cada cosa', () => {
  expect(zoneName('America/Cancun')).toBe('Cancún')
  expect(zoneLegend('America/Cancun')).toBe('Cada marca va en la hora de la sede donde se grabó; días, semanas y totales, en hora de Cancún.')
})
