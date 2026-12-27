<?php
declare(strict_types=1);

// La bitácora de la empresa en frases, con el mismo texto que el portal de Zenit
// (web/src/auditModel.ts). Si cambia allá, se cambia aquí.

const GRUPOS_BITACORA = [
    'closures' => 'Cierres y reaperturas', 'incidents' => 'Incidencias', 'directory' => 'Personal y horarios',
    'devices' => 'Tarjetas y lectores', 'access' => 'Accesos y permisos', 'settings' => 'Configuración',
    'exports' => 'Exportes y expediente',
];
const ACTORES_BITACORA = ['user' => 'Personas', 'device' => 'Lectores', 'system' => 'Sistema'];
const ROLES = [
    'admin_empresa' => 'Administración', 'rh' => 'RH', 'supervisor' => 'Supervisión', 'auditor' => 'Auditoría',
    'trabajador' => 'Trabajador', 'operador_saas' => 'Operación del servicio',
];
const CAMPOS_BITACORA = [
    'name' => 'el nombre', 'displayName' => 'el nombre', 'timeZone' => 'la zona horaria', 'weekStartsOn' => 'el inicio de semana',
    'autoCloseAfterHours' => 'el cierre automático', 'latitude' => 'la ubicación', 'longitude' => 'la ubicación',
    'radiusMeters' => 'el radio', 'status' => 'el estado', 'siteId' => 'la sede', 'externalId' => 'el número',
    'employmentStart' => 'la fecha de alta', 'employmentEnd' => 'la fecha de baja', 'employeeId' => 'la fila del padrón',
    'captureMethod' => 'la forma de marcar', 'captureMethods' => 'las formas de marcar',
];
const MOTIVOS_TARJETA = [
    'lost' => 'pérdida', 'damaged' => 'daño', 'revoked' => 'decisión de la empresa',
    'employee_deactivated' => 'baja de la persona', 'capture_method_changed' => 'cambio a marcar con el teléfono',
];

function quienActuo(array $entrada): string
{
    if ($entrada['actor']['type'] === 'system') {
        return 'Sistema';
    }
    return $entrada['actor']['displayName'] ?: ($entrada['actor']['type'] === 'device' ? 'Un lector' : 'Una persona');
}

function listaEnEspanol(array $partes): string
{
    $partes = array_values(array_unique(array_filter($partes)));
    return count($partes) <= 1 ? ($partes[0] ?? '') : implode(', ', array_slice($partes, 0, -1)) . ' y ' . end($partes);
}

/** «Resolvió como ajustada una incidencia de Jorge Ramírez». Lo que no se conoce conserva su código. */
function accionEnFrase(array $entrada, DateTimeZone $zona): string
{
    $m = $entrada['metadata'] ?? [];
    $quien = $entrada['target']['displayName'] ?? null;
    $de = $quien ? " de $quien" : '';
    $a = $quien ? " a $quien" : '';
    $nombre = fn (string $otro) => $quien ?: $otro;
    $campos = fn (?string $valor) => listaEnEspanol(array_map(fn ($c) => CAMPOS_BITACORA[$c] ?? $c, explode(',', (string) $valor)));
    $roles = fn (?string $valor) => implode(', ', array_map(fn ($r) => ROLES[$r] ?? $r, array_filter(explode(',', (string) $valor))));
    $dia = fn (?string $valor) => $valor ? DateTimeImmutable::createFromFormat('!Y-m-d', $valor, $zona)->format('d/m/Y') : '';
    $semana = fn (?string $valor) => $valor ? 'del ' . $dia($valor) : '';
    $motivo = fn () => isset($m['reason']) && $m['reason'] !== '' ? ": «{$m['reason']}»" : '';
    $decisiones = ['justified' => 'justificada', 'confirmed' => 'confirmada', 'adjusted' => 'ajustada'];
    return match ($entrada['action']) {
        'week.closed' => trim('Cerró la semana ' . $semana($m['weekStart'] ?? null)) . $de,
        'week.reopened' => "Reabrió el cierre$de" . $motivo(),
        'week.acknowledged' => (($m['type'] ?? '') === 'objected' ? 'Objetó' : 'Dio conformidad a') . " el cierre$de",
        'week.closure_run_requested' => trim('Pidió el cierre de la semana ' . $semana($m['weekStart'] ?? null)),
        'week.closure_run_finished' => trim('Terminó el cierre de la semana ' . $semana($m['weekStart'] ?? null)) . ': ' . ($m['closed'] ?? 0) . ' cerradas',
        'week.closure_run_failed' => 'No se pudo terminar un cierre',
        'incident.opened' => isset($m['type']) ? 'Abrió «' . etiqueta(INCIDENCIAS, $m['type']) . "»$de" : "Abrió una incidencia$de",
        'incident.assigned' => (($m['assigned'] ?? '') === 'false' ? 'Soltó' : 'Tomó') . " la incidencia$de",
        'incident.resolved' => 'Resolvió como ' . ($decisiones[$m['decision'] ?? ''] ?? 'resuelta') . " una incidencia$de",
        'employee.created' => 'Dio de alta a ' . $nombre('una persona') . (($m['source'] ?? 'manual') !== 'manual' ? ' desde una importación' : ''),
        'employee.updated' => 'Cambió ' . ($campos($m['fields'] ?? null) ?: 'los datos') . $de,
        'employee.deactivated' => 'Dio de baja a ' . $nombre('una persona'),
        'employee.reactivated' => 'Reactivó a ' . $nombre('una persona'),
        'employee.schedule_assigned' => "Asignó un horario$a" . (isset($m['validFrom']) ? ' desde el ' . $dia($m['validFrom']) : ''),
        'employee.capture_method_changed' => 'Cambió a ' . $nombre('una persona') . ' a marcar ' . (($m['to'] ?? '') === 'phone' ? 'con su teléfono' : 'con tarjeta'),
        'schedule.created' => 'Creó el horario ' . $nombre('nuevo'),
        'card.registered' => 'Registró la tarjeta ' . $nombre('nueva'),
        'card.assigned' => trim((isset($m['replacedCardId']) ? 'Reemplazó y asignó' : 'Asignó') . ' la tarjeta ' . $nombre('')),
        'card.revoked' => trim('Revocó la tarjeta ' . $nombre('')) . (isset($m['reason']) ? ' por ' . (MOTIVOS_TARJETA[$m['reason']] ?? $m['reason']) : ''),
        'device.enrollment_created' => 'Generó un código para activar ' . (($m['mode'] ?? '') === 'personal' ? 'un teléfono personal' : 'una terminal de sede'),
        'device.activated' => trim('Se activó ' . (($m['mode'] ?? '') === 'personal' ? 'el teléfono ' : 'la terminal ') . $nombre('')),
        'device.revoked' => trim('Revocó el lector ' . $nombre('')) . $motivo(),
        'user.invited' => 'Invitó a ' . $nombre('una persona') . (isset($m['roles']) ? ' con rol ' . $roles($m['roles']) : ''),
        'user.linked' => 'Entró por primera vez',
        'user.updated' => 'Cambió ' . ($campos($m['fields'] ?? null) ?: 'el acceso') . $de,
        'user.roles_changed' => "Cambió los roles$de" . (isset($m['added']) ? ': agregó ' . $roles($m['added']) : '')
            . (isset($m['removed']) ? (isset($m['added']) ? ';' : ':') . ' quitó ' . $roles($m['removed']) : ''),
        'user.sites_changed' => 'Cambió las sedes que supervisa ' . $nombre('una persona'),
        'user.disabled' => "Deshabilitó el acceso$de",
        'user.enabled' => "Habilitó el acceso$de",
        'user.unlinked' => "Soltó la liga con la cuenta$de",
        'user.password_change_required' => "Pidió una contraseña nueva$a",
        // Acciones del portal de auditoría; el portal de Zenit usa las mismas frases (web/src/auditModel.ts).
        'user.external_auditor_selected', 'user.audit_reinvited' => 'Invitó como auditor externo a ' . $nombre('una persona'),
        'user.audit_invitation_issued' => 'Generó el enlace de auditoría' . $a . (($m['emailSent'] ?? '') === 'true' ? ' y lo envió por correo' : ''),
        'user.audit_invitation_accepted' => 'Aceptó la invitación de auditoría',
        'dossier.permission_granted' => "Concedió el permiso de expediente$a",
        'dossier.permission_revoked' => "Retiró el permiso de expediente$a",
        'tenant.created' => 'Dio de alta la empresa',
        'tenant.updated' => 'Cambió ' . ($campos($m['fields'] ?? null) ?: 'los datos') . ' de la empresa',
        'tenant.suspended' => 'Suspendió la empresa' . $motivo(),
        'tenant.reactivated' => 'Reactivó la empresa',
        'site.created' => 'Agregó la sede ' . $nombre('nueva'),
        'site.updated' => 'Cambió ' . ($campos($m['fields'] ?? null) ?: 'los datos') . ' de ' . $nombre('una sede'),
        'export.requested' => trim('Pidió el exporte de la semana ' . $semana($m['weekStart'] ?? null)),
        'export.ready' => 'Preparó el exporte' . (isset($m['rows']) ? " con {$m['rows']} filas" : ''),
        'export.failed' => 'No se pudo preparar un exporte',
        'export.downloaded' => 'Descargó un exporte',
        'dossier.requested' => 'Pidió una copia del expediente',
        'dossier.ready' => 'Preparó una copia del expediente',
        'dossier.failed' => 'No se pudo preparar una copia del expediente',
        'dossier.expired' => 'Venció una copia del expediente sin descargar',
        'dossier.challenge_created' => 'Pidió confirmar su identidad para el expediente',
        'dossier.verification_failed' => 'Falló la confirmación de identidad del expediente',
        'dossier.authorized' => 'Confirmó su identidad para descargar el expediente',
        'dossier.downloaded' => 'Descargó el expediente',
        default => str_starts_with($entrada['action'], 'import.')
            ? 'Importó un CSV del padrón' . (isset($m['total']) ? ': ' . ($m['accepted'] ?? 0) . " de {$m['total']} filas aplicadas" : '')
            : $entrada['action'] . ($quien ? " · $quien" : ''),
    };
}

function vistaBitacora(DateTimeZone $zona): array
{
    [$desde, $hasta, $desdeTexto, $hastaTexto] = rango($zona);
    $filtros = [
        'from' => $desdeTexto, 'to' => $hastaTexto,
        'grupo' => array_key_exists(input('grupo'), GRUPOS_BITACORA) ? input('grupo') : '',
        'actor' => array_key_exists(input('actor'), ACTORES_BITACORA) ? input('actor') : '',
    ];
    $items = apiTodo('/audit-log', ['from' => $desde->format(DATE_ATOM), 'to' => $hasta->modify('+1 day')->format(DATE_ATOM),
        'group' => $filtros['grupo'], 'actorType' => $filtros['actor']]);
    $fila = function (array $e) use ($zona): array {
        $momento = local($e['at'], $zona);
        return [$momento->format('d/m/Y'), $momento->format('H:i'), quienActuo($e), accionEnFrase($e, $zona)];
    };
    return [
        'titulo' => 'Bitácora de cambios', 'filtros' => $filtros, 'periodo' => periodo($desde, $hasta), 'items' => $items,
        'fechaItem' => fn ($e) => $e['at'],
        'columnas' => ['Fecha', 'Hora', 'Quién', 'Acción'],
        'ordenes' => [fn ($e) => $e['at'], fn ($e) => local($e['at'], $zona)->format('H:i:s'), fn ($e) => quienActuo($e), fn ($e) => accionEnFrase($e, $zona)],
        'ordenInicial' => [0, 'desc'],
        'fila' => $fila,
        'exportar' => ['Fecha', 'Hora', 'Quién', 'Acción', 'Folio'],
        'archivo' => fn (array $e) => [...$fila($e), folio($e['id'])],
        'descripcion' => [
            'Filtro de acciones' => GRUPOS_BITACORA[$filtros['grupo']] ?? 'Todas',
            'Filtro de quién' => ACTORES_BITACORA[$filtros['actor']] ?? 'Todos',
        ],
    ];
}
