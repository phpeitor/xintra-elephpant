## Xintra Elephpant 🐘

[![forthebadge](http://forthebadge.com/badges/uses-css.svg)](https://www.linkedin.com/in/drphp/)
[![forthebadge](http://forthebadge.com/badges/built-with-love.svg)](https://www.linkedin.com/in/drphp/)

[![Video](https://img.youtube.com/vi/G7heyYn1CBk/0.jpg)](https://www.youtube.com/watch?v=G7heyYn1CBk)

[![Video Demo](https://img.shields.io/badge/YouTube-FF0000?style=for-the-badge&logo=youtube)](https://www.youtube.com/watch?v=G7heyYn1CBk)

## Descripción general

Aplicación web de gestión empresarial para operaciones por sucursal. Incluye administración de personal, clientes, catálogo e inventario, ventas/tickets, compras, proveedores, asistencia, reportes y emisión de comprobantes electrónicos mediante NubeFact.

> **Estado de instalación:** este repositorio contiene migraciones incrementales, no un esquema base completo. Para una instalación limpia se necesita una base Xintra compatible antes de ejecutar las migraciones aplicables.

## Índice

- [Capacidades](#capacidades)
- [Stack y arquitectura](#stack-y-arquitectura)
- [Estructura del repositorio](#estructura-del-repositorio)
- [Requisitos](#requisitos)
- [Instalación local](#instalación-local)
- [Configuración](#configuración)
- [Modelo de datos y migraciones](#modelo-de-datos-y-migraciones)
- [Flujos de negocio](#flujos-de-negocio)
- [Contratos y límites entre capas](#contratos-y-límites-entre-capas)
- [Seguridad y manejo de secretos](#seguridad-y-manejo-de-secretos)
- [Desarrollo y validación](#desarrollo-y-validación)
- [Despliegue](#despliegue)
- [Operación y diagnóstico](#operación-y-diagnóstico)
- [Contribución](#contribución)
- [Atribución](#atribución)

## Capacidades

| Dominio | Capacidades principales |
| --- | --- |
| Acceso y organización | Inicio/cierre de sesión, permisos, sucursales y contexto de sucursal activa |
| Personal | Usuarios, cargos, asignaciones y asistencia |
| Catálogo | Categorías, productos/ítems, clientes y proveedores |
| Inventario | Movimientos de stock vinculados con ventas y recepción de compras |
| Ventas | Tickets, detalle de productos, filtros por fecha, exportación y generación de PDF |
| Compras | Registro de comprobantes, detalle de compra y recepción controlada para ingreso de stock |
| Facturación | Configuración NubeFact por sucursal, secuencias y emisión/consulta de comprobantes |
| Supervisión | Dashboard, reportes, historial de movimientos y notificaciones |

## Stack y arquitectura

### Tecnologías

- **Backend:** PHP, Composer, PDO y MySQL/MariaDB.
- **Frontend:** PHP renderizado en servidor, JavaScript, HTML y CSS.
- **Componentes UI:** Tabulator para grids, Chart.js para gráficos y librerías de interfaz incluidas en `assets/libs/`.
- **Servicios externos:** Cloudflare Turnstile opcional, servicios de consulta de documentos/IP y NubeFact para facturación.
- **PDF:** `dompdf/dompdf` (Composer).
- **Configuración:** `vlucas/phpdotenv` carga variables desde `.env`.
- **Servidor:** Apache está soportado; `.htaccess` incluye reglas para vistas y páginas de error. Nginx/cPanel requiere reglas equivalentes.

No hay un pipeline frontend Node/npm declarado en el repositorio: los assets y librerías del cliente se sirven desde `assets/`.

### Vista de componentes

```mermaid
flowchart LR
    Browser[ Navegador ] -->|HTTP / HTML| Web[ Apache o servidor compatible ]
    Browser -->|fetch / JSON| Controller[ controller/ endpoints ]
    Web --> Entry[index.php y vistas PHP]
    Entry --> Layout[layout/ parciales]
    Entry --> Controller
    Controller --> Model[model/ dominio y consultas]
    Model --> DB[(MySQL / MariaDB<br/>PDO)]
    Controller --> Services[Servicios externos]
    Services --> Turnstile[Cloudflare Turnstile]
    Services --> Docs[Consulta DNI / RUC]
    Services --> Nubefact[NubeFact]
    Browser --> Assets[assets/ CSS, JS y librerías]
```

### Organización por capas

| Capa | Responsabilidad | Ubicación típica |
| --- | --- | --- |
| Presentación | Render de páginas, formularios, navegación y parciales reutilizables | `views/`, `layout/`, `assets/` |
| HTTP / aplicación | Validación de entrada, autenticación, autorización y respuesta HTML/JSON | `controller/` |
| Dominio / persistencia | Operaciones de negocio y consultas parametrizadas | `model/`, `database/` |
| Configuración / integración | Variables de entorno, bootstrap, APIs de terceros y configuración por sucursal | `config/` |
| Evolución del esquema | Cambios incrementales de base de datos | `database/migration/` |

## Estructura del repositorio

```text
.
├── assets/
│   ├── css/                 # Estilos propios
│   ├── js/                  # Comportamiento de páginas y consumo de endpoints
│   ├── images/              # Recursos gráficos
│   └── libs/                # Librerías frontend distribuidas localmente
├── config/                  # Bootstrap, APIs y utilidades de integración
├── controller/              # Endpoints web/AJAX y acciones de negocio
│   └── venta/               # Operaciones de tickets y facturación
├── data/                    # Catálogos de ubigeo y datos auxiliares
├── database/
│   ├── conexion.php         # Conexión PDO y contexto de sucursal
│   └── migration/           # Migraciones SQL incrementales
├── layout/                  # Header, navegación, menú, footer y componentes comunes
├── model/                   # Modelos de dominio y persistencia
├── views/                   # Vistas PHP de la aplicación
├── .ia-context/             # Convenciones y contexto de ingeniería del proyecto
├── .env.example             # Plantilla de configuración local
├── composer.json            # Dependencias PHP
├── index.php                # Entrada/login
└── README.md
```

## Requisitos

- PHP compatible con las dependencias instaladas y extensiones `curl`, `pdo_mysql`, `openssl`, `mbstring` y `json`.
- Composer 2 para instalar dependencias PHP.
- MySQL o MariaDB con una base Xintra inicializada.
- Apache con `mod_rewrite` habilitado para las rutas definidas por `.htaccess`, o configuración equivalente del servidor.
- Node.js solo es necesario si se desean ejecutar validaciones sintácticas de JavaScript con `node --check`; no es requisito de runtime.

Comprueba el entorno antes de arrancar:

```bash
php -v
php -m
composer --version
mysql --version
```

## Instalación local

1. Clona el repositorio y entra a su directorio:

   ```bash
   git clone <url-del-repositorio> xintra-elephpant
   cd xintra-elephpant
   ```

2. Instala las dependencias PHP:

   ```bash
   composer install
   ```

3. Crea una base de datos y prepara/restaura el esquema base Xintra compatible.

4. Copia `.env.example` a `.env` y completa los valores de tu entorno. No uses credenciales reales en commits.

5. Revisa y ejecuta únicamente las migraciones aplicables a esa instalación, siguiendo [Modelo de datos y migraciones](#modelo-de-datos-y-migraciones).

6. Configura Apache para servir el directorio del proyecto y habilita `AllowOverride All` cuando se utilice `.htaccess`.

7. Abre la aplicación en el host configurado, por ejemplo:

   ```text
   http://127.0.0.1/xintra-elephpant/index.php
   ```

La configuración compartida y el inicio de sesión se cargan desde `config/bootstrap.php`. Las páginas privadas deben mantener la validación de `controller/check_session.php`.

## Configuración

La aplicación carga `.env` desde la raíz mediante `vlucas/phpdotenv`. Variables disponibles en `.env.example`:

| Variable | Uso | Requerida |
| --- | --- | --- |
| `DB_HOST` | Host de MySQL/MariaDB | Sí |
| `DB_NAME` | Base de datos Xintra | Sí |
| `DB_USER` | Usuario de base de datos | Sí |
| `DB_PASS` | Contraseña del usuario de base de datos | Sí |
| `IP_API_URL`, `IP_API_URL_2` | Proveedores de consulta de IP | Según funcionalidad |
| `UBUNTUX_API_URL` | Consulta externa de DNI | Según funcionalidad |
| `API_RUC_URL`, `API_RUC_URL_2` | Consulta primaria y fallback de RUC | Según funcionalidad |
| `PROMOCODE` | Códigos promocionales en el formato que consume el backend | Opcional |
| `TURNSTILE_SITE_KEY` | Clave pública de Cloudflare Turnstile | Opcional en local |
| `TURNSTILE_SECRET_KEY` | Clave privada validada por el backend | Opcional en local; definir en producción si se habilita |
| `TURNSTILE_HOSTNAME` | Host autorizado para Turnstile | Según funcionalidad |

Ejemplo seguro para desarrollo:

```dotenv
DB_HOST=127.0.0.1
DB_NAME=xintra_local
DB_USER=xintra_dev
DB_PASS=CAMBIAR_POR_UN_SECRETO_LOCAL

IP_API_URL=https://api.ipify.org
IP_API_URL_2=http://ip-api.com/json/
UBUNTUX_API_URL=https://api.example.test/consulta?dni=
API_RUC_URL=https://ruc-primary.example.test/consulta?ruc=
API_RUC_URL_2=https://ruc-fallback.example.test/consulta?ruc=

PROMOCODE=
TURNSTILE_SITE_KEY=
TURNSTILE_SECRET_KEY=
TURNSTILE_HOSTNAME=localhost
```

Reemplaza todos los dominios `example.test` por endpoints autorizados. Las URLs de RUC pueden terminar en `ruc=`, usar el marcador `{ruc}` o aceptar el documento como último segmento, según el adaptador configurado.

## Modelo de datos y migraciones

Los archivos de `database/migration/` no son un instalador completo de base de datos. Clasifica cada SQL, confirma prerequisitos y respalda el entorno antes de aplicarlo. Algunas migraciones son `CREATE TABLE`, otras son ajustes o cargas puntuales.

Migraciones funcionales conocidas:

| Archivo | Alcance |
| --- | --- |
| `20261003_nubefact_comprobantes.sql` | Comprobantes electrónicos y secuencias base |
| `20261004_cliente_tipo_documento.sql` | Tipo de documento de clientes |
| `20261005_sucursal_id_autoincrement.sql` | Identificadores de sucursal |
| `20261006_sucursal_cuotas_log.sql` | Registro de cambios de cuotas de sucursal |
| `20261007_nubefact_por_sucursal.sql` | Configuración/secuencias NubeFact por sucursal |
| `20261008_permisos_usuario.sql` | Permisos configurables por usuario |
| `20261009_sucursal_provincia.sql` | Provincia/ubigeo de sucursal |
| `20261010_ruc_emisor_nubefact.sql` | RUC emisor de facturación por sucursal |
| `20261011_proveedores.sql` | Directorio de proveedores |
| `20261012_compras.sql` | Compras y detalle de compra |
| `20261013_recepcion_compras.sql` | Recepción de compras y trazabilidad del stock |
| `asistencia.sql`, `horarios.sql` | Tablas de asistencia y horario |

Para una instalación existente:

1. Identifica la versión del esquema y revisa el contenido SQL antes de ejecutarlo.
2. Verifica si las columnas/tablas objetivo ya existen; no asumas que un script es idempotente.
3. Toma respaldo verificable y registra la migración aplicada.
4. Aplica las migraciones en orden de dependencia y despliega el código compatible.
5. Comprueba integridad, índices y comportamiento de las consultas después del cambio.

Integraciones específicas:

- **NubeFact:** requiere `20261003` y `20261007`; provincia y RUC emisor requieren además `20261009` y `20261010`. Configura Demo/Producción, series y correlativos por sucursal, y confirma los siguientes números con el proveedor antes de emitir en producción.
- **Compras/proveedores:** aplica `20261011_proveedores.sql`, `20261012_compras.sql` y luego `20261013_recepcion_compras.sql` antes de habilitar recepción y actualización de inventario.
- **Permisos:** aplica `20261008_permisos_usuario.sql` cuando se use configuración granular.

## Flujos de negocio

### Inicio de sesión y contexto de sucursal

```mermaid
sequenceDiagram
    actor Usuario
    participant UI as index.php / login JS
    participant Auth as controller/acceso.php
    participant Modelo as model/usuario.php
    participant DB as MySQL
    Usuario->>UI: Envía credenciales y verificación configurada
    UI->>Auth: POST de autenticación
    Auth->>Modelo: Validar credenciales
    Modelo->>DB: Buscar usuario y sucursal
    DB-->>Modelo: Datos permitidos
    Modelo-->>Auth: Resultado autenticado
    Auth->>Auth: Inicializa sesión y sucursal activa
    Auth-->>UI: Respuesta de acceso
    UI-->>Usuario: Redirige a la aplicación
```

### Venta, stock y comprobante

```mermaid
flowchart TD
    A[Usuario crea ticket] --> B[UI valida y envía productos]
    B --> C[controller/venta/add_ticket.php]
    C --> D{Validar sesión, referencias y cantidades}
    D -->|Inválido| E[Responder error sin confirmar operación]
    D -->|Válido| F[Transacción de venta]
    F --> G[Guardar ticket y detalle]
    G --> H[Registrar movimientos de stock]
    H --> I{Commit correcto?}
    I -->|No| J[Rollback]
    I -->|Sí| K[Ticket disponible para consulta/PDF]
    K --> L[Emisión opcional desde la tabla de tickets]
    L --> M[controller/venta/emitir_comprobante.php]
    M --> N[Proveedor NubeFact por sucursal]
    N --> O[Guardar respuesta y estado del comprobante]
```

### Compra y recepción de inventario

```mermaid
sequenceDiagram
    actor Operador
    participant UI as Compras UI
    participant API as controller/add_compra.php
    participant Compra as model/compra.php
    participant DB as MySQL
    participant Recepcion as controller/recibir_compra.php
    Operador->>UI: Registra documento, proveedor y detalle
    UI->>API: POST compra
    API->>Compra: Validar y persistir compra
    Compra->>DB: Guardar cabecera y líneas
    DB-->>UI: Compra pendiente de recepción
    Operador->>UI: Confirma recepción
    UI->>Recepcion: POST de recepción
    Recepcion->>Compra: Recibir de forma controlada
    Compra->>DB: Registrar recepción y movimientos de entrada
    DB-->>UI: Confirmación y estado actualizado
```

## Contratos y límites entre capas

- Las vistas (`views/`) renderizan HTML e incluyen componentes comunes de `layout/`.
- Los controladores coordinan una petición: leer entrada, comprobar sesión/permisos, invocar el modelo y emitir HTML, redirección o JSON.
- Los modelos encapsulan las reglas del dominio y acceso a datos. Usa PDO y parámetros preparados para consultas con entrada externa.
- El frontend llama endpoints mediante formularios o `fetch`; valida el contrato real de cada endpoint antes de cambiar la estructura de su respuesta.
- No uses el ID de sucursal enviado por el navegador como autorización. El contexto de sucursal proviene de la sesión autenticada y debe limitar lecturas y escrituras en el servidor.
- Usa `ROOT` para includes internos; carga la inicialización común mediante `config/bootstrap.php`.
- Mantén lógica reutilizable fuera de las vistas. CSS, JavaScript y scripts de datos Tabulator pertenecen a `assets/css/` y `assets/js/`.
- Los cambios de esquema viven en archivos revisables de `database/migration/` y deben acompañarse de instrucciones de orden/compatibilidad.

Para integraciones AJAX, documenta de forma explícita el método, parámetros, permisos, código HTTP, forma de respuesta y errores esperables. No conviertas excepciones internas ni credenciales en mensajes para el navegador.

## Seguridad y manejo de secretos

- Mantén `.env` fuera del control de versiones y fuera del acceso público HTTP. Usa `.env.example` solo con nombres de variables y valores ficticios.
- No incluyas tokens NubeFact, claves Turnstile privadas, contraseñas, datos personales ni dumps reales en código, SQL versionado, logs o capturas.
- Configura cada entorno con el mínimo privilegio necesario: usuario SQL limitado, HTTPS, `display_errors=Off` en producción y acceso restringido a respaldos.
- Valida toda entrada en el servidor; la validación del navegador es solo una ayuda de UX.
- Usa consultas parametrizadas, codificación de salida según contexto y controles de sesión/permisos en cada ruta protegida.
- Verifica la sesión y el alcance de sucursal tanto en lecturas como en escrituras, exportaciones y generación de documentos.
- Evita registrar secretos o payloads sensibles de terceros. Para diagnosticar, registra identificadores correlacionables y estados sanitizados.
- Antes de activar facturación real, revisa certificados TLS, hostname, credenciales, series y correlativos de cada sucursal.

## Desarrollo y validación

No se declara actualmente un conjunto de pruebas automatizadas ejecutables por `composer test` o `npm test`. Como mínimo, valida los archivos modificados y el flujo afectado.

### Sintaxis PHP

```bash
php -l index.php
php -l controller/acceso.php
php -l model/ticket.php
php -l views/home.php
```

### Sintaxis JavaScript

```bash
node --check assets/js/loginscript.js
node --check assets/js/sales-dashboard.js
node --check assets/js/analytics-reporte.js
```

Adapta estos ejemplos al área modificada; verifica que los archivos existan antes de incluirlos en un script de CI. Para cambios de UI, revisa escritorio y móvil, consola del navegador, pestaña Network, permisos y estados vacíos/error/éxito. Antes de entregar:

```bash
git diff --check
git status --short
git diff --stat
```

### Lista de revisión de cambios

- [ ] La ruta mantiene autenticación, permisos y aislamiento por sucursal.
- [ ] Los formularios y endpoints validan datos en el servidor.
- [ ] La UI maneja carga, éxito, vacío, error y expiración de sesión.
- [ ] Los cambios de base tienen migración y orden documentados.
- [ ] Los exports/PDF usan el mismo alcance de autorización que la vista.
- [ ] Se validaron sintaxis, respuesta del endpoint y el comportamiento en navegador.
- [ ] No hay secretos, datos personales ni archivos generados accidentales en el diff.

## Despliegue

### Preparación

1. Revisa el diff y confirma compatibilidad de PHP, extensiones y base de datos.
2. Genera un respaldo de archivos y base; prueba el procedimiento de restauración.
3. Prepara `.env` de producción fuera del directorio público y comprueba permisos.
4. Instala dependencias reproducibles:

   ```bash
   composer install --no-dev --prefer-dist --optimize-autoloader
   ```

5. Revisa migraciones aplicables, dependencias y ventana de mantenimiento.
6. Despliega migraciones y código en el orden acordado; evita cambios de esquema destructivos sin plan de compatibilidad.

### Verificación posterior

- Comprueba HTTPS, acceso a base de datos y carga de assets.
- Verifica login, permisos, sucursal activa y respuesta de endpoints críticos.
- Prueba una operación representativa de venta e inventario; para compras, verifica la recepción exactamente una vez.
- En facturación, usa primero Demo y valida serie/correlativo antes de cualquier emisión real.
- Revisa logs de PHP/Apache y errores del navegador sin exponer credenciales.
- Conserva un plan de rollback: artefacto anterior, backup y procedimiento para migraciones reversibles o restauración.

## Operación y diagnóstico

| Síntoma | Qué revisar |
| --- | --- |
| Error de conexión SQL | `DB_HOST`, `DB_NAME`, credenciales, permisos y extensión `pdo_mysql` |
| La petición AJAX devuelve HTML | Redirección por sesión expirada, `check_session.php`, ruta relativa y logs del servidor |
| Usuario ve datos vacíos o de otra sucursal | Sucursal activa de la sesión, permiso, filtro del modelo y referencias de datos |
| Turnstile no valida | Claves, hostname y conectividad HTTPS del servidor |
| Consulta DNI/RUC falla | URL configurada, TLS/cURL, respuesta externa y disponibilidad del proveedor |
| NubeFact rechaza un documento | Entorno Demo/Producción, RUC emisor, serie/correlativo y estado guardado del comprobante |
| Recepción no actualiza stock | Migración `20261013`, estado previo de compra, transacción y movimiento asociado |
| Tabla/gráfico sin datos | Respuesta JSON del endpoint, filtros activos, consola y Network del navegador |
| Ruta de vista responde 404 | `mod_rewrite`, `AllowOverride`, base path y reglas equivalentes en Nginx |

## Contribución

1. Consulta las convenciones de `.ia-context/` y patrones de la misma funcionalidad antes de editar.
2. Mantén el cambio enfocado y evita modificar código generado o dependencias vendorizadas sin necesidad.
3. Documenta variables nuevas en `.env.example` con valores ficticios y describe migraciones asociadas.
4. Ejecuta validaciones relevantes; en el resumen del cambio informa qué verificaste y qué quedó pendiente.
5. Revisa `git diff` para confirmar que solo se incluyan archivos intencionados y que no haya secretos o datos reales.

## Atribución

Consulta `.licence` para las condiciones de uso y atribución del proyecto.
