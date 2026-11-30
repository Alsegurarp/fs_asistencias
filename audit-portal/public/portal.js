// Mejoras del portal de auditoría. Sin JavaScript todo sigue funcionando con
// los controles del navegador y el botón «Consultar».
const normalizar = texto => texto.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase()
const MESES = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre']
const DIAS = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado']
const INICIOS = { sunday: 0, monday: 1, tuesday: 2, wednesday: 3, thursday: 4, friday: 5, saturday: 6 }
const iniciaEn = INICIOS[document.body.dataset.inicia] ?? 1

// ---------- Consultas automáticas: cambiar un filtro vuelve a consultar.

for (const formulario of document.querySelectorAll('form[data-auto]')) {
  formulario.addEventListener('change', evento => {
    if (evento.target.closest('.combo') && evento.target.tagName === 'INPUT') return
    if (formulario.checkValidity()) formulario.requestSubmit()
  })
}

// ---------- Empleado: despliega la lista al hacer clic y la filtra mientras se escribe.

for (const [indice, lista] of document.querySelectorAll('select[data-combobox]').entries()) {
  const opciones = [...lista.options].filter(opcion => opcion.value !== '')
  const todos = lista.options[0]?.value === '' ? lista.options[0].textContent : ''
  const caja = document.createElement('div')
  caja.className = 'combo'
  const campo = document.createElement('input')
  const listado = document.createElement('ul')
  const id = `combo-${indice}`
  Object.assign(campo, { type: 'text', autocomplete: 'off', placeholder: todos })
  campo.setAttribute('role', 'combobox')
  campo.setAttribute('aria-expanded', 'false')
  campo.setAttribute('aria-controls', id)
  campo.setAttribute('aria-autocomplete', 'list')
  listado.id = id
  listado.setAttribute('role', 'listbox')
  listado.hidden = true
  campo.value = lista.selectedIndex > 0 ? lista.options[lista.selectedIndex].textContent : ''
  lista.hidden = true
  lista.after(caja)
  caja.append(campo, listado)
  const inicial = lista.value

  let visibles = []
  let activa = -1
  const marcar = posicion => {
    activa = posicion
    for (const [i, elemento] of [...listado.children].entries()) elemento.setAttribute('aria-selected', String(i === activa))
    listado.children[activa]?.scrollIntoView({ block: 'nearest' })
    if (activa >= 0) campo.setAttribute('aria-activedescendant', `${id}-${activa}`)
    else campo.removeAttribute('aria-activedescendant')
  }
  const abrir = () => {
    const buscado = normalizar(campo.value.trim())
    const elegida = lista.selectedIndex > 0 ? lista.options[lista.selectedIndex].textContent : null
    visibles = buscado && campo.value !== elegida ? opciones.filter(o => normalizar(o.textContent).includes(buscado)) : opciones
    listado.replaceChildren(...(visibles.length ? visibles.slice(0, 100).map((opcion, i) => {
      const elemento = document.createElement('li')
      elemento.id = `${id}-${i}`
      elemento.setAttribute('role', 'option')
      elemento.textContent = opcion.textContent
      elemento.addEventListener('mousedown', evento => { evento.preventDefault(); elegir(opcion) })
      return elemento
    }) : [Object.assign(document.createElement('li'), { className: 'sin-resultados', textContent: 'Sin coincidencias' })]))
    listado.hidden = false
    campo.setAttribute('aria-expanded', 'true')
    marcar(-1)
  }
  const cerrar = () => {
    listado.hidden = true
    campo.setAttribute('aria-expanded', 'false')
  }
  const avisar = () => { if (lista.value !== inicial) lista.dispatchEvent(new Event('change', { bubbles: true })) }
  const elegir = opcion => {
    lista.value = opcion ? opcion.value : ''
    campo.value = opcion ? opcion.textContent : ''
    cerrar()
    avisar()
  }

  campo.addEventListener('focus', abrir)
  campo.addEventListener('click', abrir)
  campo.addEventListener('input', () => { lista.value = ''; abrir() })
  campo.addEventListener('blur', () => {
    cerrar()
    // Lo escrito sin elegir una opción no filtra a nadie: vuelve a «Todos».
    if (lista.selectedIndex <= 0) {
      campo.value = ''
      avisar()
    }
  })
  campo.addEventListener('keydown', evento => {
    if (evento.key === 'ArrowDown' || evento.key === 'ArrowUp') {
      evento.preventDefault()
      if (listado.hidden) abrir()
      const total = Math.min(visibles.length, 100)
      if (total) marcar((activa + (evento.key === 'ArrowDown' ? 1 : total - 1)) % total)
    } else if (evento.key === 'Enter' && !listado.hidden && activa >= 0) {
      evento.preventDefault()
      elegir(visibles[activa])
    } else if (evento.key === 'Escape') {
      cerrar()
    }
  })
}

// ---------- Calendario de Zenit en lugar del selector de fecha del navegador.

const aFecha = texto => { const [a, m, d] = texto.split('-').map(Number); return new Date(a, m - 1, d) }
const aTexto = fecha => `${fecha.getFullYear()}-${String(fecha.getMonth() + 1).padStart(2, '0')}-${String(fecha.getDate()).padStart(2, '0')}`
const sumar = (fecha, dias) => new Date(fecha.getFullYear(), fecha.getMonth(), fecha.getDate() + dias)
const inicioDeSemana = fecha => sumar(fecha, -((fecha.getDay() - iniciaEn + 7) % 7))
const corta = fecha => `${fecha.getDate()} ${MESES[fecha.getMonth()].slice(0, 3)} ${fecha.getFullYear()}`
const mismoDia = (a, b) => a && b && aTexto(a) === aTexto(b)

for (const [indice, campo] of document.querySelectorAll('input[type="date"][data-calendario]').entries()) {
  const semanal = campo.dataset.calendario === 'semana'
  const requerido = campo.required
  const caja = document.createElement('div')
  caja.className = 'fecha'
  const boton = document.createElement('button')
  boton.type = 'button'
  boton.className = 'fecha-boton'
  boton.setAttribute('aria-haspopup', 'dialog')
  boton.setAttribute('aria-expanded', 'false')
  const panel = document.createElement('div')
  panel.className = 'calendario'
  panel.id = `calendario-${indice}`
  panel.setAttribute('role', 'dialog')
  panel.setAttribute('aria-label', semanal ? 'Elegir semana' : 'Elegir fecha')
  panel.hidden = true
  boton.setAttribute('aria-controls', panel.id)
  campo.type = 'hidden'
  campo.after(caja)
  caja.append(boton, panel)

  let elegida = campo.value ? aFecha(campo.value) : null
  let mes = elegida ? new Date(elegida.getFullYear(), elegida.getMonth(), 1) : new Date(new Date().getFullYear(), new Date().getMonth(), 1)
  let enfocada = elegida ?? new Date()

  const rotulo = () => {
    if (!elegida) return semanal ? 'Todas las semanas' : 'Elegir fecha'
    if (!semanal) return corta(elegida)
    const inicio = inicioDeSemana(elegida)
    return `Semana del ${inicio.getDate()} ${MESES[inicio.getMonth()].slice(0, 3)} al ${corta(sumar(inicio, 6))}`
  }
  const pintarBoton = () => {
    boton.textContent = rotulo()
    boton.classList.toggle('vacio', !elegida)
  }

  const pintar = () => {
    panel.replaceChildren()
    const cabeza = document.createElement('div')
    cabeza.className = 'calendario-cabeza'
    const anterior = Object.assign(document.createElement('button'), { type: 'button', className: 'calendario-mes', textContent: '‹' })
    anterior.setAttribute('aria-label', 'Mes anterior')
    const siguiente = Object.assign(document.createElement('button'), { type: 'button', className: 'calendario-mes', textContent: '›' })
    siguiente.setAttribute('aria-label', 'Mes siguiente')
    const titulo = Object.assign(document.createElement('strong'), { textContent: `${MESES[mes.getMonth()]} ${mes.getFullYear()}` })
    titulo.setAttribute('aria-live', 'polite')
    anterior.addEventListener('click', () => { mes = new Date(mes.getFullYear(), mes.getMonth() - 1, 1); enfocada = mes; pintar() })
    siguiente.addEventListener('click', () => { mes = new Date(mes.getFullYear(), mes.getMonth() + 1, 1); enfocada = mes; pintar() })
    cabeza.append(anterior, titulo, siguiente)

    const tabla = document.createElement('table')
    tabla.setAttribute('role', 'grid')
    const encabezado = tabla.createTHead().insertRow()
    for (let i = 0; i < 7; i++) {
      const dia = DIAS[(iniciaEn + i) % 7]
      const celda = document.createElement('th')
      celda.scope = 'col'
      celda.abbr = dia
      celda.textContent = dia.slice(0, 2).replace(/^./, letra => letra.toUpperCase())
      encabezado.append(celda)
    }
    const cuerpo = tabla.createTBody()
    const hoy = new Date()
    let dia = inicioDeSemana(mes)
    for (let fila = 0; fila < 6; fila++) {
      const renglon = cuerpo.insertRow()
      if (semanal && elegida && mismoDia(inicioDeSemana(elegida), dia)) renglon.className = 'semana-elegida'
      for (let i = 0; i < 7; i++, dia = sumar(dia, 1)) {
        const fecha = dia
        const boton = document.createElement('button')
        boton.type = 'button'
        boton.textContent = String(fecha.getDate())
        boton.dataset.fecha = aTexto(fecha)
        boton.setAttribute('aria-label', `${DIAS[fecha.getDay()]} ${fecha.getDate()} de ${MESES[fecha.getMonth()]} de ${fecha.getFullYear()}`)
        boton.tabIndex = mismoDia(fecha, enfocada) ? 0 : -1
        if (fecha.getMonth() !== mes.getMonth()) boton.classList.add('fuera')
        if (mismoDia(fecha, hoy)) boton.classList.add('hoy')
        if (!semanal && mismoDia(fecha, elegida)) {
          boton.classList.add('elegido')
          boton.setAttribute('aria-pressed', 'true')
        }
        boton.addEventListener('click', () => elegir(fecha))
        renglon.insertCell().append(boton)
      }
    }
    tabla.addEventListener('keydown', evento => {
      const pasos = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7 }
      if (evento.key in pasos || evento.key === 'PageUp' || evento.key === 'PageDown') {
        evento.preventDefault()
        const base = aFecha(document.activeElement.dataset.fecha ?? aTexto(enfocada))
        enfocada = evento.key in pasos ? sumar(base, pasos[evento.key])
          : new Date(base.getFullYear(), base.getMonth() + (evento.key === 'PageUp' ? -1 : 1), base.getDate())
        mes = new Date(enfocada.getFullYear(), enfocada.getMonth(), 1)
        pintar()
        panel.querySelector(`button[data-fecha="${aTexto(enfocada)}"]`)?.focus()
      }
    })

    const pie = document.createElement('div')
    pie.className = 'calendario-pie'
    const hoyBoton = Object.assign(document.createElement('button'), { type: 'button', className: 'calendario-accion',
      textContent: semanal ? 'Esta semana' : 'Hoy' })
    hoyBoton.addEventListener('click', () => elegir(new Date()))
    pie.append(hoyBoton)
    if (!requerido) {
      const quitar = Object.assign(document.createElement('button'), { type: 'button', className: 'calendario-accion', textContent: 'Quitar' })
      quitar.addEventListener('click', () => elegir(null))
      pie.append(quitar)
    }
    panel.append(cabeza, tabla, pie)
  }

  const abrir = () => {
    for (const otro of document.querySelectorAll('.calendario:not([hidden])')) if (otro !== panel) otro.dispatchEvent(new Event('cerrar'))
    mes = elegida ? new Date(elegida.getFullYear(), elegida.getMonth(), 1) : mes
    enfocada = elegida ?? new Date()
    pintar()
    panel.hidden = false
    boton.setAttribute('aria-expanded', 'true')
    panel.querySelector('tbody button[tabindex="0"]')?.focus()
  }
  const cerrar = (devolverFoco = true) => {
    if (panel.hidden) return
    panel.hidden = true
    boton.setAttribute('aria-expanded', 'false')
    if (devolverFoco) boton.focus()
  }
  const elegir = fecha => {
    const valor = fecha ? aTexto(fecha) : ''
    elegida = fecha
    cerrar()
    pintarBoton()
    if (valor !== campo.value) {
      campo.value = valor
      campo.dispatchEvent(new Event('change', { bubbles: true }))
    }
  }

  panel.addEventListener('cerrar', () => cerrar(false))
  boton.addEventListener('click', () => (panel.hidden ? abrir() : cerrar()))
  panel.addEventListener('keydown', evento => { if (evento.key === 'Escape') { evento.stopPropagation(); cerrar() } })
  document.addEventListener('mousedown', evento => { if (!caja.contains(evento.target)) cerrar(false) })
  pintarBoton()
}

// ---------- Ordenar en el navegador las tablas que no se paginan (concentrado y detalle).

// Convierte el texto de una celda en algo comparable: fechas, horas, minutos, números o texto.
const valorDeCelda = texto => {
  const t = texto.trim()
  let m = t.match(/^(\d{2})\/(\d{2})\/(\d{4})(?:\s+(\d{2}):(\d{2}))?/)
  if (m) return Number(`${m[3]}${m[2]}${m[1]}${m[4] ?? '00'}${m[5] ?? '00'}`)
  if ((m = t.match(/^(\d+):(\d{2}) h$/))) return Number(m[1]) * 60 + Number(m[2])
  if ((m = t.match(/^(\d{2}):(\d{2})$/))) return Number(m[1]) * 60 + Number(m[2])
  if ((m = t.match(/^-?\d+(?:\.\d+)?/))) return Number(m[0])
  return t === '' ? null : normalizar(t)
}

for (const tabla of document.querySelectorAll('table.ordenable-local')) {
  const encabezados = [...tabla.tHead.rows[0].cells]
  for (const [columna, th] of encabezados.entries()) {
    if (!th.textContent.trim()) continue
    const boton = document.createElement('button')
    boton.type = 'button'
    boton.className = 'ordenar'
    boton.title = `Ordenar por ${th.textContent.replace('*', '').toLowerCase()}`
    boton.append(...th.childNodes, Object.assign(document.createElement('span'), { className: 'flecha', ariaHidden: 'true' }))
    th.replaceChildren(boton)
    th.setAttribute('aria-sort', 'none')
    boton.addEventListener('click', () => {
      const direccion = th.getAttribute('aria-sort') === 'ascending' ? 'descending' : 'ascending'
      for (const otro of encabezados) {
        otro.setAttribute('aria-sort', 'none')
        otro.querySelector('.ordenar')?.classList.remove('activa', 'asc', 'desc')
      }
      th.setAttribute('aria-sort', direccion)
      boton.classList.add('activa', direccion === 'ascending' ? 'asc' : 'desc')
      const signo = direccion === 'ascending' ? 1 : -1
      const filas = [...tabla.tBodies[0].rows].map((fila, i) => ({ fila, i, valor: valorDeCelda(fila.cells[columna]?.textContent ?? '') }))
      filas.sort((a, b) => {
        // Las celdas vacías siempre al final; los empates conservan el orden previo.
        if (a.valor === null || b.valor === null) return (a.valor === null) - (b.valor === null) || a.i - b.i
        const comparacion = typeof a.valor === typeof b.valor
          ? (a.valor < b.valor ? -1 : a.valor > b.valor ? 1 : 0)
          : (typeof a.valor === 'number' ? -1 : 1)
        return comparacion * signo || a.i - b.i
      })
      tabla.tBodies[0].append(...filas.map(f => f.fila))
    })
  }
}

// ---------- Meses con registros: los selectores de mes sólo ofrecen esos.

// data-con-registros trae «2025-02,2025-03,…», «ninguno» o nada (no se supo: todos desde el alta).
const disponibles = datos => {
  const [anioMin, mesMin] = datos.desde.split('-').map(Number)
  const [anioMax, mesMax] = datos.hasta.split('-').map(Number)
  const lista = datos.conRegistros ? (datos.conRegistros === 'ninguno' ? [] : datos.conRegistros.split(',')) : null
  const conRegistros = lista && new Set(lista)
  const hay = clave => {
    const [a, m] = clave.split('-').map(Number)
    const enRango = (a > anioMin || (a === anioMin && m >= mesMin)) && (a < anioMax || (a === anioMax && m <= mesMax))
    return enRango && (!conRegistros || conRegistros.has(clave))
  }
  const anios = conRegistros
    ? [...new Set(lista.map(clave => Number(clave.slice(0, 4))))].sort((a, b) => a - b)
    : Array.from({ length: anioMax - anioMin + 1 }, (_, i) => anioMin + i)
  const mesesDe = anio => Array.from({ length: 12 }, (_, i) => `${anio}-${String(i + 1).padStart(2, '0')}`).filter(hay)
  return {
    hay, anios, mesesDe,
    anterior: anio => anios.filter(a => a < anio).at(-1),
    siguiente: anio => anios.find(a => a > anio),
    ultimoAnio: anios.at(-1) ?? anioMax,
    ninguno: conRegistros !== null && lista.length === 0,
  }
}

// ---------- Elegir mes: del mes en que la empresa llegó a Zenit al mes actual, sólo los que tienen registros.

for (const [indice, boton] of document.querySelectorAll('button[data-meses]').entries()) {
  const [anioMin, mesMin] = boton.dataset.desde.split('-').map(Number)
  const [anioMax, mesMax] = boton.dataset.hasta.split('-').map(Number)
  const elegido = boton.dataset.elegido
  const disponibilidad = disponibles(boton.dataset)
  if (disponibilidad.ninguno) continue
  const panel = document.createElement('div')
  panel.className = 'calendario meses'
  panel.id = `meses-${indice}`
  panel.setAttribute('role', 'dialog')
  panel.setAttribute('aria-label', 'Elegir mes')
  panel.hidden = true
  boton.hidden = false
  boton.setAttribute('aria-haspopup', 'dialog')
  boton.setAttribute('aria-expanded', 'false')
  boton.setAttribute('aria-controls', panel.id)
  const caja = document.createElement('span')
  caja.className = 'fecha'
  boton.replaceWith(caja)
  caja.append(boton, panel)
  let anio = elegido ? Number(elegido.slice(0, 4)) : disponibilidad.ultimoAnio

  const ir = (desde, hasta) => {
    location.href = boton.dataset.url.replace('__DESDE__', desde).replace('__HASTA__', hasta)
  }
  const pintar = () => {
    const cabeza = document.createElement('div')
    cabeza.className = 'calendario-cabeza'
    const previo = disponibilidad.anterior(anio), proximo = disponibilidad.siguiente(anio)
    const anterior = Object.assign(document.createElement('button'), { type: 'button', className: 'calendario-mes', textContent: '‹', disabled: previo === undefined })
    anterior.setAttribute('aria-label', 'Año anterior')
    const siguiente = Object.assign(document.createElement('button'), { type: 'button', className: 'calendario-mes', textContent: '›', disabled: proximo === undefined })
    siguiente.setAttribute('aria-label', 'Año siguiente')
    const titulo = Object.assign(document.createElement('strong'), { textContent: String(anio) })
    titulo.setAttribute('aria-live', 'polite')
    anterior.addEventListener('click', () => { anio = previo; pintar(); panel.querySelector('.meses-rejilla button:not([disabled])')?.focus() })
    siguiente.addEventListener('click', () => { anio = proximo; pintar(); panel.querySelector('.meses-rejilla button:not([disabled])')?.focus() })
    // Con un solo año con registros no hace falta cambiar de año.
    if (disponibilidad.anios.length > 1) cabeza.append(anterior, titulo, siguiente)
    else cabeza.append(titulo)

    const rejilla = document.createElement('div')
    rejilla.className = 'meses-rejilla'
    for (let mes = 1; mes <= 12; mes++) {
      const clave = `${anio}-${String(mes).padStart(2, '0')}`
      const fuera = !disponibilidad.hay(clave)
      const opcion = Object.assign(document.createElement('button'), { type: 'button', textContent: MESES[mes - 1].slice(0, 3), disabled: fuera })
      opcion.setAttribute('aria-label', `${MESES[mes - 1]} de ${anio}${fuera ? ', sin registros' : ''}`)
      if (clave === elegido) { opcion.classList.add('elegido'); opcion.setAttribute('aria-pressed', 'true') }
      if (anio === anioMax && mes === mesMax) opcion.classList.add('hoy')
      opcion.addEventListener('click', () => {
        const ultimo = new Date(anio, mes, 0).getDate()
        // El mes en curso termina hoy: no hay registros del futuro.
        const fin = anio === anioMax && mes === mesMax ? boton.dataset.hoy : `${clave}-${String(ultimo).padStart(2, '0')}`
        ir(`${clave}-01`, fin)
      })
      rejilla.append(opcion)
    }

    const pie = document.createElement('div')
    pie.className = 'calendario-pie'
    const todoElAnio = Object.assign(document.createElement('button'), { type: 'button', className: 'calendario-accion', textContent: `Todo ${anio}` })
    todoElAnio.addEventListener('click', () => {
      // Del primer al último mes con registros de ese año.
      const meses = disponibilidad.mesesDe(anio)
      const ultimo = meses.at(-1)
      const [a, m] = ultimo.split('-').map(Number)
      ir(`${meses[0]}-01`, ultimo === boton.dataset.hasta ? boton.dataset.hoy : `${ultimo}-${String(new Date(a, m, 0).getDate()).padStart(2, '0')}`)
    })
    pie.append(todoElAnio)
    panel.replaceChildren(cabeza, rejilla, pie)
  }

  const cerrar = (devolverFoco = true) => {
    if (panel.hidden) return
    panel.hidden = true
    boton.setAttribute('aria-expanded', 'false')
    if (devolverFoco) boton.focus()
  }
  panel.addEventListener('cerrar', () => cerrar(false))
  boton.addEventListener('click', () => {
    if (!panel.hidden) return cerrar()
    for (const otro of document.querySelectorAll('.calendario:not([hidden])')) if (otro !== panel) otro.dispatchEvent(new Event('cerrar'))
    pintar()
    panel.hidden = false
    boton.setAttribute('aria-expanded', 'true')
    ;(panel.querySelector('.meses-rejilla .elegido') ?? panel.querySelector('.meses-rejilla button:not([disabled])'))?.focus()
  })
  panel.addEventListener('keydown', evento => { if (evento.key === 'Escape') { evento.stopPropagation(); cerrar() } })
  document.addEventListener('mousedown', evento => { if (!caja.contains(evento.target)) cerrar(false) })
}

// ---------- Descargar PDF: el periodo consultado o varios meses, uno por archivo, en cola.

const crear = (etiqueta, propiedades = {}, ...hijos) => {
  const elemento = Object.assign(document.createElement(etiqueta), propiedades)
  elemento.append(...hijos)
  return elemento
}
const nombreMes = clave => `${MESES[Number(clave.slice(5, 7)) - 1].replace(/^./, l => l.toUpperCase())} ${clave.slice(0, 4)}`

// La cola: una tarjeta fija abajo a la derecha que muestra cómo va cada archivo
// y cuánto falta, con la velocidad de internet medida en las propias descargas.
let cola = null

// Lo que se aprende al descargar: velocidad de internet, tamaño y tiempo del servidor por registro.
const medidas = {
  // Antes de la primera descarga, la estimación del navegador (Chrome); si no la da, 10 Mbps.
  bytesPorSegundo: (navigator.connection?.downlink || 10) * 125000,
  medida: false,
  bytesPorRegistro: 130,
  servidorPorRegistro: 0.00015,
  servidorBase: 0.3,
}
const duracion = segundos => {
  if (segundos === null || !Number.isFinite(segundos)) return 'calculando…'
  if (segundos < 1) return 'menos de 1 s'
  if (segundos < 60) return `${Math.ceil(segundos)} s`
  const minutos = Math.floor(segundos / 60)
  return `${minutos} min${Math.round(segundos % 60) ? ` ${Math.round(segundos % 60)} s` : ''}`
}
const megas = bytes => bytes >= 1048576 ? `${(bytes / 1048576).toFixed(1)} MB` : `${Math.max(1, Math.round(bytes / 1024))} KB`
const velocidad = () => `${(medidas.bytesPorSegundo * 8 / 1e6).toFixed(1)} Mbps`
// Cuánto tardará un archivo completo: que el servidor lo arme y bajarlo con la velocidad actual.
const estimar = archivo => {
  if (archivo.registros == null) return null
  const bytes = 20000 + archivo.registros * medidas.bytesPorRegistro
  return medidas.servidorBase + archivo.registros * medidas.servidorPorRegistro + bytes / medidas.bytesPorSegundo
}

const panelDeCola = () => {
  if (cola) return cola
  const lista = crear('ul', { className: 'cola-lista' })
  const cerrar = crear('button', { type: 'button', className: 'calendario-accion', textContent: 'Cerrar', hidden: true })
  const titulo = crear('strong', { textContent: 'Descargas en PDF' })
  const resumen = crear('small', { className: 'cola-resumen' })
  const tarjeta = crear('section', { className: 'cola' },
    crear('div', { className: 'cola-cabeza' }, crear('div', {}, titulo, resumen), cerrar), lista)
  tarjeta.setAttribute('aria-label', 'Descargas en PDF')
  resumen.setAttribute('aria-live', 'polite')
  cerrar.addEventListener('click', () => {
    clearInterval(cola.reloj)
    for (const enlace of cola.enlaces) URL.revokeObjectURL(enlace)
    tarjeta.remove()
    cola = null
  })
  document.body.append(tarjeta)
  cola = { tarjeta, lista, cerrar, resumen, pendientes: [], actual: null, trabajando: false, enlaces: [], reloj: null }
  return cola
}
const estadoDe = (renglon, texto, tono) => {
  const pastilla = renglon.querySelector('.estado')
  pastilla.textContent = texto
  pastilla.className = `estado estado-${tono}`
}
const renglonDeCola = archivo => crear('li', {},
  crear('div', { className: 'cola-fila' }, crear('span', { className: 'cola-nombre', textContent: archivo.nombre }),
    crear('span', { className: 'estado estado-neutro', textContent: 'En cola' })),
  crear('div', { className: 'cola-barra', hidden: true }, crear('span')),
  crear('small', { className: 'cola-detalle' }))

// Cada cuarto de segundo: el avance del archivo en curso, lo que falta de cada uno y el total.
const pintarCola = () => {
  const c = cola
  if (!c) return
  let total = 0, desconocido = false
  if (c.actual) {
    const a = c.actual
    const barra = a.renglon.querySelector('.cola-barra')
    let falta
    if (a.recibidos == null) {
      // El servidor todavía arma el PDF.
      const esperado = estimar(a)
      falta = esperado === null ? null : Math.max(0, esperado - (performance.now() - a.inicio) / 1000)
      a.renglon.querySelector('.cola-detalle').textContent = `El servidor prepara el archivo · faltan ${duracion(falta)}`
    } else {
      const avance = a.tamano ? a.recibidos / a.tamano : 0
      barra.hidden = false
      barra.firstChild.style.width = `${Math.round(avance * 100)}%`
      falta = a.tamano ? (a.tamano - a.recibidos) / medidas.bytesPorSegundo : null
      a.renglon.querySelector('.cola-detalle').textContent = a.tamano
        ? `${Math.round(avance * 100)}% · ${megas(a.recibidos)} de ${megas(a.tamano)} · faltan ${duracion(falta)}`
        : `${megas(a.recibidos)} recibidos`
    }
    if (falta === null) desconocido = true
    else total += falta
  }
  for (const p of c.pendientes) {
    const esperado = estimar(p)
    p.renglon.querySelector('.cola-detalle').textContent = esperado === null
      ? 'Se calcula al terminar el anterior' : `Tardará unos ${duracion(esperado)}${p.registros != null ? ` · ${p.registros.toLocaleString('es-MX')} registros` : ''}`
    if (esperado === null) desconocido = true
    else total += esperado
  }
  const conexion = `${medidas.medida ? 'Tu conexión' : 'Conexión estimada'}: ${velocidad()}`
  c.resumen.textContent = c.trabajando
    ? `${desconocido && !total ? 'Calculando el tiempo' : `Faltan unos ${duracion(total)}${desconocido ? ' o más' : ''}`} · ${conexion}`
    : `Terminado · ${conexion}`
}

const encolar = archivos => {
  const c = panelDeCola()
  c.cerrar.hidden = true
  for (const archivo of archivos) {
    const renglon = renglonDeCola(archivo)
    c.lista.append(renglon)
    c.pendientes.push({ ...archivo, renglon })
  }
  if (!c.reloj) c.reloj = setInterval(pintarCola, 250)
  if (!c.trabajando) procesar()
  pintarCola()
}

// Un archivo a la vez: el servidor arma cada PDF completo.
const procesar = async () => {
  const c = cola
  c.trabajando = true
  while (c.pendientes.length) {
    const archivo = c.pendientes.shift()
    c.actual = archivo
    archivo.inicio = performance.now()
    estadoDe(archivo.renglon, 'Generando…', 'info')
    try {
      const respuesta = await fetch(archivo.url, { credentials: 'same-origin' })
      const servidor = (performance.now() - archivo.inicio) / 1000
      if (!(respuesta.headers.get('Content-Type') || '').includes('application/pdf')) {
        // Como en pantalla, la cola sólo muestra el código del aviso.
        const codigo = (await respuesta.text()).match(/Error (\d{3})/)?.[1]
        estadoDe(archivo.renglon, `Error ${codigo ?? 701}`, 'error')
        archivo.renglon.querySelector('.cola-detalle').textContent = ''
        continue
      }
      // Se baja por partes para mostrar el avance y medir la velocidad real.
      archivo.tamano = Number(respuesta.headers.get('Content-Length')) || null
      archivo.recibidos = 0
      estadoDe(archivo.renglon, 'Descargando…', 'info')
      const partes = []
      const lector = respuesta.body.getReader()
      const inicioDescarga = performance.now()
      for (;;) {
        const { done, value } = await lector.read()
        if (done) break
        partes.push(value)
        archivo.recibidos += value.length
        const segundos = (performance.now() - inicioDescarga) / 1000
        if (segundos > 0.2 && archivo.recibidos > 32768) {
          medidas.bytesPorSegundo = archivo.recibidos / segundos
          medidas.medida = true
        }
      }
      // Lo aprendido de este archivo afina la estimación de los siguientes.
      const registros = Number(respuesta.headers.get('X-Zenit-Registros'))
      if (registros > 0) {
        medidas.bytesPorRegistro = archivo.recibidos / registros
        medidas.servidorPorRegistro = Math.max(0, servidor - medidas.servidorBase) / registros
      }
      const nombre = (respuesta.headers.get('Content-Disposition') || '').match(/filename="?([^";]+)/)?.[1] ?? 'auditoria.pdf'
      // Se guarda solo; si el navegador frena las descargas seguidas, queda «Guardar» para hacerlo a mano.
      const guardar = crear('a', { href: URL.createObjectURL(new Blob(partes, { type: 'application/pdf' })), download: nombre,
        className: 'cola-guardar', textContent: 'Guardar' })
      c.enlaces.push(guardar.href)
      estadoDe(archivo.renglon, 'Listo', 'ok')
      archivo.renglon.querySelector('.cola-barra').hidden = true
      const total = (performance.now() - archivo.inicio) / 1000
      archivo.renglon.querySelector('.cola-detalle').textContent =
        `${megas(archivo.recibidos)}${registros > 0 ? ` · ${registros.toLocaleString('es-MX')} registros` : ''} · tardó ${duracion(total)}`
      archivo.renglon.querySelector('.estado').before(guardar)
      guardar.click()
    } catch {
      estadoDe(archivo.renglon, 'Error 701', 'error')
    }
  }
  c.actual = null
  c.trabajando = false
  c.cerrar.hidden = false
  pintarCola()
  clearInterval(c.reloj)
  c.reloj = null
}

for (const [indice, boton] of document.querySelectorAll('a[data-pdf-meses]').entries()) {
  const { desde, hasta, hoy, periodo, url } = boton.dataset
  const total = boton.dataset.total === '' ? null : Number(boton.dataset.total)
  const registrosMes = JSON.parse(boton.dataset.registrosMes || '{}')
  const [anioMin, mesMin] = desde.split('-').map(Number)
  const [anioMax, mesMax] = hasta.split('-').map(Number)
  const caja = crear('span', { className: 'fecha' })
  boton.replaceWith(caja)
  const panel = crear('div', { className: 'calendario menu-pdf', id: `menu-pdf-${indice}`, hidden: true })
  panel.setAttribute('role', 'dialog')
  panel.setAttribute('aria-label', 'Descargar PDF')
  boton.setAttribute('role', 'button')
  boton.setAttribute('aria-haspopup', 'dialog')
  boton.setAttribute('aria-expanded', 'false')
  boton.setAttribute('aria-controls', panel.id)
  caja.append(boton, panel)

  const disponibilidad = disponibles(boton.dataset)
  const elegidos = new Set()
  let modo = 'periodo'
  let anio = disponibilidad.ultimoAnio
  const clave = (a, m) => `${a}-${String(m).padStart(2, '0')}`
  // El mes en curso termina hoy: no hay registros del futuro.
  const rangoDeMes = mes => {
    const [a, m] = mes.split('-').map(Number)
    return [`${mes}-01`, mes === hasta ? hoy : `${mes}-${String(new Date(a, m, 0).getDate()).padStart(2, '0')}`]
  }

  const pintar = () => {
    const opcion = (valor, titulo, detalle, deshabilitada = false) => {
      const radio = crear('input', { type: 'radio', name: `modo-pdf-${indice}`, value: valor, checked: modo === valor, disabled: deshabilitada })
      radio.addEventListener('change', () => { modo = valor; pintar() })
      return crear('label', { className: `opcion-pdf${deshabilitada ? ' deshabilitada' : ''}` }, radio,
        crear('span', {}, crear('strong', { textContent: titulo }), crear('small', { textContent: detalle })))
    }
    const registros = total !== null ? ` · ${total.toLocaleString('es-MX')} registros` : ''
    const hijos = [
      crear('div', { className: 'calendario-cabeza' }, crear('strong', { textContent: 'Descargar PDF' })),
      opcion('periodo', 'Periodo consultado', `${periodo}${registros}`),
      opcion('meses', 'Por meses', disponibilidad.ninguno ? 'No hay meses con registros'
        : 'Un PDF por cada mes que marques', disponibilidad.ninguno),
    ]
    if (modo === 'meses') {
      const previo = disponibilidad.anterior(anio), proximo = disponibilidad.siguiente(anio)
      const anterior = crear('button', { type: 'button', className: 'calendario-mes', textContent: '‹', disabled: previo === undefined })
      anterior.setAttribute('aria-label', 'Año anterior')
      const siguiente = crear('button', { type: 'button', className: 'calendario-mes', textContent: '›', disabled: proximo === undefined })
      siguiente.setAttribute('aria-label', 'Año siguiente')
      anterior.addEventListener('click', () => { anio = previo; pintar() })
      siguiente.addEventListener('click', () => { anio = proximo; pintar() })
      const rejilla = crear('div', { className: 'meses-rejilla' })
      for (let mes = 1; mes <= 12; mes++) {
        const este = clave(anio, mes)
        const fuera = !disponibilidad.hay(este)
        const marcado = elegidos.has(este)
        const casilla = crear('button', { type: 'button', textContent: MESES[mes - 1].slice(0, 3), disabled: fuera, className: marcado ? 'elegido' : '' })
        casilla.setAttribute('aria-pressed', String(marcado))
        casilla.setAttribute('aria-label', `${MESES[mes - 1]} de ${anio}${fuera ? ', sin registros' : ''}`)
        if (este === hasta) casilla.classList.add('hoy')
        casilla.addEventListener('click', () => {
          if (marcado) elegidos.delete(este)
          else elegidos.add(este)
          pintar()
          panel.querySelector(`[aria-label="${MESES[mes - 1]} de ${anio}"]`)?.focus()
        })
        rejilla.append(casilla)
      }
      const atajos = crear('div', { className: 'atajos-pdf' })
      // «Últimos 3 meses» son los tres más recientes que tienen registros.
      const ultimos = disponibilidad.anios.flatMap(disponibilidad.mesesDe).slice(-3)
      const atajosDeMes = [...(disponibilidad.hay(hasta) ? [['Mes actual', [hasta]]] : []), ['Últimos 3 meses', ultimos], ['Limpiar', []]]
      for (const [texto, meses] of atajosDeMes) {
        const atajo = crear('button', { type: 'button', className: 'calendario-accion', textContent: texto })
        atajo.addEventListener('click', () => {
          elegidos.clear()
          for (const mes of meses) elegidos.add(mes)
          anio = disponibilidad.ultimoAnio
          pintar()
        })
        atajos.append(atajo)
      }
      const cabezaAnio = disponibilidad.anios.length > 1
        ? crear('div', { className: 'calendario-cabeza' }, anterior, crear('strong', { textContent: String(anio) }), siguiente)
        : crear('div', { className: 'calendario-cabeza' }, crear('strong', { textContent: String(anio) }))
      hijos.push(cabezaAnio, rejilla, atajos)
      if (elegidos.size) hijos.push(crear('p', { className: 'elegidos-pdf', textContent: [...elegidos].sort().map(nombreMes).join(' · ') }))
    }
    const cuantos = modo === 'meses' ? elegidos.size : 1
    const descargar = crear('button', { type: 'button', className: 'boton', disabled: cuantos === 0,
      textContent: modo === 'meses' && cuantos > 1 ? `Descargar ${cuantos} PDF` : 'Descargar PDF' })
    descargar.addEventListener('click', () => {
      const archivos = modo === 'periodo'
        ? [{ nombre: periodo, url: boton.href, registros: total }]
        : [...elegidos].sort().map(mes => {
          const [desdeMes, hastaMes] = rangoDeMes(mes)
          // Si el mes está dentro del periodo consultado ya se sabe cuántos registros lleva; si no, se estima con el anterior.
          return { nombre: nombreMes(mes), url: url.replace('__DESDE__', desdeMes).replace('__HASTA__', hastaMes), registros: registrosMes[mes] ?? null }
        })
      cerrar()
      encolar(archivos)
    })
    const cancelar = crear('button', { type: 'button', className: 'calendario-accion', textContent: 'Cancelar' })
    cancelar.addEventListener('click', () => cerrar())
    hijos.push(crear('div', { className: 'calendario-pie' }, cancelar, descargar))
    panel.replaceChildren(...hijos)
  }

  const cerrar = (devolverFoco = true) => {
    if (panel.hidden) return
    panel.hidden = true
    boton.setAttribute('aria-expanded', 'false')
    if (devolverFoco) boton.focus()
  }
  panel.addEventListener('cerrar', () => cerrar(false))
  boton.addEventListener('click', evento => {
    evento.preventDefault()
    if (!panel.hidden) return cerrar()
    for (const otro of document.querySelectorAll('.calendario:not([hidden])')) if (otro !== panel) otro.dispatchEvent(new Event('cerrar'))
    pintar()
    panel.hidden = false
    boton.setAttribute('aria-expanded', 'true')
    panel.querySelector('input:checked')?.focus()
  })
  panel.addEventListener('keydown', evento => { if (evento.key === 'Escape') { evento.stopPropagation(); cerrar() } })
  document.addEventListener('mousedown', evento => { if (!caja.contains(evento.target)) cerrar(false) })
}
