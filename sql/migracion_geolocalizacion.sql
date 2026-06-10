-- ============================================================================
--  MIGRACIÓN: MÓDULO DE GEOLOCALIZACIÓN DE CENTROS DE RECICLAJE
--  Proyecto GreenPoints — Ampliación (convocatoria extraordinaria)
-- ----------------------------------------------------------------------------
--  Esta migración amplía la tabla `centro_reciclaje` para soportar:
--    - dirección estructurada (localidad, provincia, código postal, país)
--    - coordenadas geográficas (latitud y longitud) obtenidas vía Nominatim
--
--  CÓMO APLICARLA EN INFINITYFREE:
--    1. Panel de control → MySQL Databases → phpMyAdmin
--    2. Selecciona la base de datos `if0_XXXXXXX_greenpoints`
--    3. Pestaña "SQL" → pega TODO este archivo → "Continuar"
--
--  Es idempotente: usa "IF NOT EXISTS", por lo que puede ejecutarse más de
--  una vez sin error (requiere MariaDB 10.0.2+ / MySQL 8, disponible en
--  InfinityFree y XAMPP recientes).
-- ============================================================================

-- 1) NUEVAS COLUMNAS -----------------------------------------------------------
--    DECIMAL(10,7) cubre el rango de coordenadas (-180..180) con precisión
--    de ~1 cm, más que suficiente para localización de centros.
ALTER TABLE centro_reciclaje
  ADD COLUMN IF NOT EXISTS localidad     VARCHAR(120)  NULL              AFTER direccion,
  ADD COLUMN IF NOT EXISTS provincia     VARCHAR(120)  NULL              AFTER localidad,
  ADD COLUMN IF NOT EXISTS codigo_postal VARCHAR(10)   NULL              AFTER provincia,
  ADD COLUMN IF NOT EXISTS pais          VARCHAR(80)   NOT NULL DEFAULT 'España' AFTER codigo_postal,
  ADD COLUMN IF NOT EXISTS latitud       DECIMAL(10,7) NULL              AFTER pais,
  ADD COLUMN IF NOT EXISTS longitud      DECIMAL(10,7) NULL              AFTER latitud;

-- 2) ÍNDICE PARA CONSULTAS POR COORDENADAS ------------------------------------
--    Acelera el filtrado de centros con coordenadas asignadas y las
--    búsquedas por "bounding box" (centros cercanos).
CREATE INDEX IF NOT EXISTS idx_centro_coords ON centro_reciclaje (latitud, longitud);

-- 3) DATOS DE EJEMPLO: CENTROS REALES DE MADRID CON COORDENADAS ----------------
--    Se actualizan los 3 centros de ejemplo (UPDATE en vez de DELETE para
--    preservar las claves foráneas de registro_reciclaje) y se añade un 4º.
UPDATE centro_reciclaje
   SET nombre        = 'Punto Limpio Chamberí',
       direccion     = 'Calle de Vallehermoso 91',
       localidad     = 'Madrid',
       provincia     = 'Madrid',
       codigo_postal = '28015',
       pais          = 'España',
       latitud       = 40.4399100,
       longitud      = -3.7083161,
       tipos_residuos= 'Plástico, Papel, Vidrio',
       horario       = 'L-V 09:00-18:00'
 WHERE id = 1;

UPDATE centro_reciclaje
   SET nombre        = 'Punto Limpio Retiro',
       direccion     = 'Avenida de Menéndez Pelayo 1',
       localidad     = 'Madrid',
       provincia     = 'Madrid',
       codigo_postal = '28009',
       pais          = 'España',
       latitud       = 40.4170486,
       longitud      = -3.6782667,
       tipos_residuos= 'Plástico, Metal, Vidrio',
       horario       = 'L-S 10:00-14:00'
 WHERE id = 2;

UPDATE centro_reciclaje
   SET nombre        = 'Ecocentro Tetuán',
       direccion     = 'Calle de Bravo Murillo 200',
       localidad     = 'Madrid',
       provincia     = 'Madrid',
       codigo_postal = '28020',
       pais          = 'España',
       latitud       = 40.4559772,
       longitud      = -3.7021004,
       tipos_residuos= 'Vidrio, Papel',
       horario       = 'L-V 08:00-20:00'
 WHERE id = 3;

-- Cuarto centro (alta nueva). Se inserta solo si no existe ya uno con ese
-- nombre, para que la migración sea repetible.
INSERT INTO centro_reciclaje
       (nombre, direccion, localidad, provincia, codigo_postal, pais, latitud, longitud, tipos_residuos, horario)
SELECT 'Punto Limpio Arganzuela', 'Paseo de la Chopera 41', 'Madrid', 'Madrid', '28045', 'España',
       40.3944754, -3.6991042, 'Plástico, Papel, Vidrio, Metal', 'L-D 08:00-22:00'
  FROM DUAL
 WHERE NOT EXISTS (
       SELECT 1 FROM centro_reciclaje WHERE nombre = 'Punto Limpio Arganzuela'
 );

-- 4) ADMINISTRADOR DE ARRANQUE (solo si no existe) ----------------------------
--    Crea un administrador de demostración SOLO si la base de datos todavía no
--    tiene uno con ese email. NUNCA modifica la contraseña de un admin ya
--    existente (eso evita resetear credenciales en cada ejecución).
--
--    Si en una base de datos YA existente necesitas restablecer la contraseña
--    del admin para la evaluación, ejecuta el script de un solo uso:
--        sql/reset_admin_demo.sql
INSERT INTO usuario (nombre, email, password, rol, puntos_totales)
SELECT 'Administrador', 'admin@greenpoints.com',
       '$2y$10$l49M8YVRDuOP2sXxJPWtCuM5Ivm1tgotwLDq3kn5n/kGZoEkAIBcy', 'admin', 0
  FROM DUAL
 WHERE NOT EXISTS (SELECT 1 FROM usuario WHERE email = 'admin@greenpoints.com');

INSERT INTO admin (id)
SELECT id FROM usuario WHERE email = 'admin@greenpoints.com'
   AND id NOT IN (SELECT id FROM admin);

-- ============================================================================
--  FIN DE LA MIGRACIÓN
-- ============================================================================
