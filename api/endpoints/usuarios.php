<?php
/**
 * API 5 - Usuarios | SGIVPOS - MyC El Puente
 * MÉTODO DEMOSTRADO: DELETE ?id=N (desactivar usuario)
 *
 * Columnas reales: id_usuario, nombre, email, password_hash,
 *                  id_rol (int FK → roles), fecha_creacion, activo
 *                  (SIN columna 'rol' texto directo)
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
                SELECT u.id_usuario, u.nombre, u.email,
                       r.nombre_rol AS rol,
                       u.activo, u.fecha_creacion,
                       COUNT(v.id_venta) AS total_ventas
                FROM usuarios u
                LEFT JOIN roles r  ON u.id_rol    = r.id_rol
                LEFT JOIN ventas v ON v.id_usuario = u.id_usuario
                WHERE u.id_usuario = :id
                GROUP BY u.id_usuario
            ");
            $stmt->execute([':id' => $id]);
            $usuario = $stmt->fetch();

            if (!$usuario) { http_response_code(404); echo json_encode(["error" => "Usuario no encontrado"]); exit; }

            http_response_code(200);
            echo json_encode(["success" => true, "data" => $usuario], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

        } else {
            $where  = "WHERE 1=1";
            $params = [];

            if (!empty($_GET['rol'])) {
                $where .= " AND r.nombre_rol = :rol";
                $params[':rol'] = $_GET['rol'];
            }
            if (isset($_GET['activo'])) {
                $where .= " AND u.activo = :activo";
                $params[':activo'] = (int)$_GET['activo'];
            }

            $stmt = $pdo->prepare("
                SELECT u.id_usuario, u.nombre, u.email,
                       r.nombre_rol AS rol,
                       u.activo, u.fecha_creacion,
                       COUNT(v.id_venta) AS total_ventas
                FROM usuarios u
                LEFT JOIN roles r  ON u.id_rol    = r.id_rol
                LEFT JOIN ventas v ON v.id_usuario = u.id_usuario
                $where
                GROUP BY u.id_usuario
                ORDER BY u.nombre ASC
            ");
            foreach ($params as $k => $v2) $stmt->bindValue($k, $v2);
            $stmt->execute();
            $usuarios = $stmt->fetchAll();

            http_response_code(200);
            echo json_encode([
                "success" => true,
                "count"   => count($usuarios),
                "data"    => $usuarios
            ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        }
        break;

    // ── POST (crear usuario) ──────────────────────────────────────────────────
    case 'POST':
        $body = $_POST;

        foreach (['nombre','email','password','id_rol'] as $f) {
            if (empty($body[$f])) {
                http_response_code(400);
                echo json_encode(["error" => "Campo requerido: $f"]);
                exit;
            }
        }

        // Verificar email único
        $check = $pdo->prepare("SELECT id_usuario FROM usuarios WHERE email = :email");
        $check->execute([':email' => $body['email']]);
        if ($check->fetch()) {
            http_response_code(409);
            echo json_encode(["error" => "El email ya está registrado"]);
            exit;
        }

        // Verificar que el id_rol exista
        $checkRol = $pdo->prepare("SELECT id_rol FROM roles WHERE id_rol = :id_rol");
        $checkRol->execute([':id_rol' => $body['id_rol']]);
        if (!$checkRol->fetch()) {
            http_response_code(400);
            echo json_encode(["error" => "El id_rol proporcionado no existe"]);
            exit;
        }

        $stmt = $pdo->prepare("
            INSERT INTO usuarios (nombre, email, password_hash, id_rol, activo)
            VALUES (:nombre, :email, :password_hash, :id_rol, TRUE)
        ");
        $stmt->execute([
            ':nombre'        => $body['nombre'],
            ':email'         => $body['email'],
            ':password_hash' => password_hash($body['password'], PASSWORD_DEFAULT),
            ':id_rol'        => (int)$body['id_rol'],
        ]);

        http_response_code(201);
        echo json_encode([
            "success"    => true,
            "message"    => "Usuario creado correctamente",
            "id_usuario" => (int)$pdo->lastInsertId(),
            "nombre"     => $body['nombre'],
            "email"      => $body['email']
        ], JSON_UNESCAPED_UNICODE);
        break;

    // ── PUT (actualizar usuario) ──────────────────────────────────────────────
    case 'PUT':
        if (!$id) { http_response_code(400); echo json_encode(["error" => "Se requiere id"]); exit; }

        $body   = $_POST;
        $cols   = [];
        $params = [':id' => $id];

        if (!empty($body['nombre'])) { $cols[] = "nombre = :nombre";   $params[':nombre']  = $body['nombre']; }
        if (!empty($body['email']))  { $cols[] = "email = :email";     $params[':email']   = $body['email']; }
        if (!empty($body['id_rol'])) { $cols[] = "id_rol = :id_rol";   $params[':id_rol']  = (int)$body['id_rol']; }
        if (isset($body['activo']))  { $cols[] = "activo = :activo";   $params[':activo']  = (int)$body['activo']; }
        if (!empty($body['password'])) {
            $cols[]               = "password_hash = :password_hash";
            $params[':password_hash'] = password_hash($body['password'], PASSWORD_DEFAULT);
        }

        if (empty($cols)) { http_response_code(400); echo json_encode(["error" => "Sin campos para actualizar"]); exit; }

        $pdo->prepare("UPDATE usuarios SET " . implode(', ', $cols) . " WHERE id_usuario = :id")
            ->execute($params);

        http_response_code(200);
        echo json_encode(["success" => true, "message" => "Usuario actualizado"], JSON_UNESCAPED_UNICODE);
        break;

    // ══ DELETE — MÉTODO DEMOSTRACIÓN ═════════════════════════════════════════
    case 'DELETE':
        if (!$id) {
            http_response_code(400);
            echo json_encode([
                "error"   => "Se requiere el parámetro id",
                "ejemplo" => "DELETE /api/usuarios.php?id=5"
            ]);
            exit;
        }

        // Verificar que el usuario exista
        $check = $pdo->prepare("
            SELECT u.id_usuario, u.nombre, r.nombre_rol AS rol, u.activo
            FROM usuarios u
            LEFT JOIN roles r ON u.id_rol = r.id_rol
            WHERE u.id_usuario = :id
        ");
        $check->execute([':id' => $id]);
        $usuario = $check->fetch();

        if (!$usuario) {
            http_response_code(404);
            echo json_encode(["error" => "Usuario no encontrado"]);
            exit;
        }

        // Proteger admin principal
        if ($id === 1) {
            http_response_code(403);
            echo json_encode(["error" => "No se puede eliminar al administrador principal"]);
            exit;
        }

        // Verificar si ya está inactivo
        if ((int)$usuario['activo'] === 0) {
            http_response_code(409);
            echo json_encode([
                "error"  => "El usuario ya estaba inactivo",
                "nombre" => $usuario['nombre']
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        // Soft delete
        $pdo->prepare("UPDATE usuarios SET activo = FALSE WHERE id_usuario = :id")
            ->execute([':id' => $id]);

        http_response_code(200);
        echo json_encode([
            "success"    => true,
            "message"    => "Usuario desactivado correctamente",
            "id_usuario" => $id,
            "nombre"     => $usuario['nombre'],
            "rol"        => $usuario['rol'],
            "activo"     => false
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        break;

    default:
        http_response_code(405);
        echo json_encode(["error" => "Método no permitido"]);
}
