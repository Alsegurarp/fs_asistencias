<?php
declare(strict_types=1);

// Lo que el portal muestra a un auditor: textos en español, nombres en lugar
// de identificadores y el cálculo de faltas y retardos contra el horario.

/** Minutos después de la hora de entrada que todavía no cuentan como retardo. */
const TOLERANCIA_RETARDO = 10;
/** Días que abarca como máximo una consulta por rango: un año completo. */
const DIAS_MAXIMOS = 366;
/** Registros que reúne como máximo una consulta antes de pedir que se acote (Error 732). */
const REGISTROS_MAXIMOS = 20000;
const MESES = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre',
    'noviembre', 'diciembre'];
/** Filas por página que se pueden elegir; la primera es la inicial. */
const TAMANOS_DE_PAGINA = [10, 25, 50, 100];

// Los mismos nombres que el portal de Zenit (web/src/incidentModel.ts), para que un caso se llame igual en ambos.
const ACCIONES = [
    'clock_in' => 'Entrada', 'clock_out' => 'Salida',
    'break_start' => 'Inicio de descanso', 'break_end' => 'Fin de descanso',
];
const MEDIOS = ['terminal' => 'Terminal de la sede', 'personal' => 'Teléfono personal'];
const UBICACIONES = [
    'inside' => 'Dentro de la sede', 'outside' => 'Fuera de la sede', 'inconclusive' => 'No concluyente',
    'not_evaluated' => 'Sin evaluar', 'device_site' => 'Terminal de la sede',
];
const INCIDENCIAS = [
    'duplicate' => 'Lectura duplicada', 'missing_pair' => 'Marcaje faltante', 'outside_window' => 'Fuera de ventana',
    'location_inconclusive' => 'Ubicación inconclusa', 'clock_anomaly' => 'Anomalía de reloj',
    'foreign_site' => 'Fuera de sede', 'late_sync' => 'Sincronización tardía',
];
const ESTADOS_INCIDENCIA = ['open' => 'Abierta', 'resolved' => 'Resuelta'];
const DECISIONES = ['justified' => 'Justificada', 'confirmed' => 'Confirmada', 'adjusted' => 'Ajustada'];
const AJUSTES = [
    'add_event' => 'Se agregó un marcaje', 'exclude_event' => 'Se excluyó un marcaje',
    'retype_event' => 'Se cambió el tipo de marcaje',
];
const CIERRES = ['closed' => 'Cerrada', 'reopened' => 'Reabierta'];
const ACUSES = ['agreed' => 'Conforme', 'objected' => 'Con objeción'];
const DIAS_SEMANA = [
    'monday' => 'Lunes', 'tuesday' => 'Martes', 'wednesday' => 'Miércoles', 'thursday' => 'Jueves',
    'friday' => 'Viernes', 'saturday' => 'Sábado', 'sunday' => 'Domingo',
];

const ZONAS = [
    'America/Mexico_City' => 'Tiempo del centro de México', 'America/Monterrey' => 'Tiempo del centro de México',
    'America/Merida' => 'Tiempo del centro de México', 'America/Cancun' => 'Tiempo del sureste de México',
    'America/Mazatlan' => 'Tiempo del Pacífico mexicano', 'America/Hermosillo' => 'Tiempo de Sonora',
    'America/Tijuana' => 'Tiempo del noroeste de México', 'America/Chihuahua' => 'Tiempo del centro de México',
];

/** El nombre de la zona horaria que entiende una persona. */
function zonaLegible(DateTimeZone $zona): string
{
    return ZONAS[$zona->getName()] ?? $zona->getName();
}

function etiqueta(array $textos, ?string $valor): string
{
    return $valor === null || $valor === '' ? '' : ($textos[$valor] ?? $valor);
}

/** Un valor para comparar: los números quedan como números y los textos sin acentos ni mayúsculas. */
function claveDeOrden(mixed $valor): int|float|string
{
    if (is_int($valor) || is_float($valor)) {
        return $valor;
    }
    return strtr(mb_strtolower((string) $valor), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n~']);
}

/** Ordena por el valor que da $clave. El orden de PHP es estable: los empates conservan el orden previo. */
function ordenar(array &$items, callable $clave, string $direccion): void
{
    $claves = array_map(fn ($item) => claveDeOrden($clave($item)), $items);
    $posiciones = array_keys($items);
    usort($posiciones, function ($a, $b) use ($claves, $direccion): int {
        $comparacion = $claves[$a] <=> $claves[$b];
        return $direccion === 'desc' ? -$comparacion : $comparacion;
    });
    $items = array_map(fn ($posicion) => $items[$posicion], $posiciones);
}

/** Todas las páginas de un listado. Un listado mayor que $tope pide acotar los filtros. */
function apiTodo(string $ruta, array $params = [], int $tope = REGISTROS_MAXIMOS): array
{
    $items = [];
    $cursor = null;
    do {
        $pagina = api($ruta, array_filter([...$params, 'limit' => 200, 'cursor' => $cursor], fn ($v) => $v !== null && $v !== ''));
        array_push($items, ...$pagina['items']);
        if (count($items) > $tope) {
            throw new PortalError('La consulta reúne demasiados registros. Acota el periodo, el empleado o la sede.', 400, 732);
        }
        $cursor = $pagina['nextCursor'] ?? null;
    } while ($cursor !== null);
    return $items;
}

/**
 * Los meses («2025-02») con al menos un marcaje, desde el alta de la empresa,
 * para el empleado o la sede que se filtran. Pregunta un registro por mes; los
 * meses ya cerrados se recuerdan en la sesión y sólo el actual se vuelve a consultar.
 */
function mesesConRegistros(DateTimeZone $zona, ?string $alta, string $empleado = '', string $sede = ''): array
{
    $actual = new DateTimeImmutable('first day of this month', $zona);
    $mes = $alta ? DateTimeImmutable::createFromFormat('!Y-m-d', "$alta-01", $zona) : $actual;
    $recordados = &$_SESSION['mesesConRegistros']["$empleado|$sede"];
    $recordados ??= [];
    $meses = [];
    for (; $mes <= $actual; $mes = $mes->modify('+1 month')) {
        $clave = $mes->format('Y-m');
        if (!isset($recordados[$clave]) || $mes == $actual) {
            $recordados[$clave] = api('/attendance-events', array_filter([
                'from' => $mes->format(DATE_ATOM), 'to' => $mes->modify('+1 month')->format(DATE_ATOM),
                'employeeId' => $empleado, 'siteId' => $sede, 'limit' => 1,
            ]))['items'] !== [];
        }
        if ($recordados[$clave]) {
            $meses[] = $clave;
        }
    }
    return $meses;
}

/** Empleados, sedes y horarios de la empresa, una vez por petición. */
function catalogo(): array
{
    static $catalogo = null;
    if ($catalogo === null) {
        $porId = fn (array $items) => array_column($items, null, 'id');
        $catalogo = [
            'empleados' => $porId(apiTodo('/employees')),
            'sedes' => $porId(apiTodo('/sites')),
            'horarios' => $porId(apiTodo('/schedules')),
        ];
        uasort($catalogo['empleados'], fn ($a, $b) => strcoll($a['displayName'], $b['displayName']));
        uasort($catalogo['sedes'], fn ($a, $b) => strcoll($a['name'], $b['name']));
    }
    return $catalogo;
}

function nombreEmpleado(?string $id): string
{
    $empleado = catalogo()['empleados'][$id ?? ''] ?? null;
    return $empleado ? $empleado['displayName'] : 'Persona no registrada';
}

function numeroEmpleado(?string $id): string
{
    return catalogo()['empleados'][$id ?? '']['externalId'] ?? '';
}

function nombreSede(?string $id): string
{
    return $id === null || $id === '' ? 'Sin sede' : (catalogo()['sedes'][$id]['name'] ?? 'Sede no registrada');
}

function local(string $instante, DateTimeZone $zona): DateTimeImmutable
{
    return (new DateTimeImmutable($instante))->setTimezone($zona);
}

/** La zona de la sede; sin sede o con una zona que no se reconoce, la de la empresa. */
function zonaDeSede(?string $id, DateTimeZone $empresa): DateTimeZone
{
    $nombre = $id === null || $id === '' ? null : (catalogo()['sedes'][$id]['timeZone'] ?? null);
    try {
        return $nombre ? new DateTimeZone($nombre) : $empresa;
    } catch (Exception) {
        return $empresa;
    }
}

/** Un marcaje en la hora de la sede donde se registró, que es la hora que vivió la persona. */
function horaDeMarcaje(array $evento, DateTimeZone $empresa): DateTimeImmutable
{
    return local($evento['observedAt'], zonaDeSede($evento['siteId'] ?? null, $empresa));
}

/** « (Tiempo del noroeste de México)» si esa hora no coincide con la de la empresa; si coincide, nada. */
function otraZona(DateTimeImmutable $hora, DateTimeZone $empresa): string
{
    return $hora->getOffset() === $hora->setTimezone($empresa)->getOffset() ? '' : ' (' . zonaLegible($hora->getTimezone()) . ')';
}

/** 125 → «2:05 h». */
function horas(?int $minutos): string
{
    if ($minutos === null) {
        return '';
    }
    return sprintf('%d:%02d h', intdiv($minutos, 60), $minutos % 60);
}

/** Folio corto con el que el auditor puede citar un marcaje. */
function folio(string $id): string
{
    // El final del identificador es la parte aleatoria, también en los que empiezan por la hora.
    return strtoupper(substr(str_replace('-', '', $id), -8));
}

/** El horario vigente de un empleado en una fecha, según sus asignaciones. */
function horarioDelDia(array $empleado, array $asignaciones, DateTimeImmutable $dia): ?array
{
    $fecha = $dia->format('Y-m-d');
    $horarioId = null;
    foreach ($asignaciones as $asignacion) {
        if ($asignacion['validFrom'] <= $fecha && ($asignacion['validTo'] === null || $fecha <= $asignacion['validTo'])) {
            $horarioId = $asignacion['scheduleId'];
        }
    }
    if ($horarioId === null && $asignaciones === []) {
        $horarioId = $empleado['currentScheduleId'] ?? null;
    }
    $horario = catalogo()['horarios'][$horarioId ?? ''] ?? null;
    if ($horario === null) {
        return null;
    }
    $nombre = strtolower($dia->format('l'));
    foreach ($horario['days'] as $turno) {
        if ($turno['dayOfWeek'] === $nombre) {
            return ['horario' => $horario['name'], 'entrada' => substr($turno['startTime'], 0, 5), 'salida' => substr($turno['endTime'], 0, 5)];
        }
    }
    return ['horario' => $horario['name'], 'entrada' => null, 'salida' => null];
}

/** Horas que puede durar una jornada: una salida más lejana ya no es de la entrada anterior. */
const HORAS_DE_JORNADA = 18;

/**
 * Agrupa los marcajes de una persona por jornada. Un turno que cruza la medianoche
 * cuenta en el día en que empezó, como en Zenit: la salida, la comida y el fin de
 * comida pertenecen a la última entrada si ocurren dentro de HORAS_DE_JORNADA.
 */
function porJornada(array $eventos, DateTimeZone $zona): array
{
    usort($eventos, fn ($a, $b) => strcmp($a['observedAt'], $b['observedAt']));
    $jornadas = [];
    $entrada = null;
    foreach ($eventos as $evento) {
        $momento = local($evento['observedAt'], $zona);
        if ($evento['type'] === 'clock_in') {
            $entrada = $momento;
        }
        $dentro = $entrada !== null && $momento->getTimestamp() - $entrada->getTimestamp() <= HORAS_DE_JORNADA * 3600;
        $jornadas[($dentro ? $entrada : $momento)->format('Y-m-d')][] = $evento;
    }
    return $jornadas;
}

/**
 * Día por día de un empleado: horario, primera entrada, última salida y si
 * asistió, llegó tarde o faltó. Las faltas y los retardos se calculan aquí
 * contra el horario asignado; Zenit todavía no los registra.
 */
function asistenciaDiaria(array $empleado, array $asignaciones, array $eventos, DateTimeImmutable $desde,
    DateTimeImmutable $hasta, DateTimeZone $zona): array
{
    $porDia = [];
    foreach (porJornada($eventos, $zona) as $dia => $marcas) {
        $porDia[$dia] = $marcas;
    }
    $ahora = new DateTimeImmutable('now', $zona);
    $ingreso = $empleado['employmentStart'] ?? null;
    $baja = $empleado['employmentEnd'] ?? null;
    $dias = [];
    for ($dia = $desde; $dia <= $hasta && $dia <= $ahora; $dia = $dia->modify('+1 day')) {
        $fecha = $dia->format('Y-m-d');
        if (($ingreso && $fecha < $ingreso) || ($baja && $fecha > $baja)) {
            continue;
        }
        $marcas = $porDia[$fecha] ?? [];
        usort($marcas, fn ($a, $b) => strcmp($a['observedAt'], $b['observedAt']));
        $entradas = array_values(array_filter($marcas, fn ($m) => $m['type'] === 'clock_in'));
        $salidas = array_values(array_filter($marcas, fn ($m) => $m['type'] === 'clock_out'));
        $entrada = $entradas ? local($entradas[0]['observedAt'], $zona) : null;
        $salida = $salidas ? local(end($salidas)['observedAt'], $zona) : null;
        $turno = horarioDelDia($empleado, $asignaciones, $dia);
        $retardo = 0;
        if ($turno === null) {
            $estado = $marcas ? 'Asistió' : 'Sin horario asignado';
        } elseif ($turno['entrada'] === null) {
            $estado = $marcas ? 'Asistió en descanso' : 'Descanso';
        } else {
            $inicio = new DateTimeImmutable("$fecha {$turno['entrada']}", $zona);
            if ($entrada === null) {
                $estado = $ahora < $inicio->modify('+' . TOLERANCIA_RETARDO . ' minutes') ? 'Pendiente' : 'Falta';
            } else {
                $minutos = intdiv($entrada->getTimestamp() - $inicio->getTimestamp(), 60);
                $retardo = $minutos > TOLERANCIA_RETARDO ? $minutos : 0;
                $estado = $retardo ? 'Retardo' : 'Asistió';
            }
        }
        $dias[] = [
            'fecha' => $fecha,
            'dia' => DIAS_SEMANA[strtolower($dia->format('l'))],
            'horario' => $turno && $turno['entrada'] ? "{$turno['entrada']}–{$turno['salida']}" : ($turno ? 'Descanso' : 'Sin horario'),
            'entrada' => $entrada?->format('H:i') ?? '',
            'salida' => $salida?->format('H:i') ?? '',
            'estado' => $estado,
            'retardo' => $retardo,
        ];
    }
    return $dias;
}

/** Faltas, retardos y días asistidos de una lista de días. */
function resumenAsistencia(array $dias): array
{
    $contar = fn (array $estados) => count(array_filter($dias, fn ($d) => in_array($d['estado'], $estados, true)));
    return [
        'asistidos' => $contar(['Asistió', 'Retardo', 'Asistió en descanso']),
        'faltas' => $contar(['Falta']),
        'retardos' => $contar(['Retardo']),
        'minutosRetardo' => array_sum(array_column($dias, 'retardo')),
    ];
}

/** Las fechas de inicio de cada semana de la empresa que toca el rango. */
function semanasDelRango(DateTimeImmutable $desde, DateTimeImmutable $hasta, string $iniciaEn): array
{
    $orden = array_keys(DIAS_SEMANA);
    $atras = (array_search(strtolower($desde->format('l')), $orden, true) - array_search($iniciaEn, $orden, true) + 7) % 7;
    $semanas = [];
    for ($inicio = $desde->modify("-$atras days"); $inicio <= $hasta; $inicio = $inicio->modify('+7 days')) {
        $semanas[] = $inicio;
    }
    return $semanas;
}

/** Descarga una tabla como CSV o PDF con el encabezado de la auditoría. */
function descargar(string $formato, string $titulo, array $encabezado, array $columnas, array $filas, string $archivo): never
{
    $encabezado['Total de registros'] = (string) count($filas);
    if ($formato === 'csv') {
        header('Content-Type: text/csv; charset=UTF-8');
        header("Content-Disposition: attachment; filename=\"$archivo.csv\"");
        $salida = fopen('php://output', 'wb');
        // La marca de orden de bytes hace que Excel lea bien los acentos.
        fwrite($salida, "\xEF\xBB\xBF");
        $seguro = fn (array $fila) => array_map(fn ($valor) => preg_match('/^[\x00-\x20]*[=+@-]|^[\t\r\n]/', (string) $valor)
            ? "'" . $valor : (string) $valor, $fila);
        fputcsv($salida, [$titulo], ',', '"', '');
        foreach ($encabezado as $campo => $valor) {
            fputcsv($salida, $seguro([$campo, $valor]), ',', '"', '');
        }
        fputcsv($salida, [], ',', '"', '');
        fputcsv($salida, $columnas, ',', '"', '');
        foreach ($filas as $fila) {
            fputcsv($salida, $seguro($fila), ',', '"', '');
        }
        exit;
    }
    $autoload = __DIR__ . '/../vendor/autoload.php';
    if (!is_file($autoload)) {
        throw new PortalError('La descarga PDF requiere instalar las dependencias del portal.', 503);
    }
    require_once $autoload;
    require_once __DIR__ . '/pdf.php';
    $pdf = new ReportePdf();
    // En UTF-8 directo: así FPDF 1.8.2 no usa utf8_encode(), obsoleta desde PHP 8.2.
    $pdf->SetTitle($titulo, true);
    $pdf->SetCreator('Zenit', true);
    $pdf->reporte($titulo, $encabezado, $columnas, $filas);
    $contenido = $pdf->Output('S');
    header('Content-Type: application/pdf');
    header("Content-Disposition: attachment; filename=\"$archivo.pdf\"");
    header('Content-Length: ' . strlen($contenido));
    header('X-Zenit-Registros: ' . count($filas));
    echo $contenido;
    exit;
}
