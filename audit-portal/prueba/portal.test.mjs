// Recorre el portal de auditoría con los datos de prueba de simulado.mjs.
// Uso: docker compose -f audit-portal/prueba/compose.yaml up --build -d
//      NODE_TLS_REJECT_UNAUTHORIZED=0 node --test audit-portal/prueba/portal.test.mjs
// El certificado es el local de Caddy; por eso se acepta sin verificar sólo en esta prueba.
import assert from 'node:assert/strict'
import { readdirSync, readFileSync } from 'node:fs'
import { before, test } from 'node:test'

const BASE = process.env.PORTAL_AUDITORIA_URL || 'https://localhost:9443/auditoria/'
const cookies = new Map()
const MANUFACTURAS = 'e0000000-0000-4000-8000-000000000001'
const CONSTRUCTORA = 'e0000000-0000-4000-8000-000000000002'

/** Una petición del navegador: guarda cookies y sigue redirecciones como lo haría él (POST → GET). */
async function pedir(ruta, { metodo = 'GET', cuerpo } = {}) {
  let url = new URL(ruta, BASE).href
  for (let salto = 0; salto < 8; salto++) {
    const respuesta = await fetch(url, {
      method: metodo, redirect: 'manual', signal: AbortSignal.timeout(60000), body: cuerpo,
      headers: { Cookie: [...cookies].map(([k, v]) => `${k}=${v}`).join('; '),
        ...(cuerpo ? { 'Content-Type': 'application/x-www-form-urlencoded' } : {}) },
    })
    for (const cookie of respuesta.headers.getSetCookie()) {
      const par = cookie.split(';')[0]
      cookies.set(par.slice(0, par.indexOf('=')), par.slice(par.indexOf('=') + 1))
    }
    if (![302, 303].includes(respuesta.status)) return respuesta
    url = new URL(respuesta.headers.get('Location'), url).href
    metodo = 'GET'
    cuerpo = undefined
  }
  assert.fail('Demasiadas redirecciones')
}

async function pagina(ruta) {
  const respuesta = await pedir(ruta)
  const html = await respuesta.text()
  // PHP no debe mostrar avisos a quien consulta.
  assert.doesNotMatch(html, /(Warning|Notice|Deprecated|Fatal error|Parse error):/, `${ruta} muestra un aviso de PHP`)
  return { status: respuesta.status, html }
}

const filas = html => [...html.matchAll(/<tbody>([\s\S]*?)<\/tbody>/g)].flatMap(m => [...m[1].matchAll(/<tr[^>]*>([\s\S]*?)<\/tr>/g)])
  .map(m => [...m[1].matchAll(/<td>([\s\S]*?)<\/td>/g)].map(c => c[1].replace(/<[^>]+>/g, '').trim()))
const texto = html => html.replace(/<script[\s\S]*?<\/script>|<[^>]+>/g, ' ')
const alertas = html => [...html.matchAll(/role="alert"[^>]*>([\s\S]*?)<\/p>/g)].map(m => m[1].replace(/<[^>]+>/g, '').trim())
const mes = desplazamiento => { const f = new Date(); f.setUTCDate(1); f.setUTCMonth(f.getUTCMonth() + desplazamiento); return f.toISOString().slice(0, 7) }
const finDeMes = clave => { const [a, m] = clave.split('-').map(Number); return `${clave}-${String(new Date(Date.UTC(a, m, 0)).getUTCDate()).padStart(2, '0')}` }

before(async () => {
  // El portal tarda unos segundos en estar listo después de levantarse.
  for (let intento = 0; intento < 60; intento++) {
    try { if ((await fetch(BASE)).status < 500) break } catch {}
    await new Promise(r => setTimeout(r, 1000))
  }
  // La auditora revisa dos empresas: al entrar elige una.
  const { html } = await pagina('?action=login')
  assert.match(html, /<h1>Elige la empresa<\/h1>/, 'Con varias empresas, iniciar sesión pide elegir una')
  assert.match(html, /Manufacturas Demo, S\.A\. de C\.V\./)
  assert.match(html, /Constructora Norte/)
  assert.doesNotMatch(html, /Registro de marcajes/, 'Sin empresa elegida no se consulta nada')
  const elegida = await pagina(`?action=empresa&id=${MANUFACTURAS}`)
  assert.match(elegida.html, /<h1>Registro de marcajes<\/h1>/, 'Elegir la empresa lleva al registro de marcajes')
})

// El simulador responde a todo; el backend real sólo abre una lista de lecturas al token de este portal.
// Una consulta nueva sin abrir allá devuelve 401 y saca a quien audita de su sesión.
test('el backend real abre cada consulta que hace el portal', () => {
  const raiz = new URL('../../', import.meta.url)
  const leer = ruta => readFileSync(new URL(ruta, raiz), 'utf8')
  const seguridad = leer('backend/src/main/kotlin/mx/fastsolution/zenit/security/SecurityConfig.kt')
  const abiertas = new Set([...seguridad.match(/AUDIT_PORTAL_READS = setOf\(([\s\S]*?)\n\)/)[1].matchAll(/"([^"]+)"/g)].map(m => m[1]))
  const detalles = new RegExp(`^(?:${seguridad.match(/AUDIT_PORTAL_DETAILS =\s*Regex\("([^"]+)"\)/)[1]})$`)
  const fuentes = ['audit-portal/public/index.php',
    ...readdirSync(new URL('audit-portal/src/', raiz)).filter(f => f.endsWith('.php')).map(f => `audit-portal/src/${f}`)].map(leer).join('\n')
  const rutas = [...fuentes.matchAll(/\bapi(?:Todo)?\((['"]\/.*)/g)].map(([, resto]) => '/api/v1' + resto
    .replace(/' \. identifier\((?:[^()]|\([^()]*\))*\)(?: \. ')?/g, MANUFACTURAS).replace(/\$id\b/g, MANUFACTURAS)
    .match(/^['"]([\w/-]+)/)[1])
  assert.ok(rutas.length >= 15, `Sólo se reconocieron ${rutas.length} consultas en el código del portal`)
  const cerradas = rutas.filter(r => r !== '/api/v1/audit-invitations/accept' && !abiertas.has(r) && !detalles.test(r))
  assert.deepEqual(cerradas, [], 'Falta abrirlas en SecurityConfig.kt')
})

test('quien audita varias empresas cambia de una a otra y nunca entra a una ajena', async () => {
  const otra = await pagina(`?action=empresa&id=${CONSTRUCTORA}`)
  assert.match(otra.html, /<span class="empresa">Constructora Norte<\/span>/)
  assert.match(otra.html, /Cambiar empresa/)
  const csv = await pedir('?vista=marcajes&descargar=csv')
  assert.match(csv.headers.get('Content-Disposition'), /filename="zenit-constructora-norte-marcajes-/)
  assert.ok((await csv.text()).includes('Constructora Norte'), 'El CSV dice qué empresa se auditó')
  const ajena = await pagina('?action=empresa&id=e0000000-0000-4000-8000-0000000000ff')
  assert.equal(ajena.status, 404)
  assert.deepEqual(alertas(ajena.html), ['Error 730'])
  const lista = await pagina('?action=empresas')
  assert.match(lista.html, /<h1>Elige la empresa<\/h1>/)
  assert.match(lista.html, new RegExp(`id=${CONSTRUCTORA}" aria-current="true"`), 'Marca la empresa que se consulta')
  assert.match((await pagina(`?action=empresa&id=${MANUFACTURAS}`)).html, /<span class="empresa">Manufacturas Demo/)
})

test('cada vista abre en español, con nombres y sin códigos de la API', async () => {
  const codigos = /\b(clock_in|clock_out|break_start|accepted_with_incident|foreign_site|late_sync|missing_pair|resolved|justified)\b/
  for (const [ruta, titulo] of [
    ['?vista=marcajes', 'Registro de marcajes'], ['?vista=jornadas', 'Jornadas de la semana'],
    ['?vista=jornadas&agrupar=mes', 'Jornadas del mes'], ['?vista=incidencias', 'Incidencias y ajustes'],
    ['?vista=bitacora', 'Bitácora de cambios'],
  ]) {
    const { status, html } = await pagina(ruta)
    assert.equal(status, 200, ruta)
    assert.match(html, new RegExp(`<h1>${titulo}</h1>`), ruta)
    const tabla = filas(html)
    assert.ok(tabla.length > 0, `${ruta} trae filas`)
    assert.doesNotMatch(tabla.flat().join(' '), codigos, `${ruta} muestra códigos de la API`)
    assert.doesNotMatch(tabla.flat().join(' '), /[0-9a-f]{8}-[0-9a-f]{4}-/, `${ruta} muestra identificadores`)
  }
})

test('marcajes: 10 por página, se cambia a 25 y el orden se aplica a todo el listado', async () => {
  assert.equal(filas((await pagina('?vista=marcajes')).html).length, 10)
  const { html } = await pagina('?vista=marcajes&por=25&orden=2&dir=asc')
  const tabla = filas(html)
  assert.equal(tabla.length, 25)
  assert.match(html, /aria-sort="ascending"/)
  const nombres = tabla.map(f => f[2])
  assert.deepEqual(nombres, [...nombres].sort((a, b) => a.localeCompare(b, 'es')), 'Ordena por empleado')
  assert.ok(tabla.every(f => f[5] === 'Tarjeta'), 'El medio en la tabla es sólo «Tarjeta»')
})

test('cada marcaje va en la hora de su sede y la pantalla y la descarga dicen qué hora se usa', async () => {
  const sede = n => `5ede0000-0000-4000-8000-${String(n).padStart(12, '0')}`
  const { html } = await pagina(`?vista=marcajes&siteId=${sede(2)}`)
  assert.match(html, /Hora de la empresa: Tiempo del centro de México; cada marcaje, en la hora de su sede/)
  const otra = filas(html)
  const misma = filas((await pagina(`?vista=marcajes&siteId=${sede(1)}`)).html)
  assert.ok(otra.length && otra.every(f => /^\d{2}:\d{2} \(Tiempo del sureste de México\)$/.test(f[1])), 'La sede en otra zona lo dice')
  assert.ok(misma.length && misma.every(f => /^\d{2}:\d{2}$/.test(f[1])), 'La sede en la zona de la empresa no agrega nada')
  const csv = await (await pedir(`?vista=marcajes&siteId=${sede(2)}&descargar=csv`)).text()
  for (const texto of ['Zona horaria de la empresa', 'Hora de cada marcaje', 'Tiempo del sureste de México']) assert.ok(csv.includes(texto), `El CSV trae ${texto}`)
})

test('el detalle de un marcaje y el concentrado del empleado se abren desde la tabla', async () => {
  const { html } = await pagina('?vista=marcajes')
  const detalle = html.match(/href="(\?[^"]*vista=marcaje&amp;[^"]*)"/)[1].replaceAll('&amp;', '&')
  assert.match((await pagina(detalle)).html, /<dt>Folio<\/dt><dd>[0-9A-F]{8}<\/dd>/)
  const empleado = html.match(/href="(\?[^"]*vista=empleado[^"]*)"/)[1].replaceAll('&amp;', '&')
  const concentrado = (await pagina(empleado)).html
  for (const seccion of ['Día por día', 'Semanas', 'Incidencias']) assert.match(concentrado, new RegExp(`<h2>${seccion}</h2>`))
  assert.match(concentrado, /<span>Faltas\*<\/span><strong>\d+<\/strong>/)
})

test('un turno que cruza la medianoche cuenta en el día en que empezó, sin horas negativas', async () => {
  const anterior = mes(-1)
  const { html } = await pagina(`?vista=jornadas&agrupar=mes&from=${anterior}-01&por=100`)
  for (const fila of filas(html)) assert.doesNotMatch(fila.slice(5, 8).join(' '), /-/, `${fila[0]} tiene horas negativas`)
})

test('los selectores de mes sólo ofrecen meses con registros', async () => {
  const { html } = await pagina('?vista=marcajes')
  const meses = html.match(/data-con-registros="([^"]*)"/)[1].split(',')
  assert.ok(meses.includes(mes(0)), 'El mes actual tiene registros')
  assert.deepEqual(meses, [...meses].sort(), 'En orden')
  // Quien entró hace tres semanas sólo tiene meses recientes.
  const nueva = (await pagina('?vista=marcajes&employeeId=e3910700-0000-4000-8000-000000000013')).html
  const suyos = nueva.match(/data-con-registros="([^"]*)"/)[1].split(',')
  assert.ok(suyos.length <= 2 && suyos.every(m => m >= mes(-1)), `Meses de la persona nueva: ${suyos}`)
})

test('las descargas llevan el encabezado de la auditoría y un año completo cabe en un PDF', async () => {
  const anterior = mes(-1)
  const csv = await pedir(`?vista=marcajes&from=${anterior}-01&to=${finDeMes(anterior)}&descargar=csv`)
  const contenido = await csv.text()
  // Empresa, vista, periodo y momento de la descarga, como las demás descargas de Zenit.
  assert.match(csv.headers.get('Content-Disposition'),
    /filename="zenit-manufacturas-demo-s-a-de-c-v-marcajes-[a-z]+-\d{4}-\d{4}-\d{2}-\d{2}-\d{4}\.csv"/)
  for (const campo of ['Empresa auditada', 'Periodo', 'Descargado el', 'Descargado por', 'Total de registros', 'Folio']) {
    assert.ok(contenido.includes(campo), `El CSV trae ${campo}`)
  }
  const pdf = await pedir(`?vista=incidencias&from=${anterior}-01&to=${finDeMes(anterior)}&descargar=pdf`)
  assert.equal(pdf.headers.get('Content-Type'), 'application/pdf')
  assert.equal(Buffer.from(await pdf.arrayBuffer()).subarray(0, 5).toString(), '%PDF-')
  // Un año completo de toda la empresa (más de 10,000 marcajes) cabe en un solo PDF.
  const anio = new Date().getUTCFullYear()
  const grande = await pedir(`?vista=marcajes&from=${anio}-01-01&to=${new Date().toISOString().slice(0, 10)}&descargar=pdf`)
  assert.equal(grande.headers.get('Content-Type'), 'application/pdf')
  const documento = Buffer.from(await grande.arrayBuffer())
  assert.equal(documento.subarray(0, 5).toString(), '%PDF-')
  assert.ok((documento.toString('latin1').match(/\/Type \/Page\b/g) || []).length > 100, 'Trae todas sus páginas')
})

test('un filtro inválido muestra sólo el código y deja los filtros para corregirlo', async () => {
  const { status, html } = await pagina('?vista=marcajes&from=2026-11-28&to=2026-11-01')
  assert.equal(status, 400)
  assert.deepEqual(alertas(html), ['Error 731'])
  assert.match(html, /class="periodos"/)
  assert.match(html, /class="filtros"/)
})

test('la bitácora cuenta quién hizo qué, en frases', async () => {
  const { html } = await pagina(`?vista=bitacora&from=${mes(-1)}-01&to=${new Date().toISOString().slice(0, 10)}&por=100`)
  const acciones = filas(html).map(f => f[3])
  assert.ok(acciones.some(a => a.startsWith('Resolvió como')), 'Trae resoluciones de incidencias')
  assert.ok(acciones.some(a => a.startsWith('Reabrió el cierre')), 'Trae reaperturas con su motivo')
  assert.ok(!texto(html).match(/\b(incident|week|employee|user)\.[a-z_]+/), 'No muestra códigos de acción')
})

test('una invitación lleva a iniciar sesión y cerrar sesión vuelve al inicio', async () => {
  cookies.clear()
  const invitacion = await pedir('?action=invite', { metodo: 'POST', cuerpo: `token=${'a'.repeat(43)}` })
  assert.match(await invitacion.text(), /<h1>Registro de marcajes<\/h1>/)
  const csrf = (await pagina('./')).html.match(/name="csrf" value="([0-9a-f]+)"/)[1]
  const salida = await pedir('?action=logout', { metodo: 'POST', cuerpo: `csrf=${csrf}` })
  assert.match(await salida.text(), /Iniciar sesión con Zenit/)
})
