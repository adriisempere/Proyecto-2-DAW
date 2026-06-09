-- ============================================================================
--  RESET DE CONTRASEÑA DEL ADMIN — SOLO DEMO / EVALUACIÓN
--  Proyecto GreenPoints
-- ----------------------------------------------------------------------------
--  ⚠️  USO PUNTUAL. Ejecutar UNA sola vez y SOLO si necesitas recuperar el
--      acceso de administrador en una base de datos YA existente (p. ej. la de
--      InfinityFree) cuya contraseña no conoces, para poder probar el módulo.
--
--  Deja el acceso en:
--        email:       admin@greenpoints.com
--        contraseña:  admin123
--
--  🔒  Estas son credenciales de DEMOSTRACIÓN. En un despliegue real, cámbialas
--      por una contraseña propia inmediatamente después de la evaluación
--      (Perfil → cambiar contraseña, o un nuevo hash con password_hash de PHP).
-- ============================================================================

UPDATE usuario
   SET password = '$2y$10$l49M8YVRDuOP2sXxJPWtCuM5Ivm1tgotwLDq3kn5n/kGZoEkAIBcy'
 WHERE email = 'admin@greenpoints.com';

-- Si por algún motivo no existiera la fila en la tabla `admin`, la añade.
INSERT INTO admin (id)
SELECT id FROM usuario WHERE email = 'admin@greenpoints.com'
   AND id NOT IN (SELECT id FROM admin);
