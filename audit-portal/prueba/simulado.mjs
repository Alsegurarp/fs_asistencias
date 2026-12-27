// Backend y Keycloak falsos para ver y probar el portal PHP de auditoría sin servidores reales.
// Datos ficticios, sin contraseñas ni tokens válidos. Lo usan la vista de prueba local y
// portal.test.mjs en CI; no forma parte de ninguna imagen del producto.
//
// Empresa chica de 20 personas en dos sedes, con historial desde su alta en Zenit
// (13 de enero de 2025). Cada persona tiene un perfil: puntual, impuntual, faltista,
// con horas extra, que olvida checar la salida, que marca desde el teléfono, etc.
// Los últimos dos meses traen además vacaciones, una incapacidad, un ingreso y una baja.
import http from 'node:http'
import { createHash } from 'node:crypto'

const ZONA = 'America/Mexico_City'
const OFFSET = 6 // CDMX está en UTC-6
const ALTA = '2025-01-13T16:00:00Z'
const uuid = (n, prefijo) => `${prefijo}-0000-4000-8000-${String(n).padStart(12, '0')}`
const DIAS = ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday']
const hoy = new Date()
const fechaLocal = instante => new Date(new Date(instante).getTime() - OFFSET * 3600000).toISOString().slice(0, 10)
const sumarDias = (fecha, n) => new Date(new Date(`${fecha}T12:00:00Z`).getTime() + n * 86400000).toISOString().slice(0, 10)
const HOY = fechaLocal(hoy)
const inicioSemana = dia => sumarDias(dia, -((new Date(`${dia}T12:00:00Z`).getUTCDay() + 6) % 7))

// Azar repetible: la misma persona y el mismo día dan siempre el mismo resultado.
const azar = semilla => {
  let h = 2166136261
  for (const c of semilla) h = Math.imul(h ^ c.charCodeAt(0), 16777619)
  return () => {
    h = Math.imul(h ^ (h >>> 15), 2246822507)
    h = Math.imul(h ^ (h >>> 13), 3266489909)
    return ((h ^= h >>> 16) >>> 0) / 4294967296
  }
}

const sedes = [
  { id: uuid(1, '5ede0000'), name: 'Planta Norte', timeZone: ZONA, status: 'active' },
  // Una sede en otra zona: sus marcajes se muestran en su hora, no en la de la empresa.
  { id: uuid(2, '5ede0000'), name: 'Oficinas Centro', timeZone: 'America/Cancun', status: 'active' },
]
const turno = (entrada, salida, comida, dias) => dias.map(dayOfWeek => ({ dayOfWeek, startTime: `${entrada}:00`, endTime: `${salida}:00`, breakMinutes: comida }))
const LV = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday']
const horarios = [
  { id: uuid(1, '5c4ed000'), name: 'Oficina 9 a 18', timeZone: ZONA, validFrom: '2025-01-13', validTo: null, days: turno('09:00', '18:00', 60, LV), createdAt: ALTA },
  { id: uuid(2, '5c4ed000'), name: 'Planta matutino 7 a 15', timeZone: ZONA, validFrom: '2025-01-13', validTo: null, days: turno('07:00', '15:00', 30, [...LV, 'saturday']), createdAt: ALTA },
  { id: uuid(3, '5c4ed000'), name: 'Planta vespertino 15 a 23', timeZone: ZONA, validFrom: '2025-01-13', validTo: null, days: turno('15:00', '23:00', 30, LV), createdAt: ALTA },
]
const [OFICINA, MATUTINO, VESPERTINO] = horarios
const [PLANTA, CENTRO] = sedes

// Perfil: retardo (probabilidad), falta, extra, olvido de salida, teléfono y casos especiales.
const personas = [
  ['María López Hernández', CENTRO, OFICINA, {}],
  ['José Ramírez Cruz', CENTRO, OFICINA, { retardo: 0.12 }],
  ['Ana Sofía Martínez', CENTRO, OFICINA, { retardo: 0.35 }],
  ['Luis Fernando García', CENTRO, OFICINA, { telefono: true, fueraDeSede: 0.06 }],
  ['Guadalupe Torres Díaz', CENTRO, OFICINA, { vacaciones: [-52, -45] }],
  ['Carlos Méndez Ruiz', CENTRO, OFICINA, { retardo: 0.08, extra: 0.2 }],
  ['Fernanda Ortiz Vega', CENTRO, OFICINA, { falta: 0.03 }],
  ['Jorge Castillo Romero', CENTRO, OFICINA, { olvidaSalida: 0.07 }],
  ['Patricia Navarro Gil', PLANTA, MATUTINO, { incapacidad: [-20, -18] }],
  ['Ricardo Flores Salas', PLANTA, MATUTINO, { extra: 0.45 }],
  ['Alejandra Ríos Campos', PLANTA, MATUTINO, { retardo: 0.15 }],
  ['Héctor Morales Peña', PLANTA, MATUTINO, { falta: 0.09, retardo: 0.1 }],
  ['Daniela Aguilar Soto', PLANTA, MATUTINO, { ingreso: -21 }],
  ['Miguel Ángel Reyes Luna', PLANTA, MATUTINO, { extra: 0.3, duplicada: 0.05 }],
  ['Verónica Silva Mendoza', PLANTA, MATUTINO, { olvidaSalida: 0.05, retardo: 0.06 }],
  ['Roberto Jiménez Cano', PLANTA, VESPERTINO, { baja: -34 }],
  ['Claudia Herrera Vargas', PLANTA, VESPERTINO, { retardo: 0.2, extra: 0.15 }],
  ['Óscar Domínguez Pardo', PLANTA, VESPERTINO, { telefono: true, enviaTarde: 0.08 }],
  ['Lucía Castro Ibarra', PLANTA, VESPERTINO, {}],
  ['Eduardo Sánchez Rubio', PLANTA, VESPERTINO, { falta: 0.05, extra: 0.25 }],
]
// Temporada alta: personal de planta que entró el 1 del mes en curso. Sólo agrega
// marcajes a ese mes, que llega a REGISTROS_DEL_MES; los meses anteriores no cambian.
const REGISTROS_DEL_MES = 2100
const MES_ACTUAL = HOY.slice(0, 7)
const temporada = ['Adriana Pineda Rosas', 'Bruno Cervantes Lara', 'Cecilia Montes Ochoa', 'Diego Valdez Ponce', 'Elena Rivas Quiroz',
  'Fabián Ortega Mena', 'Gabriela Solís Arias', 'Hugo Bautista Tapia', 'Irene Campos Villa', 'Julián Escobar Nava', 'Karla Fuentes Rangel',
  'Leonardo Ibarra Cota', 'Mónica Zamora Leal', 'Néstor Galindo Ruiz', 'Olivia Peralta Sosa', 'Pablo Medina Cano', 'Rocío Barrera Gil',
  'Sergio Lozano Duarte', 'Tania Robles Vera', 'Ulises Cárdenas Paz', 'Valeria Núñez Olmos', 'Wendy Salazar Rey', 'Ximena Toledo Aguirre']
for (const nombre of temporada) personas.push([nombre, PLANTA, MATUTINO, { inicio: `${MES_ACTUAL}-01`, temporada: true, retardo: 0.05 }])
const empleados = personas.map(([displayName, sede, horario, perfil], i) => ({
  id: uuid(i + 1, 'e3910700'), externalId: `EMP-${101 + i}`, displayName, status: perfil.baja ? 'inactive' : 'active',
  siteId: sede.id, employmentStart: perfil.inicio ?? (perfil.ingreso ? sumarDias(HOY, perfil.ingreso) : '2025-01-13'),
  employmentEnd: perfil.baja ? sumarDias(HOY, perfil.baja) : null, source: 'manual', currentScheduleId: horario.id,
  activeCardId: null, activeCardLabel: `T-${2000 + i}`, createdAt: ALTA, updatedAt: ALTA, captureMethod: 'card', perfil,
}))
const asignaciones = Object.fromEntries(empleados.map(e => [e.id, [{ id: uuid(1, 'a5160000'), employeeId: e.id,
  scheduleId: e.currentScheduleId, validFrom: e.employmentStart, validTo: e.employmentEnd }]]))

const RESOLUCIONES = {
  late_sync: ['confirmed', 'El teléfono estuvo sin señal en la planta; la hora del marcaje es la correcta.', null],
  foreign_site: ['justified', 'Visita a cliente autorizada por su jefa inmediata.', null],
  duplicate: ['adjusted', 'Se excluyó la lectura repetida de la tarjeta.', { kind: 'exclude_event' }],
  missing_pair: ['adjusted', 'Se agregó la salida con base en la bitácora de la caseta de vigilancia.', { kind: 'add_event', eventType: 'clock_out' }],
}

const eventos = []
const incidencias = new Map()
let n = 0
const marcar = (empleado, fecha, tipo, hora, minuto, segundo, extra = {}) => {
  n++
  const observado = new Date(`${fecha}T00:00:00Z`)
  observado.setUTCHours(hora + OFFSET, minuto, segundo)
  const telefono = empleado.perfil.telefono
  const evento = {
    id: uuid(n, 'e7e70000'), employeeId: empleado.id, siteId: empleado.siteId, deviceId: uuid(telefono ? 100 + n % 2 : 1, 'de71ce00'),
    deviceMode: telefono ? 'personal' : 'terminal', type: tipo, outcome: 'accepted', observedAt: observado.toISOString(),
    receivedAt: new Date(observado.getTime() + (extra.retraso ?? 3) * 1000).toISOString(), delaySeconds: extra.retraso ?? 3,
    locationVerdict: telefono ? (extra.fuera ? 'outside' : 'inside') : 'device_site', accuracyMeters: telefono ? 18 : 0,
    incidentIds: [], payloadHash: createHash('sha256').update(String(n)).digest('hex'), cardLabel: empleado.activeCardLabel,
  }
  if (extra.incidencia) {
    const id = uuid(n, '1c1de700')
    const reciente = fecha >= sumarDias(HOY, -4)
    const [decision, reason, adjustment] = RESOLUCIONES[extra.incidencia]
    evento.outcome = 'accepted_with_incident'
    evento.incidentIds.push(id)
    incidencias.set(id, {
      id, type: extra.incidencia, severity: extra.incidencia === 'missing_pair' ? 'high' : 'medium',
      status: reciente ? 'open' : 'resolved', employeeId: empleado.id, employeeName: empleado.displayName,
      employeeExternalId: empleado.externalId, siteId: empleado.siteId, eventIds: [evento.id],
      occurredAt: evento.observedAt, openedAt: evento.receivedAt, blocksClosure: reciente,
      resolution: reciente ? null : { decision, reason, adjustment, resolvedBy: uuid(99, 'ad000000'),
        resolvedByName: empleado.siteId === PLANTA.id ? 'Mariana Ortiz (RH)' : 'Javier Prieto (Supervisión)',
        resolvedAt: new Date(observado.getTime() + 26 * 3600000).toISOString() },
    })
  }
  eventos.push(evento)
}

for (let fecha = ALTA.slice(0, 10); fecha < HOY; fecha = sumarDias(fecha, 1)) {
  const nombreDia = DIAS[new Date(`${fecha}T12:00:00Z`).getUTCDay()]
  const diasAtras = Math.round((new Date(`${HOY}T12:00:00Z`) - new Date(`${fecha}T12:00:00Z`)) / 86400000)
  for (const empleado of empleados) {
    const p = empleado.perfil
    if (fecha < empleado.employmentStart || (empleado.employmentEnd && fecha > empleado.employmentEnd)) continue
    const t = horarios.find(h => h.id === empleado.currentScheduleId).days.find(d => d.dayOfWeek === nombreDia)
    if (!t) continue
    const r = azar(`${empleado.id}${fecha}`)
    const enRango = rango => rango && -diasAtras >= rango[0] && -diasAtras <= rango[1]
    // Vacaciones, incapacidad y faltas: no hay marcajes ese día.
    if (enRango(p.vacaciones) || enRango(p.incapacidad) || r() < (p.falta ?? 0.01)) continue
    const [hE, mE] = t.startTime.split(':').map(Number)
    const [hS] = t.endTime.split(':').map(Number)
    const tarde = r() < (p.retardo ?? 0.02)
    const llegada = tarde ? 12 + Math.floor(r() * 40) : -Math.floor(r() * 14)
    const fuera = p.fueraDeSede && r() < p.fueraDeSede
    const enviaTarde = p.enviaTarde && r() < p.enviaTarde
    marcar(empleado, fecha, 'clock_in', hE, mE + llegada, Math.floor(r() * 60), {
      incidencia: fuera ? 'foreign_site' : enviaTarde ? 'late_sync' : null, fuera, retraso: enviaTarde ? 3600 + Math.floor(r() * 7200) : 3,
    })
    if (p.duplicada && r() < p.duplicada) marcar(empleado, fecha, 'clock_in', hE, mE + llegada, 40, { incidencia: 'duplicate' })
    if (empleado.currentScheduleId === OFICINA.id) {
      const comida = 14 * 60 + Math.floor(r() * 50)
      marcar(empleado, fecha, 'break_start', Math.floor(comida / 60), comida % 60, 10)
      marcar(empleado, fecha, 'break_end', Math.floor((comida + 58) / 60), (comida + 58) % 60 + Math.floor(r() * 8), 5)
    }
    if (p.olvidaSalida && r() < p.olvidaSalida) {
      // Sin salida: la incidencia queda en la entrada del día.
      const entrada = eventos.at(-1).type === 'clock_in' ? eventos.at(-1) : eventos.findLast(e => e.employeeId === empleado.id && e.type === 'clock_in')
      const id = uuid(n, '1c1de701')
      entrada.outcome = 'accepted_with_incident'
      entrada.incidentIds.push(id)
      const reciente = fecha >= sumarDias(HOY, -4)
      const [decision, reason, adjustment] = RESOLUCIONES.missing_pair
      incidencias.set(id, { id, type: 'missing_pair', severity: 'high', status: reciente ? 'open' : 'resolved', employeeId: empleado.id,
        employeeName: empleado.displayName, employeeExternalId: empleado.externalId, siteId: empleado.siteId, eventIds: [entrada.id],
        occurredAt: entrada.observedAt, openedAt: entrada.observedAt, blocksClosure: reciente,
        resolution: reciente ? null : { decision, reason, adjustment, resolvedBy: uuid(99, 'ad000000'), resolvedByName: 'Mariana Ortiz (RH)',
          resolvedAt: new Date(new Date(entrada.observedAt).getTime() + 30 * 3600000).toISOString() } })
      continue
    }
    const extra = p.extra && r() < p.extra ? 60 + Math.floor(r() * 150) : Math.floor(r() * 12)
    marcar(empleado, fecha, 'clock_out', hS + Math.floor(extra / 60), extra % 60, Math.floor(r() * 60))
  }
}
// El mes en curso queda exactamente en REGISTROS_DEL_MES: se quitan los marcajes más recientes del personal de temporada.
{
  const delMes = e => fechaLocal(e.observedAt).startsWith(MES_ACTUAL)
  const deTemporada = new Set(empleados.filter(e => e.perfil.temporada).map(e => e.id))
  let sobran = eventos.filter(delMes).length - REGISTROS_DEL_MES
  const quitar = new Set(eventos.filter(e => delMes(e) && deTemporada.has(e.employeeId))
    .sort((a, b) => b.observedAt.localeCompare(a.observedAt)).slice(0, Math.max(0, sobran)).map(e => e.id))
  for (let i = eventos.length - 1; i >= 0; i--) if (quitar.has(eventos[i].id)) eventos.splice(i, 1)
}
eventos.sort((a, b) => b.observedAt.localeCompare(a.observedAt))
const eventosPorEmpleado = Object.groupBy(eventos, e => e.employeeId)

// Bitácora: lo que hicieron RH, supervisión, los lectores y el sistema, con las mismas acciones que el backend.
const bitacora = []
const RH = { type: 'user', id: uuid(99, 'ad000000'), displayName: 'Mariana Ortiz (RH)' }
const SUPERVISION = { type: 'user', id: uuid(98, 'ad000000'), displayName: 'Javier Prieto (Supervisión)' }
const SISTEMA = { type: 'system', id: null, displayName: null }
const anotar = (at, actor, action, target, metadata = {}) => bitacora.push({
  id: uuid(bitacora.length + 1, 'b17ac000'), at, actor, action, correlationId: uuid(bitacora.length + 1, 'c0e00000'),
  target: { type: target.type ?? 'employee', id: target.id ?? null, displayName: target.displayName ?? null }, metadata,
})
const momento = (fecha, hora) => `${fecha}T${String(hora + OFFSET).padStart(2, '0')}:${String((fecha.length * 7 + hora * 13) % 60).padStart(2, '0')}:00Z`
anotar(momento(ALTA.slice(0, 10), 9), { type: 'user', id: null, displayName: 'Operación fastSolution' }, 'tenant.created', { type: 'tenant', displayName: 'Manufacturas Demo' })
for (const sede of sedes) anotar(momento(ALTA.slice(0, 10), 10), RH, 'site.created', { type: 'site', id: sede.id, displayName: sede.name })
for (const horario of horarios) anotar(momento(ALTA.slice(0, 10), 10), RH, 'schedule.created', { type: 'schedule', id: horario.id, displayName: horario.name })
for (const e of empleados) {
  anotar(momento(e.employmentStart, 11), RH, 'employee.created', e, { source: 'manual' })
  anotar(momento(e.employmentStart, 11), RH, 'employee.schedule_assigned', e, { validFrom: e.employmentStart })
  anotar(momento(e.employmentStart, 12), RH, 'card.assigned', { type: 'card', displayName: e.activeCardLabel })
  if (e.employmentEnd) {
    anotar(momento(e.employmentEnd, 17), RH, 'employee.deactivated', e)
    anotar(momento(e.employmentEnd, 17), RH, 'card.revoked', { type: 'card', displayName: e.activeCardLabel }, { reason: 'employee_deactivated' })
  }
}
anotar(momento(sumarDias(HOY, -40), 10), RH, 'employee.updated', empleados[10], { fields: 'siteId' })
anotar(momento(sumarDias(HOY, -12), 9), RH, 'card.revoked', { type: 'card', displayName: 'T-2004' }, { reason: 'lost' })
anotar(momento(sumarDias(HOY, -12), 9), RH, 'card.assigned', { type: 'card', displayName: 'T-2104' }, { replacedCardId: uuid(4, 'ca000000') })
for (const inc of incidencias.values()) {
  const empleado = { type: 'employee', id: inc.employeeId, displayName: inc.employeeName }
  anotar(inc.openedAt, SISTEMA, 'incident.opened', empleado, { type: inc.type })
  if (inc.resolution) anotar(inc.resolution.resolvedAt, inc.siteId === PLANTA.id ? RH : SUPERVISION, 'incident.resolved', empleado, { decision: inc.resolution.decision })
}
for (let lunes = inicioSemana(ALTA.slice(0, 10)); sumarDias(lunes, 7) <= inicioSemana(HOY); lunes = sumarDias(lunes, 7)) {
  const cierre = momento(sumarDias(lunes, 7), 8)
  anotar(cierre, SISTEMA, 'week.closure_run_finished', { type: 'week' }, { weekStart: lunes, closed: '20' })
  for (const e of empleados) {
    if (e.employmentStart > sumarDias(lunes, 6) || (e.employmentEnd && e.employmentEnd < lunes)) continue
    if (azar(`${e.id}${lunes}acuse`)() < 0.08) anotar(momento(sumarDias(lunes, 8), 9), { type: 'user', id: e.id, displayName: e.displayName }, 'week.acknowledged', e, { type: 'objected' })
  }
}
anotar(momento(sumarDias(HOY, -9), 16), RH, 'week.reopened', empleados[5], { reason: 'Se corrigió la salida del jueves con la bitácora de la caseta.' })
anotar(momento(sumarDias(HOY, -2), 10), RH, 'user.external_auditor_selected', { type: 'user', displayName: 'Lic. Andrea Salinas (auditoría externa)' })
anotar(momento(sumarDias(HOY, -2), 10), RH, 'user.audit_invitation_issued', { type: 'user', displayName: 'Lic. Andrea Salinas (auditoría externa)' }, { emailSent: 'true' })
anotar(momento(sumarDias(HOY, -1), 9), { type: 'user', id: null, displayName: 'Lic. Andrea Salinas (auditoría externa)' }, 'user.audit_invitation_accepted', { type: 'user', displayName: 'Lic. Andrea Salinas (auditoría externa)' })
bitacora.sort((a, b) => b.at.localeCompare(a.at))
const GRUPOS = { closures: 'week.', incidents: 'incident.', directory: ['employee.', 'schedule.', 'import.'], devices: ['card.', 'device.'],
  access: ['user.', 'dossier.permission'], settings: ['tenant.', 'site.'], exports: ['export.', 'dossier.'] }

const json = (res, status, body) => { res.writeHead(status, { 'Content-Type': 'application/json' }); res.end(JSON.stringify(body)) }
const pagina = (lista, q) => {
  const inicio = Number(q.get('cursor') || 0), limite = Number(q.get('limit') || 50)
  return { items: lista.slice(inicio, inicio + limite), nextCursor: inicio + limite < lista.length ? String(inicio + limite) : null }
}

// Una semana de una persona: horas por día (entrada a salida menos la comida), cierre y acuse.
function semana(empleadoId, dia) {
  const weekStart = inicioSemana(dia)
  const fin = sumarDias(weekStart, 7)
  const propios = (eventosPorEmpleado[empleadoId] ?? []).filter(e => fechaLocal(e.observedAt) >= weekStart && fechaLocal(e.observedAt) < fin)
  // Como Zenit: un turno que cruza la medianoche cuenta en el día en que empezó.
  let entrada = null
  const porDia = Object.groupBy([...propios].sort((a, b) => a.observedAt.localeCompare(b.observedAt)), e => {
    if (e.type === 'clock_in') entrada = e
    return entrada && new Date(e.observedAt) - new Date(entrada.observedAt) <= 18 * 3600000 ? fechaLocal(entrada.observedAt) : fechaLocal(e.observedAt)
  })
  const segments = [], days = []
  let acumulado = 0
  for (const fecha of Object.keys(porDia).sort()) {
    const marcas = porDia[fecha].sort((a, b) => a.observedAt.localeCompare(b.observedAt))
    const primera = (tipo, ultima = false) => (ultima ? marcas.findLast : marcas.find).call(marcas, m => m.type === tipo)
    const entrada = primera('clock_in'), salida = primera('clock_out', true)
    const comida = primera('break_start') && primera('break_end') ? (new Date(primera('break_end').observedAt) - new Date(primera('break_start').observedAt)) / 60000 : 0
    if (!entrada) continue
    const minutos = salida ? Math.round((new Date(salida.observedAt) - new Date(entrada.observedAt)) / 60000 - comida) : 0
    segments.push({ id: entrada.id, kind: 'work', startAt: entrada.observedAt, endAt: salida?.observedAt ?? null, minutes: minutos,
      startEventId: entrada.id, endEventId: salida?.id ?? null, version: 1 })
    const ordinario = Math.max(0, Math.min(minutos, 2400 - acumulado, 480))
    acumulado += minutos
    days.push({ date: fecha, workedMinutes: minutos, breakMinutes: Math.round(comida), ordinaryMinutes: ordinario, overtimeMinutes: minutos - ordinario })
  }
  const suma = c => days.reduce((t, d) => t + d[c], 0)
  const cerrada = weekStart < inicioSemana(HOY)
  const r = azar(`${empleadoId}${weekStart}acuse`)
  const objeta = r() < 0.08
  return {
    employeeId: empleadoId, weekStart, timeZone: ZONA, ruleSet: { id: 'mx-2026', version: 1 }, segments, alerts: [], days,
    totals: { workedMinutes: suma('workedMinutes'), breakMinutes: suma('breakMinutes'), ordinaryMinutes: suma('ordinaryMinutes'), overtimeMinutes: suma('overtimeMinutes') },
    openIncidentIds: propios.flatMap(e => e.incidentIds).filter(id => incidencias.get(id)?.status === 'open'),
    acknowledgement: cerrada && propios.length ? { id: uuid(1, 'ac000000'), closureId: uuid(1, 'c1000000'), type: objeta ? 'objected' : 'agreed',
      note: objeta ? 'No estoy de acuerdo con las horas extra registradas el jueves.' : null, at: `${sumarDias(weekStart, 8)}T15:00:00Z`, evidenceHash: 'a'.repeat(64) } : null,
    closure: cerrada ? { id: uuid(1, 'c1000000'), version: 1, status: 'closed' } : null,
  }
}

const EMPRESAS = [
  { id: 'e0000000-0000-4000-8000-000000000001', name: 'Manufacturas Demo, S.A. de C.V.' },
  { id: 'e0000000-0000-4000-8000-000000000002', name: 'Constructora Norte' },
]

http.createServer((req, res) => {
  const url = new URL(req.url, 'http://backend')
  const ruta = url.pathname.replace(/^\/api\/v1/, '')
  const q = url.searchParams
  // La auditora revisa dos empresas; como el backend, sin «Zenit-Tenant» no entra a ninguna.
  const elegida = EMPRESAS.find(e => e.id === req.headers['zenit-tenant'])
  const persona = 'Lic. Andrea Salinas (auditoría externa)'
  const auditTenants = EMPRESAS.map(({ id, name }) => ({ id, name }))
  if (ruta === '/me') return json(res, 200, elegida
    ? { access: 'active', roles: ['auditor'], displayName: persona, tenant: { id: elegida.id, name: elegida.name, timeZone: ZONA }, auditTenants }
    : { access: 'none', roles: [], displayName: persona, tenant: null, auditTenants })
  if (ruta === '/audit-invitations/accept') return json(res, 200, { accepted: true, tenantId: EMPRESAS[0].id })
  if (!elegida) return json(res, 403, { code: 'forbidden' })
  const empresa = elegida.name
  if (ruta === '/tenant') return json(res, 200, { name: empresa, timeZone: ZONA, weekStartsOn: 'monday', createdAt: ALTA })
  if (ruta === '/me/dossier-permission') return json(res, 200, { enabled: true })
  if (ruta === '/employees') return json(res, 200, pagina(empleados.map(({ perfil, ...e }) => e), q))
  if (ruta === '/sites') return json(res, 200, pagina(sedes, q))
  if (ruta === '/schedules') return json(res, 200, pagina(horarios, q))
  if (ruta === '/attendance-events') {
    const desde = q.get('from') && new Date(q.get('from')).toISOString(), hasta = q.get('to') && new Date(q.get('to')).toISOString()
    const base = q.get('employeeId') ? eventosPorEmpleado[q.get('employeeId')] ?? [] : eventos
    return json(res, 200, pagina(base.filter(e => (!desde || e.observedAt >= desde) && (!hasta || e.observedAt < hasta)
      && (!q.get('siteId') || e.siteId === q.get('siteId'))), q))
  }
  if (ruta === '/attendance/weeks') {
    const dia = q.get('week') || HOY
    const buscado = (q.get('q') || '').toLowerCase()
    const lunes = inicioSemana(dia)
    const filas = empleados.filter(e => (!q.get('siteId') || e.siteId === q.get('siteId')) && e.employmentStart <= sumarDias(lunes, 6)
      && (!e.employmentEnd || e.employmentEnd >= lunes)
      && (!buscado || e.displayName.toLowerCase().includes(buscado) || e.externalId.toLowerCase().includes(buscado))).map(e => {
      const s = semana(e.id, dia)
      return { employeeId: e.id, externalId: e.externalId, displayName: e.displayName, siteId: e.siteId, scheduleId: e.currentScheduleId,
        ruleSet: s.ruleSet, totals: s.totals, alerts: [], openIncidents: s.openIncidentIds.map(id => ({ id, type: incidencias.get(id).type })),
        closure: s.closure, today: null, workedDays: s.days.length, overtimeDays: s.days.filter(d => d.overtimeMinutes > 0).length }
    })
    return json(res, 200, { weekStart: lunes, timeZone: ZONA, ...pagina(filas, q) })
  }
  if (ruta === '/incidents') {
    const semanaDe = q.get('week') && inicioSemana(q.get('week'))
    const lista = [...incidencias.values()].filter(i => (!q.get('status') || i.status === q.get('status'))
      && (!q.get('type') || i.type === q.get('type')) && (!q.get('siteId') || i.siteId === q.get('siteId'))
      && (!semanaDe || inicioSemana(fechaLocal(i.occurredAt)) === semanaDe)).sort((a, b) => b.occurredAt.localeCompare(a.occurredAt))
    return json(res, 200, pagina(lista, q))
  }
  if (ruta === '/audit-log') {
    const desde = q.get('from') && new Date(q.get('from')).toISOString(), hasta = q.get('to') && new Date(q.get('to')).toISOString()
    const prefijos = [GRUPOS[q.get('group')] ?? []].flat()
    return json(res, 200, pagina(bitacora.filter(e => (!desde || e.at >= desde) && (!hasta || e.at < hasta)
      && (!q.get('actorType') || e.actor.type === q.get('actorType'))
      && (!q.get('group') || prefijos.some(p => e.action.startsWith(p)))), q))
  }
  let m = ruta.match(/^\/employees\/([\w-]+)\/schedule-assignments$/)
  if (m) return json(res, 200, { items: asignaciones[m[1]] || [] })
  m = ruta.match(/^\/employees\/([\w-]+)\/attendance$/)
  if (m) return json(res, 200, semana(m[1], q.get('week')))
  m = ruta.match(/^\/incidents\/([\w-]+)$/)
  if (m && incidencias.has(m[1])) return json(res, 200, incidencias.get(m[1]))
  json(res, 404, { code: 'not_found' })
}).listen(8080)

// Hace de Keycloak en el puerto 8082: inicia sesión sin pedir nada.
http.createServer((req, res) => {
  const url = new URL(req.url, 'http://keycloak')
  if (url.pathname.endsWith('/protocol/openid-connect/auth')) {
    const vuelta = new URL(url.searchParams.get('redirect_uri'))
    vuelta.searchParams.set('code', 'codigo-de-prueba')
    vuelta.searchParams.set('state', url.searchParams.get('state'))
    res.writeHead(302, { Location: vuelta.toString() })
    return res.end()
  }
  if (url.pathname.endsWith('/protocol/openid-connect/token')) {
    return json(res, 200, { access_token: 'token-de-prueba', refresh_token: 'renovacion-de-prueba', expires_in: 3600 })
  }
  if (url.pathname.endsWith('/protocol/openid-connect/logout')) {
    res.writeHead(302, { Location: url.searchParams.get('post_logout_redirect_uri') })
    return res.end()
  }
  res.writeHead(404)
  res.end()
}).listen(8082)

const recientes = eventos.filter(e => fechaLocal(e.observedAt) >= sumarDias(HOY, -60))
console.log(`mes en curso: ${eventos.filter(e => fechaLocal(e.observedAt).startsWith(MES_ACTUAL)).length} marcajes`)
console.log(`simulado listo: ${bitacora.length} acciones en la bitácora, ${empleados.length} empleados, ${eventos.length} marcajes (${recientes.length} en los últimos 60 días), ${incidencias.size} incidencias`)
