# Portal PHP de auditoría gubernamental

Las empresas que usan Zenit podrán conceder acceso individual de consulta a
auditores de gobierno para revisar registros de asistencia y de jornada.
Cada auditor autorizado podrá ver todos los marcajes, eventos de terminal y
sedes de la empresa que concedió el acceso. Si intervienen varios auditores,
cada uno tendrá su propia cuenta con el mismo alcance.

## Invitación y acceso

- La empresa indica el correo del auditor y puede enviar la invitación desde
  Zenit o copiar el enlace para compartirlo por su cuenta.
- El enlace de activación se vincula al correo invitado, es de un solo uso
  y caduca a las 72 horas.
- El auditor verifica su correo. Si necesita una cuenta, crea su contraseña
  y configura el segundo factor en Keycloak. Si ya tiene cuenta, se identifica
  con ella para aceptar el acceso.
- La empresa puede revocar el acceso. El portal permite consultar y descargar
  información. Los permisos de auditoría impiden modificar eventos y marcajes.
- La invitación de **Auditor externo** tiene un rol exclusivo. Al aceptarla
  se concede también el expediente empresarial, con la verificación
  adicional de Zenit para descargarlo. Revocar el acceso retira ambos
  permisos. Una nueva auditoría requiere otra invitación.
- **Varias empresas con una cuenta.** Un despacho o un auditor de gobierno
  puede auditar varias empresas con el mismo correo: cada empresa lo invita
  como **Auditor externo** y él acepta cada invitación con la misma cuenta.
  Con más de una, al entrar elige la empresa y la puede cambiar con
  **Cambiar empresa**. Consulta una a la vez: nunca se mezclan datos de dos
  empresas en una vista ni en una descarga. Cada empresa revoca sólo su
  acceso. Sólo la auditoría externa puede repetir el correo; las demás
  cuentas pertenecen a una sola empresa, y un correo de otra cuenta no se
  puede invitar como auditoría externa en otra empresa (Error 711). Con
  varias empresas, el expediente todavía no se ofrece desde este portal.
- La arquitectura reutiliza el realm de Zenit con un cliente OpenID Connect
  propio para PHP. El envío puede usar Brevo. El remitente definitivo del
  dominio está pendiente de confirmar.

## Consultas y descargas

Todo se muestra en español, con nombres de empleados y sedes en lugar de
identificadores, y en la hora de la empresa.

- **Periodo.** Atajos para los últimos 7 días, este mes, el mes anterior y
  este año, y **Elegir mes**, del mes en que la empresa llegó a Zenit al mes
  actual; sólo se ofrecen los meses con registros para el empleado o la sede
  filtrados. También se puede elegir un rango libre de hasta un año en el
  calendario, que empieza la semana en el día que configuró la empresa. Una
  consulta de más de 20,000 registros pide acotarla con el Error 732.
- **Marcajes.** Fecha, hora, empleado, sede, acción (entrada, salida, inicio
  o fin de comida), medio y si tuvo incidencia. Filtros por periodo,
  empleado, sede y acción, y sólo los que tuvieron incidencia. Cambiar un
  filtro vuelve a consultar. El campo de empleado despliega la lista al hacer
  clic y la filtra mientras se escribe.
- **Tablas.** Se ordenan por cualquier columna, de 10 en 10 al inicio, con
  25, 50 o 100 por página. El orden se conserva al paginar y al descargar.
- **Detalle de un marcaje.** Folio para citarlo, hora del marcaje y hora en
  que llegó a Zenit, ubicación y sus incidencias con la decisión, el motivo,
  quién la resolvió y cuándo.
- **Jornadas.** Por semana o por mes, por empleado: días trabajados, faltas,
  retardos, horas trabajadas, ordinarias y extra, incidencias y el cierre (en
  el mes, cuántas de sus semanas están cerradas). Un turno que cruza la
  medianoche cuenta en el día en que empezó.
- **Incidencias.** Tipo, estado, decisión (justificada, confirmada o
  ajustada), ajuste, motivo y responsable. Filtros por periodo (por omisión,
  todas las fechas), estado, tipo y sede.
- **Bitácora.** Quién hizo qué y cuándo, en frases: altas y bajas, cambios
  de horario y de sede, tarjetas, reaperturas de cierres con su motivo,
  resoluciones de incidencias e invitaciones. Filtros por periodo, tipo de
  acción y quién actuó (personas, lectores o el sistema).
- **Concentrado de un empleado.** Al abrir a una persona: ficha, cifras del
  periodo, día por día con horario, entrada, salida, horas y asistencia,
  semanas con su cierre y el acuse del trabajador, y sus incidencias.
- **Faltas y retardos.** Zenit todavía no los registra. El portal los calcula
  contra el horario asignado a cada persona, con 10 minutos de tolerancia en
  la entrada, y lo indica en pantalla y en las descargas.
- **Hora.** Cada marcaje va en la hora de la sede donde se registró; si no
  coincide con la de la empresa, la tabla lo dice («19:11 (Tiempo del sureste
  de México)») y el detalle trae su zona. Periodos, días y bitácora van en la
  hora de la empresa. El subtítulo de cada vista lo explica y el registro de
  marcajes descargado trae la columna «Zona horaria».
- **Descargas.** Cada vista se descarga en CSV y PDF, con nombre de archivo
  `zenit-<empresa>-<vista>-<periodo>-<AAAA-MM-DD-HHMM>`. El encabezado lleva la
  empresa auditada, el periodo, los filtros, la zona horaria de la empresa, la fecha y hora
  de descarga, quién descargó y el total de registros. El CSV abre con acentos
  en Excel. El PDF se genera con FPDF, renglón por renglón: no tiene tope de
  renglones (un año de 20 personas, 13,000 marcajes, sale en menos de dos
  segundos), repite el encabezado de la tabla en cada página y la numera.
  **Descargar PDF** ofrece el periodo consultado o **Por meses**, que genera
  un PDF por cada mes marcado, uno tras otro. La cola muestra el avance de
  cada archivo y cuánto falta, en total y por archivo. Estima con los registros
  de cada mes y con la velocidad de internet que mide en las propias
  descargas; antes de la primera usa la que informa el navegador, si la da.
  Cada archivo listo tiene su botón **Guardar**. El único límite es el de cualquier
  consulta: 20,000 registros (Error 732).
- **Expediente completo de la empresa.** Paquete firmado con todos los
  registros. Se prepara en Zenit y pide contraseña y código para descargarlo.

## Vista de prueba

`audit-portal/prueba/` levanta el portal real contra un backend y un Keycloak
falsos, con una empresa ficticia de 20 personas e historial desde enero de 2025
(retardos, faltas, vacaciones, incapacidad, horas extra, turnos que cruzan la
medianoche, un ingreso, una baja e incidencias). En el mes en curso entra
personal de temporada y el mes llega a 2,100 marcajes, para probar descargas
grandes. Sirve para revisar la interfaz
sin servidores y es la base de la prueba de CI `portal-auditoria`:

```powershell
docker compose -f audit-portal/prueba/compose.yaml up --build --detach --wait
# https://localhost:9443/auditoria/ — aceptar el certificado local; «Iniciar sesión» entra sin contraseña
$env:NODE_TLS_REJECT_UNAUTHORIZED = "0"; node --test audit-portal/prueba/portal.test.mjs
docker compose -f audit-portal/prueba/compose.yaml down --volumes
```

PHP no muestra avisos en la página: van al registro del contenedor, y la
prueba de CI falla si aparece alguno.

## Integración y despliegue

El portal es una aplicación PHP compartida, desplegada en la nube detrás de
NGINX. Consulta la API de Zenit, cuyo backend en Spring determina la empresa
autorizada para el auditor y comprueba los permisos de solo lectura en cada
listado, detalle y descarga. La integración parte del despliegue compartido
de Zenit, que identifica a cada empresa mediante su `tenant_id`.

La entrega incluye desplegar el portal. La validación debe comprobar el alta
por invitación, el segundo factor, la revocación, los filtros individuales
y combinados y las descargas. Con dos empresas de prueba se verificará que
el auditor solo puede acceder a sus datos autorizados y que su acceso
rechaza las operaciones de escritura.

## Despliegue en el servidor compartido

El portal se publica en `https://zenit.fastsolution.com.mx/auditoria/` con
el certificado de Zenit. La composición del servidor añade PHP-FPM y su NGINX.
El backend de Zenit y el canje de tokens se alcanzan por la red de Docker.

La primera versión está en el commit `805f943`. Incluye el portal PHP, las
opciones de invitación de **Usuarios**, la API de alta y consulta, la
migración V025 y la configuración de NGINX y Keycloak. La migración V026
distingue las nuevas invitaciones externas de los accesos de auditoría ya
existentes. El [instructivo de
despliegue](instructivo-de-despliegue.md) describe los requisitos de la
estación y cómo se exporta el commit.

Desde esa estación, ejecuta `bash deploy/servidor/desplegar.sh zenit <commit>`
con la revisión que vaya a publicarse. El despliegue aplica las migraciones,
registra los dos clientes de Keycloak, les configura PKCE y la audiencia al
cliente web, y guarda el secreto del cliente técnico para el backend. El
paso de identidad verifica que la cuenta técnica puede consultar usuarios.
El paso final comprueba la página, el script de invitación y la redirección
de inicio de sesión por HTTPS.

El correo de activación de Keycloak requiere SMTP. Usa la opción
`--credencial /ruta/privada/smtp.env` del [despliegue de Zenit](despliegue-en-servidor.md#correo-de-la-identidad)
si el archivo aún no está en el servidor. Para habilitar **Enviar por
correo**, añade `AUDIT_BREVO_API_KEY` a ese archivo privado. Se utiliza
`SMTP_FROM` como remitente verificado de ambas notificaciones. El despliegue
guarda la clave y el remitente fuera del árbol de código y recrea el backend
si cambian. **Generar enlace** funciona sin la clave API de Brevo. El alta
de un auditor nuevo sí requiere el correo de activación de Keycloak.

El script anota fecha, commit y resultado en
`/opt/.fastsolution/zenit/despliegues.log` y deja el registro detallado en
`build/despliegue/registros/` en la estación. Antes del primer despliegue,
confirma que haya un respaldo recuperable de las bases de Zenit y Keycloak.
Una vez aplicada una migración, volver al commit anterior también exige planificar
la vuelta del esquema. Flyway valida el historial al arrancar. Consulta el
[procedimiento de reversión](despliegue-en-servidor.md#revertir).

## Estado de verificación

Se verificaron en Docker la ruta y el retorno de inicio de sesión a través
de NGINX, la generación de PDF y CSV, y el aislamiento, el uso único de la
invitación y la revocación contra PostgreSQL. La prueba de alta automática
usó un Keycloak simulado. El despliegue publicado, la entrega real de correo
y el recorrido completo con doble factor quedan pendientes de verificar.

## Recorrido de prueba

1. Entra al portal de Zenit como administrador de la empresa. En **Usuarios
   → Invitar**, selecciona **Auditor externo** e indica el correo.
2. En ese mismo formulario, elige **Generar enlace** o **Enviar por correo**.
   Si generas el enlace, puedes copiarlo desde la confirmación. Un enlace
   nuevo reemplaza al anterior y caduca a las 72 horas.
3. Si el correo es nuevo, Zenit crea la cuenta en Keycloak al generar la
   invitación. Keycloak le envía al auditor las acciones para verificar
   su correo, crear su contraseña y configurar OTP. El auditor completa
   esas acciones y luego abre el enlace de la empresa. Si ya tiene una cuenta,
   abre el enlace e inicia sesión con ese correo verificado.
4. Consulta marcajes, descarga PDF y CSV, y abre **Expediente de la empresa**
   para comprobar su verificación adicional. En una sesión separada de
   administrador, abre **Usuarios → Editar acceso → Revocar acceso de
   auditoría**. Verifica que se bloqueen las consultas, las descargas y el
   expediente.
5. Para otra auditoría, vuelve a invitar el mismo correo como **Auditor
   externo** desde la misma empresa. El auditor recupera el acceso cuando
   acepta el enlace nuevo.

## Ayuda con la invitación y el acceso

Si aparece un aviso en Zenit, comparte el código con soporte. En **Usuarios**,
el botón **Copiar código** copia el texto que aparece en el aviso, como
`Error 700`. En el portal de auditoría, puedes seleccionar y copiar el código.

Si soporte necesita localizar tu intento, indica la hora aproximada y el
ambiente. Mantén privadas las contraseñas, los códigos de inicio de sesión,
los QR y los enlaces de invitación.
