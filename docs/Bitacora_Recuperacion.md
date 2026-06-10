# Bitácora de recuperación — GreenPoints

> Registro de todos los cambios realizados durante la sesión de recuperación
> (rama `recuperacionBranch`). Sirve de base para el documento resumen (.docx).

**Fecha:** 10 de junio de 2026
**Rama:** `recuperacionBranch`
**Objetivo:** desplegar el módulo de geolocalización de centros y recuperar la
conexión a la base de datos en producción (InfinityFree).

---

## Resumen ejecutivo

La web en producción (https://greenpoints.infinityfree.me) había dejado de
funcionar porque su `config/database.php` apuntaba a una cuenta de InfinityFree
**antigua** (`if0_41618488` en el servidor `sql311`) que ya no existe. La cuenta
real pasó a ser `if0_41609770` (servidor `sql111`). Además quedaba pendiente
desplegar el **módulo de geolocalización de centros** (mapa Leaflet, centros
cercanos, geocodificación y CRUD con coordenadas).

En esta sesión se ha:
1. Integrado el módulo de geolocalización en la rama de trabajo y subido a GitHub.
2. Corregido la conexión a la base de datos de producción.
3. Subido los archivos afectados por FTP.
4. Aplicado la migración de base de datos.
5. Verificado el funcionamiento en vivo.

---

## Cambios realizados (cronológico)

### 1. Integración del módulo de geolocalización en la rama
- `recuperacionBranch` se creó desde `main` (sin la geolocalización).
- Se fusionó (fast-forward) la rama `feature/geolocalizacion-centros`, que aporta
  6 commits con el módulo completo.
- **Archivos que aporta el módulo:**
  - `app/views/centros.php` — mapa Leaflet, "centros cercanos", formulario con
    geocodificación y CRUD (refactor XSS: sin handlers inline).
  - `public/api/centros.php` — acción `geocode` (Nominatim) + campos de dirección
    y coordenadas.
  - `sql/greenpoints.sql` — esquema e inserts iniciales actualizados.
  - `sql/migracion_geolocalizacion.sql` — migración idempotente (NUEVO).
  - `sql/reset_admin_demo.sql` — reset puntual de admin para evaluación (NUEVO).
  - `docs/Documentacion_Tecnica_Geolocalizacion.md` (NUEVO).
  - `docs/Guia_Despliegue_y_Acceso.md` (NUEVO).
- **Push a GitHub:** `b1b3592..9b88aa9  recuperacionBranch -> recuperacionBranch`.

### 2. Corrección de la conexión a la base de datos (causa raíz del fallo)
- **Problema:** `config/database.php` (en git y en el servidor) tenía credenciales
  de una cuenta antigua inexistente.
- **Archivo:** `config/database.php`
- **Antes:**
  ```php
  DB_HOST = 'sql311.infinityfree.com'
  DB_USER = 'if0_41618488'
  DB_NAME = 'if0_41618488_greenpoints'
  ```
- **Después (cuenta real):**
  ```php
  DB_HOST = 'sql111.infinityfree.com'
  DB_USER = 'if0_41609770'
  DB_NAME = 'if0_41609770_greenpoints'
  ```
- Decisión de seguridad: la contraseña se mantiene en el código por petición
  expresa del usuario (la web se eliminará tras el TFG).

### 3. Despliegue por FTP (servidor InfinityFree)
- Host `ftpupload.net`, carpeta `/greenpoints.infinityfree.me/htdocs/`.
- Se descubrió que `/htdocs/` (dominio principal) aloja **otra app distinta**; la
  app GreenPoints vive en el subdominio `/greenpoints.infinityfree.me/htdocs/`.
- **Archivos subidos:**
  - `config/database.php` (1.208 bytes) — corrección de credenciales.
  - `app/views/centros.php` (47.407 bytes) — módulo geo.
  - `public/api/centros.php` (15.007 bytes) — API geo.

### 4. Migración de base de datos (phpMyAdmin)
- Base de datos correcta: **`if0_41609770_greenpoints`** (servidor `sql111`).
- **Script 1** (`migracion_geolocalizacion.sql`): añade columnas
  `localidad, provincia, codigo_postal, pais, latitud, longitud` + índice
  `idx_centro_coords`; actualiza los 3 centros existentes con coordenadas reales
  de Madrid, añade un 4º centro y crea el admin si no existía.
- **Script 2** (`reset_admin_demo.sql`): restablece el acceso admin a
  `admin@greenpoints.com` / `admin123`.
- **Resultado:** ejecutados sin errores (todo ticks verdes).

### 5. Verificación en vivo (navegador real sobre producción)
Comprobado en https://greenpoints.infinityfree.me con navegador headless:

| Comprobación | Resultado |
|---|---|
| Página de centros carga (HTTP 200) | ✅ |
| Conexión a BD operativa (cuenta corregida) | ✅ |
| 4 centros de Madrid con dirección completa (localidad/CP) | ✅ |
| Mapa Leaflet visible con 4 marcadores | ✅ |
| Errores de consola JS | ✅ Ninguno |
| Peticiones de red (tiles OSM, fuentes) | ✅ Todas 200 |
| Login admin (`admin@greenpoints.com` / `admin123`) | ✅ |
| Controles de admin (Nuevo Centro, editar ×4, eliminar ×4) | ✅ |
| Geocodificación Nominatim ("Calle de Alcalá 1, Madrid" → 40.4172, -3.7022) | ✅ |

Conclusión: el módulo de geolocalización y la conexión a base de datos funcionan
correctamente en producción.

### 6. Corrección de coordenadas de los centros (bugfix)
- **Síntoma:** el popup mostraba una dirección, pero "Cómo llegar" abría un punto
  distinto en el mapa.
- **Causa:** el enlace "Cómo llegar" y el marcador usan las coordenadas
  (`${c.latitud},${c.longitud}`), mientras el popup muestra la dirección. Las
  coordenadas de los centros estaban desviadas respecto a su dirección real
  (puestas "a ojo", sin geocodificar). Desfases medidos: Retiro ~530 m,
  Tetuán ~490 m, Arganzuela ~260 m (Chamberí ya estaba bien geocodificado).
- **Solución:**
  - Geocodificadas las direcciones reales con Nominatim (precisión de 7 decimales).
  - Corregidas en los archivos SQL (`migracion_geolocalizacion.sql` y
    `greenpoints.sql`) para futuras instalaciones.
  - Corregidas en la base de datos en vivo a través del panel de administración
    (editar centro → guardar), centros id 2, 3 y 4.
- **Coordenadas finales (BD en vivo, verificadas vía API):**

  | id | Centro | Dirección | Latitud | Longitud |
  |----|--------|-----------|---------|----------|
  | 1 | Punto Limpio Chamberí | Calle de Vallehermoso 91 | 40.4398942 | -3.7083113 |
  | 2 | Punto Limpio Retiro | Avenida de Menéndez Pelayo 1 | 40.4170486 | -3.6782667 |
  | 3 | Ecocentro Tetuán | Calle de Bravo Murillo 200 | 40.4559772 | -3.7021004 |
  | 4 | Punto limpio fijo-Arganzuela | C. Estrella Denébola 5 | 40.3942456 | -3.6834445 |

  Nota: el centro id=4 tenía la dirección editada manualmente en producción
  ("C. Estrella Denébola 5"), por lo que se geocodificó esa dirección real. En los
  archivos SQL semilla se mantiene el ejemplo "Paseo de la Chopera 41" con sus
  coordenadas coherentes.

---

## Credenciales y URLs (referencia rápida)

| Recurso | Valor |
|---|---|
| Web (centros) | https://greenpoints.infinityfree.me/public/index.php?action=centros |
| Login | https://greenpoints.infinityfree.me/public/index.php?action=login |
| Admin (demo) | admin@greenpoints.com / admin123 |
| BD producción | `if0_41609770_greenpoints` en `sql111.infinityfree.com` |
