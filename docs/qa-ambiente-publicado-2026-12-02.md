# Prueba desde cero en el ambiente publicado, 2 de diciembre de 2026

Reporte de Roberto para René. Responde a «hagan una prueba de Zenit desde 0,
desde asignar una terminal» (30 de noviembre).

## En corto

**La terminal se activa, pero no puede preparar tarjetas: el servidor tiene
apagadas las tarjetas del piloto.** Sin eso no se puede asignar una tarjeta
física ni marcar, y el resto del recorrido (asistencia, cierre, nómina) se
queda sin datos. Arreglarlo necesita SSH; ver [Qué se necesita](#qué-se-necesita).

## Cómo se probó

| Qué | Detalle |
| --- | --- |
| Portal | <https://zenit.fastsolution.com.mx>, empresa «Fah», cuenta de Administración (Mariana Ortiz) |
| Navegador | Chrome con registro de consola, errores de JavaScript y respuestas 4xx/5xx del API |
| Teléfono | Samsung SM-S928B con la app compilada desde `main` el 2 de diciembre (debug), con su registro (`logcat`) |
| Tarjeta | MIFARE Classic 1K |

No se dio de alta una empresa nueva: no hay cuenta de operación en el
ambiente publicado y no se tuvo SSH para crearla.

## Resultado por paso

| Paso | Resultado |
| --- | --- |
| Entrar al portal | Funciona. Los intentos fallidos fueron por usar otro correo de prueba, no una falla |
| Configuración, Personal y horarios, importaciones, Incidencias, Cierres, Reportes, Usuarios | Se abrieron sin errores en el registro, salvo los de abajo |
| Activar lector → Terminal de sede → código | Funciona |
| Vincular el teléfono como terminal | Funciona: «Vinculado a la empresa», NFC disponible, sesión vigente |
| **Preparar una tarjeta en la terminal** | **Falla.** La sección no aparece en Dispositivo |
| Acercar la tarjeta a la terminal | «Rechazado: La tarjeta no está registrada» (3 veces) |
| Asignar la tarjeta en el portal y marcar | Bloqueado por lo anterior |
| Cierre de semana, nómina en PDF y CSV, expediente | No se probó: la empresa no tiene marcas y sin SSH no se pueden sembrar datos de prueba |
| Invitar a un auditor | Falla: Error 710 (ver abajo) |

## La falla de la terminal

La app sólo muestra «Preparar tarjetas» si la sesión que entrega el servidor
trae `pilotCards` (`android/.../OperationalScreen.kt`). El servidor sólo la
manda si `CAPTURE_PILOT_CARDS=true` **y** `pilot_card_key` tiene la clave
(`backend/.../card/PilotCards.kt`, `enabled`). La sesión del teléfono no la
trae, así que en producción falta una de las dos.

El 16 de noviembre sí funcionaba ([acta](qa-ambiente-publicado-2026-11-16.md)).
Desde entonces se desplegó el portal de auditoría; ese cambio no toca estas
variables, así que la causa probable es el `.env` vivo o el archivo de la
clave en el servidor (por ejemplo, recreado vacío).

**Ojo:** si la clave se perdió y se genera otra, las tarjetas preparadas antes
dejan de servir y hay que prepararlas de nuevo.

## Hallazgos

| # | Qué | Detalle | Prioridad |
| --- | --- | --- | --- |
| 1 | Tarjetas del piloto apagadas en el servidor | Lo de arriba | Alta: bloquea el flujo |
| 2 | Invitación de auditoría sin correo | «Invitar» con enviar respondió 503 `audit-mail-unavailable` (Error 710), correlación `48f9d1db-8edd-475d-8fb8-2df133735bfc`. Falta el correo de Brevo | Alta para auditoría |
| 3 | «Registrar tarjeta» confunde | La única tarjeta de «Fah» (`T-010`, de Juan Test) se creó con «Registrar tarjeta», que da de alta una huella manual. No corresponde a una tarjeta física. El portal no explica que las físicas se preparan en la terminal | Media |
| 4 | Error de JavaScript con el atajo de «+ Crear» | `Cannot read properties of undefined (reading 'toLowerCase')` en Dispositivos, dos veces. El atajo lee `event.key` y Chrome manda eventos sin tecla (por ejemplo, al autocompletar). No rompe la pantalla; se corrige con `event.key?.toLowerCase()` en `web/src/TopBar.tsx:206` | Baja |
| 5 | El acceso no dice qué falló | Sugerencia, no falla: el aviso no distingue correo de contraseña. Decidir antes de cambiarlo: separarlo deja saber qué correos tienen cuenta | Decisión |
| 6 | Columnas de la plantilla CSV | Los encabezados son nombres internos de la base (`external_id`, `display_name`, `employment_start`, `site_name`) y no le dicen nada a quien la llena. Usar los mismos títulos del formulario de alta: «Número de empleado» (eso es `external_id`), «Nombre», «Fecha de ingreso» y «Sede». La importación tendría que aceptar los títulos nuevos y los actuales | Media |
| 7 | Nombres de archivos descargados | Proponer `zenit-<qué>-<fecha>-<hora>.csv` en todas las descargas. La plantilla se sirve como `application/octet-stream` | Baja |
| 8 | Calendario sin la paleta de Zenit | Los campos de fecha usan el calendario del navegador | Baja |
| 9 | Hora de los recibos | En el teléfono los recibos salen una hora adelante: la empresa está en hora de Cancún y el teléfono en la del Centro. Correcto, pero confunde | Baja |

## Qué se necesita

De quien tenga SSH:

1. Revisar `CAPTURE_PILOT_CARDS` en el `.env` vivo y que `ZENIT_SECRETOS/pilot_card_key`
   tenga la clave (`demo.sh estado` lo dice). Recrear el backend. En el
   teléfono, «Renovar sesión» y comprobar que aparece «Preparar tarjetas».
2. Crear la cuenta de operación (pendiente desde el 17 de noviembre), para
   probar de verdad desde cero: alta de empresa e invitación a su
   Administración.
3. Correr `desplegar.sh zenit --credencial` para el correo de Brevo
   (hallazgos 2 y «Olvidé mi contraseña»).
4. Sembrar o reiniciar la empresa de demostración (`demo.sh reiniciar`) o dar
   acceso para hacerlo, para probar cierre, nómina y expediente con datos.

Con el punto 1 resuelto se retoma la prueba desde «Preparar una tarjeta». Los
pendientes también están en [Estado y pendientes](estado-y-pendientes.md#prueba-desde-cero-en-el-ambiente-publicado-notas).
