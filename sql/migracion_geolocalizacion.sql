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
       latitud       = 40.4395000,
       longitud      = -3.7075000,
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
       latitud       = 40.4153000,
       longitud      = -3.6840000,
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
       latitud       = 40.4576000,
       longitud      = -3.6967000,
       tipos_residuos= 'Vidrio, Papel',
       horario       = 'L-V 08:00-20:00'
 WHERE id = 3;

-- Cuarto centro (alta nueva). Se inserta solo si no existe ya uno con ese
-- nombre, para que la migración sea repetible.
INSERT INTO centro_reciclaje
       (nombre, direccion, localidad, provincia, codigo_postal, pais, latitud, longitud, tipos_residuos, horario)
SELECT 'Punto Limpio Arganzuela', 'Paseo de la Chopera 41', 'Madrid', 'Madrid', '28045', 'España',
       40.3925000, -3.6975000, 'Plástico, Papel, Vidrio, Metal', 'L-D 08:00-22:00'
  FROM DUAL
 WHERE NOT EXISTS (
       SELECT 1 FROM centro_reciclaje WHERE nombre = 'Punto Limpio Arganzuela'
 );

-- 4) ACCESO DE ADMINISTRADOR PARA LA DEFENSA/EVALUACIÓN -----------------------
--    Garantiza que existe un administrador con credenciales conocidas para
--    poder probar el alta/edición de centros y la geocodificación:
--        email:       admin@greenpoints.com
--        contraseña:  admin123
--    El hash es bcrypt (password_hash de PHP). Si el admin ya existe, se
--    actualiza su contraseña; si no, se crea.
UPDATE usuario
   SET password = '$2y$10$l49M8YVRDuOP2sXxJPWtCuM5Ivm1tgotwLDq3kn5n/kGZoEkAIBcy'
 WHERE email = 'admin@greenpoints.com';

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
