import { expect, it } from 'vitest'
import { clock } from './Install'

it('la hora de los datos sale en la zona de la empresa, no en la del navegador', () => {
  const moment = Date.parse('2026-12-27T10:37:00Z')
  expect(clock(moment, 'America/Cancun')).toBe('05:37')
  expect(clock(moment, 'America/Mexico_City')).toBe('04:37')
  expect(clock(moment, 'America/Tijuana')).toBe('02:37')
  expect(clock(null, 'America/Cancun')).toBeNull()
})
