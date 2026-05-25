<?php
/**
 * API 1 - Productos | SGIVPOS - MyC El Puente
 * MÉTODO DEMOSTRADO: GET (listar todos / obtener uno por ID)
 *
 * Columnas reales: codigo_barras, precio_compra, precio_venta,
 *                  stock_actual, stock_minimo, imagen, fecha_creacion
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

    // ══ GET ══════════════════════════════════════════════════════════════════
    case 'GET':
        if ($id) {
            // GET ?id=N → producto individual con detalle completo
            $stmt = $pdo->prepare("
                SELECT
                    p.id_producto,
                    p.codigo_barras,
                    p.nombre,
                    p.descripcion,
                    p.precio_compra,
                    p.precio_venta,
                    p.stock_actual,
                    p.stock_minimo,
                    p.imagen,
                    p.activo,
                    p.fecha_creacion,
                    c.nombre  AS categoria,
                    pr.nombre AS proveedor,
                    (p.stock_actual <= p.stock_minimo) AS alerta_stock
                FROM productos p
                LEFT JOIN categorias  c  ON p.id_categoria = c.id_categoria
                LEFT JOIN proveedores pr ON p.id_proveedor = pr.id_proveedor
                WHERE p.id_producto = :id
            ");
            $stmt->execute([':id' => $id]);
            $producto = $stmt->fetch();

            if (!$producto) {
                http_response_code(404);
                echo json_encode(["error" => "Producto no encontrado"]);
                exit;
            }

            $producto['alerta_stock'] = (bool)$producto['alerta_stock'];
            $producto['margen_pct']   = $producto['precio_compra'] > 0
                ? round((($producto['precio_venta'] - $producto['precio_compra'])
                  / $producto['precio_compra']) * 100, 2) . '%'
                : 'N/A';

            http_response_code(200);
            echo json_encode(["success" => true, "data" => $producto],
                             JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

        } else {
            // GET sin id → listar con filtros opcionales
            $where  = "WHERE p.activo = TRUE";
            $params = [];

            if (!empty($_GET['buscar'])) {
                $where .= " AND (p.nombre LIKE :buscar OR p.codigo_barras LIKE :buscar2)";
                $params[':buscar']  = '%' . $_GET['buscar'] . '%';
                $params[':buscar2'] = '%' . $_GET['buscar'] . '%';
            }
            if (!empty($_GET['categoria'])) {
                $where .= " AND c.nombre LIKE :cat";
                $params[':cat'] = '%' . $_GET['categoria'] . '%';
            }
            if (!empty($_GET['stock_bajo'])) {
                $where .= " AND p.stock_actual <= p.stock_minimo";
            }

            $limit  = min((int)($_GET['limit']  ?? 20), 100);
            $offset = (int)($_GET['offset'] ?? 0);

            $stmt = $pdo->prepare("
                SELECT
                    p.id_producto,
                    p.codigo_barras,
                    p.nombre,
                    p.precio_compra,
                    p.precio_venta,
                    p.stock_actual,
                    p.stock_minimo,
                    c.nombre  AS categoria,
                    pr.nombre AS proveedor,
                    p.activo,
                    (p.stock_actual <= p.stock_minimo) AS alerta_stock
                FROM productos p
                LEFT JOIN categorias  c  ON p.id_categoria = c.id_categoria
                LEFT JOIN proveedores pr ON p.id_proveedor = pr.id_proveedor
                $where
                ORDER BY p.nombre ASC
                LIMIT :lim OFFSET :off
            ");
            foreach ($params as $k => $v) $stmt->bindValue($k, $v);
            $stmt->bindValue(':lim', $limit,  PDO::PARAM_INT);
            $stmt->bindValue(':off', $offset, PDO::PARAM_INT);
            $stmt->execute();
            $productos = $stmt->fetchAll();

            foreach ($productos as &$p) {
                $p['alerta_stock'] = (bool)$p['alerta_stock'];
            }

            $stmtC = $pdo->prepare("
                SELECT COUNT(*) AS total
                FROM productos p
                LEFT JOIN categorias c ON p.id_categoria = c.id_categoria
                $where
            ");
            foreach ($params as $k => $v) $stmtC->bindValue($k, $v);
            $stmtC->execute();
            $total = $stmtC->fetch()['total'];

            http_response_code(200);
            echo json_encode([
                "success" => true,
                "total"   => (int)$total,
                "count"   => count($productos),
                "limit"   => $limit,
                "offset"  => $offset,
                "data"    => $productos
            ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        }
        break;

    // ── POST (crear) ──────────────────────────────────────────────────────────
    case 'POST':
        $body = $_POST;

        foreach (['nombre','precio_compra','precio_venta','stock_actual','id_categoria'] as $f) {
            if (!isset($body[$f]) || $body[$f] === '') {
                http_response_code(400);
                echo json_encode(["error" => "Campo requerido: $f"]);
                exit;
            }
        }

        $stmt = $pdo->prepare("
            INSERT INTO productos
                (codigo_barras, nombre, descripcion, precio_compra, precio_venta,
                 stock_actual, stock_minimo, id_categoria, id_proveedor, activo)
            VALUES
                (:codigo_barras, :nombre, :descripcion, :precio_compra, :precio_venta,
                 :stock_actual, :stock_minimo, :id_categoria, :id_proveedor, TRUE)
        ");
        $stmt->execute([
            ':codigo_barras' => $body['codigo_barras'] ?? null,
            ':nombre'        => $body['nombre'],
            ':descripcion'   => $body['descripcion']   ?? null,
            ':precio_compra' => $body['precio_compra'],
            ':precio_venta'  => $body['precio_venta'],
            ':stock_actual'  => $body['stock_actual'],
            ':stock_minimo'  => $body['stock_minimo']  ?? 5,
            ':id_categoria'  => $body['id_categoria'],
            ':id_proveedor'  => $body['id_proveedor']  ?? null,
        ]);

        http_response_code(201);
        echo json_encode([
            "success"    => true,
            "message"    => "Producto creado correctamente",
            "id_producto"=> (int)$pdo->lastInsertId()
        ], JSON_UNESCAPED_UNICODE);
        break;

    // ── PUT (actualizar) ──────────────────────────────────────────────────────
    case 'PUT':
        if (!$id) { http_response_code(400); echo json_encode(["error" => "Se requiere id"]); exit; }

        $body   = $_POST;
        $cols   = [];
        $params = [':id' => $id];

        foreach (['codigo_barras','nombre','descripcion','precio_compra','precio_venta',
                  'stock_actual','stock_minimo','id_categoria','id_proveedor','activo'] as $col) {
            if (array_key_exists($col, $body)) {
                $cols[]          = "$col = :$col";
                $params[":$col"] = $body[$col];
            }
        }
        if (empty($cols)) { http_response_code(400); echo json_encode(["error" => "Sin campos para actualizar"]); exit; }

        $pdo->prepare("UPDATE productos SET " . implode(', ', $cols) . " WHERE id_producto = :id")
            ->execute($params);

        http_response_code(200);
        echo json_encode(["success" => true, "message" => "Producto actualizado"], JSON_UNESCAPED_UNICODE);
        break;

    // ── DELETE (soft delete) ──────────────────────────────────────────────────
    case 'DELETE':
        if (!$id) { http_response_code(400); echo json_encode(["error" => "Se requiere id"]); exit; }

        $stmt = $pdo->prepare("UPDATE productos SET activo = FALSE WHERE id_producto = :id");
        $stmt->execute([':id' => $id]);

        if ($stmt->rowCount() === 0) { http_response_code(404); echo json_encode(["error" => "No encontrado"]); exit; }

        http_response_code(200);
        echo json_encode(["success" => true, "message" => "Producto desactivado"], JSON_UNESCAPED_UNICODE);
        break;

    default:
        http_response_code(405);
        echo json_encode(["error" => "Método no permitido"]);
}
