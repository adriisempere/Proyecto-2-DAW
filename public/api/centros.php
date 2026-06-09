<?php
/**
 * API de Centros de Reciclaje — GreenPoints
 * ---------------------------------------------------------------
 * Gestiona los centros de reciclaje disponibles en la plataforma:
 *   - list    : devuelve todos los centros (público)
 *   - store   : crea un nuevo centro (solo admin)
 *   - update  : actualiza un centro existente (solo admin)
 *   - delete  : elimina un centro (solo admin)
 *   - geocode : obtiene latitud/longitud de una dirección vía Nominatim
 *               (OpenStreetMap), solo admin. NO requiere clave de API.
 *
 * Las acciones que modifican datos requieren token CSRF y rol admin.
 * Las respuestas siguen siempre el mismo esquema JSON:
 *   { success: bool, message: string, ...extras }
 * ---------------------------------------------------------------
 */

header('Content-Type: application/json; charset=utf-8');

// ── Sesión segura (mismo patrón que el resto de APIs) ────────────
if (session_status() === PHP_SESSION_NONE) {
    session_name('GREENPOINTS_SESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => isset($_SERVER['HTTPS']),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../app/helpers/CsrfHelper.php';

$db     = getConnection();
$action = $_GET['action'] ?? null;
$raw    = file_get_contents('php://input');
$data   = json_decode($raw, true) ?: $_POST;

// ── Helpers ──────────────────────────────────────────────────────

/** Envía respuesta JSON y termina la ejecución. */
function resp(bool $ok, string $msg = '', array $extra = []): void {
    echo json_encode(array_merge(['success' => $ok, 'message' => $msg], $extra));
    exit;
}

/** Verifica que el usuario autenticado tenga rol de administrador. */
// Cualquier operación de escritura (crear, actualizar, eliminar, geocodificar)
// debe pasar por esta guarda para garantizar que solo el admin pueda ejecutarla.
function requireAdmin(): void {
    if (empty($_SESSION['usuario_rol']) || $_SESSION['usuario_rol'] !== 'admin') {
        resp(false, 'Acceso no autorizado.');
    }
}

/** Valida el token CSRF del array de datos recibido. */
function verifyCsrf(array $data): bool {
    $token = $data['csrf_token'] ?? null;
    if (empty($token) || empty($_SESSION['csrf_token'])) {
        return false;
    }
    return CsrfHelper::verifyToken($token);
}

/**
 * Normaliza una coordenada recibida del cliente.
 * Devuelve un float dentro de rango válido, o null si está vacía/fuera de rango.
 * lat ∈ [-90, 90], lng ∈ [-180, 180].
 */
function normalizarCoordenada($valor, float $min, float $max): ?float {
    if ($valor === '' || $valor === null) {
        return null;
    }
    if (!is_numeric($valor)) {
        return null;
    }
    $n = (float) $valor;
    if ($n < $min || $n > $max) {
        return null;
    }
    return $n;
}

/**
 * Consulta la API pública de Nominatim (OpenStreetMap) para convertir una
 * dirección de texto en coordenadas geográficas (geocodificación directa).
 *
 * Nominatim no requiere clave de API, pero su política de uso exige:
 *   - enviar un User-Agent identificativo de la aplicación,
 *   - no superar 1 petición por segundo.
 *
 * Se intenta primero con cURL y, si no está disponible, con
 * file_get_contents + stream context. En hostings compartidos que bloquean
 * las conexiones salientes de PHP esta función devolverá null y el cliente
 * usará su propia llamada a Nominatim como respaldo.
 *
 * @return array{lat: float, lon: float, display_name: string}|null
 */
function geocodificarDireccion(string $consulta): ?array {
    $url = 'https://nominatim.openstreetmap.org/search?' . http_build_query([
        'q'              => $consulta,
        'format'         => 'jsonv2',
        'limit'          => 1,
        'addressdetails' => 0,
    ]);

    $userAgent = 'GreenPoints/1.0 (proyecto educativo DAW; admin@greenpoints.com)';
    $json      = null;

    // 1) Intento con cURL (preferido).
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_USERAGENT      => $userAgent,
            CURLOPT_TIMEOUT        => 8,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $respuesta = curl_exec($ch);
        $httpCode  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($respuesta !== false && $httpCode === 200) {
            $json = $respuesta;
        }
    }

    // 2) Respaldo con file_get_contents (si allow_url_fopen está activo).
    if ($json === null) {
        $contexto = stream_context_create([
            'http'  => ['header' => "User-Agent: $userAgent\r\n", 'timeout' => 8],
            'https' => ['header' => "User-Agent: $userAgent\r\n", 'timeout' => 8],
        ]);
        $respuesta = @file_get_contents($url, false, $contexto);
        if ($respuesta !== false) {
            $json = $respuesta;
        }
    }

    if ($json === null) {
        return null; // conexión saliente bloqueada por el hosting
    }

    $datos = json_decode($json, true);
    if (!is_array($datos) || empty($datos[0]['lat']) || empty($datos[0]['lon'])) {
        return null; // sin resultados
    }

    return [
        'lat'          => (float) $datos[0]['lat'],
        'lon'          => (float) $datos[0]['lon'],
        'display_name' => $datos[0]['display_name'] ?? '',
    ];
}

// ── Router ───────────────────────────────────────────────────────
// Las operaciones de escritura (store, update, delete, geocode) requieren
// autenticación de administrador + token CSRF para protección.
try {
    switch ($action) {

        // ── Listado público ───────────────────────────────────────
        case 'list':
            $out = [];
            $q = $db->query(
                'SELECT id, nombre, direccion, localidad, provincia, codigo_postal,
                        pais, latitud, longitud, tipos_residuos, horario
                   FROM centro_reciclaje
                  ORDER BY nombre ASC'
            );
            while ($row = $q->fetch_assoc()) {
                // Normalizamos las coordenadas a float|null para que el JSON
                // sea coherente y el frontend (Leaflet) pueda filtrar con facilidad.
                $row['latitud']  = isset($row['latitud'])  ? (float) $row['latitud']  : null;
                $row['longitud'] = isset($row['longitud']) ? (float) $row['longitud'] : null;
                $out[] = $row;
            }
            resp(true, 'Centros obtenidos.', ['data' => $out]);

        // ── Geocodificar dirección (admin) ────────────────────────
        // Recibe los campos de dirección y devuelve lat/lng sin guardar nada.
        // El admin pulsa "Obtener coordenadas" antes de guardar el centro.
        case 'geocode':
            requireAdmin();

            if (!verifyCsrf($data)) {
                resp(false, 'Token CSRF inválido. Recarga la página e inténtalo de nuevo.');
            }

            $direccion = trim($data['direccion']     ?? '');
            $localidad = trim($data['localidad']     ?? '');
            $provincia = trim($data['provincia']     ?? '');
            $cp        = trim($data['codigo_postal'] ?? '');
            $pais      = trim($data['pais']          ?? 'España');

            if ($direccion === '' && $localidad === '') {
                resp(false, 'Indica al menos una dirección o localidad para geocodificar.');
            }

            // Construimos la consulta uniendo solo las partes no vacías.
            $partes   = array_filter([$direccion, "$cp $localidad", $provincia, $pais], fn($p) => trim($p) !== '');
            $consulta = implode(', ', array_map('trim', $partes));

            $coords = geocodificarDireccion($consulta);

            if ($coords === null) {
                // Señalamos al cliente que use su propio respaldo a Nominatim.
                resp(false, 'No se pudieron obtener coordenadas desde el servidor.', [
                    'fallback' => true,
                    'query'    => $consulta,
                ]);
            }

            resp(true, 'Coordenadas obtenidas.', [
                'latitud'      => $coords['lat'],
                'longitud'     => $coords['lon'],
                'display_name' => $coords['display_name'],
            ]);

        // ── Crear centro (admin) ──────────────────────────────────
        case 'store':
            requireAdmin();

            if (!verifyCsrf($data)) {
                resp(false, 'Token CSRF inválido. Recarga la página e inténtalo de nuevo.');
            }

            $nombre    = trim($data['nombre']         ?? '');
            $direccion = trim($data['direccion']      ?? '');
            $localidad = trim($data['localidad']      ?? '');
            $provincia = trim($data['provincia']      ?? '');
            $cp        = trim($data['codigo_postal']  ?? '');
            $pais      = trim($data['pais']           ?? 'España');
            $tipos     = trim($data['tipos_residuos'] ?? '');
            $horario   = trim($data['horario']        ?? '');
            $lat       = normalizarCoordenada($data['latitud']  ?? null, -90, 90);
            $lng       = normalizarCoordenada($data['longitud'] ?? null, -180, 180);

            if ($nombre === '' || $direccion === '' || $localidad === '' ||
                $provincia === '' || $cp === '' || $tipos === '' || $horario === '') {
                resp(false, 'Nombre, dirección, localidad, provincia, código postal, tipos y horario son obligatorios.');
            }
            if (!preg_match('/^[0-9A-Za-z\- ]{3,10}$/', $cp)) {
                resp(false, 'El código postal no tiene un formato válido.');
            }
            if ($pais === '') {
                $pais = 'España';
            }

            $stmt = $db->prepare(
                'INSERT INTO centro_reciclaje
                    (nombre, direccion, localidad, provincia, codigo_postal, pais,
                     latitud, longitud, tipos_residuos, horario)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->bind_param(
                'ssssssddss',
                $nombre, $direccion, $localidad, $provincia, $cp, $pais,
                $lat, $lng, $tipos, $horario
            );
            if ($stmt->execute()) {
                resp(true, 'Centro creado correctamente.', ['id' => $db->insert_id]);
            }
            resp(false, 'No se pudo crear el centro. Inténtalo más tarde.');

        // ── Actualizar centro (admin) ─────────────────────────────
        case 'update':
            requireAdmin();

            if (!verifyCsrf($data)) {
                resp(false, 'Token CSRF inválido. Recarga la página e inténtalo de nuevo.');
            }

            $id        = intval($data['id'] ?? 0);
            $nombre    = trim($data['nombre']         ?? '');
            $direccion = trim($data['direccion']      ?? '');
            $localidad = trim($data['localidad']      ?? '');
            $provincia = trim($data['provincia']      ?? '');
            $cp        = trim($data['codigo_postal']  ?? '');
            $pais      = trim($data['pais']           ?? 'España');
            $tipos     = trim($data['tipos_residuos'] ?? '');
            $horario   = trim($data['horario']        ?? '');
            $lat       = normalizarCoordenada($data['latitud']  ?? null, -90, 90);
            $lng       = normalizarCoordenada($data['longitud'] ?? null, -180, 180);

            if ($id <= 0) {
                resp(false, 'ID de centro no válido.');
            }
            if ($nombre === '' || $direccion === '' || $localidad === '' ||
                $provincia === '' || $cp === '' || $tipos === '' || $horario === '') {
                resp(false, 'Nombre, dirección, localidad, provincia, código postal, tipos y horario son obligatorios.');
            }
            if (!preg_match('/^[0-9A-Za-z\- ]{3,10}$/', $cp)) {
                resp(false, 'El código postal no tiene un formato válido.');
            }
            if ($pais === '') {
                $pais = 'España';
            }

            $stmt = $db->prepare(
                'UPDATE centro_reciclaje
                    SET nombre = ?, direccion = ?, localidad = ?, provincia = ?,
                        codigo_postal = ?, pais = ?, latitud = ?, longitud = ?,
                        tipos_residuos = ?, horario = ?
                  WHERE id = ?'
            );
            $stmt->bind_param(
                'ssssssddssi',
                $nombre, $direccion, $localidad, $provincia, $cp, $pais,
                $lat, $lng, $tipos, $horario, $id
            );
            $stmt->execute();

            if ($stmt->affected_rows >= 0) {
                resp(true, 'Centro actualizado correctamente.');
            }
            resp(false, 'No se encontró el centro o no hubo cambios.');

        // ── Eliminar centro (admin) ───────────────────────────────
        case 'delete':
            requireAdmin();

            if (!verifyCsrf($data)) {
                resp(false, 'Token CSRF inválido. Recarga la página e inténtalo de nuevo.');
            }

            $id = intval($data['id'] ?? 0);
            if ($id <= 0) {
                resp(false, 'ID de centro no válido.');
            }

            $stmt = $db->prepare('DELETE FROM centro_reciclaje WHERE id = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();

            if ($stmt->affected_rows > 0) {
                resp(true, 'Centro eliminado correctamente.');
            }
            resp(false, 'No se encontró el centro indicado.');

        default:
            resp(false, 'Acción no encontrada.');
    }

} catch (Exception $e) {
    error_log('[centros.php] ' . $e->getMessage());
    resp(false, 'Error interno del servidor. Inténtalo más tarde.');
}
