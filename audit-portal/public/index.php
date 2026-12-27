<?php
declare(strict_types=1);

require __DIR__ . '/../src/zenit.php';
require __DIR__ . '/../src/auditoria.php';
require __DIR__ . '/../src/vistas.php';
require __DIR__ . '/../src/bitacora.php';

header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');
$issuerHost = parse_url(getenv('ZENIT_ISSUER') ?: '', PHP_URL_HOST);
$issuerPort = parse_url(getenv('ZENIT_ISSUER') ?: '', PHP_URL_PORT);
$identityOrigin = is_string($issuerHost) && preg_match('/^[a-zA-Z0-9.-]+$/D', $issuerHost)
    ? ' https://' . $issuerHost . ($issuerPort ? ':' . $issuerPort : '') : '';
header("Content-Security-Policy: default-src 'none'; style-src 'self'; script-src 'self'; img-src 'self'; connect-src 'self'; form-action 'self'$identityOrigin; frame-ancestors 'none'; base-uri 'none'");
session_name('__Host-zenit-audit');
session_start([
    'use_strict_mode' => true,
    'cookie_secure' => true,
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'cookie_path' => '/',
]);
setlocale(LC_COLLATE, 'es_MX.UTF-8', 'es_ES.UTF-8', 'C.UTF-8');

$me = $errorCode = $datos = null;
$vista = 'marcajes';
$iniciaEn = 'monday';
$altaEmpresa = null;
$paginado = null;
$dossierUrl = null;
$empresas = [];
$eligiendo = false;

try {
    $action = input('action');
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        if ($action === 'invite') {
            $invitation = $_POST['token'] ?? null;
            if (!is_string($invitation) || !preg_match('/^[A-Za-z0-9_-]{43}$/D', $invitation)) {
                throw new PortalError('La invitación no es válida. Pide un enlace nuevo a la empresa.', 404, 713);
            }
            startLogin($invitation);
        }
        $csrf = $_POST['csrf'] ?? null;
        if ($action !== 'logout' || !is_string($csrf) || !isset($_SESSION['logout'])
            || !hash_equals($_SESSION['logout'], $csrf)) {
            throw new PortalError('Solicitud inválida.', 400);
        }
        $_SESSION = [];
        session_destroy();
        redirect(keycloak('logout') . '?' . query([
            'client_id' => setting('ZENIT_CLIENT_ID'),
            'post_logout_redirect_uri' => secureUrl('ZENIT_PORTAL_URL') . '/',
        ]));
    }
    if ($action === 'login') {
        startLogin();
    }
    if ($action === 'callback') {
        completeLogin();
    }
    if (isset($_SESSION['access_token'])) {
        $me = api('/me');
        $empresas = array_column($me['auditTenants'] ?? [], 'name', 'id');
        // Una empresa elegida que ya no se audita (acceso revocado) se olvida.
        if (isset($_SESSION['empresa']) && !isset($empresas[$_SESSION['empresa']])) {
            elegirEmpresa(null);
            $me = api('/me');
            $empresas = array_column($me['auditTenants'] ?? [], 'name', 'id');
        }
        if ($action === 'empresa') {
            $id = input('id');
            if (!isset($empresas[$id])) {
                throw new PortalError('Esa empresa no está disponible para esta cuenta.', 404);
            }
            elegirEmpresa($id);
            redirect(secureUrl('ZENIT_PORTAL_URL') . '/');
        }
        $eligiendo = count($empresas) > 1 && (!isset($_SESSION['empresa']) || $action === 'empresas');
    }
    if (isset($_SESSION['access_token']) && !$eligiendo) {
        if (($me['access'] ?? '') !== 'active' || !isset($me['tenant'])
            || !in_array('auditor', $me['roles'] ?? [], true)) {
            throw new PortalError('Esta cuenta requiere un acceso de auditoría vigente.', 403);
        }
        $zona = new DateTimeZone($me['tenant']['timeZone']);
        // Cada empresa decide en qué día empieza su semana; el calendario y los concentrados lo respetan.
        $empresa = api('/tenant');
        $iniciaEn = $empresa['weekStartsOn'] ?? 'monday';
        // Los meses que se pueden elegir empiezan en el mes en que la empresa llegó a Zenit.
        $altaEmpresa = isset($empresa['createdAt']) ? local($empresa['createdAt'], $zona)->format('Y-m') : null;
        $vista = input('vista', 'marcajes');
        if (!in_array($vista, VISTAS, true)) {
            throw new PortalError('Vista inválida.', 400);
        }
        $formato = input('descargar');
        $todo = in_array($formato, ['csv', 'pdf'], true);
        $datos = match ($vista) {
            'marcajes' => vistaMarcajes($zona),
            'marcaje' => vistaMarcaje($zona),
            'jornadas' => vistaJornadas($zona, $iniciaEn),
            'bitacora' => vistaBitacora($zona),
            'incidencias' => vistaIncidencias($zona),
            'empleado' => vistaEmpleado($zona, $iniciaEn),
        };
        if (isset($datos['items'])) {
            // El orden se aplica a todo el listado, antes de paginar y de descargar.
            $ordenes = $datos['ordenes'] ?? [];
            [$columna, $direccion] = $datos['ordenInicial'] ?? [null, 'asc'];
            if (ctype_digit(input('orden')) && isset($ordenes[(int) input('orden')])) {
                $columna = (int) input('orden');
                $direccion = input('dir') === 'desc' ? 'desc' : 'asc';
                $datos['filtros'] += ['orden' => (string) $columna, 'dir' => $direccion];
            }
            if ($columna !== null) {
                ordenar($datos['items'], $ordenes[$columna], $direccion);
            }
            $datos['orden'] = ['columna' => $columna, 'dir' => $direccion, 'ordenables' => array_keys($ordenes)];
            $porPagina = in_array((int) input('por'), TAMANOS_DE_PAGINA, true) ? (int) input('por') : TAMANOS_DE_PAGINA[0];
            $total = count($datos['items']);
            $paginas = max(1, (int) ceil($total / $porPagina));
            $pagina = min(max(1, (int) input('pagina', '1')), $paginas);
            $paginado = ['total' => $total, 'por' => $porPagina, 'pagina' => $pagina, 'paginas' => $paginas];
            // Las filas de pantalla se preparan siempre: si una descarga se rechaza (732), la página se sigue viendo.
            $datos['filas'] = array_map($datos['fila'], array_slice($datos['items'], ($pagina - 1) * $porPagina, $porPagina));
            if ($todo) {
                $archivo = $datos['archivo'] ?? fn ($item) => textoDe([$datos['fila']($item)])[0];
                $datos['filasArchivo'] = array_map($archivo, $datos['items']);
            }
        }
        if ($todo && isset($datos['exportar'])) {
            $ahora = new DateTimeImmutable('now', $zona);
            descargar($formato, $datos['titulo'], [
                'Empresa auditada' => $me['tenant']['name'],
                'Periodo' => $datos['periodo'],
                ...$datos['descripcion'],
                'Zona horaria de la empresa' => zonaLegible($zona),
                'Descargado el' => $ahora->format('d/m/Y H:i'),
                'Descargado por' => $me['displayName'] ?? '',
                ...(isset($datos['calculoFaltas']) ? ['Faltas y retardos' => 'Calculados contra el horario asignado, con '
                    . TOLERANCIA_RETARDO . ' minutos de tolerancia'] : []),
            ], $datos['exportar'], $datos['filasArchivo'] ?? textoDe($datos['filas']),
                // «zenit-manufacturas-demo-marcajes-febrero-2025-2026-12-17-1530»: empresa, vista, periodo y momento de la descarga.
                'zenit-' . trim(substr(paraArchivo($me['tenant']['name']), 0, 40), '-') . '-' . $vista . '-'
                    . paraArchivo($datos['periodo']) . '-' . $ahora->format('Y-m-d-Hi'));
        }
        // El portal de Zenit todavía no elige empresa: con varias, el expediente no se ofrece desde aquí.
        if (parse_url(secureUrl('ZENIT_PORTAL_URL'), PHP_URL_PATH) === '/auditoria' && count($empresas) <= 1
            && (api('/me/dossier-permission')['enabled'] ?? false)) {
            $dossierUrl = '/reportes/expediente';
        }
    }
} catch (PortalError $e) {
    http_response_code($e->getCode());
    $errorCode = $e->supportCode;
    if (in_array($e->getCode(), [401, 403], true)) {
        unset($_SESSION['access_token'], $_SESSION['refresh_token'], $_SESSION['expires_at']);
    }
}

$sesion = isset($_SESSION['access_token']) && $me !== null;
$meses = [];
if ($sesion && $datos !== null && array_key_exists('from', $datos['filtros'] ?? []) && !isset($datos['rechazada'])) {
    try {
        $meses = mesesConRegistros($zona, $altaEmpresa, $datos['filtros']['employeeId'] ?? '', $datos['filtros']['siteId'] ?? '');
    } catch (PortalError) {
        // Sin la lista, los selectores de mes ofrecen todos los meses desde el alta.
        $meses = null;
    }
}
// Si una consulta se rechaza por sus filtros (731, 732), los filtros siguen a la vista para corregirlos.
if ($sesion && $datos === null && in_array($errorCode, [731, 732], true) && in_array($vista, ['marcajes', 'jornadas', 'incidencias'], true)) {
    $texto = fn (string $campo) => is_string($_GET[$campo] ?? null) ? $_GET[$campo] : '';
    $fecha = fn (string $campo) => preg_match('/^\d{4}-\d{2}-\d{2}$/D', $texto($campo)) ? $texto($campo) : '';
    $id = fn (string $campo) => preg_match('/^[\da-f]{8}(?:-[\da-f]{4}){3}-[\da-f]{12}$/iD', $texto($campo)) ? $texto($campo) : '';
    $datos = [
        'titulo' => ['marcajes' => 'Registro de marcajes', 'jornadas' => 'Jornadas de la semana', 'incidencias' => 'Incidencias y ajustes'][$vista],
        'periodo' => 'Ajusta los filtros', 'rechazada' => true,
        'filtros' => ['from' => $fecha('from'), 'to' => $fecha('to'), 'semana' => $fecha('semana') ?: (new DateTimeImmutable('today', $zona))->format('Y-m-d'),
            'employeeId' => $id('employeeId'), 'siteId' => $id('siteId'),
            'accion' => array_key_exists($texto('accion'), ACCIONES) ? $texto('accion') : '', 'incidencias' => $texto('incidencias') === '1' ? '1' : '',
            'estado' => array_key_exists($texto('estado'), ESTADOS_INCIDENCIA) ? $texto('estado') : '',
            'tipo' => array_key_exists($texto('tipo'), INCIDENCIAS) ? $texto('tipo') : ''],
    ];
}
$filtros = $datos['filtros'] ?? [];
$pestanas = ['marcajes' => 'Marcajes', 'jornadas' => 'Jornadas', 'incidencias' => 'Incidencias', 'bitacora' => 'Bitácora'];
$activa = in_array($vista, ['marcaje'], true) ? 'marcajes' : ($vista === 'empleado' ? '' : $vista);

/**
 * Una tabla con encabezados, celdas con enlace o con estado, y un mensaje si no hay filas.
 * Con $orden, los encabezados ordenan en el servidor; sin él, el navegador ordena la tabla.
 */
function tabla(array $columnas, array $filas, string $vacio, ?array $orden = null, ?callable $url = null): string
{
    if ($filas === []) {
        return '<p class="vacio">' . h($vacio) . '</p>';
    }
    $html = '<div class="tabla"><table' . ($orden === null ? ' class="ordenable-local"' : '') . '><thead><tr>';
    foreach ($columnas as $i => $columna) {
        if ($orden === null || !in_array($i, $orden['ordenables'], true)) {
            $html .= '<th scope="col">' . h($columna) . '</th>';
            continue;
        }
        $activa = $orden['columna'] === $i;
        $siguiente = $activa && $orden['dir'] === 'asc' ? 'desc' : 'asc';
        $html .= '<th scope="col" aria-sort="' . ($activa ? ($orden['dir'] === 'asc' ? 'ascending' : 'descending') : 'none') . '">'
            . '<a class="ordenar' . ($activa ? ' activa ' . $orden['dir'] : '') . '" href="' . h($url($i, $siguiente)) . '"'
            . ' title="Ordenar por ' . h(mb_strtolower(rtrim($columna, '*'))) . '">' . h($columna)
            . '<span class="flecha" aria-hidden="true"></span></a></th>';
    }
    $html .= '</tr></thead><tbody>';
    foreach ($filas as $fila) {
        $html .= '<tr>';
        foreach (array_slice($fila, 0, count($columnas)) as $c) {
            $c = is_array($c) ? $c : celda((string) $c);
            $texto = h($c['texto']);
            if ($c['estado']) {
                $texto = '<span class="estado estado-' . h($c['estado']) . '">' . $texto . '</span>';
            }
            if ($c['url']) {
                $texto = '<a href="' . h($c['url']) . '">' . $texto . '</a>';
            }
            $html .= "<td>$texto</td>";
        }
        $html .= '</tr>';
    }
    return $html . '</tbody></table></div>';
}

function opciones(array $items, string $elegido, string $todos, callable $texto): string
{
    $html = '<option value="">' . h($todos) . '</option>';
    foreach ($items as $valor => $item) {
        $html .= '<option value="' . h((string) $valor) . '"' . ((string) $valor === $elegido ? ' selected' : '') . '>'
            . h($texto($item)) . '</option>';
    }
    return $html;
}

function campoEmpleado(string $elegido): string
{
    return '<label>Empleado<select name="employeeId" data-combobox>' . opciones(catalogo()['empleados'], $elegido,
        'Todos los empleados', fn ($e) => $e['displayName'] . ($e['externalId'] ? ' · No. ' . $e['externalId'] : '')) . '</select></label>';
}

/** Un campo de fecha que el calendario de Zenit reemplaza; sin JavaScript queda el del navegador. */
function campoFecha(string $nombre, string $etiqueta, string $valor, bool $requerido = true, string $modo = 'dia'): string
{
    return '<label>' . h($etiqueta) . '<input type="date" name="' . h($nombre) . '" value="' . h($valor) . '"'
        . ($requerido ? ' required' : '') . ' data-calendario="' . h($modo) . '"></label>';
}

/** «1–10 de 86», el tamaño de página y los números de página. */
function paginador(array $p, array $filtros, string $vista): string
{
    $url = fn (array $cambios) => enlace([...$filtros, 'vista' => $vista, 'por' => $p['por'], ...$cambios]);
    $desde = $p['total'] ? ($p['pagina'] - 1) * $p['por'] + 1 : 0;
    $hasta = min($p['total'], $p['pagina'] * $p['por']);
    $html = '<div class="paginador"><form class="por-pagina" method="get" action="./" data-auto>';
    foreach ([...$filtros, 'vista' => $vista] as $campo => $valor) {
        if ($valor !== '' && $valor !== null) {
            $html .= '<input type="hidden" name="' . h($campo) . '" value="' . h((string) $valor) . '">';
        }
    }
    $html .= '<label>Mostrar<select name="por">';
    foreach (TAMANOS_DE_PAGINA as $tamano) {
        $html .= '<option' . ($tamano === $p['por'] ? ' selected' : '') . '>' . $tamano . '</option>';
    }
    $html .= '</select>por página</label><noscript><button type="submit" class="boton-claro">Aplicar</button></noscript></form>';
    $html .= '<span class="cuenta-filas">' . h("$desde a $hasta de {$p['total']}") . '</span>';
    if ($p['paginas'] > 1) {
        $html .= '<nav class="paginas" aria-label="Páginas">';
        $boton = function (int $pagina, string $texto, string $nombre) use ($p, $url): string {
            if ($pagina < 1 || $pagina > $p['paginas'] || $pagina === $p['pagina']) {
                return '<span class="pagina" aria-disabled="true" aria-label="' . h($nombre) . '">' . $texto . '</span>';
            }
            return '<a class="pagina" href="' . h($url(['pagina' => $pagina])) . '" aria-label="' . h($nombre) . '">' . $texto . '</a>';
        };
        $html .= $boton($p['pagina'] - 1, '‹', 'Página anterior');
        $vistas = array_unique(array_filter([1, $p['pagina'] - 1, $p['pagina'], $p['pagina'] + 1, $p['paginas']],
            fn ($n) => $n >= 1 && $n <= $p['paginas']));
        sort($vistas);
        $anterior = 0;
        foreach ($vistas as $n) {
            if ($n - $anterior > 1) {
                $html .= '<span class="pagina hueco" aria-hidden="true">…</span>';
            }
            $html .= $n === $p['pagina']
                ? '<span class="pagina actual" aria-current="page">' . $n . '</span>'
                : '<a class="pagina" href="' . h($url(['pagina' => $n])) . '" aria-label="Página ' . $n . '">' . $n . '</a>';
            $anterior = $n;
        }
        $html .= $boton($p['pagina'] + 1, '›', 'Página siguiente') . '</nav>';
    }
    return $html . '</div>';
}

/**
 * Atajos de periodo y el selector de mes. Son enlaces: funcionan sin JavaScript.
 * El selector de mes arma su enlace con __DESDE__ y __HASTA__.
 */
function atajosDePeriodo(array $filtros, string $vista, DateTimeZone $zona, ?string $alta, bool $todas, ?array $meses, bool $soloMeses = false): string
{
    $por = in_array((int) ($_GET['por'] ?? 0), TAMANOS_DE_PAGINA, true) ? (string) (int) $_GET['por'] : null;
    $url = fn (string $desde, string $hasta) => enlace([...$filtros, 'vista' => $vista, 'por' => $por, 'from' => $desde, 'to' => $hasta, 'pagina' => null]);
    $html = '<div class="periodos" role="group" aria-label="Periodo">';
    $activo = false;
    $atajos = atajosDeFecha($zona, $todas);
    if ($soloMeses) {
        $atajos = array_values(array_filter($atajos, fn ($a) => in_array($a[0], ['Este mes', 'Mes anterior'], true)));
    }
    foreach ($atajos as [$nombre, $desde, $hasta]) {
        $elegido = $filtros['from'] === $desde && $filtros['to'] === $hasta;
        $activo = $activo || $elegido;
        $html .= '<a class="chip" href="' . h($url($desde, $hasta)) . '"' . ($elegido ? ' aria-current="true"' : '') . '>' . h($nombre) . '</a>';
    }
    $mes = '';
    if (!$activo && $filtros['from'] !== '') {
        $desde = dateFilter($filtros['from'], $zona);
        $fin = $desde->modify('last day of this month');
        if ($desde->format('d') === '01' && ($filtros['to'] === $fin->format('Y-m-d') || $filtros['to'] === (new DateTimeImmutable('today', $zona))->format('Y-m-d'))
            && $desde->format('Y-m') === substr($filtros['to'], 0, 7)) {
            $mes = $desde->format('Y-m');
        }
    }
    $hoy = new DateTimeImmutable('today', $zona);
    $html .= '<button type="button" class="chip chip-mes" hidden data-meses data-desde="' . h($alta ?? $hoy->format('Y-m'))
        . '" data-hasta="' . h($hoy->format('Y-m')) . '" data-hoy="' . h($hoy->format('Y-m-d')) . '" data-elegido="' . h($mes) . '"'
        . ' data-con-registros="' . h($meses === null ? '' : (implode(',', $meses) ?: 'ninguno')) . '"'
        . ' data-url="' . h($url('__DESDE__', '__HASTA__')) . '"' . ($mes ? ' aria-current="true"' : '') . '>'
        . h($mes ? ucfirst(MESES[(int) substr($mes, 5) - 1]) . ' ' . substr($mes, 0, 4) : 'Elegir mes') . '</button>';
    return $html . '</div>';
}

/** Cuántos registros del periodo consultado caen en cada mes («2026-11» => 2100). */
function registrosPorMes(array $datos, DateTimeZone $zona): array
{
    $meses = [];
    foreach (isset($datos['fechaItem']) ? $datos['items'] : [] as $item) {
        $mes = local($datos['fechaItem']($item), $zona)->format('Y-m');
        $meses[$mes] = ($meses[$mes] ?? 0) + 1;
    }
    return $meses;
}

function campoSede(string $elegido): string
{
    return '<label>Sede<select name="siteId">' . opciones(catalogo()['sedes'], $elegido, 'Todas las sedes',
        fn ($s) => $s['name']) . '</select></label>';
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Zenit · Auditoría</title>
    <link rel="stylesheet" href="./portal.css">
    <script src="./invitation.js" defer></script>
    <script src="./portal.js" defer></script>
</head>
<body class="<?= $sesion ? 'con-sesion' : 'sin-sesion' ?>" data-inicia="<?= h($iniciaEn) ?>">
<?php if (!$sesion): ?>
    <main class="acceso">
        <section class="acceso-marca">
            <span class="marca">Zenit</span>
            <p class="lema"><strong>Portal de auditoría</strong>Consulta de solo lectura de los registros de asistencia de la empresa que te invitó.</p>
        </section>
        <section class="acceso-formulario">
            <h1>Iniciar sesión</h1>
            <p>Entra con la cuenta de Zenit que recibió la invitación. Se te pedirá tu contraseña y el código de tu app de autenticación.</p>
            <?php if ($errorCode !== null): ?><p role="alert" class="alerta"><strong>Error <?= h($errorCode) ?></strong></p><?php endif; ?>
            <a class="boton" href="?action=login">Iniciar sesión con Zenit</a>
        </section>
    </main>
<?php else: ?>
    <header class="barra">
        <a class="marca" href="./">Zenit <span>Auditoría</span></a>
        <div class="cuenta">
            <?php if (!$eligiendo && isset($me['tenant']['name'])): ?>
                <span class="empresa"><?= h($me['tenant']['name']) ?></span>
            <?php endif; ?>
            <?php if (!$eligiendo && count($empresas) > 1): ?>
                <a class="boton-claro" href="?action=empresas">Cambiar empresa</a>
            <?php endif; ?>
            <span class="persona"><?= h($me['displayName'] ?? '') ?></span>
            <form method="post" action="?action=logout">
                <input type="hidden" name="csrf" value="<?= h($_SESSION['logout'] ?? '') ?>">
                <button type="submit" class="boton-claro">Cerrar sesión</button>
            </form>
        </div>
    </header>
    <?php if ($eligiendo): ?>
    <main class="contenido">
        <?php if ($errorCode !== null): ?>
            <p role="alert" class="alerta"><strong>Error <?= h($errorCode) ?></strong></p>
        <?php endif; ?>
        <div class="titulo"><div>
            <h1>Elige la empresa</h1>
            <p class="subtitulo">Tu cuenta audita varias empresas. Consulta una a la vez; puedes cambiar cuando quieras.</p>
        </div></div>
        <ul class="empresas">
            <?php foreach ($empresas as $id => $nombre): ?>
                <li><a class="empresa-opcion" href="<?= h('?' . query(['action' => 'empresa', 'id' => $id])) ?>"<?=
                    ($_SESSION['empresa'] ?? null) === $id ? ' aria-current="true"' : '' ?>><?= h($nombre) ?></a></li>
            <?php endforeach; ?>
        </ul>
    </main>
    <?php else: ?>
    <nav class="pestanas" aria-label="Secciones">
        <?php foreach ($pestanas as $clave => $nombre): ?>
            <a href="?vista=<?= h($clave) ?>"<?= $activa === $clave ? ' aria-current="page"' : '' ?>><?= h($nombre) ?></a>
        <?php endforeach; ?>
    </nav>
    <main class="contenido">
        <?php if ($errorCode !== null): ?>
            <p role="alert" class="alerta"><strong>Error <?= h($errorCode) ?></strong></p>
        <?php endif; ?>
        <?php if ($datos !== null): ?>
            <?php if ($vista === 'empleado' || $vista === 'marcaje'): ?>
                <p class="migas"><a href="<?= h(enlace(['vista' => $vista === 'marcaje' ? 'marcajes' : 'jornadas',
                    ...array_intersect_key($filtros, array_flip(['from', 'to', 'employeeId', 'siteId', 'accion', 'incidencias']))])) ?>">← Volver</a></p>
            <?php endif; ?>
            <div class="titulo">
                <div>
                    <h1><?= h($datos['titulo']) ?></h1>
                    <p class="subtitulo"><?= h($datos['periodo']) ?> · Hora de la empresa: <?= h(zonaLegible($zona)) ?>; cada marcaje, en la hora de su sede</p>
                </div>
                <?php if (isset($datos['exportar'])): ?>
                    <div class="descargas">
                        <a class="boton-claro" href="<?= h(enlace([...$filtros, 'vista' => $vista, 'descargar' => 'csv'])) ?>">Descargar CSV</a>
                        <?php if (array_key_exists('from', $filtros) && $vista !== 'jornadas'): ?>
                            <?php $hoy = new DateTimeImmutable('today', $zona); ?>
                            <a class="boton-claro" href="<?= h(enlace([...$filtros, 'vista' => $vista, 'descargar' => 'pdf'])) ?>"
                               data-pdf-meses data-desde="<?= h($altaEmpresa ?? $hoy->format('Y-m')) ?>" data-hasta="<?= h($hoy->format('Y-m')) ?>"
                               data-hoy="<?= h($hoy->format('Y-m-d')) ?>" data-periodo="<?= h($datos['periodo']) ?>"
                               data-total="<?= h((string) ($paginado['total'] ?? '')) ?>"
                               data-registros-mes="<?= h(json_encode(registrosPorMes($datos, $zona), JSON_FORCE_OBJECT)) ?>"
                               data-con-registros="<?= h($meses === null ? '' : (implode(',', $meses) ?: 'ninguno')) ?>"
                               data-url="<?= h(enlace([...$filtros, 'vista' => $vista, 'from' => '__DESDE__', 'to' => '__HASTA__', 'descargar' => 'pdf'])) ?>">Descargar PDF</a>
                        <?php else: ?>
                            <a class="boton-claro" href="<?= h(enlace([...$filtros, 'vista' => $vista, 'descargar' => 'pdf'])) ?>">Descargar PDF</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <?php if (in_array($vista, ['marcajes', 'jornadas', 'incidencias', 'bitacora', 'empleado'], true)): ?>
                <form class="filtros" method="get" action="./" data-auto>
                    <input type="hidden" name="vista" value="<?= h($vista) ?>">
                    <?php if ($paginado): ?><input type="hidden" name="por" value="<?= h((string) $paginado['por']) ?>"><?php endif; ?>
                    <?php foreach (['orden', 'dir'] as $campo): ?><?php if (($filtros[$campo] ?? '') !== ''): ?>
                        <input type="hidden" name="<?= $campo ?>" value="<?= h($filtros[$campo]) ?>">
                    <?php endif; ?><?php endforeach; ?>
                    <?php if ($vista === 'empleado'): ?>
                        <input type="hidden" name="employeeId" value="<?= h($filtros['employeeId']) ?>">
                    <?php endif; ?>
                    <?php if ($vista === 'jornadas'): ?>
                        <div class="periodos" role="group" aria-label="Agrupar">
                            <?php foreach (['semana' => 'Por semana', 'mes' => 'Por mes'] as $agrupar => $nombre): ?>
                                <a class="chip" href="<?= h(enlace(['vista' => 'jornadas', 'agrupar' => $agrupar, 'siteId' => $filtros['siteId'],
                                    'employeeId' => $filtros['employeeId'], 'por' => $paginado['por'] ?? null])) ?>"<?= $filtros['agrupar'] === $agrupar ? ' aria-current="true"' : '' ?>><?= h($nombre) ?></a>
                            <?php endforeach; ?>
                        </div>
                        <input type="hidden" name="agrupar" value="<?= h($filtros['agrupar']) ?>">
                    <?php endif; ?>
                    <?php if ($vista === 'jornadas' && $filtros['agrupar'] === 'mes'): ?>
                        <?= atajosDePeriodo($filtros, $vista, $zona, $altaEmpresa, false, $meses, true) ?>
                    <?php elseif (in_array($vista, ['marcajes', 'empleado', 'incidencias', 'bitacora'], true)): ?>
                        <?= atajosDePeriodo($filtros, $vista, $zona, $altaEmpresa, $vista === 'incidencias', $meses) ?>
                        <?= campoFecha('from', 'Desde', $filtros['from'], $vista !== 'incidencias') ?>
                        <?= campoFecha('to', 'Hasta', $filtros['to'], $vista !== 'incidencias') ?>
                    <?php else: ?>
                        <?= campoFecha('semana', 'Semana', $filtros['semana'], true, 'semana') ?>
                    <?php endif; ?>
                    <?php if (in_array($vista, ['marcajes', 'jornadas'], true)): ?><?= campoEmpleado($filtros['employeeId']) ?><?php endif; ?>
                    <?php if (!in_array($vista, ['empleado', 'bitacora'], true)): ?><?= campoSede($filtros['siteId']) ?><?php endif; ?>
                    <?php if ($vista === 'marcajes'): ?>
                        <label>Acción<select name="accion"><?= opciones(ACCIONES, $filtros['accion'], 'Todas', fn ($t) => $t) ?></select></label>
                        <label class="casilla"><input type="checkbox" name="incidencias" value="1"<?= $filtros['incidencias'] ? ' checked' : '' ?>>Sólo con incidencia</label>
                    <?php endif; ?>
                    <?php if ($vista === 'bitacora'): ?>
                        <label>Acciones<select name="grupo"><?= opciones(GRUPOS_BITACORA, $filtros['grupo'], 'Todas', fn ($t) => $t) ?></select></label>
                        <label>Quién<select name="actor"><?= opciones(ACTORES_BITACORA, $filtros['actor'], 'Todos', fn ($t) => $t) ?></select></label>
                    <?php endif; ?>
                    <?php if ($vista === 'incidencias'): ?>
                        <label>Estado<select name="estado"><?= opciones(ESTADOS_INCIDENCIA, $filtros['estado'], 'Todos', fn ($t) => $t) ?></select></label>
                        <label>Incidencia<select name="tipo"><?= opciones(INCIDENCIAS, $filtros['tipo'], 'Todas', fn ($t) => $t) ?></select></label>
                    <?php endif; ?>
                    <noscript><button type="submit" class="boton">Consultar</button></noscript>
                </form>
            <?php endif; ?>

            <?php if (isset($datos['ficha'])): ?>
                <dl class="ficha">
                    <?php foreach ($datos['ficha'] as $campo => $valor): ?><div><dt><?= h($campo) ?></dt><dd><?= h($valor) ?></dd></div><?php endforeach; ?>
                </dl>
            <?php endif; ?>
            <?php if (isset($datos['cifras'])): ?>
                <ul class="cifras">
                    <?php foreach ($datos['cifras'] as [$nombre, $valor, $tono]): ?>
                        <li class="<?= $tono ? 'cifra-' . h($tono) : '' ?>"><span><?= h($nombre) ?></span><strong><?= h($valor) ?></strong></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <?php if (isset($datos['detalle'])): ?>
                <dl class="ficha ficha-detalle">
                    <?php foreach ($datos['detalle'] as $campo => $valor): ?><div><dt><?= h($campo) ?></dt><dd><?= h($valor) ?></dd></div><?php endforeach; ?>
                </dl>
                <h2>Incidencias del marcaje</h2>
                <?= tabla($datos['columnas'], $datos['filas'], 'Este marcaje no tiene incidencias.') ?>
            <?php elseif (isset($datos['rechazada'])): ?>
            <?php elseif ($vista === 'empleado'): ?>
                <h2>Día por día</h2>
                <?= tabla($datos['columnas'], $datos['filas'], 'No hay días laborables en este periodo.') ?>
                <h2>Semanas</h2>
                <?= tabla(['Semana', 'Horas trabajadas', 'Ordinarias', 'Extra', 'Cierre', 'Acuse del trabajador'],
                    $datos['semanas'], 'No hay semanas en este periodo.') ?>
                <h2>Incidencias</h2>
                <?= tabla(columnasIncidencias(), $datos['incidencias'], 'No hubo incidencias en este periodo.') ?>
            <?php else: ?>
                <?= tabla($datos['columnas'], $datos['filas'], 'No se encontraron registros con estos filtros.', $datos['orden'] ?? null,
                    fn (int $i, string $dir) => enlace([...$filtros, 'vista' => $vista, 'por' => $paginado['por'] ?? null,
                        'orden' => (string) $i, 'dir' => $dir])) ?>
                <?php if ($paginado): ?><?= paginador($paginado, $filtros, $vista) ?><?php endif; ?>
            <?php endif; ?>
        <?php endif; ?>

        <?php if (isset($datos['calculoFaltas'])): ?>
            <p class="pie">* Faltas y retardos según el horario asignado, con <?= TOLERANCIA_RETARDO ?> minutos de tolerancia en la entrada.</p>
        <?php endif; ?>

        <?php if ($dossierUrl): ?>
            <aside class="expediente">
                <h2>Expediente completo de la empresa</h2>
                <p>Paquete descargable con todos los registros de asistencia de la empresa, firmados para que puedas conservarlos
                    como evidencia. Se prepara en Zenit y te pedirá tu contraseña y tu código antes de descargarlo.</p>
                <a class="boton-claro" href="<?= h($dossierUrl) ?>">Ir al expediente</a>
            </aside>
        <?php endif; ?>
    </main>
    <?php endif; ?>
<?php endif; ?>
</body>
</html>
