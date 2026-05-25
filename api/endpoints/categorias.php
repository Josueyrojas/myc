<?php
/**
 * API 2 - Categorías | SGIVPOS - MyC El Puente
 * MÉTODO DEMOSTRADO: POST (crear nueva categoría)
 *
 * Columnas reales: id_categoria, nombre, descripcion, activo
 */

header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

// ─── Conexión ─────────────────────────────────────────────────────────────────
$host   = getenv('DB_HOST') ?: 'db';
$dbname = getenv('DB_NAME') ?: 'pos_database';
$user   = getenv('DB_USER') ?: 'pos_user';
$pass   = getenv('DB_PASS') ?: 'pos_password';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["error" => "Error de conexión: " . $e->getMessage()]);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];
$id     = isset($_GET['id']) ? (int)$_GET['id'] : null;

switch ($method) {

    // ── GET ───────────────────────────────────────────────────────────────────
    case 'GET':
        if ($id) {
            $stmt = $pdo->prepare("
                SELECT c.id_categoria, c.nombre, c.descripcion, c.activo,
                       COUNT(p.id_producto) AS total_productos
                FROM categorias c
                LEFT JOIN productos p ON p.id_categoria = c.id_categoria AND p.activo = TRUE
                WHERE c.id_categoria = :id
                GROUP BY c.id_categoria
            ");
            $stmt->execute([':id' => $id]);
            $cat = $stmt->fetch();

            if (!$cat) { http_response_code(404); echo json_encode(["error" => "Categoría no encontrada"]); exit; }

            http_response_code(200);
            echo json_encode(["success" => true, "data" => $cat], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

        } else {
            $stmt = $pdo->query("
                SELECT c.id_categoria, c.nombre, c.descripcion, c.activo,
                       COUNT(p.id_producto) AS total_productos
                FROM categorias c
                LEFT JOIN productos p ON p.id_categoria = c.id_categoria AND p.activo = TRUE
                GROUP BY c.id_categoria
                ORDER BY c.nombre ASC
            ");
            $categorias = $stmt->fetchAll();

            http_response_code(200);
            echo json_encode([
                "success" => true,
                "count"   => count($categorias),
                "data"    => $categorias
            ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        }
        break;

    // ══ POST (CREAR) — MÉTODO DEMOSTRACIÓN ═══════════════════════════════════
    case 'POST':
        $body = $_POST;

        if (empty($body['nombre'])) {
            http_response_code(400);
            echo json_encode([
                "error"   => "Validación fallida",
                "detalle" => "El campo 'nombre' es obligatorio"
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        // Verificar que no exista ese nombre
        $check = $pdo->prepare("SELECT id_categoria FROM categorias WHERE nombre = :nombre");
        $check->execute([':nombre' => trim($body['nombre'])]);
        if ($check->fetch()) {
            http_response_code(409);
            echo json_encode(["error" => "Ya existe una categoría con ese nombre"], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $stmt = $pdo->prepare("
            INSERT INTO categorias (nombre, descripcion, activo)
            VALUES (:nombre, :descripcion, TRUE)
        ");
        $stmt->execute([
            ':nombre'      => trim($body['nombre']),
            ':descripcion' => $body['descripcion'] ?? null,
        ]);

        $newId = $pdo->lastInsertId();

        http_response_code(201);
        echo json_encode([
            "success"      => true,
            "message"      => "Categoría creada correctamente",
            "id_categoria" => (int)$newId,
            "nombre"       => trim($body['nombre']),
            "descripcion"  => $body['descripcion'] ?? null
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        break;

    // ── PUT (actualizar) ──────────────────────────────────────────────────────
    case 'PUT':
        if (!$id) { http_response_code(400); echo json_encode(["error" => "Se requiere id"]); exit; }

        $body  = $_POST;
        $cols  = [];
        $params = [':id' => $id];

        if (!empty($body['nombre']))     { $cols[] = "nombre = :nombre";           $params[':nombre']      = $body['nombre']; }
        if (isset($body['descripcion'])) { $cols[] = "descripcion = :descripcion"; $params[':descripcion'] = $body['descripcion']; }
        if (isset($body['activo']))      { $cols[] = "activo = :activo";           $params[':activo']      = (int)$body['activo']; }

        if (empty($cols)) { http_response_code(400); echo json_encode(["error" => "Sin campos para actualizar"]); exit; }

        $pdo->prepare("UPDATE categorias SET " . implode(', ', $cols) . " WHERE id_categoria = :id")
            ->execute($params);

        http_response_code(200);
        echo json_encode(["success" => true, "message" => "Categoría actualizada"], JSON_UNESCAPED_UNICODE);
        break;

    // ── DELETE ────────────────────────────────────────────────────────────────
    case 'DELETE':
        if (!$id) { http_response_code(400); echo json_encode(["error" => "Se requiere id"]); exit; }

        // Verificar productos activos ligados
        $check = $pdo->prepare("SELECT COUNT(*) AS total FROM productos WHERE id_categoria = :id AND activo = TRUE");
        $check->execute([':id' => $id]);
        $total = $check->fetch()['total'];

        if ($total > 0) {
            http_response_code(409);
            echo json_encode([
                "error"   => "No se puede eliminar",
                "detalle" => "La categoría tiene $total producto(s) activo(s)"
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $stmt = $pdo->prepare("UPDATE categorias SET activo = FALSE WHERE id_categoria = :id");
        $stmt->execute([':id' => $id]);

        http_response_code(200);
        echo json_encode(["success" => true, "message" => "Categoría desactivada"], JSON_UNESCAPED_UNICODE);
        break;

    default:
        http_response_code(405);
        echo json_encode(["error" => "Método no permitido"]);
}
