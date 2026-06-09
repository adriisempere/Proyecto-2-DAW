# Módulo de Geolocalización y Visualización de Centros de Reciclaje
### Documentación técnica — Proyecto GreenPoints (convocatoria extraordinaria)

**Autor:** Diego Mario Ralcef Bocos
**Proyecto base:** GreenPoints (aplicación PHP de reciclaje y recompensas)
**Repositorio:** github.com/adriisempere/Proyecto-2-DAW — rama `feature/geolocalizacion-centros`
**Demo en producción:** https://greenpoints.infinityfree.me/public/index.php?action=centros

---

## 1. Funcionamiento

El módulo añade a GreenPoints un sistema completo de geolocalización de los
centros de reciclaje. A partir de la página **Centros** (`index.php?action=centros`):

- **Cualquier visitante** ve un **mapa interactivo** con un marcador por cada
  centro. Al pulsar un marcador aparece un *popup* con el nombre, la dirección,
  el horario y un enlace **"Cómo llegar"** (abre la ruta en Google Maps).
- El botón **"Centros cercanos"** pide la ubicación del navegador
  (`navigator.geolocation`), calcula la **distancia a cada centro** con la
  fórmula de Haversine, **ordena** las tarjetas de menor a mayor distancia y
  muestra los kilómetros hasta cada uno. Un botón **"Ver todos"** restaura la
  vista completa.
- La **búsqueda en vivo** filtra por nombre, dirección, localidad, provincia o
  tipo de residuo sin recargar la página.

Para los **administradores** se añade la gestión completa de centros:

- Formulario de **alta y edición** con dirección estructurada: dirección
  (calle y número), **localidad, provincia, código postal y país**.
- Botón **"Obtener coordenadas"**: envía la dirección a una API externa de
  geolocalización (**Nominatim / OpenStreetMap**), recibe la **latitud y
  longitud** y las muestra antes de guardar.
- Al guardar, las coordenadas se almacenan en la base de datos junto al resto
  de campos. También se puede **editar** y **eliminar** cada centro desde su
  tarjeta.

### Flujo de la geocodificación (de la dirección a las coordenadas)

```
Admin rellena la dirección
        │  (clic en "Obtener coordenadas")
        ▼
JS  →  POST api/centros.php?action=geocode   (sesión admin + token CSRF)
        │
        ▼
PHP construye la consulta y llama a Nominatim:
   https://nominatim.openstreetmap.org/search?format=jsonv2&q=<dirección>
        │
        ▼
Nominatim devuelve [{ lat, lon, display_name }]
        │
        ▼
PHP responde { success, latitud, longitud }  →  el JS rellena el formulario
        │  (clic en "Guardar")
        ▼
POST api/centros.php?action=store|update  →  INSERT/UPDATE con lat/lng en MySQL
```

Si el hosting bloquea las conexiones salientes de PHP (caso de InfinityFree, ver
§5), el servidor responde `fallback: true` y **el propio navegador** llama a
Nominatim directamente (la API admite CORS). Así la funcionalidad queda
garantizada en cualquier entorno.

---

## 2. Tecnologías utilizadas

| Capa | Tecnología | Uso en el módulo |
|------|------------|------------------|
| Mapa | **Leaflet 1.9.4** (CDN unpkg, con SRI) | Render del mapa interactivo y los marcadores |
| Cartografía | **OpenStreetMap** | Capa de teselas (*tiles*) del mapa |
| Geocodificación | **Nominatim** (OpenStreetMap) | Dirección → coordenadas. Gratuita y **sin clave de API** |
| Backend | **PHP 7.4+** (mysqli) | API REST-like, validación, consultas SQL preparadas |
| Cliente HTTP (servidor) | **cURL** con respaldo en `file_get_contents` | Llamada a Nominatim desde PHP |
| Base de datos | **MySQL / MariaDB** | Tabla `centro_reciclaje` ampliada con lat/lng |
| Frontend | **JavaScript (Fetch API, AJAX)**, **Bootstrap 5**, **Bootstrap Icons** | Peticiones asíncronas, modal, diseño responsive |
| Cálculo | **Fórmula de Haversine** (JS) | Distancia entre el usuario y cada centro |
| Seguridad | **Token CSRF**, consultas preparadas, `password_hash` | Protección de las operaciones de escritura |

Se eligió la combinación **OpenStreetMap + Nominatim + Leaflet** por ser la
recomendada en el enunciado, totalmente gratuita y **no requerir ninguna clave
de API**, lo que cumple el requisito de seguridad "no exponer claves sensibles".

---

## 3. Estructura

### 3.1. Archivos creados / modificados

```
sql/
 ├─ greenpoints.sql                 (MOD) esquema con lat/lng + 4 centros de Madrid
 └─ migracion_geolocalizacion.sql   (NUEVO) ALTER TABLE idempotente para producción

public/
 ├─ api/centros.php                 (MOD) acción geocode + campos de dirección/coords
 └─ index.php                       (sin cambios; ya enrutaba ?action=centros)

app/
 └─ views/centros.php               (MOD) mapa Leaflet, "centros cercanos",
                                          formulario con geocodificación y CRUD

docs/
 ├─ Documentacion_Tecnica_Geolocalizacion.md   (NUEVO) este documento
 └─ Guia_Despliegue_y_Acceso.md                (NUEVO) despliegue, BBDD y acceso
```

### 3.2. Modelo de datos

La tabla `centro_reciclaje` se amplía con seis columnas:

```sql
ALTER TABLE centro_reciclaje
  ADD COLUMN localidad     VARCHAR(120)  NULL,
  ADD COLUMN provincia     VARCHAR(120)  NULL,
  ADD COLUMN codigo_postal VARCHAR(10)   NULL,
  ADD COLUMN pais          VARCHAR(80)   NOT NULL DEFAULT 'España',
  ADD COLUMN latitud       DECIMAL(10,7) NULL,
  ADD COLUMN longitud      DECIMAL(10,7) NULL;
CREATE INDEX idx_centro_coords ON centro_reciclaje (latitud, longitud);
```

- `DECIMAL(10,7)` cubre el rango de coordenadas (−180…180) con precisión de
  ~1 cm, suficiente para localizar centros, y es exacto (a diferencia de
  `FLOAT`, que introduce errores de redondeo).
- El índice `idx_centro_coords` acelera el filtrado de centros con coordenadas.
- Se mantiene la columna `direccion` existente (calle y número) por
  compatibilidad con el resto del proyecto.

### 3.3. API del backend (`public/api/centros.php`)

Todas las respuestas son JSON con el esquema `{ success, message, ...datos }`.

| Acción | Método | Acceso | Descripción |
|--------|--------|--------|-------------|
| `list` | GET | Público | Devuelve todos los centros con sus coordenadas |
| `geocode` | POST | Admin + CSRF | Dirección → `{ latitud, longitud }` vía Nominatim |
| `store` | POST | Admin + CSRF | Crea un centro (incluye lat/lng) |
| `update` | POST | Admin + CSRF | Actualiza un centro |
| `delete` | POST | Admin + CSRF | Elimina un centro |

**Validaciones de servidor:** campos obligatorios, formato de código postal
(`/^[0-9A-Za-z\- ]{3,10}$/`), y rango de coordenadas (lat ∈ [−90, 90],
lng ∈ [−180, 180]; fuera de rango → `NULL`). Todas las consultas usan
**sentencias preparadas** (`bind_param`), lo que evita la inyección SQL.

### 3.4. Frontend (`app/views/centros.php`)

- Inicializa el mapa Leaflet centrado en Madrid y pinta un marcador por centro
  con coordenadas (icono personalizado con el color de marca).
- Carga los centros con `fetch('api/centros.php?action=list')` (AJAX).
- "Centros cercanos": `navigator.geolocation` + Haversine + reordenación.
- Modal de alta/edición reutilizable; el botón de geocodificación rellena los
  campos ocultos `latitud`/`longitud`.
- **Seguridad en el cliente:** todo el texto que viene de la base de datos se
  escapa con una función `esc()` antes de inyectarlo en el HTML, y los botones
  de editar/eliminar usan **delegación de eventos** con `data-id` numérico (no
  se serializan datos dentro de atributos HTML), evitando cualquier XSS.

---

## 4. Seguridad

- **Autenticación y autorización:** las acciones de escritura (`store`,
  `update`, `delete`, `geocode`) exigen sesión con rol `admin`
  (`requireAdmin()`).
- **CSRF:** cada operación de escritura valida un token CSRF de 64 caracteres
  comparado con `hash_equals()`.
- **Inyección SQL:** 100 % de las consultas con datos del usuario usan
  sentencias preparadas.
- **XSS:** escapado de salida en el cliente (`esc()`) y delegación de eventos
  sin datos serializados en el HTML.
- **Claves API:** Nominatim no requiere clave, por lo que no hay secretos que
  exponer en el cliente ni en el repositorio.
- **Validación y sanitización:** `trim()`, validación de rango de coordenadas y
  de formato de código postal en el servidor.

---

## 5. Dificultades encontradas

1. **Bloqueo de conexiones salientes en InfinityFree.** El hosting gratuito
   bloquea (o restringe) las llamadas HTTP salientes desde PHP, por lo que la
   geocodificación en el servidor puede fallar en producción. **Solución:** se
   diseñó un sistema de **doble vía** — el servidor intenta primero (cumpliendo
   el requisito de integración en backend) y, si no puede salir a Internet,
   responde `fallback: true` y el navegador llama a Nominatim directamente.

2. **Iconos de marcador rotos con Leaflet vía CDN.** Las imágenes por defecto de
   Leaflet no se resuelven bien al cargar desde CDN. **Solución:** se crearon
   marcadores `L.divIcon` con HTML/CSS propios (un *pin* verde con el icono de
   reciclaje), evitando depender de imágenes externas y mejorando la coherencia
   visual con GreenPoints.

3. **Política de uso de Nominatim.** Exige un `User-Agent` identificativo y un
   máximo de 1 petición/segundo. **Solución:** se envía un `User-Agent` propio
   desde PHP y la geocodificación se dispara solo bajo demanda (botón), no de
   forma automática.

4. **Precisión de las coordenadas.** Con `FLOAT` aparecían pequeños
   desplazamientos. **Solución:** se usó `DECIMAL(10,7)`, exacto y suficiente.

5. **Riesgo de XSS y de romper el JavaScript.** La primera versión insertaba los
   datos del centro dentro de atributos `onclick`. **Solución:** se migró a
   **delegación de eventos**, más segura y mantenible.

6. **Credenciales de administrador.** El hash del usuario admin del seed no
   correspondía a la contraseña documentada. **Solución:** se corrigió el seed y
   la migración fija `admin@greenpoints.com / admin123` para poder evaluar.

---

## 6. Cómo probar (resumen)

1. Entrar en la página **Centros** → se ve el mapa con los centros de Madrid.
2. Pulsar **"Centros cercanos"** y permitir la ubicación → las tarjetas se
   ordenan por distancia.
3. Iniciar sesión como **admin** (`admin@greenpoints.com` / `admin123`).
4. **"Nuevo Centro"** → rellenar dirección → **"Obtener coordenadas"** →
   **"Guardar"** → el nuevo marcador aparece en el mapa.
5. Editar y eliminar el centro desde su tarjeta.

> El detalle completo de despliegue, modificación de la base de datos y acceso
> está en **`docs/Guia_Despliegue_y_Acceso.md`**.
