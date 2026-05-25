<?php
/**
 * API 3 - Proveedores | SGIVPOS - MyC El Puente
 * MÉTODO DEMOSTRADO: POST con ?id (actualizar proveedor)
 *
 * Columnas reales: id_proveedor, nombre, contacto, telefono,
 *                  email, direccion, activo  (SIN rfc)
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
                SELECT pr.id_proveedor, pr.nombre, pr.contacto, pr.telefono,
                       pr.email, pr.direccion, pr.activo,
                       COUNT(p.id_producto) AS total_productos
                FROM proveedores pr
                LEFT JOIN productos p ON p.id_proveedor = pr.id_proveedor AND p.activo = TRUE
                WHERE pr.id_proveedor = :id
                GROUP BY pr.id_proveedor
            ");
            $stmt->execute([':id' => $id]);
            $prov = $stmt->fetch();

            if (!$prov) { http_response_code(404); echo json_encode(["error" => "Proveedor no encontrado"]); exit; }

            http_response_code(200);
            echo json_encode(["success" => true, "data" => $prov], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

        } else {
            $stmt = $pdo->query("
                SELECT pr.id_proveedor, pr.nombre, pr.contacto, pr.telefono,
                       pr.email, pr.direccion, pr.activo,
                       COUNT(p.id_producto) AS total_productos
                FROM proveedores pr
                LEFT JOIN productos p ON p.id_proveedor = pr.id_proveedor AND p.activo = TRUE
                GROUP BY pr.id_proveedor
                ORDER BY pr.nombre ASC
            ");
            $proveedores = $stmt->fetchAll();

            http_response_code(200);
            echo json_encode([
                "success" => true,
                "count"   => count($proveedores),
                "data"    => $proveedores
            ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        }
        break;

    // ══ POST — CREATE o UPDATE (según si viene ?id) ═══════════════════════════
    case 'POST':
        $body = json_decode(file_get_contents("php://input"), true);

        // ── Con ?id → UPDATE (MÉTODO DEMOSTRACIÓN) ────────────────────────────
        if ($id) {
            $check = $pdo->prepare("SELECT id_proveedor FROM proveedores WHERE id_proveedor = :id");
            $check->execute([':id' => $id]);
            if (!$check->fetch()) {
                http_response_code(404);
                echo json_encode(["error" => "Proveedor no encontrado"]);
                exit;
            }

            $cols   = [];
            $params = [':id' => $id];

            // Solo columnas que existen en la BD (sin rfc)
            foreach (['nombre','contacto','telefono','email','direccion','activo'] as $col) {
                if (array_key_exists($col, $body)) {
                    $cols[]          = "$col = :$col";
                    $params[":$col"] = $body[$col];
                }
            }

            if (empty($cols)) {
                http_response_code(400);
                echo json_encode(["error" => "No se proporcionaron campos para actualizar"]);
                exit;
            }

            $pdo->prepare("UPDATE proveedores SET " . implode(', ', $cols) . " WHERE id_proveedor = :id")
                ->execute($params);

            // Devolver proveedor actualizado
            $stmtGet = $pdo->prepare("
                SELECT id_proveedor, nombre, contacto, telefono, email, direccion, activo
                FROM proveedores WHERE id_proveedor = :id
            ");
            $stmtGet->execute([':id' => $id]);
            $actualizado = $stmtGet->fetch();

            http_response_code(200);
            echo json_encode([
                "success" => true,
                "message" => "Proveedor actualizado correctamente",
                "data"    => $actualizado
            ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

        } else {
            // ── Sin ?id → CREATE ───────────────────────────────────────────────
            if (empty($body['nombre'])) {
                http_response_code(400);
                echo json_encode(["error" => "El campo 'nombre' es obligatorio"]);
                exit;
            }

            $stmt = $pdo->prepare("
                INSERT INTO proveedores (nombre, contacto, telefono, email, direccion, activo)
                VALUES (:nombre, :contacto, :telefono, :email, :direccion, TRUE)
            ");
            $stmt->execute([
                ':nombre'    => $body['nombre'],
                ':contacto'  => $body['contacto']  ?? null,
                ':telefono'  => $body['telefono']  ?? null,
                ':email'     => $body['email']     ?? null,
                ':direccion' => $body['direccion'] ?? null,
            ]);

            http_response_code(201);
            echo json_encode([
                "success"      => true,
                "message"      => "Proveedor creado correctamente",
                "id_proveedor" => (int)$pdo->lastInsertId()
            ], JSON_UNESCAPED_UNICODE);
        }
        break;

    case 'PUT':

    $body = json_decode(file_get_contents("php://input"), true);

    if (!$id) {
        http_response_code(400);
        echo json_encode(["error" => "ID requerido"]);
        exit;
    }

    $check = $pdo->prepare("
        SELECT id_proveedor 
        FROM proveedores 
        WHERE id_proveedor = :id
    ");

    $check->execute([':id' => $id]);

    if (!$check->fetch()) {
        http_response_code(404);
        echo json_encode(["error" => "Proveedor no encontrado"]);
        exit;
    }

    $cols = [];
    $params = [':id' => $id];

    foreach (['nombre','contacto','telefono','email','direccion','activo'] as $col) {

        if (array_key_exists($col, $body)) {

            $cols[] = "$col = :$col";
            $params[":$col"] = $body[$col];
        }
    }

    if (empty($cols)) {
        http_response_code(400);
        echo json_encode([
            "error" => "No se proporcionaron campos"
        ]);
        exit;
    }

    $sql = "UPDATE proveedores 
            SET " . implode(', ', $cols) . " 
            WHERE id_proveedor = :id";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    echo json_encode([
        "success" => true,
        "message" => "Proveedor actualizado"
    ]);

    break;

    // ── DELETE ────────────────────────────────────────────────────────────────
    case 'DELETE':
        if (!$id) { http_response_code(400); echo json_encode(["error" => "Se requiere id"]); exit; }

        $check = $pdo->prepare("SELECT COUNT(*) AS total FROM productos WHERE id_proveedor = :id AND activo = TRUE");
        $check->execute([':id' => $id]);
        $total = $check->fetch()['total'];

        if ($total > 0) {
            http_response_code(409);
            echo json_encode([
                "error"   => "No se puede eliminar",
                "detalle" => "El proveedor tiene $total producto(s) activo(s)"
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $stmt = $pdo->prepare("UPDATE proveedores SET activo = FALSE WHERE id_proveedor = :id");
        $stmt->execute([':id' => $id]);

        http_response_code(200);
        echo json_encode(["success" => true, "message" => "Proveedor desactivado"], JSON_UNESCAPED_UNICODE);
        break;

    default:
        http_response_code(405);
        echo json_encode(["error" => "Método no permitido"]);
}
