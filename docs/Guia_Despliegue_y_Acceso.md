# Guía de despliegue, base de datos y acceso
### Módulo de Geolocalización de Centros — GreenPoints

Este documento explica, paso a paso, **qué se ha cambiado**, **cómo modificar la
base de datos**, **cómo subir los archivos** y **cómo entrar** para probar el
módulo, tanto en local (XAMPP) como en producción (InfinityFree).

---

## 1. Resumen de cambios

| Archivo | Tipo | Qué cambia |
|---------|------|------------|
| `sql/migracion_geolocalizacion.sql` | NUEVO | `ALTER TABLE` para añadir lat/lng y dirección estructurada + datos de Madrid + acceso admin |
| `sql/greenpoints.sql` | MODIFICADO | Esquema e *inserts* iniciales actualizados (instalaciones nuevas) |
| `public/api/centros.php` | MODIFICADO | Acción `geocode` (Nominatim) + campos de dirección y coordenadas |
| `app/views/centros.php` | MODIFICADO | Mapa Leaflet, "centros cercanos", formulario con geocodificación y CRUD |
| `docs/Documentacion_Tecnica_Geolocalizacion.md` | NUEVO | Documento técnico (funcionamiento, tecnologías, estructura, dificultades) |
| `docs/Guia_Despliegue_y_Acceso.md` | NUEVO | Esta guía |

Los cambios están en la rama **`feature/geolocalizacion-centros`**, con commits
separados por capa (base de datos, API, vista, documentación).

---

## 2. Modificación de la base de datos

> ⚠️ **Importante:** los archivos PHP no funcionarán correctamente hasta que la
> base de datos tenga las columnas nuevas. **Aplica la migración antes o a la vez
> que subes los archivos.**

### 2.1. En producción (InfinityFree)

1. Entra en el **panel de control** de InfinityFree.
2. **MySQL Databases → phpMyAdmin** (botón "Admin") y selecciona la base
   `if0_41618488_greenpoints`.
3. Abre la pestaña **"SQL"**.
4. Copia y pega **todo** el contenido de `sql/migracion_geolocalizacion.sql`.
5. Pulsa **"Continuar"**.

La migración es **idempotente** (`IF NOT EXISTS`): se puede ejecutar más de una
vez sin error. Al terminar tendrás:

- Las columnas `localidad, provincia, codigo_postal, pais, latitud, longitud`.
- 4 centros de Madrid con coordenadas reales.
- Un administrador `admin@greenpoints.com` **si no existía** (la migración nunca
  cambia la contraseña de un admin ya existente).

> **¿Ya existía un admin con contraseña desconocida** (caso de la base de datos
> actual de InfinityFree)? Ejecuta **una sola vez** el script
> `sql/reset_admin_demo.sql` en phpMyAdmin para dejar el acceso en
> `admin@greenpoints.com` / `admin123` y poder evaluar el módulo.

### 2.2. En local (XAMPP)

```bash
C:\xampp\mysql\bin\mysql.exe -uroot greenpoints < sql\migracion_geolocalizacion.sql
```

(o impórtalo desde phpMyAdmin local en `http://localhost/phpmyadmin`).

### 2.3. Estructura resultante de `centro_reciclaje`

```
id             INT            PK, auto_increment
nombre         VARCHAR(200)
direccion      TEXT                       (calle y número)
localidad      VARCHAR(120)               ← NUEVO
provincia      VARCHAR(120)               ← NUEVO
codigo_postal  VARCHAR(10)                ← NUEVO
pais           VARCHAR(80)   DEFAULT 'España'  ← NUEVO
latitud        DECIMAL(10,7)              ← NUEVO
longitud       DECIMAL(10,7)              ← NUEVO
tipos_residuos VARCHAR(255)
horario        VARCHAR(100)
creado_at      TIMESTAMP
INDEX idx_centro_coords (latitud, longitud)  ← NUEVO
```

---

## 3. Subida de archivos (despliegue)

GreenPoints se despliega en InfinityFree **por FTP** (no por `git push`). Hay que
subir los archivos modificados a la carpeta del sitio
(`/greenpoints.infinityfree.me/htdocs/`), respetando la estructura:

```
htdocs/
 ├─ app/views/centros.php          ← subir
 ├─ public/api/centros.php         ← subir
 └─ sql/migracion_geolocalizacion.sql   (opcional, como referencia)
```

Datos de conexión FTP (desde el panel de InfinityFree → "FTP Accounts"):

```
Host:      ftpupload.net
Usuario:   if0_41618488   (o el que indique el panel)
Password:  (el de tu cuenta FTP)
Carpeta:   /greenpoints.infinityfree.me/htdocs/
```

> Como `centros.php` es PHP (no un recurso estático cacheado), **no** hace falta
> tocar el *cache-buster* de `custom.css`. Leaflet se carga desde su CDN.

Tras subir, abre la página y haz **Ctrl+F5** para forzar recarga.

---

## 4. Cómo entrar y probar

### 4.1. URLs

| Página | URL |
|--------|-----|
| Centros (mapa) | `…/public/index.php?action=centros` |
| Login | `…/public/index.php?action=login` |
| Inicio | `…/public/index.php?action=home` |

- **Producción:** https://greenpoints.infinityfree.me/public/index.php?action=centros
- **Local:** http://localhost/Proyecto-2-DAW/public/index.php?action=centros
  (o `http://127.0.0.1:8765/index.php?action=centros` si usas el servidor PHP
  integrado: `php -S 127.0.0.1:8765 -t public`).

### 4.2. Credenciales de administrador

```
Email:       admin@greenpoints.com
Contraseña:  admin123
```

> 🔒 **Nota de seguridad:** `admin123` es una contraseña de **demostración** para
> que el tribunal pueda evaluar el módulo. En un despliegue real debe cambiarse
> inmediatamente (desde *Perfil → cambiar contraseña*). No uses esta cuenta para
> datos reales.

Solo el administrador ve los botones **"Nuevo Centro"**, **editar** y
**eliminar**. Un usuario normal o un visitante solo ve el mapa, la búsqueda y
los "centros cercanos".

### 4.3. Recorrido de prueba (para la defensa)

1. **Sin iniciar sesión**, entra en *Centros*: se carga el **mapa con los
   centros de Madrid**. Pulsa un marcador → *popup* con datos y "Cómo llegar".
2. Pulsa **"Centros cercanos"** y permite la ubicación → las tarjetas se
   **ordenan por distancia** (km).
3. **Inicia sesión** como admin.
4. **"Nuevo Centro"** → escribe una dirección (p. ej. *"Calle de Alcalá 1,
   Madrid"*) → **"Obtener coordenadas"** (se rellenan lat/lng vía Nominatim) →
   **"Guardar"**. El **nuevo marcador aparece** en el mapa.
5. **Editar** ese centro desde su tarjeta (lápiz) y **eliminarlo** (papelera).

---

## 5. Comprobación rápida (verificación)

Para confirmar que la base de datos quedó bien:

```sql
DESCRIBE centro_reciclaje;          -- deben aparecer latitud y longitud
SELECT id, nombre, localidad, latitud, longitud FROM centro_reciclaje;
```

Para confirmar el acceso admin:

```sql
SELECT email, rol FROM usuario WHERE rol = 'admin';
```

---

## 6. Notas

- **Nominatim** (geocodificación) es gratuito y no usa clave de API. Su política
  pide un máximo de 1 petición/segundo; por eso la geocodificación solo se
  ejecuta al pulsar el botón.
- Si en producción la geocodificación desde el servidor fallara (InfinityFree
  bloquea conexiones salientes de PHP), el sistema **recurre automáticamente** a
  geocodificar desde el navegador, de modo que la funcionalidad sigue operativa.
