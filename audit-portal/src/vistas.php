<?php
declare(strict_types=1);

// Cada vista arma lo que se muestra y lo que se descarga: las mismas filas,
// con enlaces en pantalla y sólo texto en el archivo.

const VISTAS = ['marcajes', 'jornadas', 'incidencias', 'bitacora', 'empleado', 'marcaje'];

/** Una celda de tabla: texto, y opcionalmente un enlace o una etiqueta de estado. */
function celda(string $texto, ?string $url = null, ?string $estado = null): array
{
    return ['texto' => $texto, 'url' => $url, 'estado' => $estado];
}

function enlace(array $params): string
{
    return '?' . query(array_filter($params, fn ($valor) => $valor !== null && $valor !== ''));
}

/** Las filas para un archivo: sólo texto. */
function textoDe(array $filas): array
{
    return array_map(fn ($fila) => array_map(fn ($c) => is_array($c) ? $c['texto'] : (string) $c, $fila), $filas);
}

/**
 * Desde y hasta, en días de la empresa. Por omisión, los últimos siete días.
 * Con $opcional, sin fechas significa todas las fechas.
 */
function rango(DateTimeZone $zona, bool $opcional = false): array
{
    $hoy = new DateTimeImmutable('today', $zona);
    $desdeTexto = input('from', $hoy->modify('-6 days')->format('Y-m-d'));
    $hastaTexto = input('to', $hoy->format('Y-m-d'));
    if ($opcional) {
        [$desdeTexto, $hastaTexto] = [input('from'), input('to')];
        if ($desdeTexto === '' && $hastaTexto === '') {
            return [null, null, '', ''];
        }
        // Con una sola fecha, el periodo es ese día.
        $desdeTexto = $desdeTexto ?: $hastaTexto;
        $hastaTexto = $hastaTexto ?: $desdeTexto;
    }
    $desde = dateFilter($desdeTexto, $zona);
    $hasta = dateFilter($hastaTexto, $zona);
    if ($desde > $hasta || $desde->diff($hasta)->days >= DIAS_MAXIMOS) {
        throw new PortalError('El rango de fechas no es válido.', 400);
    }
    return [$desde, $hasta, $desdeTexto, $hastaTexto];
}

/** «Febrero 2025», «Año 2026» o «Del 03/11/2026 al 28/11/2026». */
function periodo(?DateTimeImmutable $desde, ?DateTimeImmutable $hasta): string
{
    if ($desde === null || $hasta === null) {
        return 'Todas las fechas';
    }
    $hoy = new DateTimeImmutable('today', $desde->getTimezone());
    $finDeMes = $desde->modify('last day of this month');
    if ($desde->format('d') === '01' && ($hasta == $finDeMes || ($hasta == $hoy && $hoy <= $finDeMes))) {
        return ucfirst(MESES[(int) $desde->format('n') - 1]) . ' ' . $desde->format('Y');
    }
    if ($desde->format('m-d') === '01-01' && $hasta->format('Y') === $desde->format('Y')
        && ($hasta->format('m-d') === '12-31' || $hasta == $hoy)) {
        return 'Año ' . $desde->format('Y');
    }
    return 'Del ' . $desde->format('d/m/Y') . ' al ' . $hasta->format('d/m/Y');
}

/** Los atajos de periodo, con su desde y hasta. */
function atajosDeFecha(DateTimeZone $zona, bool $todas): array
{
    $hoy = new DateTimeImmutable('today', $zona);
    $anterior = $hoy->modify('first day of last month');
    return [
        ...($todas ? [['Todas las fechas', '', '']] : []),
        ['Últimos 7 días', $hoy->modify('-6 days')->format('Y-m-d'), $hoy->format('Y-m-d')],
        ['Este mes', $hoy->modify('first day of this month')->format('Y-m-d'), $hoy->format('Y-m-d')],
        ['Mes anterior', $anterior->format('Y-m-d'), $anterior->modify('last day of this month')->format('Y-m-d')],
        ['Este año', $hoy->format('Y') . '-01-01', $hoy->format('Y-m-d')],
    ];
}

function eventosDelRango(DateTimeImmutable $desde, DateTimeImmutable $hasta, array $filtros = []): array
{
    return apiTodo('/attendance-events', [...$filtros,
        'from' => $desde->format(DATE_ATOM), 'to' => $hasta->modify('+1 day')->format(DATE_ATOM)]);
}

function estadoDia(array $dia): array
{
    $clase = match ($dia['estado']) {
        'Falta' => 'error', 'Retardo' => 'aviso', 'Asistió', 'Asistió en descanso' => 'ok', default => 'neutro',
    };
    $texto = $dia['estado'] === 'Retardo' ? "Retardo de {$dia['retardo']} min" : $dia['estado'];
    return celda($texto, null, $clase);
}

function filtrosMarcajes(DateTimeZone $zona): array
{
    [$desde, $hasta, $desdeTexto, $hastaTexto] = rango($zona);
    return [$desde, $hasta, [
        'from' => $desdeTexto, 'to' => $hastaTexto,
        'employeeId' => identifier(input('employeeId')), 'siteId' => identifier(input('siteId')),
        'accion' => array_key_exists(input('accion'), ACCIONES) ? input('accion') : '',
        'incidencias' => input('incidencias') === '1' ? '1' : '',
    ]];
}

function vistaMarcajes(DateTimeZone $zona): array
{
    [$desde, $hasta, $filtros] = filtrosMarcajes($zona);
    $eventos = eventosDelRango($desde, $hasta, ['employeeId' => $filtros['employeeId'], 'siteId' => $filtros['siteId']]);
    $eventos = array_values(array_filter($eventos, fn ($e) => ($filtros['accion'] === '' || $e['type'] === $filtros['accion'])
        && ($filtros['incidencias'] === '' || $e['outcome'] === 'accepted_with_incident')));
    $estado = fn (array $e) => $e['outcome'] === 'accepted_with_incident' ? celda('Con incidencia', null, 'aviso') : celda('Válido', null, 'ok');
    return [
        'titulo' => 'Registro de marcajes', 'filtros' => $filtros, 'periodo' => periodo($desde, $hasta), 'items' => $eventos,
        'fechaItem' => fn ($e) => $e['observedAt'],
        'columnas' => ['Fecha', 'Hora', 'Empleado', 'Sede', 'Acción', 'Medio', 'Estado', ''],
        'ordenes' => [
            fn ($e) => $e['observedAt'],
            fn ($e) => horaDeMarcaje($e, $zona)->format('H:i:s'),
            fn ($e) => nombreEmpleado($e['employeeId']),
            fn ($e) => nombreSede($e['siteId']),
            fn ($e) => etiqueta(ACCIONES, $e['type']),
            fn ($e) => medio($e, true),
            fn ($e) => $e['outcome'],
        ],
        'ordenInicial' => [0, 'desc'],
        'fila' => function (array $e) use ($zona, $filtros, $estado): array {
            $hora = horaDeMarcaje($e, $zona);
            return [
                $hora->format('d/m/Y'), $hora->format('H:i') . otraZona($hora, $zona),
                celda(nombreEmpleado($e['employeeId']), enlace(['vista' => 'empleado', 'employeeId' => $e['employeeId'],
                    'from' => $filtros['from'], 'to' => $filtros['to']])),
                nombreSede($e['siteId']), etiqueta(ACCIONES, $e['type']), medio($e, false), $estado($e),
                celda('Ver detalle', enlace([...$filtros, 'vista' => 'marcaje', 'evento' => $e['id']])),
            ];
        },
        // El archivo es la evidencia: lleva también el número de empleado, la tarjeta y el folio.
        'exportar' => ['Fecha', 'Hora', 'Zona horaria', 'Empleado', 'No. de empleado', 'Sede', 'Acción', 'Medio', 'Estado', 'Folio'],
        'archivo' => function (array $e) use ($zona, $estado): array {
            $hora = horaDeMarcaje($e, $zona);
            return [$hora->format('d/m/Y'), $hora->format('H:i'), zonaLegible($hora->getTimezone()), nombreEmpleado($e['employeeId']), numeroEmpleado($e['employeeId']),
                nombreSede($e['siteId']), etiqueta(ACCIONES, $e['type']), medio($e, true), $estado($e)['texto'], folio($e['id'])];
        },
        'descripcion' => [
            'Filtro de empleado' => $filtros['employeeId'] ? nombreEmpleado($filtros['employeeId']) : 'Todos',
            'Filtro de sede' => $filtros['siteId'] ? nombreSede($filtros['siteId']) : 'Todas',
            'Filtro de acción' => etiqueta(ACCIONES, $filtros['accion']) ?: 'Todas',
            'Sólo con incidencia' => $filtros['incidencias'] ? 'Sí' : 'No',
            'Hora de cada marcaje' => 'La de la sede donde se registró',
        ],
    ];
}

/**
 * Hoy todo marcaje es con tarjeta, en la terminal de la sede o en el teléfono.
 * La tabla dice sólo «Tarjeta»; el detalle y el archivo, cuál y en qué dispositivo.
 */
function medio(array $e, bool $completo): string
{
    $tarjeta = ($e['cardLabel'] ?? '') !== '' ? "Tarjeta {$e['cardLabel']}" : 'Tarjeta';
    return $completo ? $tarjeta . ' · ' . etiqueta(MEDIOS, $e['deviceMode']) : 'Tarjeta';
}

function vistaMarcaje(DateTimeZone $zona): array
{
    [$desde, $hasta, $filtros] = filtrosMarcajes($zona);
    $id = identifier(input('evento'));
    $evento = null;
    foreach (eventosDelRango($desde, $hasta, ['employeeId' => $filtros['employeeId'],
        'siteId' => $filtros['siteId']]) as $candidato) {
        if ($candidato['id'] === $id) {
            $evento = $candidato;
        }
    }
    if ($evento === null) {
        throw new PortalError('El marcaje no está disponible.', 404);
    }
    $observado = horaDeMarcaje($evento, $zona);
    $recibido = local($evento['receivedAt'], $observado->getTimezone());
    $retraso = intdiv((int) $evento['delaySeconds'], 60);
    $incidencias = array_map(fn ($inc) => filaIncidencia(api('/incidents/' . identifier($inc)), $zona, $filtros),
        $evento['incidentIds']);
    return ['titulo' => 'Detalle del marcaje', 'filtros' => $filtros, 'periodo' => periodo($desde, $hasta),
        'detalle' => [
            'Folio' => folio($evento['id']),
            'Fecha y hora del marcaje' => $observado->format('d/m/Y H:i:s'),
            'Recibido por Zenit' => $recibido->format('d/m/Y H:i:s') . ($retraso >= 1 ? " ($retraso min después)" : ''),
            'Empleado' => nombreEmpleado($evento['employeeId']) . (numeroEmpleado($evento['employeeId']) !== ''
                ? ' · No. ' . numeroEmpleado($evento['employeeId']) : ''),
            'Sede' => nombreSede($evento['siteId']),
            'Zona horaria' => zonaLegible($observado->getTimezone()) . ', la de la sede',
            'Acción' => etiqueta(ACCIONES, $evento['type']),
            'Medio' => medio($evento, true),
            'Ubicación' => etiqueta(UBICACIONES, $evento['locationVerdict']),
        ],
        'columnas' => columnasIncidencias(), 'filas' => $incidencias,
    ];
}

function columnasIncidencias(): array
{
    return ['Fecha', 'Empleado', 'Sede', 'Incidencia', 'Estado', 'Decisión', 'Motivo', 'Resolvió', 'Resuelta el'];
}

function columnasArchivoIncidencias(): array
{
    return ['Fecha', 'Empleado', 'No. de empleado', 'Sede', 'Incidencia', 'Estado', 'Decisión', 'Motivo', 'Resolvió', 'Resuelta el'];
}

function archivoIncidencia(array $inc, DateTimeZone $zona): array
{
    $fila = textoDe([filaIncidencia($inc, $zona, [])])[0];
    array_splice($fila, 2, 0, [$inc['employeeExternalId'] ?? '']);
    return $fila;
}

function filaIncidencia(array $inc, DateTimeZone $zona, array $filtros): array
{
    $resolucion = $inc['resolution'] ?? null;
    $ajuste = $resolucion['adjustment'] ?? null;
    $decision = etiqueta(DECISIONES, $resolucion['decision'] ?? null) . ($ajuste ? ' · ' . etiqueta(AJUSTES, $ajuste['kind']) : '');
    $ocurrio = local($inc['occurredAt'] ?? $inc['openedAt'], zonaDeSede($inc['siteId'] ?? null, $zona));
    return [
        $ocurrio->format('d/m/Y H:i') . otraZona($ocurrio, $zona),
        $inc['employeeId'] ? celda($inc['employeeName'] ?: nombreEmpleado($inc['employeeId']), enlace(['vista' => 'empleado',
            'employeeId' => $inc['employeeId'], 'from' => $filtros['from'] ?? null, 'to' => $filtros['to'] ?? null]))
            : celda($inc['employeeName'] ?? 'Persona no registrada'),
        nombreSede($inc['siteId'] ?? null), etiqueta(INCIDENCIAS, $inc['type']),
        celda(etiqueta(ESTADOS_INCIDENCIA, $inc['status']), null, $inc['status'] === 'resolved' ? 'ok' : 'aviso'),
        $decision, $resolucion['reason'] ?? '', $resolucion['resolvedByName'] ?? '',
        $resolucion ? local($resolucion['resolvedAt'], $zona)->format('d/m/Y H:i') : '',
    ];
}

function vistaIncidencias(DateTimeZone $zona): array
{
    [$desde, $hasta, $desdeTexto, $hastaTexto] = rango($zona, true);
    $filtros = [
        'from' => $desdeTexto, 'to' => $hastaTexto,
        'estado' => array_key_exists(input('estado'), ESTADOS_INCIDENCIA) ? input('estado') : '',
        'tipo' => array_key_exists(input('tipo'), INCIDENCIAS) ? input('tipo') : '',
        'siteId' => identifier(input('siteId')),
    ];
    $params = ['status' => $filtros['estado'], 'type' => $filtros['tipo'], 'siteId' => $filtros['siteId'], 'sort' => 'opened'];
    $items = apiTodo('/incidents', $params);
    if ($desde !== null) {
        $items = array_values(array_filter($items, function (array $i) use ($desde, $hasta, $zona): bool {
            $dia = local($i['occurredAt'] ?? $i['openedAt'], $zona)->format('Y-m-d');
            return $dia >= $desde->format('Y-m-d') && $dia <= $hasta->format('Y-m-d');
        }));
    }
    return [
        'titulo' => 'Incidencias y ajustes', 'filtros' => $filtros, 'items' => $items,
        'fechaItem' => fn ($i) => $i['occurredAt'] ?? $i['openedAt'],
        'periodo' => periodo($desde, $hasta), 'periodoOpcional' => true,
        'columnas' => columnasIncidencias(), 'exportar' => columnasArchivoIncidencias(),
        'ordenes' => [
            fn ($i) => $i['occurredAt'] ?? $i['openedAt'],
            fn ($i) => $i['employeeName'] ?? '',
            fn ($i) => nombreSede($i['siteId'] ?? null),
            fn ($i) => etiqueta(INCIDENCIAS, $i['type']),
            fn ($i) => etiqueta(ESTADOS_INCIDENCIA, $i['status']),
            fn ($i) => etiqueta(DECISIONES, $i['resolution']['decision'] ?? null),
            fn ($i) => $i['resolution']['reason'] ?? '',
            fn ($i) => $i['resolution']['resolvedByName'] ?? '',
            fn ($i) => $i['resolution']['resolvedAt'] ?? '',
        ],
        'ordenInicial' => [0, 'desc'],
        'fila' => fn ($inc) => filaIncidencia($inc, $zona, []), 'archivo' => fn ($inc) => archivoIncidencia($inc, $zona),
        'descripcion' => [
            'Filtro de estado' => etiqueta(ESTADOS_INCIDENCIA, $filtros['estado']) ?: 'Todos',
            'Filtro de incidencia' => etiqueta(INCIDENCIAS, $filtros['tipo']) ?: 'Todas',
            'Filtro de sede' => $filtros['siteId'] ? nombreSede($filtros['siteId']) : 'Todas',
        ],
    ];
}

function vistaJornadas(DateTimeZone $zona, string $iniciaEn): array
{
    if (input('agrupar') === 'mes') {
        return vistaJornadasDelMes($zona, $iniciaEn);
    }
    $filtros = [
        'agrupar' => 'semana',
        'semana' => dateFilter(input('semana', (new DateTimeImmutable('today', $zona))->format('Y-m-d')), $zona)->format('Y-m-d'),
        'siteId' => identifier(input('siteId')),
        'employeeId' => identifier(input('employeeId')),
    ];
    // La búsqueda del servidor acota por número de empleado; luego se toma sólo a esa persona.
    $params = ['week' => $filtros['semana'], 'siteId' => $filtros['siteId'],
        'q' => $filtros['employeeId'] ? numeroEmpleado($filtros['employeeId']) : null];
    $inicio = dateFilter(api('/attendance/weeks', array_filter([...$params, 'limit' => 1]))['weekStart'], $zona);
    $fin = $inicio->modify('+6 days');
    $items = apiTodo('/attendance/weeks', $params, 1000);
    if ($filtros['employeeId'] !== '') {
        $items = array_values(array_filter($items, fn ($fila) => $fila['employeeId'] === $filtros['employeeId']));
    }
    // Sólo las filas que se muestran calculan faltas y retardos; los marcajes de la semana se piden una vez.
    $resumen = function (array $fila) use ($inicio, $fin, $zona): array {
        static $porEmpleado = null, $calculados = [];
        if (isset($calculados[$fila['employeeId']])) {
            return $calculados[$fila['employeeId']];
        }
        if ($porEmpleado === null) {
            $porEmpleado = [];
            foreach (eventosDelRango($inicio, $fin) as $evento) {
                $porEmpleado[$evento['employeeId']][] = $evento;
            }
        }
        $empleado = catalogo()['empleados'][$fila['employeeId']] ?? ['currentScheduleId' => $fila['scheduleId']];
        $asignaciones = api('/employees/' . identifier($fila['employeeId']) . '/schedule-assignments')['items'];
        return $calculados[$fila['employeeId']] = resumenAsistencia(asistenciaDiaria($empleado, $asignaciones,
            $porEmpleado[$fila['employeeId']] ?? [], $inicio, $fin, $zona));
    };
    $cifras = function (array $fila, array $r): array {
        $t = $fila['totals'];
        return [
            (string) ($fila['workedDays'] ?? $r['asistidos']),
            celda((string) $r['faltas'], null, $r['faltas'] ? 'error' : null),
            celda($r['retardos'] ? "{$r['retardos']} ({$r['minutosRetardo']} min)" : '0', null, $r['retardos'] ? 'aviso' : null),
            horas($t['workedMinutes']), horas($t['ordinaryMinutes']),
            celda(horas($t['overtimeMinutes']), null, $t['overtimeMinutes'] ? 'aviso' : null),
            (string) count($fila['openIncidents']),
            etiqueta(CIERRES, $fila['closure']['status'] ?? null) ?: 'Sin cerrar',
        ];
    };
    $columnas = ['Días trabajados', 'Faltas*', 'Retardos*', 'Horas trabajadas', 'Ordinarias', 'Extra', 'Incidencias abiertas', 'Cierre'];
    return [
        'titulo' => 'Jornadas de la semana', 'filtros' => $filtros, 'items' => $items,
        'periodo' => periodo($inicio, $fin), 'calculoFaltas' => true,
        'columnas' => ['Empleado', 'Sede', ...$columnas],
        // Ordenar por faltas o retardos calcula el resumen de todas las personas de la semana.
        'ordenes' => [
            fn ($f) => $f['displayName'],
            fn ($f) => nombreSede($f['siteId']),
            fn ($f) => $f['workedDays'] ?? $resumen($f)['asistidos'],
            fn ($f) => $resumen($f)['faltas'],
            fn ($f) => $resumen($f)['minutosRetardo'],
            fn ($f) => $f['totals']['workedMinutes'],
            fn ($f) => $f['totals']['ordinaryMinutes'],
            fn ($f) => $f['totals']['overtimeMinutes'],
            fn ($f) => count($f['openIncidents']),
            fn ($f) => etiqueta(CIERRES, $f['closure']['status'] ?? null) ?: 'Sin cerrar',
        ],
        'ordenInicial' => [0, 'asc'],
        'fila' => fn (array $fila) => [
            celda($fila['displayName'], enlace(['vista' => 'empleado', 'employeeId' => $fila['employeeId'],
                'from' => $inicio->format('Y-m-d'), 'to' => $fin->format('Y-m-d')])),
            nombreSede($fila['siteId']), ...$cifras($fila, $resumen($fila)),
        ],
        'exportar' => ['Empleado', 'No. de empleado', 'Sede', ...$columnas],
        'archivo' => fn (array $fila) => textoDe([[$fila['displayName'], $fila['externalId'], nombreSede($fila['siteId']),
            ...$cifras($fila, $resumen($fila))]])[0],
        'descripcion' => ['Filtro de sede' => $filtros['siteId'] ? nombreSede($filtros['siteId']) : 'Todas',
            'Filtro de empleado' => $filtros['employeeId'] ? nombreEmpleado($filtros['employeeId']) : 'Todos'],
    ];
}

/**
 * El mes por persona: días, faltas y retardos contra su horario, horas de los días
 * del mes, incidencias que ocurrieron en él y cuántas de sus semanas están cerradas.
 * Como en la semana, sólo se calculan las personas que se muestran.
 */
function vistaJornadasDelMes(DateTimeZone $zona, string $iniciaEn): array
{
    $hoy = new DateTimeImmutable('today', $zona);
    $inicio = dateFilter(input('from', $hoy->modify('first day of this month')->format('Y-m-d')), $zona)->modify('first day of this month');
    $fin = min($inicio->modify('last day of this month'), $hoy);
    $filtros = ['agrupar' => 'mes', 'from' => $inicio->format('Y-m-d'), 'to' => $fin->format('Y-m-d'),
        'siteId' => identifier(input('siteId')), 'employeeId' => identifier(input('employeeId'))];
    // Quienes trabajaron en la empresa en algún día del mes.
    $items = array_values(array_filter(catalogo()['empleados'], fn (array $e) =>
        ($filtros['siteId'] === '' || $e['siteId'] === $filtros['siteId'])
        && ($filtros['employeeId'] === '' || $e['id'] === $filtros['employeeId'])
        && ($e['employmentStart'] === null || $e['employmentStart'] <= $fin->format('Y-m-d'))
        && ($e['employmentEnd'] === null || $e['employmentEnd'] >= $inicio->format('Y-m-d'))));
    $resumen = function (array $empleado) use ($inicio, $fin, $zona, $iniciaEn): array {
        static $calculados = [], $porEmpleado = null, $incidencias = null;
        if (isset($calculados[$empleado['id']])) {
            return $calculados[$empleado['id']];
        }
        if ($porEmpleado === null) {
            $porEmpleado = [];
            foreach (eventosDelRango($inicio, $fin) as $evento) {
                $porEmpleado[$evento['employeeId']][] = $evento;
            }
            $incidencias = [];
            foreach (apiTodo('/incidents') as $inc) {
                $dia = local($inc['occurredAt'] ?? $inc['openedAt'], $zona)->format('Y-m-d');
                if ($dia >= $inicio->format('Y-m-d') && $dia <= $fin->format('Y-m-d') && $inc['employeeId']) {
                    $incidencias[$inc['employeeId']][] = $inc;
                }
            }
        }
        $id = identifier($empleado['id']);
        $asignaciones = api("/employees/$id/schedule-assignments")['items'];
        $r = resumenAsistencia(asistenciaDiaria($empleado, $asignaciones, $porEmpleado[$id] ?? [], $inicio, $fin, $zona));
        $minutos = ['workedMinutes' => 0, 'ordinaryMinutes' => 0, 'overtimeMinutes' => 0];
        $semanas = $cerradas = 0;
        foreach (semanasDelRango($inicio, $fin, $iniciaEn) as $lunes) {
            $semana = api("/employees/$id/attendance", ['week' => $lunes->format('Y-m-d')]);
            foreach ($semana['days'] ?? [] as $dia) {
                if ($dia['date'] >= $inicio->format('Y-m-d') && $dia['date'] <= $fin->format('Y-m-d')) {
                    foreach ($minutos as $campo => $valor) {
                        $minutos[$campo] = $valor + $dia[$campo];
                    }
                }
            }
            $semanas++;
            $cerradas += ($semana['closure']['status'] ?? null) === 'closed' ? 1 : 0;
        }
        $propias = $incidencias[$id] ?? [];
        return $calculados[$id] = [...$r, ...$minutos, 'semanas' => $semanas, 'cerradas' => $cerradas,
            'incidencias' => count($propias), 'abiertas' => count(array_filter($propias, fn ($i) => $i['status'] === 'open'))];
    };
    $cifras = fn (array $r) => [
        (string) $r['asistidos'],
        celda((string) $r['faltas'], null, $r['faltas'] ? 'error' : null),
        celda($r['retardos'] ? "{$r['retardos']} ({$r['minutosRetardo']} min)" : '0', null, $r['retardos'] ? 'aviso' : null),
        horas($r['workedMinutes']), horas($r['ordinaryMinutes']),
        celda(horas($r['overtimeMinutes']), null, $r['overtimeMinutes'] ? 'aviso' : null),
        celda($r['incidencias'] . ($r['abiertas'] ? " ({$r['abiertas']} abiertas)" : ''), null, $r['abiertas'] ? 'aviso' : null),
        "{$r['cerradas']} de {$r['semanas']}",
    ];
    $columnas = ['Días trabajados', 'Faltas*', 'Retardos*', 'Horas trabajadas', 'Ordinarias', 'Extra', 'Incidencias', 'Semanas cerradas'];
    return [
        'titulo' => 'Jornadas del mes', 'filtros' => $filtros, 'items' => $items, 'periodo' => periodo($inicio, $fin),
        'calculoFaltas' => true,
        'columnas' => ['Empleado', 'Sede', ...$columnas],
        'ordenes' => [
            fn ($e) => $e['displayName'], fn ($e) => nombreSede($e['siteId']),
            fn ($e) => $resumen($e)['asistidos'], fn ($e) => $resumen($e)['faltas'], fn ($e) => $resumen($e)['minutosRetardo'],
            fn ($e) => $resumen($e)['workedMinutes'], fn ($e) => $resumen($e)['ordinaryMinutes'], fn ($e) => $resumen($e)['overtimeMinutes'],
            fn ($e) => $resumen($e)['incidencias'], fn ($e) => $resumen($e)['cerradas'],
        ],
        'ordenInicial' => [0, 'asc'],
        'fila' => fn (array $e) => [
            celda($e['displayName'], enlace(['vista' => 'empleado', 'employeeId' => $e['id'],
                'from' => $inicio->format('Y-m-d'), 'to' => $fin->format('Y-m-d')])),
            nombreSede($e['siteId']), ...$cifras($resumen($e)),
        ],
        'exportar' => ['Empleado', 'No. de empleado', 'Sede', ...$columnas],
        'archivo' => fn (array $e) => textoDe([[$e['displayName'], $e['externalId'], nombreSede($e['siteId']), ...$cifras($resumen($e))]])[0],
        'descripcion' => ['Filtro de sede' => $filtros['siteId'] ? nombreSede($filtros['siteId']) : 'Todas',
            'Filtro de empleado' => $filtros['employeeId'] ? nombreEmpleado($filtros['employeeId']) : 'Todos'],
    ];
}

function vistaEmpleado(DateTimeZone $zona, string $iniciaEn): array
{
    $id = identifier(input('employeeId'));
    $empleado = catalogo()['empleados'][$id] ?? null;
    if ($id === '' || $empleado === null) {
        throw new PortalError('El empleado no está disponible.', 404);
    }
    [$desde, $hasta, $desdeTexto, $hastaTexto] = rango($zona);
    $filtros = ['employeeId' => $id, 'from' => $desdeTexto, 'to' => $hastaTexto];
    $asignaciones = api("/employees/$id/schedule-assignments")['items'];
    $eventos = eventosDelRango($desde, $hasta, ['employeeId' => $id]);
    $dias = asistenciaDiaria($empleado, $asignaciones, $eventos, $desde, $hasta, $zona);
    $horasPorDia = [];
    $semanas = [];
    foreach (semanasDelRango($desde, $hasta, $iniciaEn) as $inicio) {
        $semana = api("/employees/$id/attendance", ['week' => $inicio->format('Y-m-d')]);
        foreach ($semana['days'] ?? [] as $dia) {
            $horasPorDia[$dia['date']] = $dia;
        }
        $acuse = $semana['acknowledgement'] ?? null;
        $semanas[] = [
            'Semana del ' . $inicio->format('d/m/Y') . ' al ' . $inicio->modify('+6 days')->format('d/m/Y'),
            horas($semana['totals']['workedMinutes']), horas($semana['totals']['ordinaryMinutes']),
            celda(horas($semana['totals']['overtimeMinutes']), null, $semana['totals']['overtimeMinutes'] ? 'aviso' : null),
            etiqueta(CIERRES, $semana['closure']['status'] ?? null) ?: 'Sin cerrar',
            $acuse ? celda(etiqueta(ACUSES, $acuse['type']) . ($acuse['note'] ? ": {$acuse['note']}" : ''), null,
                $acuse['type'] === 'objected' ? 'aviso' : 'ok') : 'Sin acuse',
        ];
    }
    $trabajado = $extra = 0;
    $filas = array_map(function (array $dia) use ($horasPorDia, &$trabajado, &$extra): array {
        $horasDia = $horasPorDia[$dia['fecha']] ?? null;
        $trabajado += $horasDia['workedMinutes'] ?? 0;
        $extra += $horasDia['overtimeMinutes'] ?? 0;
        return [
            DateTimeImmutable::createFromFormat('!Y-m-d', $dia['fecha'])->format('d/m/Y'), $dia['dia'], $dia['horario'],
            $dia['entrada'], $dia['salida'], horas($horasDia['workedMinutes'] ?? null),
            horas($horasDia['overtimeMinutes'] ?? null) ?: '', estadoDia($dia),
        ];
    }, $dias);
    $idsIncidencias = array_slice(array_values(array_unique(array_merge(...array_column($eventos, 'incidentIds') ?: [[]]))), 0, 100);
    $incidencias = array_map(fn ($inc) => api('/incidents/' . identifier($inc)), $idsIncidencias);
    $resumen = resumenAsistencia($dias);
    $abiertas = count(array_filter($incidencias, fn ($inc) => $inc['status'] === 'open'));
    return [
        'titulo' => $empleado['displayName'], 'filtros' => $filtros, 'periodo' => periodo($desde, $hasta),
        'ficha' => [
            'No. de empleado' => $empleado['externalId'], 'Sede' => nombreSede($empleado['siteId']),
            'Fecha de ingreso' => $empleado['employmentStart']
                ? DateTimeImmutable::createFromFormat('!Y-m-d', $empleado['employmentStart'])->format('d/m/Y') : 'Sin registrar',
            'Situación' => $empleado['status'] === 'active' ? 'Activo' : 'Baja'
                . ($empleado['employmentEnd'] ? ' desde ' . DateTimeImmutable::createFromFormat('!Y-m-d', $empleado['employmentEnd'])->format('d/m/Y') : ''),
        ],
        'cifras' => [
            ['Días asistidos', (string) $resumen['asistidos'], null],
            ['Faltas*', (string) $resumen['faltas'], $resumen['faltas'] ? 'error' : null],
            ['Retardos*', $resumen['retardos'] . ($resumen['retardos'] ? " · {$resumen['minutosRetardo']} min" : ''), $resumen['retardos'] ? 'aviso' : null],
            ['Horas trabajadas', horas($trabajado), null],
            ['Horas extra', horas($extra), $extra ? 'aviso' : null],
            ['Incidencias', count($incidencias) . ($abiertas ? " · $abiertas abiertas" : ''), $abiertas ? 'aviso' : null],
        ],
        'columnas' => ['Fecha', 'Día', 'Horario', 'Entrada', 'Salida', 'Horas trabajadas', 'Extra', 'Asistencia*'],
        'exportar' => ['Fecha', 'Día', 'Horario', 'Entrada', 'Salida', 'Horas trabajadas', 'Extra', 'Asistencia*'],
        'filas' => $filas, 'calculoFaltas' => true,
        'semanas' => $semanas,
        'incidencias' => array_map(fn ($inc) => filaIncidencia($inc, $zona, $filtros), $incidencias),
        'descripcion' => [
            'Empleado' => $empleado['displayName'] . ' · No. ' . $empleado['externalId'],
            'Sede' => nombreSede($empleado['siteId']),
            'Días asistidos' => (string) $resumen['asistidos'], 'Faltas' => (string) $resumen['faltas'],
            'Retardos' => "{$resumen['retardos']} ({$resumen['minutosRetardo']} min)",
            'Horas trabajadas' => horas($trabajado), 'Horas extra' => horas($extra),
        ],
    ];
}
