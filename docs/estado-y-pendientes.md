# Estado y pendientes

## Pendientes del MVP

Desde el 13 de noviembre de 2026 el MVP es el lienzo completo: cada pantalla
que dibuja, igual a él y funcionando en el ambiente publicado con datos
ficticios. Lo que el lienzo no dibuja queda para después.

El mismo día el equipo dio el MVP por terminado. Está integrado y desplegado
en el ambiente publicado (`6609ebd`, contrato 0.37.0, migración V024), con
las tarjetas del piloto encendidas, y lo que sigue es presentarlo con la
[guía de demostración](guia-de-demostracion.md), que siembra y reinicia una
empresa ficticia y genera su PDF.

Lo que trajo la última entrega (`feat/mvp-segun-el-lienzo`):

- **ACC-06, «Confirma que eres tú»:** las dos pantallas del expediente
  (contraseña y código) llevan la etiqueta, el título, la cuenta y «Cancelar
  y volver a Zenit» del lienzo; el flujo no cambió.
- **Portal instalable:** invitación a instalar en el teléfono, «Instalar
  Zenit», «Zenit en este equipo» en Mi perfil, «En línea · datos de las…» y
  el aviso sin conexión ([detalle](construir-el-portal.md#portal-instalable)).
- **«Mi asistencia»** salió del portal y «Ver tarjeta» abre el detalle de la
  tarjeta.
- **Los siete datos del lienzo:** la tarjeta de cada marcaje; quién programó
  el cambio de comida; cuándo, quién y por qué se suspendió una empresa, con
  la vista «Con cambio de comida»; «39 de 42 cerradas»; días trabajados,
  horario e incidencias resueltas en el reporte para nómina; las copias del
  expediente de toda la empresa para Administración; y las sedes de
  Supervisión y el segundo factor activo en Mi perfil.
- **Diferencias igualadas:** «Hoy · Esta semana» en el Panel, «Sede activa»
  y «Editar» en Configuración, la vista previa del PDF por páginas, «Revisar
  y aplicar» directo en la misma visita, y la búsqueda y el alta de empresas
  en la barra superior. Cerrar personas elegidas en Cierres se queda fuera:
  abriría un segundo camino para cerrar la semana.

Lo que falta:

1. **Ensayar con teléfonos y tarjetas físicas** las partes 7 y 8 de la
   guía: preparar una tarjeta en una terminal, asignarla y marcar; activar un
   teléfono personal y responder al cierre. El lado del servidor ya se
   ensayó en el ambiente publicado (ver la bitácora del 13 de noviembre).
2. **Correo de identidad**, a cargo de quien administra la cuenta de Brevo:
   autenticar el dominio y definir el remitente. Con eso la invitación llega
   por correo y «Olvidé mi contraseña» manda el enlace. Mientras, las cuentas
   las crea quien opera el servicio.
3. **La consola con la cuenta de operación**, recorrida en el ambiente
   publicado.

**Revisión del 16 de noviembre.** Los tres puntos de arriba siguen abiertos
y ninguno se cierra con código: necesitan a una persona.

| Pendiente | Qué hace falta | De quién |
| --- | --- | --- |
| Partes 7 y 8 de la guía con teléfono y tarjeta | **Hechas** en el ambiente publicado el 16 y el 17 de noviembre: Ana Torres respondió «Estoy conforme» desde la app y Cierres semanales muestra «Conformes 1». El lector viejo de la terminal quedó activo al cambiar la vinculación y se revocó a mano ([acta](qa-ambiente-publicado-2026-11-16.md)) | — |
| Correo de identidad | La credencial ya autentica en Brevo y el despliegue sabe subirla y encender «Olvidé mi contraseña» ([cómo](despliegue-en-servidor.md#correo-de-la-identidad)). Falta correr `desplegar.sh zenit --credencial` desde una estación con acceso SSH. El remitente es por ahora una dirección de Gmail (decidido el 16 de noviembre); más adelante se cambiará por una del dominio, autenticado en Brevo. La invitación por correo no está construida | Quien despliega |
| Consola con la cuenta de operación | **Pendiente de entrega** (decidido el 17 de noviembre): hoy nadie tiene una cuenta de operación en el ambiente publicado. Las del recorrido del 12 se borraron y la de `secrets/zenit-operator-credential.json` nunca se dio de alta. Hay que crearla al entregar: agregar el correo a `operator_emails` en el servidor, recrear el backend, crear la cuenta en Keycloak con su segundo factor y recorrer la consola (Empresas, ficha, Uso del mes y su CSV). Necesita acceso SSH | Quien despliega |
| «Instalar Zenit» en un teléfono | **Hecho** el 17 de noviembre en el Samsung: la invitación del portal instala la app, abre sin barra del navegador y Mi perfil dice «Ya está instalado» ([acta](qa-ambiente-publicado-2026-11-16.md)) | — |

Ese día se corrigió el reporte para nómina abierto con `?semana=` en un día
que no es inicio de semana (rama `fix/cierre-de-pendientes`, sin integrar ni
desplegar) y entraron a la bitácora las entradas del 10 al 12 de noviembre.
La landing de Zenit está publicada en `zenitlanding.fastsolution.com.mx`
(PR #73).

Acuerdos del 13 de noviembre sobre tarjetas y terminales:

- **Tarjetas.** Las seguras (DESFire) cuestan unos 3 dólares cada una. Por
  ahora se usan las MIFARE Classic que ya se tienen, que se pueden copiar:
  por eso la tarjeta guarda sólo un identificador con la clave de la
  empresa y ningún dato de la persona.
- **Terminal de sede.** Hoy es un teléfono; el alcance es una Raspberry con
  lector NFC.
- **Un teléfono que funciona como sede no guarda datos de ninguna persona.**
  O la sede tiene su terminal y el personal marca con tarjeta, o la sede
  tiene una etiqueta NFC que escanean los teléfonos personales. Por eso,
  quien pasa a marcar con su teléfono deja de usar tarjeta: es a propósito.

Las diferencias que no se pueden igualar (un dato que Keycloak no conoce,
una regla vigente o un límite del navegador) se quedan anotadas en
[construir el portal](construir-el-portal.md).

Después del MVP: las dos formas de marcar (etiqueta de la sede y su
pantalla), el chip con el que se vende y la tarjeta real, producción y datos
reales, la versión 1.0 del contrato, seguridad, marca definitiva y la
revisión manual de accesibilidad.

**Análisis de imágenes, 13 de noviembre:** el CI empezó a fallar en toda PR
por un aviso alto nuevo de zlib (CVE-2026-76844) en la imagen de identidad,
que ya estaba en `main` y en el ambiente publicado. Red Hat no ha publicado
la corrección; Java no usa la función con la falla (`gz_write`). Gabriel lo
aceptó en `.grype.yaml`, sólo para esa versión y mientras no haya corrección;
se revisa cuando Red Hat la publique o, a más tardar, el 13 de febrero de
2027. La PR #65 se integró antes de llevar la regla; la regla entró con la
PR #66 y `main` volvió a pasar, desplegado en `9f21144`.

**Acceso igual a la maqueta, 13 de noviembre:** el acceso con la marca está
desplegado (PR #64). Con la PR #65, integrada y desplegada en `9f21144`, las pantallas que el lienzo
dibuja (ingreso, «¿No puedes entrar?», código, configurar el segundo factor
y crear contraseña) tienen plantilla propia y quedan iguales a él en
escritorio y teléfono. ACC-06, la confirmación antes de descargar el
expediente, y el portal instalable llegaron después con el MVP según el
lienzo ([detalle](construir-el-portal.md#bloque-6-acceso-con-marca)).

**Consola de operación, 12 de noviembre:** el bloque 5 del portal está
integrado (PR #63) y desplegado, sin cambios al API: Empresas con
quién las administra, la ficha con sus acciones (comida, soltar la liga,
invitar otra administración, suspender y reactivar) y Uso del mes con su CSV.
Probado en local con sesión de operación; falta verlo con sesión en el
ambiente publicado
([detalle](construir-el-portal.md#bloque-5-consola-de-operación)).

**Despliegue y recorridos, 12 de noviembre:** el ambiente publicado corre
`f1637ac` (PR #61), con el contrato 0.36.0 y las migraciones hasta V023;
`/me` ya distingue la empresa suspendida y el portal lo dice. Los registros
DNS apuntan a la dirección actual del servidor; el resolutor de Google tardó
en soltar la anterior porque la zona tiene un TTL de un día. El portal se
recorrió por rol en local (190 vistas) y en el ambiente publicado (152
vistas, con cuentas temporales ya borradas), y se probaron sus acciones en
local, con importar CSV, el cierre y el reporte para nómina. El único
defecto del ambiente publicado, la tabla de Incidencias desbordada por
textos muy largos, se corrigió y está desplegado (PR #62, `32ca441`). De las
dos formas de marcar (PR #57) sólo existe el primer paso: falta la etiqueta
de la sede y su pantalla
([bitácora](bitacora-trabajo.md)).

**Tarjetas del piloto, 10 de noviembre (contrato 0.30.0):** decidido usar las
MIFARE Classic 1K disponibles hasta comprar DESFire EV3. La tarjeta guarda
sólo un código aleatorio con la firma del servidor ligada a su identificador,
sin datos de la persona. Una terminal la prepara y la da de alta en
inventario; el portal la asigna; la app comprueba la firma sin red y marca
también en release; el servidor vuelve a comprobarla. Nace apagado
(`CAPTURE_PILOT_CARDS` y el secreto `pilot_card_key`). Se retiraron
«Consultar tarjeta» y el formato que guardaba nombre y puesto. Aprobados el
contrato, el backend (unitarias y 128 de integración, 6 del piloto) y
Android (18 unitarias, lint, APK debug y release). Riesgo aceptado: la
Classic se puede clonar. [Detalle](guia-app-android.md#tarjetas-del-piloto-mifare-classic).
Probado con la tarjeta física en el Samsung contra el backend local:
preparar, marcar entrada y salida, rechazo al perderla y sectores cerrados
a las claves de fábrica ([acta](qa-android-tarjetas-piloto-2026-11-10.md)).
Faltan asignar y revocar desde el portal, el despliegue y la release en el
teléfono.

**Lo que sigue en el portal, 9 de noviembre:** el bloque 2 termina con
Dispositivos y tarjetas, el buscador y el menú Crear; después va el bloque 3,
Empresa. Qué pantallas entran, qué le falta al API (el detalle de una
tarjeta y las cifras por sede) y qué se necesita de Alexis para probar y
avanzar (decisiones, SMTP, mapa, despliegue, cuentas por rol, teléfono y
tarjetas) está en
[Lo que sigue](construir-el-portal.md#lo-que-sigue-dispositivos-y-tarjetas-y-empresa).

**Importar CSV según el lienzo, 9 de noviembre (contrato 0.29.0):** segunda
PR del Padrón. Importaciones con su historial y el modal de tres pasos:
subir, revisar sin cambiar nada y aplicar las filas listas; aplicar una
revisión del historial eligiendo otra vez el mismo archivo; descargar los
errores. Cada importación dice altas, con cambios y sin cambios. Aprobados
el backend (unitarias y de integración), el contrato y 285 pruebas del
portal; recorrida con sesiones reales en local, a 1440 y 390 px, sin
problemas. Integrado con la PR #44 (`main` en `8a52b0c`), sin despliegue
registrado.

**Personal y horarios según el lienzo, 9 de noviembre (contrato 0.28.0):**
primera pantalla del Padrón (bloque 2). Personas con filtros y búsqueda en el
servidor, ficha con horario vigente, sus días y los anteriores, tarjeta,
edición, baja con fecha efectiva y reactivación; alta con horario y tarjeta;
Horarios vigentes e históricos, crear y asignar desde una fecha a varias
personas; Fuentes del padrón. Aprobados el backend (102 unitarias y 122 de
integración), el contrato y 279 pruebas del portal; recorrida con sesiones
reales en local, a 1440 y 390 px. Integrado con la PR #43.

**Panel según el lienzo, 9 de noviembre (contrato 0.27.0):** cuarta y última
pantalla de Operación, en `/panel`, que es el inicio de Administración, RH,
Supervisión y Auditoría, y la campana de avisos de la barra superior. Una
empresa sin personal ve sus primeros pasos. El resumen de asistencia trae
quienes más horas llevan (`mostHours`). Aprobados el backend (102 unitarias
y 122 de integración), el contrato y 269 pruebas del portal; recorrida con
sesiones reales en local, a 1440 y 390 px, sin errores. El menú Crear pasa
al bloque 2 ([orden y pendientes](construir-el-portal.md)). Integrado con la
PR #42.

**Cierres según el lienzo, 8 de noviembre:** tercera pantalla de Operación.
La última corrida de la semana con su avance, los acuses que filtran la
lista, las pestañas de cerradas, bloqueadas (de las incidencias que bloquean)
y reabiertas, «Cerrar las pendientes» como corrida de toda la empresa o de
una sede, el cierre de una persona con sus días congelados y reabrir con
motivo. Recorrida con sesiones reales en local, cerrando y reabriendo de
verdad. Sigue Panel, la última del bloque 1
([orden y pendientes](construir-el-portal.md)). Integrado con la PR #41 el
8 de noviembre (`main` en `6faf0d7`); el despliegue no está registrado: el
9 de noviembre el ambiente publicado no respondió desde la estación de
trabajo y Docker estaba detenido, así que falta desplegar o confirmar que ya
se desplegó.

**Días de la semana, 8 de noviembre (contrato 0.26.0):** fase 6 del backend.
La semana trae cada día con su tiempo ordinario y extra, el cierre lo
congela y la asistencia de la empresa dice cuántos días llevan extra. La
ficha de Asistencia muestra «8:00 +1:05» y la tabla «Extra 3 de 4 días».
Integrado con la PR #40 y desplegado el 8 de noviembre.

**Incidencias según el lienzo, 8 de noviembre (contrato 0.25.0):**
segunda pantalla de Operación. Lista y tablero, búsqueda y filtros en el
servidor, detalle con las marcas del día para asignar y resolver, resueltas
con su historial, teléfono y el conteo de abiertas en el menú. Recorrida con
sesiones reales en local, resolviendo de verdad. Siguen la fase 6 del backend
(el extra de cada día, decidida antes del piloto), Cierres y Panel
([orden y pendientes](construir-el-portal.md)). Integrado con la PR #39 y
desplegado el 8 de noviembre.

**Asistencia según el lienzo, 8 de noviembre (contrato 0.24.0):** primera
pantalla de Operación. La semana de cada persona con ordinarias y extra contra
el tope de las reglas, lo de hoy y lo que pide atención; filtros con sus
conteos, búsqueda por nombre o número y sede en el servidor; ficha con la
semana día por día, los marcajes con su evidencia y los cierres con su acuse;
exportar la vista a CSV; teléfono. Recorrida con sesiones reales en local.
Falta: el tiempo extra de cada día (la semana calculada sólo trae el de la
semana) y siguen Incidencias, Cierres y Panel
([orden y pendientes](construir-el-portal.md)). Integrado con la PR #38 y
desplegado el 8 de noviembre.

**Marco del portal según el lienzo, 8 de noviembre:** primer bloque del
portal. Colores, tipografía Inter servida desde el portal, una dirección por
pantalla, barra superior, menú lateral ocultable con grupos plegables, barra
inferior de teléfono con «Más», menú de la cuenta y estados de sin permiso,
página no encontrada, error, cuenta sin empresa y sesión terminada. Las
pantallas anteriores siguen dentro del marco hasta reconstruir su sección.
Recorrido con sesiones reales de los cinco roles en local, a 1440 y 390 px,
incluido el expediente con verificación y descarga. Después: `/me`
distingue la empresa suspendida (contrato 0.36.0), «Mi asistencia» salió del
portal (13 de noviembre) y queda el canal de «Ayuda y soporte»
([orden y pendientes](construir-el-portal.md)). Integrado con la PR #37 y
desplegado el 8 de noviembre.

**Consola de operación para el portal, 7 de noviembre (contrato 0.23.0):**
quinta y última fase del backend de la maqueta. La lista de empresas busca
por nombre o identificador y filtra en el servidor por estado y por el estado
de su administración, y cada empresa trae quién la administra y si ya entró;
`GET /tenants/summary` da los conteos. `GET /tenants/usage` da el uso de un
mes de todas las empresas por páginas y `GET /tenants/usage/summary` sus
totales. Quien opera el servicio invita a otra administración cuando nadie la
administra con su cuenta. Migración V017: la persona dentro del índice de
marcajes por hora, para contar sólo del índice. Medido con 870 empresas y
1.7 millones de marcajes: listas y conteos entre 24 y 45 ms, totales del mes
entre 150 y 230 ms
([reglas y medición](logica-de-negocio.md#consola-de-operación)). Falta que
el portal las consuma. Desplegada en el ambiente publicado el 8 de noviembre.

**Usuarios, reportes y bitácora para el portal, 7 de noviembre (contrato
0.22.0):** cuarta fase del backend de la maqueta. La lista de usuarios busca
y filtra en el servidor y trae si cada persona puede descargar el expediente
y desde cuándo, con `GET /users/summary`. `GET /exports` da el historial de
exportes con quién los pidió y descargó, y `GET /dossiers` las copias propias
del expediente. La bitácora filtra por quién actuó, por la persona u objeto y
por grupo de acciones, y `GET /audit-log/summary` la cuenta hasta 10 000.
Migración V016. Medido con 100 000 acciones: menos de 30 ms por página o
cuenta ([reglas y medición](logica-de-negocio.md#bitácora)). Desplegada en el
ambiente publicado el 7 de noviembre; falta que el portal la consuma.

**Padrón y buscador para el portal, 7 de noviembre (contrato 0.21.0):**
tercera fase del backend de la maqueta. Personas, tarjetas y lectores se
buscan por fragmento sin acentos (`q`) y se filtran en el servidor por
horario, sin tarjeta, varios estados o sin señal, con sus conteos en
`/employees/summary`, `/cards/summary` y `/devices/summary`. Las respuestas
traen la etiqueta de la tarjeta vigente, quién tuvo cada tarjeta por última
vez y el nombre de la persona de cada teléfono. `GET /imports` da el
historial con el nombre del archivo y de quien lo subió, y una revisión se
aplica volviendo a subir el mismo archivo. Migración V015. Medido con 5 000
personas y 5 000 tarjetas: listas y conteos entre 4 y 65 ms
([reglas y medición](logica-de-negocio.md#búsqueda-y-filtros-del-padrón)).
Desplegada en el ambiente publicado el 7 de noviembre; falta que el portal la
consuma.

**Incidencias, cierres y bitácora para el portal, 7 de noviembre (contrato
0.20.0):** segunda fase del backend de la maqueta. Las incidencias filtran en
el servidor por severidad, asignación y si bloquean un cierre, ordenan por
severidad o resolución y traen los nombres de quien las atiende;
`GET /incidents/summary` da sus conteos y `GET /incidents/{id}/assignees` a
quién se pueden asignar, que son sólo quienes pueden resolverlas. Los cierres
filtran por sede, estado y acuse, con `GET /week-closures/summary`, y la
bitácora trae el nombre de quien actuó y de lo que tocó. Migración V014.
Medido con 30 000 incidencias y un año de cierres: menos de 30 ms por lista o
conteo ([reglas y medición](logica-de-negocio.md#lista-y-conteos-de-incidencias)).
Desplegada en el ambiente publicado el 7 de noviembre; falta que el portal la
consuma.

**Asistencia de la empresa, 7 de noviembre (contrato 0.19.0):** primera fase
del backend que pide la maqueta aprobada del portal. `GET /attendance/weeks`
da la tabla de asistencia por páginas, con filtros en el servidor, y
`GET /attendance/summary` los números del panel; las dos usan el mismo cálculo
que la semana de una persona y respetan el alcance de Supervisión. Medido con
300 personas: página de 50 en unos 30 ms y panel en unos 90 ms
([reglas y medición](logica-de-negocio.md#asistencia-de-la-empresa)).
Desplegada en el ambiente publicado el 7 de noviembre; falta que el portal la
consuma.

**Continuación con tres agentes, 6 de noviembre:** acuse del portal con ajuste
de línea; 218 pruebas, TypeScript y build aprobados. Propuestas IAM/lifecycle
privadas listas para `Cliente-demo`, sin aplicación. E6 revisada sin cambios
redundantes; cobertura Android de cancelación añadida y tres escenarios del
helper aprobados, con suite JUnit offline bloqueada y regresión nueva pendiente.
DNS observado aún no apunta a Hostinger; no hubo migración ni conexión SSH.
[Acta y estado de las 17 tareas](qa-continuacion-multiagente-2026-11-06.md).
Se conservan 17 tareas abiertas y seis P0, sin purga ni despliegue.

**Respuestas parciales del 6 de noviembre:** instancia `Cliente-demo` e IP
incorporadas en la configuración privada local. Alexis administra las operaciones
con elevación; Gabriel o Alexis atienden DNS/firewall. Hay nginx existente y
usuario de despliegue sin sudo. Confirmados por chat el dominio
`https://zenit.fastsolution.com.mx`, 2 CPU, 8 GB RAM y 50 GB de disco;
las URL locales ya coinciden. Faltan usuario/puerto SSH, clave privada,
host verificado, distribución/versión y confirmar Docker, DNS/TLS y espacio libre. El
[formulario](datos-para-finalizar-tareas.md) recoge lo respondido y lo pendiente;
el resto de bloques sigue abierto. No hubo conexión ni despliegue. Los cortes
siguientes conservan su fecha; continúan 17 tareas abiertas y seis P0.

**Continuación del 6 de noviembre:** 218 pruebas del portal, TypeScript y
build Vite 8.1.0 aprobados ahora; identidad estática: cinco aprobadas y seis
casos de runtime omitidos. Docker deniega acceso y el control del navegador
está indisponible; no acredita nuevos ensayos reales ni accesibilidad manual.
Bucket/región privados coinciden con lo confirmado; IP/SSH, instancia/clave
pública age, IAM y custodios siguen pendientes. [Evidencia y comandos](bitacora-trabajo.md#6-de-noviembre-de-2026--continuación-y-verificación-del-portal).
Se mantienen 17 tareas abiertas y seis P0, sin despliegue ni purga.

**Decisión final del 6 de noviembre:** VPS Hostinger en **United States -
Phoenix** y **bucket AWS S3 de `bucket.md`, `us-east-2`**, confirmado por el
usuario en sustitución de Firebase/GCS. Perfil SSH local preparado para la
IP; dominio pendiente en `servidor.env`. Configuración privada de respaldo
preparada con bucket/región; transporte AWS nativo y autoprueba final
aprobados, sin consultas remotas. Límite de 5 GiB explícito; faltan IAM,
custodia y recuperación real. [Archivos y seguimiento](TareasPendientes.md#resolución-por-frente--6-de-noviembre-de-2026).

**Corte anterior del 6 de noviembre, previo a confirmar AWS:** Hostinger y
Firebase/GCS eran los destinos declarados. [Seguimiento de las
17 tareas](TareasPendientes.md#resolución-por-frente--6-de-noviembre-de-2026).
[E6 con ZIP nuevo/acuses, MFA y JAR sin red](qa-expediente-e6-2026-11-06.md)
aprobado; [comida visual sin red en Samsung](qa-android-visual-2026-11-06.md)
aprobada con datos intactos. Portal corrige un acuse ajeno a la versión del
cierre: 218 pruebas y compilación aprobadas; identidad real, 11 casos
distintos aprobados. Respaldo GCS adaptado y autoprueba final aprobada;
falta destino real y CI Linux. Los seis P0
mantienen provisión, condiciones concretas y aceptación que faltan; no hubo
despliegue, purga ni aceptación pública. Los cortes siguientes son históricos.

**Avance del 6 de noviembre:** base sincronizada con `origin/main/5b0a66c`,
incluida PR #29. Revisión de pendientes con dos agentes y primera corrección
Android: el aviso/política de comida se actualizan al llegar la vigencia sin
otra operación ni red. 17 unitarias, lint y APK aprobados; autoensayo Samsung
API 37 aprobado en ambos sentidos con servidor cerrado, preservando los tres
SHA-256 operativos. [Acta y límites](qa-android-2026-11-06.md).
Falta recorrido visual y expediente nuevo con acuses/MFA/JAR independiente.
Docker responde sin contenedores activos; no se iniciaron backend/identidad.
Se mantienen **17 tareas abiertas y seis P0**; sin publicación ni despliegue.
Los cortes siguientes conservan sus fechas.

**QA Android del 5 de noviembre, posterior al corte siguiente:** APK actuales,
15 unitarias, lint y autoensayo aprobados en Samsung API 37. Contra backend
real local aprobaron personal (captura/sincronización y dos versiones/acuses)
y terminal (cola conservada tras desconexión USB, sincronización y semana
personal 403). Accesos ficticios retirados y tres archivos operativos intactos
por SHA-256. [Acta y límites](qa-android-2026-11-05.md). No cierra los P0 ni
acredita NFC autenticada o aceptación pública.

**Corte técnico vigente del 5 de noviembre de 2026:** las 17 tareas se
atendieron en orden de necesidad y su [resultado individual y condición de
cierre están en la bitácora](bitacora-trabajo.md#5-de-noviembre-de-2026--ejecución-de-las-17-tareas-por-necesidad-inmediata).
El usuario sustituyó Q01 por **VPS/instancia privada por cliente**, S3
administrado por desarrolladores y custodia del administrador con relevo
documentado; SMTP/remitente se anexarán después. Q10–Q13 fueron aprobadas e
implementadas: suspensión mantiene dispositivos existentes, baja con fecha
revoca tarjeta/termina horario y supervisores operan en sedes asignadas.

Árbol local candidato **0.18.0, V012/V013**: 85 unitarias backend, 101
integraciones PostgreSQL, 216 pruebas web y 14 de identidad aprobadas; sin
omitidas. Contratos y compilación válidos. Cinco imágenes reconstruidas y
analizadas sin críticas/altas; no acredita el servidor público. Respaldo S3
automatizado y autoprueba sin red preparados, recuperación local ensayada;
falta bucket/timer y recuperación en el destino real. Cálculo diario y semanal
incorporado sin duplicar extra; quedan descanso computable, condiciones
contractuales/regímenes especiales y evidencia del acuse. No se habilitó
captura física release ni purga Android. Permanecen **17 tareas abiertas total
o parcialmente y seis P0**; código local de la tarea 5 completo, aceptación
desplegada pendiente. [Guía para el cliente](guia-demo-cliente.md) y
[PDF paso a paso](../output/pdf/guia-demo-zenit-cliente.pdf).

Los apartados anteriores a este corte son antecedentes, con sus pruebas y
límites originales. No sustituyen estas decisiones ni requieren volver a
preguntar Q01/Q10–Q13.

Qué está hecho, qué falta y qué no se ha verificado. Se actualiza cuando
cambia alguna de las tres cosas.

**Criterio legal ampliado del 5 de noviembre:** las
[respuestas que determina la reforma de 40 horas y la LFT](revision-juridica-jornada-acuse.md#respuestas-legales-aplicables--5-de-noviembre-de-2026)
quedan como requisitos de desarrollo, sin otra elección del equipo. Q06/Q07/
Q14/Q15 conservan sólo implementación, evidencia y las precisiones que la
norma no resuelve por sí sola; no un bloqueo genérico por falta de dictamen.
La documentación no acredita corrección del cálculo ni aceptación integral.

**Resoluciones del 5 de noviembre:** Q01 ratifica producción exclusiva de
Zenit administrada por fastSolution con aislamiento lógico; Q02 exige
respaldo externo diario/30 días, RPO 24 h y RTO 4 h y descarta la propuesta
semanal. Q03 elige correo verificado para contraseña, 12 códigos de Keycloak
26.8.1 para pérdida de OTP y soporte con doble aprobación como último recurso.
Q04 elige SMTP provisional y cuentas personales con MFA, turnos
primario/respaldo y sin credenciales compartidas. Falta provisión y prueba;
se sustituyen las preguntas de elección anteriores, no se cierran los P0.
Q23 conserva ratificación de SUP-025 y aceptación desplegada de la PR #26.
[Decisiones y pendientes por clave](dudas-producto-para-equipo.md).
Esta actualización es documental; el corte técnico siguiente conserva su fecha.

**Corte vigente del 4 de noviembre de 2026.** `main` local y `origin/main`
coinciden en `645174d`, después de incorporar 16 commits sin conflictos.
Las PR #22–#26 ya están integradas: E4/E5 y E6 técnica, aplicación de
identidad en el despliegue, uso mensual/accesibilidad automática, retiro de
`backend/bin/` y cambio programado de comida (API 0.17.0, V011). No queda
trabajo propio de código para una PR; los 29 cambios recibidos eran copias
generadas, preservadas con SHA-256 en respaldo local y stash.

Verificado ahora: **72 unitarias backend, 214 pruebas del portal y
compilación web**, sin fallos; identidad estática con cuatro aprobadas y
dos omitidas. Gradle se ejecutó localmente con JDK 25, sin red. En la
comprobación posterior Docker ya responde fuera del sandbox: el motor está
disponible y los servicios de Zenit están detenidos. No se repitieron
integración PostgreSQL ni identidad real. Tampoco Android, CI remoto o servidor público; no se infiere
la versión desplegada a partir de la integración en Git.

El [contexto para reanudar](TareasPendientes.md#contexto-para-reanudar--4-de-noviembre-de-2026)
registra el entorno y las siguientes verificaciones: arranque aislado/integración,
cambio de comida en portal/teléfono, accesibilidad manual y aceptación
integral E6/Q07/Q14. Permanecen **17 tareas globales abiertas y seis P0**.
[Evidencia del corte](bitacora-trabajo.md#4-de-noviembre-de-2026--sincronización-local-y-contexto-para-continuar).
Los avances siguientes conservan su fecha y son históricos.

El [flujo del producto y pendientes](flujo-del-producto-y-pendientes.md)
explica el orden de uso. El bloqueo directo de captura Android en release
está en `AttendanceRepository.capture()`, que exige debug hasta integrar
autenticación real de tarjetas; no es sólo una prueba física pendiente.

**Avance del 1 de noviembre — cambio programado de la comida.** `main` en
`792ca5a` está desplegado en el servidor compartido, con datos ficticios. La
rama `feat/cambio-programado-comida` quita el cambio inmediato de la política
de comida: se programa con motivo, entra el primer día de semana de la empresa
dentro de la siguiente quincena con al menos 7 días de aviso y se puede
cancelar antes (API 0.17.0, 75 operaciones, migración V011). Cada marca y cada
semana usan la política de su día; el portal y la app avisan del cambio y la
app lo aplica al llegar la hora aunque no tenga red. El historial entra al
expediente de la empresa. Backend: 72 pruebas unitarias y 95 de integración;
portal: 214; Android: 15 unitarias, lint y APK. Sin verificar: el aviso en un
teléfono real y el recorrido en el ambiente publicado, que espera la PR. Los
cortes siguientes son históricos.

**Avance del 30 de octubre — medición y accesibilidad.** `main` en `ddab8dc`
está desplegado en el servidor compartido, con datos ficticios. La rama
`feat/medicion-uso-y-accesibilidad` agrega el uso mensual por empresa para
facturar (API 0.16.0, 71 operaciones, sólo conteos y sólo para quien opera) y
la revisión automática de accesibilidad del portal, con axe-core y el
contraste de la paleta. Falta el recorrido manual de accesibilidad
([detalle](accesibilidad.md)). Backend: 67 pruebas unitarias y 90 de
integración; portal: 205. Los cortes siguientes son históricos.

**Entrega posterior del 28 de octubre — E4/E5 y E6 técnica.** La rama
`feat/expediente-e4-e6-qa` incorpora E4/E5 desde la PR #21, integrada en E2/E3
después de que #20 llegara a main. [PR #22 abierta contra main](https://github.com/Alsegurarp/fs_asistencias/pull/22),
sin integrar; CI remoto en curso al publicar. API 0.15.0, 70 operaciones, desafío OIDC
con MFA nuevo, autorización/descarga de un uso y portal. [E6](entrega-expediente-e6.md)
añade verificación y consulta independientes sin red; su aceptación integral
conserva Q07/Q14. Backend: 67 unitarias/88 integraciones aprobadas; portal:
189; identidad real: ocho sin omisiones; Android: 13 unitarias, lint y APK.
Docker se restableció y la [QA técnica local en Samsung](qa-android-2026-10-28.md)
aprobó con almacén separado: captura personal/terminal, sincronización,
objeción, recuperación, reapertura/conformidad y 403 para terminal. El acta
declara los límites visuales/públicos. Publicación en bitácora. Sin despliegue público ni purga;
se mantienen 17 tareas globales y seis P0. Los cortes siguientes son históricos.

**Estado verificado al 28 de octubre de 2026.** `main` local y GitHub
coinciden en `fa2396d`; la [PR #20](https://github.com/Alsegurarp/fs_asistencias/pull/20)
ya está integrada. E1–E3 entregadas técnicamente: API 0.14.0, 67 operaciones,
permiso explícito y preparación del expediente con V009. Los cuatro trabajos
del [CI de main](https://github.com/Alsegurarp/fs_asistencias/actions/runs/40554372464)
aprobaron. Recuento de resultados locales conservados: 60 unitarias y 83
integraciones, sin fallos/errores/omisiones; no se ejecutaron otra vez.
**Siguiente desarrollo: E4 → E5; E6 puede iniciar verificación del formato**
con los ejemplos existentes y mantiene su aceptación/decisiones pendientes.
La descarga sigue cerrada; no se acredita despliegue de E2/E3.

Docker Desktop no ofrece actualmente la tubería del motor; no se comprobaron
servicios, teléfono ni servidor público. Los cambios previos de `backend/bin/`
se preservan. Continúan 17 tareas globales abiertas y seis P0. Consultar la
[bitácora de este corte](bitacora-trabajo.md#28-de-octubre-de-2026--avance-verificado-y-pendientes-priorizados)
y el [trabajo priorizado con dependencias y criterios](TareasPendientes.md#trabajo-priorizado-con-el-contexto-del-28-de-octubre).
Los cortes siguientes son históricos y no sustituyen este estado.


**Estado local vigente del 27 de octubre: E2–E5 implementadas y probadas.**
[E4/E5](entrega-expediente-e4-e5.md) completan MFA nuevo, autorización de un
uso y portal; API 0.15.0, formato 1. Aprobaron 64 unitarias, 88 integraciones,
189 pruebas web, 11 de identidad real y la historia en Chrome con ZIP íntegro.
Ambos contratos y modelos PlantUML V010 comprobados. E6, Q07/Q14 y aceptación
siguen pendientes; no hay despliegue público de esta entrega.
[PR #21](https://github.com/Alsegurarp/fs_asistencias/pull/21) abierta sobre
la rama de #20; CI remoto en curso al publicar. Ambas siguen sin integrar.

**Corte anterior del 27 de octubre: E2/E3 implementadas y probadas.**
[Acta y pruebas](entrega-expediente-e2-e3.md): permiso explícito/aislamiento y
preparación íntegra por bloques, API 0.14.0, 60 unitarias y 83 integraciones
aprobadas sin omisiones, perfiles anuales 50/300 y ambos contratos válidos.
[Modelo jerárquico PlantUML](dbFlow/01-jerarquia.puml) y
[relaciones](dbFlow/02-relaciones.puml) incorporan V009. E4/E5/E6 siguen
pendientes; la descarga continúa cerrada. El modelo de relaciones se corrigió
para Plan UML/PlantUML 1.2025.10 y se verificó también con 1.2026.8.
[PR #20](https://github.com/Alsegurarp/fs_asistencias/pull/20) abierta y sin
integrar; [CI en curso](https://github.com/Alsegurarp/fs_asistencias/pull/20/checks)
al publicar. No hay despliegue de esta entrega. Los cortes siguientes conservan
su evidencia histórica.

**Revisión anterior del 27 de octubre, previa a E2/E3.** La
[verificación de E2–E5](verificacion-e2-e5-2026-10-27.md) confirma E1 integrada
en `main/f4104e1` mediante PR #19, con los cuatro trabajos de CI de la PR
aprobados. E2–E5 siguen sin implementar; orden: **E2 → E3/E4 → E5**.
Docker responde, sin servicios del proyecto activos. Se preservaron los
cambios previos de `backend/bin/`; no se ejecutaron nuevas pruebas locales.
La issue #18 sigue abierta, con su lista sin actualizar. Los cortes siguientes
son históricos; E6 y los bloqueos globales conservan su alcance.

**Corte anterior: 26 de octubre de 2026.** El
[listado para desarrollo](tareas-desarrollo-2026-10-26.md) contrasta código y
GitHub: PR #15/#16 integradas, CI de main/5d7b783 aprobado en sus cuatro
trabajos y la issue #18 abierta. E1 entrega el
[contrato/formato candidato](contrato-expediente-e1.md) con ocho pruebas nuevas
aprobadas; E2 es el siguiente desarrollo. E3–E5 tienen dependencias internas
y E6 conserva Q07/Q14/aceptación.
Mejoras Android del 26 integradas, con QA visual de esa interfaz pendiente.
Docker disponible para E1; servidor/teléfono no verificados. Se conservan
17 tareas globales abiertas y seis P0; los cortes siguientes son históricos.

E1 publicada en `b5aff1f`, [PR #19 abierta](https://github.com/Alsegurarp/fs_asistencias/pull/19),
sin integrar. Las 56 unitarias, 75 integraciones, lint y análisis de secretos
locales aprobaron; CI remoto sigue en curso al corte del 26 a las 23:15 de
Ciudad de México. La [bitácora](bitacora-trabajo.md#tarea-realizada-y-trabajo-restante)
declara E1 realizada y E2–E6 pendientes, con dependencias y límites.

Actualización del **23 de octubre de 2026**, posterior al criterio legal:
el usuario aprueba [expediente aislado por empresa y MFA por descarga](expediente-empresa.md).
Permiso específico y autorización nueva de un solo uso; el permiso amplio de
los CSV semanales no se extiende al expediente. La suite aislada de Keycloak
aprobó 10/10 sin omisiones, incluida la nueva prueba MFA; paso de CI preparado
localmente, sin publicar/ejecutar en remoto. El permiso, API, archivo íntegro y recuperación
fuera del servicio siguen pendientes. No se fija plazo de purga Android ni se
cierran Q03/Q04 o Q10–Q13. La distribución actual es Keycloak comunitario
26.8.1 sobre UBI; Red Hat build of Keycloak no está instalado.

Implementación declarada en [E1–E6](expediente-empresa.md#tareas-declaradas-para-implementación):
contrato, permiso específico, preparación, autorización con MFA, portal y
recuperación independiente. Pendientes, con sus dependencias y aceptación;
la prueba aislada no habilita descargas empresariales.

Corte anterior del **23 de octubre de 2026**: respaldo concurrente validado
localmente y en CI, con los cuatro trabajos aprobados para `ffa8306` en la
[PR #15 en borrador](https://github.com/Alsegurarp/fs_asistencias/pull/15);
integración en `main` pendiente. El usuario fija la legislación mexicana
como base de las tareas de sesión 3/5 y criterio rector del desarrollo.
[Conservación, recuperación y terceros](revision-juridica-jornada-acuse.md#recuperación-por-el-empleador-y-servicios-de-terceros)
documentados; faltan archivo recuperable por empresa, disponibilidad local y
opciones operativas no determinadas por la ley. Q03/Q04 de identidad siguen
pendientes. No se purga, habilita correo ni declara cumplimiento integral.

Avance anterior del **23 de octubre de 2026**, tareas de sesión 1–5:
el autoensayo concurrente de respaldo **aprobó localmente**, con restauración
sin origen, contraseñas nuevas y rechazos de alteraciones. Se corrigió el
montaje `noexec` del auxiliar de prueba y se preparó su ejecución en CI.
[Evidencia y límites](bitacora-trabajo.md#23-de-octubre-de-2026--respaldo-concurrente-validado-y-preparación-de-ci).
Retención Android, recuperación/SMTP y reglas de negocio esperan las
elecciones concretas Q14, Q03/Q04 y Q10–Q13, solicitadas al usuario.
Permanecen 17 tareas globales abiertas y seis P0; no hubo despliegue público.

Revisión anterior de contexto del **23 de octubre de 2026**: `HEAD` y la referencia
local `origin/main` siguen en `0723baf`; no se volvió a consultar el remoto.
Hay cambios locales sin commit en el autoensayo de respaldo concurrente y
su paso de CI. El registro disponible sólo muestra acceso denegado a Docker:
esa ampliación **no está validada**. Se preservan también los cambios de
`backend/bin/`. El avance integrado, las decisiones aprobadas y las
dependencias se consolidan en la [bitácora](bitacora-trabajo.md) y las
[tareas posibles](tareas-criticas-primero.md#tareas-posibles-desde-el-corte-del-23-de-octubre).
No cambia el conteo de 17 tareas abiertas ni los seis P0.

Sincronización anterior del **23 de octubre de 2026**: `git pull origin` avanzó
`main` de `579270f` a `0723baf`, igual que `origin/main`, sin conflictos.
Quedan integradas las PR #13 y #14. Se conservaron los cambios locales
previos de `backend/bin/`; no son una entrega nueva. Se revisaron historial,
actas y prioridades sin repetir pruebas ni comprobar servicios o CI remoto.
Se mantienen 17 tareas abiertas total o parcialmente y seis P0; el servidor
público sigue diferido por indicación del usuario.

Actualización local del **22 de octubre de 2026**, desde `main`/`ad21177`:
[17/17 casos de horarios/importación en navegador, línea base de carga de
50/300 empleados y revisión de imágenes](qa-local-2026-10-22.md).
[Retención Android analizada](retencion-android.md), sin fijar plazo ni purga.
La comprobación del servidor público queda diferida por indicación del usuario.
Corrección posterior del CI de la PR #14: [Keycloak 26.8.1 con Java corregido,
cinco imágenes sin críticas/altas y nueve pruebas de identidad](seguridad-keycloak-2026-10-22.md).
Se retiran las seis excepciones antiguas de pcre2; quedan hallazgos menores
y desconocidos documentados. No acredita despliegue ni aceptación pública.
Se mantienen 17 tareas globales abiertas total o parcialmente y seis P0;
los conteos y versiones siguientes conservan su fecha de comprobación.

El avance y lo que falta para cerrar las tareas críticas de jornada, acuse y
respaldo se detallan en la [Bitácora de trabajo](bitacora-trabajo.md).

El 21 de octubre aprobaron los [33 casos A5 locales](qa-a1-a5-2026-10-21.md),
con sesiones reales, OTP, renovación/salida, acuse, configuración y bloqueos.
Se corrigieron los permisos temporales que impedían servir recursos de
Keycloak y se amplió la instrumentación Android para rechazar un acuse ajeno.
La aceptación del usuario y del ambiente público conserva sus requisitos.

Corte documental anterior: 21 de octubre de 2026, sobre `main`/`907a93a`.
Actualización sobre `4852c66`: [semana/acuse Android visual contra backend
real local aprobados](qa-android-semana-acuse-2026-10-21.md). Servicios
locales levantados, ocho migraciones exitosas y teléfono restaurado al
terminar. La aceptación pública y del usuario conserva sus requisitos.
A1–A5 integradas en `main`/`e4d7683`
mediante la [PR #10](https://github.com/Alsegurarp/fs_asistencias/pull/10),
con sus cuatro trabajos de [CI aprobados](https://github.com/Alsegurarp/fs_asistencias/actions/runs/39504126988).
[Resultado actual](entregas-a1-a5.md): contrato 0.13, reactivación, consulta
personal, recuperación de acuses y cambio obligatorio de contraseña. El
[guion QA](qa-a1-a5.md) conserva sus criterios de repetición y el acta local;
la aceptación del usuario y pública sigue pendiente.
La [verificación local](verificacion-local-2026-10-20.md) repitió backend,
portal, Android, identidad, contrato, seguridad y restauración; ese corte
terminó con el ambiente en ejecución y V008 aplicada. Al comenzar la revisión
del 21, Docker estaba detenido; no se debe inferir disponibilidad actual de
una bitácora anterior. Incluye semana/acuse y herramientas
MF1K Android. El despliegue público y la aceptación con sesión real siguen abiertos.
La [validación de tareas 1 a 6](validacion-tareas-1-a-6.md)
separa resultados comprobados de decisiones y pruebas manuales pendientes.

## Prueba desde cero en el ambiente publicado: notas

Recorrido del 2 de diciembre de 2026 en la empresa «Fah» con la cuenta de
Administración, a pedido de Alexis («una prueba de Zenit desde 0, desde
asignar una terminal»). Sin cuenta de operación ni SSH, no se pudo dar de
alta una empresa nueva. Reporte completo para René:
[qa-ambiente-publicado-2026-12-02.md](qa-ambiente-publicado-2026-12-02.md).
**Bloqueante:** el servidor no tiene encendidas las tarjetas del piloto (ver
la primera fila en negritas). Notas sin resolver todavía:

| Nota | Detalle | Dónde |
| --- | --- | --- |
| Decir qué falló al iniciar sesión | Sugerencia: en la prueba los intentos fallidos fueron por usar otro correo, no una falla. Hoy Keycloak no distingue si falló el correo o la contraseña. Decidir antes de cambiarlo: separar el mensaje deja saber qué correos tienen cuenta (enumeración). Una opción intermedia es explicar mejor el aviso y enlazar «¿No puedes entrar?» | Tema de acceso de Keycloak (`infra/`) |
| Columnas de la plantilla CSV poco claras | Los encabezados son nombres internos (`external_id,display_name,employment_start,site_name`) que no dicen qué va en cada columna. Usar los títulos del formulario de alta: «Número de empleado» (`external_id`), «Nombre», «Fecha de ingreso» y «Sede», y que la importación acepte los nuevos y los actuales. Revisar también cómo la abre Excel en español (separador y UTF-8 con BOM) | `web/public/plantilla-empleados.csv`, importación del backend |
| Nombre del archivo descargado | Usar nombres que digan qué es y cuándo se bajó, por ejemplo `zenit-plantilla-personal.csv` para la plantilla y `zenit-personal-horarios-2026-12-02-0237.csv` para exportes (con fecha y hora). Unificar el criterio en todas las descargas del portal (`files.ts`, `importsModel.ts`, `Attendance.tsx`, `AuditReport.tsx`, `TenantUsage.tsx`). El servidor manda la plantilla como `application/octet-stream`; conviene `text/csv; charset=utf-8` | `web/src`, nginx del portal |
| Calendario con la paleta de Zenit | Los campos de fecha usan el calendario nativo del navegador, que no toma los colores de la marca. Cambiarlo por un selector propio con la paleta | `PersonnelForms.tsx`, `EmployeeSheet.tsx`, `IncidentSheet.tsx`, `AuditReport.tsx` |
| **La terminal no ofrece «Preparar tarjetas»** | El teléfono (Samsung SM-S928B, app compilada el 2 de diciembre) quedó vinculado como terminal de «Fah», pero la sesión que entrega el servidor no trae `pilotCards`: la app oculta la sección (`OperationalScreen.kt`, condición `state.pilotCards`) y cada tarjeta acercada sale «Rechazado: La tarjeta no está registrada». El servidor sólo manda `pilotCards` si `CAPTURE_PILOT_CARDS=true` y `pilot_card_key` tiene la clave (`PilotCards.kt`, `enabled`). El 16 de noviembre sí funcionaba. Revisar con SSH `demo.sh estado` o el archivo `ZENIT_SECRETOS/pilot_card_key` y el `.env` vivo; si la clave se perdió, reinstalarla invalida las tarjetas ya preparadas | Servidor (quien despliega) |
| La única tarjeta de «Fah» es manual | `T-010` se dio de alta con «Registrar tarjeta» (huella manual), que no corresponde a una tarjeta física: acercar una MIFARE real no la reconoce. Explicar en el portal que «Registrar tarjeta» es para huellas conocidas y que las físicas se preparan en la terminal | `web/src/Cards.tsx` |
| Hora de los recibos distinta a la del teléfono | Los recibos dicen 04:03 cuando el teléfono marcaba 03:03: la empresa está en hora de Cancún y el teléfono en la del Centro. Es correcto, pero confunde; conviene indicar la zona en el recibo | App Android |
| Invitación de auditoría sin correo | Invitar a un auditor con «enviar» respondió 503 `audit-mail-unavailable` (Error 710), correlación `48f9d1db-8edd-475d-8fb8-2df133735bfc`. Causa probable, confirmada el 17 de diciembre desde una estación: la cuenta de Brevo bloquea las IPs no autorizadas («unrecognised IP address»). Con la IP autorizada, la clave de API y el remitente `zenit@fastsolution.com.mx` funcionan. Falta autorizar la IP del servidor o, mejor, desactivar el bloqueo (la IP del servidor es dinámica), y confirmar que el servidor tiene esa clave (`AUDIT_BREVO_API_KEY` con `desplegar.sh zenit --credencial`) | Quien administra Brevo; quien despliega |
| **Prod sin llaves de correo (27 de diciembre)** | Ya sin el bloqueo de IP en Brevo, invitar a un auditor en prod da Error 715 con «Enviar por correo» (falta `AUDIT_BREVO_API_KEY`) y Error 720 con «Generar enlace»: la cuenta se crea, pero Keycloak no puede mandar el correo de activación porque no tiene el SMTP. El último despliegue se hizo sin el archivo de credenciales. Volver a desplegar con `desplegar.sh zenit <commit> --credencial <archivo>` (líneas `SMTP_*` y `AUDIT_BREVO_API_KEY`) y revisar en Keycloak (realm `zenit` → Email) el remitente | Quien despliega |

## Horas: qué zona se muestra

Decidido el 27 de diciembre de 2026: cada marca se muestra en la hora de la
sede donde se grabó, que es la que vivió la persona, y dice su zona cuando no
coincide con la de la empresa («02:37, hora de Tijuana»). Días, semanas,
totales, cierres, bitácora y descargas se cuentan en la hora de la empresa, y
las pantallas lo dicen («hora de Cancún»). Sin sede conocida, la marca va en la
hora de la empresa. Está en `web/src/zones.ts` y en `zonaDeSede` /
`horaDeMarcaje` de `audit-portal/src/auditoria.php`.

| Pendiente | Detalle | Dónde |
| --- | --- | --- |
| Hora en la app Android | La terminal y los recibos formatean en la zona de la empresa (`AttendanceRepository.kt`, `scanResult`). Con la regla nueva deberían usar la de la sede de la terminal, o la de la sede evaluada en un teléfono personal | `android/` |
| Agregar una marca al resolver | El formulario pide la hora en la hora de la empresa y lo dice («Hora de Cancún»), aunque las marcas del día se ven en la de su sede. Si la sede está en otra zona, conviene pedirla en la de la sede; el backend convierte con la zona de la empresa | `web/src/IncidentSheet.tsx`, resolución de incidencias del backend |
| Lista de Asistencia y tramos del día | «En turno 05:32» y los tramos de la semana siguen en la hora de la empresa porque salen de los cálculos; la ficha de la persona muestra cada marca en la de su sede. Los horarios también tienen su propia zona | `web/src/attendanceModel.ts` |
| Día por día del portal de auditoría | Entradas, salidas, faltas y retardos se comparan con el horario en la hora de la empresa; el registro de marcajes y su detalle ya van en la de la sede | `audit-portal/src/auditoria.php` (`asistenciaDiaria`) |
| Fecha de cierre en el CSV para nómina | La columna `closed_at` sale como instante UTC con microsegundos (`Exports.kt`, `row.closedAt.toInstant()`). El CSV de la bitácora ya separa fecha y hora para RH; el de nómina es un formato con versión (`ExportCsv.TEMPLATE_VERSION`) para sistemas de nómina, así que cambiarlo pide decidir si se separa, se redondea a segundos y se sube la versión | `backend/.../export/Exports.kt` |
| Suite web completa en Windows | `vitest run` de toda la suite falla en esta estación con «waitFor is not a function» (43 pruebas en `main`); cada archivo pasa solo. No se ha visto en CI | `web/` |

## Portal de auditoría: pendientes y sugerencias

Lo que quedó abierto al rehacer el [portal de auditoría](portal-auditoria-php.md)
(vistas, bitácora, periodos, descargas y pruebas en CI), el 28 de noviembre de 2026.

| Pendiente | Detalle |
| --- | --- |
| Ausencias justificadas | Vacaciones e incapacidades salen como falta. Ver «Ausencias» en [Esperan una decisión](#esperan-una-decisión) |
| Faltas y retardos oficiales | El portal los calcula de forma provisional (10 minutos de tolerancia, `audit-portal/src/auditoria.php`). Ver «Comparar la jornada con el horario» |
| RFC y razón social | La empresa sólo tiene nombre. Un auditor de gobierno probablemente los necesite en pantalla y en el encabezado de las descargas; es un cambio de backend y contrato |
| Un solo correo con el nombre de la empresa | El auditor nuevo recibe un solo correo (activación que termina en la invitación), pero usa la plantilla estándar de Keycloak y no dice qué empresa invita. Requiere un tema de correo para Keycloak |
| Expediente desde el portal de auditoría | El enlace «Ir al expediente» lleva al portal de Zenit. Falta comprobar de punta a punta que el auditor externo puede entrar ahí, preparar y descargar el expediente |
| Traducciones duplicadas | Las frases de la bitácora y los nombres de incidencias están en `web/src/auditModel.ts` y en `audit-portal/src/bitacora.php`. Si cambian en uno, cambiarlas en el otro |
| Librería del PDF | El portal pasó de dompdf a FPDF 1.8.2 para quitar el tope de renglones. Las versiones 1.8.3 en adelante exigen la extensión `gd`, que el portal no usa; si se quiere actualizar, hay que agregarla a la imagen. FPDF usa Windows-1252: un carácter fuera de él (por ejemplo, un emoji en un motivo) sale aproximado en el PDF; el CSV lo conserva |
| Teléfono y tableta | El portal se revisó en escritorio. Falta probarlo en pantallas chicas |
| Expediente para quien audita varias empresas | Desde el contrato 0.40.0 una cuenta de auditoría externa puede auditar varias empresas: el portal de auditoría pide elegir una y manda `Zenit-Tenant` en cada consulta. El portal de Zenit (`web/`) no elige empresa, así que con más de una el portal de auditoría no ofrece «Ir al expediente». Falta que el portal de Zenit permita elegir la empresa del expediente, o mover el expediente al portal de auditoría (`audit-portal/public/index.php`, `IdentityResolver.kt`) |
| Salida en el día siguiente al rango | Si el último día del rango tiene un turno que termina después de medianoche, esa salida queda fuera de la consulta y el día se ve sin salida |

## Modelo de alojamiento aprobado

Gabriel, Roberto Arregui y Alex Segura aprobaron el 19 de octubre de 2026 que
Zenit opere como SaaS administrado por fastSolution: producción exclusiva del
producto, separada de pruebas, y empresas aisladas lógicamente en el backend y
PostgreSQL. No hay VPS, base ni bucket por cliente por defecto. La modalidad
dedicada se cotiza como Enterprise o se activa por contrato, sector,
residencia, volumen o riesgo.

El servidor compartido publicado sigue sólo con datos ficticios. Antes del
primer dato real faltan proveedor, región y cuenta bajo control de
fastSolution, documentos de privacidad y tratamiento, subprocesadores,
respaldo externo, custodia, restauración y revisión jurídica. La aprobación de
la topología no equivale a autorización de producción.

La revisión actual y el orden de ejecución están en
[Tareas críticas primero](tareas-criticas-primero.md): incluye comprobaciones
del 18, declaración del 19, bloqueos para datos reales y tareas técnicas que pueden iniciarse.

## Qué está hecho

| Pieza | Estado |
| --- | --- |
| Contrato | Versión 0.13, con 62 operaciones. Acuse semanal desde servidor y cambio obligatorio de contraseña; todavía sin congelar |
| Backend | Atiende 62 operaciones; construcción, unitarias y 75 integraciones PostgreSQL aprobadas para A1–A4. Aislamiento, cuenta activa/vinculada y fallos del proveedor comprobados |
| Base | 29 tablas en 8 migraciones, con roles separados para migrar, para atender y para respaldar. V008 conserva bloqueos por persona/corrida. Imagen propia sobre Alpine, sin root ni privilegios, que ordena los textos por código de carácter |
| Identidad | OTP obligatorio; 7 comprobaciones aisladas aprobadas, incluida conservación de credencial OTP y otras acciones al exigir UPDATE_PASSWORD. Cliente técnico preparado sólo en local; SMTP, recuperación y aceptación pública pendientes |
| Entorno local | Levantado de nuevo el 21 conservando volúmenes: backend en 18080, portal en 8081 e identidad en 8082. V008 aplicada; A5 local comprobado. Corregidos permisos tmpfs de identidad; tarjetas simuladas sólo para datos ficticios |
| Simulador de dispositivo | Llena una empresa con personas, dispositivos y marcajes firmados, sin la app |
| Respaldo | El 20, tras V008, el ensayo restauró 131 tablas/1,970 filas idénticas. La recuperación completa con origen apagado y secretos nuevos sigue siendo la del 18: 130 tablas/1.867 filas. [Detalle](recuperacion-servicio.md). Copia externa, custodia, programación y recuperación pública pendientes |
| Vulnerabilidades | El 22 aprobaron localmente las cinco imágenes con 0 críticas/altas y 0 aceptaciones; Keycloak 26.8.1 usa Java 25.0.5.0.2 y UBI mínima actualizada. Se retiran seis excepciones de identidad. Persisten medias/bajas/desconocidas según el [acta](seguridad-keycloak-2026-10-22.md). Portal y herramienta conservan su revisión previa: musl actualizado y curl 8.23.0 sin libssh2. Despliegue/comprobación del servidor pendiente |
| Portal | Catálogos y operación existentes, más reactivación de empresas, Mi asistencia y cambio obligatorio. 162 pruebas y compilación aprobadas el 21; 33 casos A5 locales comprobados. Aceptación del usuario y despliegue/recorrido público pendientes |
| App Android | Captura/cola/sincronización existentes. A3 recupera acuse del servidor y descarta vigencia al reabrir. 13 unitarias, lint e instrumentación FIXTURE aprobados. Recorrido visual de semana/acuse contra backend real local aprobado el 21 en Samsung API 36, con objeción, recuperación y conformidad. Falta aceptación pública/del usuario, expediente y tarjeta física; captura local/HTTPS del 19 conserva su evidencia |
| Conector | No existe |

Lo que el backend ya hace, de punta a punta:

1. Alta de empresas, invitación de personas, roles y bitácora; suspender y
   reactivar una empresa, y soltar la liga de una cuenta perdida, también
   la de quien administra cuando nadie más de su empresa puede.
2. Sedes con geocerca, horarios, padrón, importación por archivo y tarjetas.
3. Enrolamiento de dispositivos y captura de marcajes, con tarjeta simulada.
4. Jornada semanal calculada, incidencias con ajustes, cierre y acuse; cierre
   de toda la empresa como trabajo, y cierre programado.
5. Exportes preparados por un trabajo, con su manifiesto, y fuentes del
   padrón.
6. Cuota de peticiones por persona.

Todo se ha probado con datos ficticios. Nada se ha probado con datos reales.
Desde el 18 de octubre de 2026 hay un ambiente publicado, sólo con datos
ficticios: [Despliegue en el servidor](despliegue-en-servidor.md). El 19 se usó
una cuenta de administración de prueba para validar Android por HTTPS.

## Qué falta para tener el producto

| Qué | Por qué importa |
| --- | --- |
| Completar el portal | Reactivación, consulta personal, cambio obligatorio y A5 local comprobados el 21; horarios/importación en navegador local aprobados el 22. Faltan aceptación del usuario y pública, suspensión y expediente completo según decisiones pendientes |
| Completar y validar la app | Enrolamiento y sincronización comprobados contra backend local y HTTPS publicado con datos ficticios. Semana y acuse con recibo cifrado aprobados visualmente contra backend real local el 21; [alcance y validación](revision-movil-empleado.md). Faltan aceptación pública/del usuario, historial completo desde backend y captura autenticada con tarjetas reales |
| Verificar la tarjeta real | Hoy sólo se acepta la simulada, que no está autenticada. Depende de probar con tarjetas y teléfonos |
| Revisión jurídica | Revisión documental del DOF y LFT realizada el 14 de octubre de 2026; calendario confirmado y brechas identificadas. Faltan dictamen profesional y cambios al cálculo y al acuse. Una búsqueda del 16 de octubre de 2026 en fuentes oficiales no encontró publicadas las disposiciones de la STPS sobre el registro electrónico, que rigen desde enero de 2027; la propia STPS las sigue anunciando en futuro |
| Un ambiente publicado | Desde el 18 de octubre de 2026 Zenit está en <https://zenit.fastsolution.com.mx>, con certificados propios y sólo datos ficticios ([Despliegue en el servidor](despliegue-en-servidor.md)). El 19 pasaron Android y operaciones de administración por HTTPS usando una cuenta de prueba. Siguen SMTP, comprobar todas las cuentas personales, quién opera el servicio, respaldo externo y el recorrido completo del portal |

## Pendientes del backend

### Se pueden hacer ya

| Pendiente | Qué es |
| --- | --- |
| Clases de jOOQ generadas | Hoy las consultas son SQL en texto. Cambia cada consulta y no cambia ningún comportamiento. Se decidió dejarlo para después y hacerlo solo, sin mezclarlo con otra cosa |

El detalle de quién quedó sin cerrar ya está implementado y probado en backend
y portal. Conserva causas e incidencias por corrida y pagina los resultados;
faltan despliegue público y aceptación del usuario; A5 local aprobó detalle
y paginación en navegador el 21. Los históricos anteriores
a V008 conservan sólo sus conteos.

### Esperan una decisión

Suspensión, baja, alcance del supervisor y tipo de marcaje tienen
[propuestas concretas para aprobación](decisiones-de-negocio.md). No se han
cambiado sus comportamientos ni se consideran decisiones cerradas.

| Pendiente | Qué hay que decidir |
| --- | --- |
| Suspensión de una empresa | Hoy también corta la captura de marcajes. Antes del primer cliente hay que decidir si una empresa suspendida conserva la captura, porque el registro de asistencia es obligación suya |
| Obligatoriedad de CI | El workflow por cambio ya está integrado. Los cuatro trabajos de las PR #10 y #11 aprobaron; sólo falta decidir protección de `main` y trabajos obligatorios (Q22) |
| Alcance del supervisor | Cómo se le asignan sus sedes. Hoy ve y atiende lo de toda su empresa |
| Baja de una persona | Si además revoca su tarjeta y cierra su horario |
| Comparar la jornada con el horario | Qué cuenta como retardo, falta y salida anticipada. Mientras tanto, el [portal de auditoría](portal-auditoria-php.md#consultas-y-descargas) los calcula de forma provisional contra el horario asignado, con 10 minutos de tolerancia, y lo indica en pantalla y en las descargas. Al decidirse, el cálculo debe vivir en el backend y el portal debe usarlo |
| Tipo de marcaje | Si la persona lo declara, el servidor lo deduce, o las dos cosas como hoy |
| Ausencias | Cómo tratar vacaciones e incapacidades, para no cerrar en ceros. Hoy Zenit no las registra: en el portal de auditoría esos días aparecen como **Falta**, y así los vería un auditor de gobierno. Hace falta registrar ausencias justificadas (tipo, fechas, documento y quién las autorizó), mostrarlas en jornadas, cierres, exportes y en el portal de auditoría, y no contarlas como faltas |
| Otra plantilla de exporte | Según lo que pida la nómina del primer cliente |
| Dónde vive el archivo de un exporte | Hoy en la base, unos minutos; la alternativa es un almacén de objetos |
| Versión 1.0 del contrato | Completar recorridos reales y decisiones de producto/operación; acordar compatibilidad con los consumidores del contrato 0.13 |

### Dependen de algo externo

| Pendiente | De qué depende |
| --- | --- |
| Tarjeta real y entrega de su clave al dispositivo | Prueba con tarjetas y teléfonos reales |
| Cálculo por tipo de jornada | Revisión jurídica |
| Conector para sincronizar el padrón | El sistema del primer cliente |
| Servicio de correo en la identidad | Faltan SMTP/remitente y recuperación de acceso olvidado. El cambio obligatorio al próximo login ya está implementado en A4 para cuentas activas vinculadas, con cliente técnico local; falta aceptación integral y provisión pública. No requiere correo para añadir el requisito ni recupera por sí solo una contraseña olvidada |
| Cuentas personales en la consola de identidad | Antes de cualquier ambiente compartido: hoy hay una cuenta temporal |
| Staging y TLS | Hecho el 18 de octubre de 2026: un ambiente publicado con HTTPS. Falta decidir si habrá un segundo ambiente separado para pruebas |
| Guardar y restaurar una copia cifrada de operación | Consultar con Gabriel quién custodia la clave privada y dónde queda su copia aislada, por indicación de Alexis. El 18 se comprobó una copia local con claves de ensayo, eliminadas al terminar; no sustituye una copia recuperable de operación |
| Destino externo y recuperación completa del servicio | SaaS bajo control de fastSolution con aislamiento lógico por empresa; respaldo externo cifrado de Zenit fuera del dominio de falla de producción. Perfiles de 50/300 empleados y un año consultable. Se conservan copia diaria/30 días y objetivos 24 h/4 h. Faltan destino, custodia, automatización y recuperación pública; SSH mediante Gabriel |
| Cuotas compartidas entre instancias | La dirección real del visitante ya llega al backend a través del borde y del portal, y el límite de activaciones fallidas cuenta a cada visitante por separado. Compartir las cuotas sólo hace falta con más de una instancia |

## Vulnerabilidades conocidas

Corregido el 25 de diciembre de 2026 en la rama `fix/imagenes-vulnerables`,
sin integrar ni desplegar todavía. El trabajo `contrato-y-seguridad` falla en
`main` desde `1bfd6d3` (3 de diciembre) y en las ramas que parten de ahí,
hasta que esta corrección se integre. En local, las cinco imágenes
reconstruidas pasan `infra/check-images.ps1` con 0 críticas, 0 altas y
ningún hallazgo exceptuado:

| Imagen | Críticas y altas antes | Qué se subió |
| --- | --- | --- |
| Backend | 10 y 6 | Tomcat embebido 11.0.29 → 11.0.30 |
| Base | 1 y 3 | `krb5-libs` 1.22.3 → 1.22.5 |
| Herramientas de respaldo | 1 y 11 | `krb5-libs` 1.22.5 y Go 1.27.2 → 1.27.5 |
| Proveedor de identidad | 1 y 0; 1 y 6 con la caché de Docker anterior | UBI 9.8 → 9.9 (glibc) y Grype 0.120.1 → 0.122.1 |
| Portal | 0 y 0 | Nada |

El JDK 25.0.5.1 no cambió: es la versión vigente de Oracle. El aviso
CVE-2026-91403 nombra la 25.0.5, y Grype 0.120.1 confundía las dos porque
sólo comparaba tres números de la versión. Quedan por decidir:

- Retirar de `.grype.yaml` las reglas de CVE-2026-114820 (JDK) y
  CVE-2026-76844 (zlib): ya no se aplican a ningún hallazgo.
- Subir nginx del portal de 1.30.7 a 1.30.9, que corrige siete avisos medios.
  No detienen el análisis.
- Desplegar las imágenes nuevas en el ambiente publicado.

Actualización del 21, posterior a `b2f7832`: Actions encontró tres críticas y
dos altas en el portal que no aparecían en el corte local previo. Se
actualizó la base a Nginx 1.30.6 por digest y se retiró curl/libcurl sin uso
en el portal. El análisis local web de las 16:31:18 UTC aprobó con 0 críticas,
0 altas, 3 medias y ninguna excepción. Arranque, cabeceras y proxy comprobados;
no se desplegó el servidor público. [Detalle](bitacora-trabajo.md#21-de-octubre-de-2026--corrección-del-análisis-de-seguridad-del-portal).
Los cuatro trabajos de CI del arreglo `f72941e`, incluidas las cinco imágenes,
aprobaron en la [ejecución 39636653675](https://github.com/Alsegurarp/fs_asistencias/actions/runs/39636653675).

Antecedente del 20 de octubre de 2026, sobre las cinco imágenes
reconstruidas. Todas aprobaron; se conservan las seis excepciones de identidad.
Los IDs de las cuatro imágenes en ejecución coinciden con los analizados. Resultados en
`build/security/summary.json`; cómo repetir está en
[Verificaciones automáticas](verificaciones-automaticas.md). Falta identificar
y analizar las imágenes efectivamente publicadas, mediante Gabriel.

| Imagen | Al empezar | Corte del 20 de octubre | Altas y críticas en ese corte |
| --- | --- | --- | --- |
| Backend | 66, con 3 críticas y 18 altas | 15, todas medias | Ninguna |
| Portal | 7, con 2 altas | 4, todas medias | Ninguna |
| Base | 466, con 11 críticas y 118 altas | 4, todas medias | Ninguna |
| Herramientas de respaldo | 20, con 2 críticas y 10 altas | 6: 4 medias y 2 de gravedad desconocida | Ninguna alta o crítica |
| Proveedor de identidad | 64, con 6 altas | 65: 30 medias, 29 bajas y 6 altas exceptuadas | 6 altas, aceptadas por escrito |

Las cinco entradas del resumen local de aquel corte estaban aprobadas. Las correcciones todavía
no se han desplegado al servidor; su aceptación no queda cerrada por este ensayo.

Qué se corrigió:

- **Backend, bibliotecas.** Tomcat embebido tenía 3 críticas y Jackson 5 altas
  y 2 medias, todas con corrección publicada. Se adelantaron las dos
  versiones respecto de las que trae Spring Boot.
- **Backend y portal, paquetes del sistema.** Se subieron los que ya tenían
  corrección en el repositorio de la distribución y la imagen base todavía no
  traía. El 19 se actualizó `libexpat` a partir de 2.9.0-r0 en ambos, y
  `libx11` a partir de 1.8.14-r0 en el portal; pasaron los nuevos análisis.
- **Base.** Pasó de la imagen oficial sobre Debian a una propia, hecha de la
  oficial sobre Alpine (`infra/postgres`). Trae muchos menos paquetes; se
  subieron los dos que tenían corrección; y se retiró la herramienta con la
  que la imagen oficial baja de privilegios al arrancar, que concentraba 34
  de las graves y ya no hace falta, porque el contenedor arranca sin
  privilegios.
- **Herramientas de respaldo.** El paquete de Alpine incluía age compilado con
  Go 1.26.8 y `x/crypto` 0.55.0. Ahora sólo `age` y `age-keygen` se compilan en
  una etapa separada con Go 1.27.5 y `x/crypto` 0.56.0; la imagen final no trae
  el compilador. El hallazgo de gravedad desconocida afecta a `openpgp`, que no
  aparece en el grafo de importación de esos ejecutables.

Qué se aceptó, y por qué:

- **Proveedor de identidad, 6 altas.** Son tres defectos de la biblioteca de
  expresiones regulares del sistema base de esa imagen, que publica el
  proyecto del proveedor. No tienen corrección publicada y no hay una versión
  más nueva del proveedor que la traiga. Se aceptaron por escrito el 11 de
  octubre de 2026, en `.grype.yaml`, y se revisan al cambiar de versión del
  proveedor o, a más tardar, el 11 de enero de 2027.

Las variantes oficiales de la base, analizadas para comparar: sobre Debian 12,
466 hallazgos; sobre Debian 13, 368, con 6 críticas y 119 altas; sobre
Alpine sin tocar, 91, con 3 críticas y 40 altas.

Las medias no detienen el análisis. Se revisan al actualizar cada imagen
base. Un hallazgo dice que una versión tiene un defecto conocido, no que ese
defecto se pueda aprovechar aquí.

## Limitaciones conocidas

- **La tarjeta simulada no está autenticada.** Si se enciende con datos
  reales, quien conozca la huella de una tarjeta marca por su titular. Nace
  apagada.
- **La jornada es una referencia, no un dictamen.** No distingue jornada
  diurna, nocturna ni mixta; no se compara con el horario; atribuye el turno
  al día en que empieza.
- **La verificación del correo es manual.** Quien crea la cuenta marca el
  correo como verificado. Si lo marca sin comprobarlo, esa cuenta puede tomar
  una invitación ajena.
- **Soltar una liga confía en el correo.** Después de soltarla, la primera
  cuenta que entre con ese correo verificado queda ligada, sea la nueva o la
  anterior. La cuenta anterior hay que darla de baja en el proveedor de
  identidad.
- **La base ordena los textos por código de carácter.** Las mayúsculas van
  antes que las minúsculas, y las letras con acento y la eñe, al final. Hoy
  sólo se nota en el orden de las filas de un exporte, que va por
  identificador externo. Una lista que deba ir en orden alfabético del
  español tiene que pedirlo en su consulta, con `COLLATE "es-x-icu"`.
- **Invitar revela si un correo existe.** Un correo que ya pertenece a
  alguien responde un conflicto, sin decir en qué empresa.
- **Las cuotas viven en memoria.** Valen para una sola instancia del backend.
  Detrás del borde y del portal, el backend toma la dirección del visitante
  de `X-Forwarded-For` sólo si la petición viene de una dirección interna;
  el borde la sobrescribe, así que el visitante no la puede fijar. La cuota por
  persona se cuenta después de verificar la credencial: no protege a la
  verificación misma.
- **El cierre programado pasa una vez por semana.** Si esa vez la empresa
  estaba suspendida o el servicio estuvo detenido toda la semana, esa semana
  la cierra una persona.
- **El exporte sale del sistema.** Una vez descargado, el archivo queda fuera
  de control. La protección contra fórmulas en hojas de cálculo no es
  confiable después de guardar y reabrir el archivo.
- **Un marcaje rechazado por sesión vencida se pierde.** Pasadas 72 horas sin
  conexión, la app tiene que abrir otra sesión antes de seguir marcando.
- **No hay respaldo real todavía.** El procedimiento pasó su autoprueba y el
  ensayo con las bases locales, pero no se ha generado una clave de operación
  ni se guarda ninguna copia operativa; faltan custodia, destino concreto y
  automatización. Copia diaria y retención de 30 días ya están aprobadas.
- **No hay notificaciones.** Nadie recibe aviso de una incidencia, un cierre,
  una corrida terminada o un exporte listo: se consulta.
- **No hay totales en las listas.** Se recorren con cursor.

## Sin verificar

- El dictamen jurídico del cálculo y del acuse. La revisión documental
  identificó brechas en [Revisión jurídica](revision-juridica-jornada-acuse.md).
- El formato que pide un sistema de nómina real.
- El recorrido completo del portal público contra Keycloak y el backend real: el usuario
  comprobó acceso, catálogos, incidencias, cierres, descarga y usuarios. Horarios
  e importación aprobaron por API HTTPS el 19; faltan sus pantallas y el acta
  pública por rol del guion A5. La ejecución local de A1–A5 ya tiene acta del 21.
  La app se verificó contra backend local y HTTPS publicado en un Samsung
  SM-S928B (Android API 36), con datos ficticios. Los clientes generados del
  contrato sólo se compilaron.
- La app en un teléfono, con una tarjeta real.
- Carga: una corrida de cierre se probó con 511 personas y un exporte con
  unas decenas de filas, no con más.
- El recorrido completo del navegador detrás del proxy HTTPS: cookies,
  renovación y cierre de sesión. El 19 se usó un token de administración
  preparado por el usuario para el ensayo Android y operaciones API públicas;
  eso no acredita toda la sesión del portal.
- Los trabajos y las cuotas con más de una instancia del backend, fuera de
  las pruebas.
- Los guiones de secretos, de la base, del respaldo y del análisis de
  vulnerabilidades en una máquina con Linux: sólo se probaron con Docker
  sobre Windows.
- El ensayo de respaldo con una base que no quepa en memoria y la recuperación
  del ambiente público en otra máquina, con DNS, TLS y sus accesos. La recuperación
  de bases y servicios locales con secretos nuevos de base pasó el 18.
- Guardar fuera del servidor y restaurar un paquete age de operación: espera
  destino y custodia. El recorrido con las bases locales y claves de ensayo pasó
  el 18; esas claves se eliminaron y no son claves de operación.
- Empezar de cero un entorno que ya existía, en la máquina de otra persona:
  se comprobó que un volumen de la imagen anterior no arranca con la nueva y
  que un entorno nuevo sí, no el cambio en un entorno con uso.
- El ensayo de respaldo mientras el backend escribe, sobre la imagen actual
  de la base: se probó así con la anterior.
- El simulador con la política de descanso marcado, y con más de 8 personas.
- El formato de correo y las cabeceras, contra el contrato.

## Lista consolidada de tareas pendientes

Declaración al 17 de octubre de 2026. Se conserva la numeración de la evaluación
original y el orden de menor a mayor complejidad; este orden no sustituye la
prioridad de [Tareas críticas primero](tareas-criticas-primero.md), revisada el
19 de octubre. Para declarar trabajo se usa la columna Orden de ese documento;
esta tabla conserva la numeración histórica. Las tareas 1, 3, 5 y 6 están completadas
en el alcance de la [validación](validacion-tareas-1-a-6.md). La 5 no incluye
acceso real por HTTPS, y la 6 no incluye recuperación operativa del servicio.

| N.º original | Tarea pendiente | Estado o dependencia para continuar |
| --- | --- | --- |
| 2 | Acordar suspensión de empresa, baja de empleado, alcance del supervisor y tipo de marcaje | Propuestas en [Decisiones de negocio](decisiones-de-negocio.md); falta elección del responsable del producto. No se han cambiado las reglas |
| 4 | Probar horarios e importación con sesión real en el portal | API HTTPS aprobada el 19; A5 local 33/33 el 21 y horarios/importación en navegador local 17/17 el 22, con permisos y aislamiento. Faltan aceptación pública/del usuario e inventario Q17; comprobación pública diferida |
| 7 | Probar enrolamiento, captura simulada, cola sin conexión, sincronización y renovación Android contra el backend local | Completada el 19 también por HTTPS en teléfono: personal y terminal, tres fases por modalidad y limpieza. Autoensayo y guion versionados; no acredita NFC real ni apagar físicamente las radios |
| 8 | Definir e implementar retención de sobres y recibos Android | Análisis y alcance mínimo entregados el 22 en [Retención Android](retencion-android.md). Q14 sigue pendiente: plazos, evidencia en servidor y condiciones de eliminación; no hay purga implementada |
| 9 | Completar configuración de empresa en el portal | Implementación y aceptación técnica local por rol completadas en A5 el 21. Faltan despliegue y aceptación pública/del usuario |
| 10 | Mostrar las personas que no pudieron cerrar y sus causas | Implementada y comprobada en A5 local con detalle y paginación en navegador. Faltan despliegue y aceptación pública/del usuario; históricos anteriores a V008 conservan conteos |
| 11 | Automatizar verificaciones en cada cambio | Workflow integrado en `main` el 19; cuatro trabajos aprobados en `avanceLunes` (ejecución 39301664714). La obligatoriedad de trabajos requiere una decisión adicional |
| 12 | Completar semana y acuse del trabajador | A2/A3 y consulta/acuse web/API local comprobados en A5. Instrumentación y recorrido visual Android contra backend real local aprobados; faltan aceptación pública/del usuario, expediente y criterios jurídicos |
| 13 | Completar pantallas del operador del servicio | Reactivación y permisos/aislamiento comprobados con sesión real en A5 local. Faltan suspensión y aceptación pública/del usuario |
| 14 | Publicar ambiente de pruebas con TLS, SMTP y cuentas personales | Publicado con TLS el 18 de octubre de 2026 ([Despliegue en el servidor](despliegue-en-servidor.md)). Faltan correo, cuentas personales, quién opera el servicio y el acceso con sesión por HTTPS; retirar la cuenta temporal sólo tras verificar las nuevas |
| 15 | Comprobar recuperación completa y automatizar respaldos externos | Recuperación local comprobada. Política diaria/30 días, objetivos 24 h/4 h y atención por fastSolution aprobados; SSH por Gabriel y destino en otro servidor. Faltan custodia, concretar destino, automatizar y comprobar recuperación pública; [detalle](recuperacion-servicio.md) |
| 16 | Validar captura autenticada con tarjetas reales | Definir y probar autenticación y entrega de claves con tarjetas y teléfonos físicos |
| 17 | Aprobar e implementar reglas de jornada y evidencia del acuse | Dictamen profesional, criterios y casos esperados; conservar reglas y cierres históricos |
| 18 | Comparar asistencia con horarios y gestionar ausencias | Definir retardos, faltas, salidas anticipadas, vacaciones e incapacidades; después implementar y probar |
| 19 | Validar carga y comportamiento del despliegue | Línea base local 50/300 comprobada el 22: 1,400 marcajes, 350 cierres, 240 consultas y seis exportes. Cinco imágenes analizadas sin críticas/altas ni excepciones tras corregir Keycloak. Faltan Q19, carga sostenida e infraestructura objetivo, IDs/análisis/despliegue públicos y dos IP públicas reales; cuotas compartidas sólo con varias instancias |
| 20 | Construir conector y adaptar exporte a nómina real | Sistema y formato del primer cliente; aceptación del archivo y sincronización |

Siguen diferidos jOOQ generado, notificaciones y un almacén externo para exportes;
no forman parte de las tareas completadas. Las verificaciones adicionales de
Linux, datos grandes, escrituras simultáneas, teléfono, release y otros casos
siguen abiertas donde se indican en **Sin verificar** y en la validación.

### Primer paso por área

| Quién | Primer paso sugerido |
| --- | --- |
| App | Recorrido visual de semana/acuse contra backend real local aprobado el 21. Continuar aceptación pública/del usuario y expediente; tarjeta autenticada y claves conservan sus dependencias |
| Portal | A5 local y horarios/importación local completados. Continuar aceptación pública/del usuario con inventario Q17 cuando se retome el servidor; suspensión espera decisión de producto |
| Backend | Detalle de bloqueos implementado y aceptado técnicamente en A5 local. Faltan despliegue y aceptación pública/del usuario; jOOQ diferido y reglas pendientes de decisión |

El portal ya no depende de la app para tener datos: el simulador deja
jornadas, incidencias de cuatro tipos y semanas que se pueden cerrar.
