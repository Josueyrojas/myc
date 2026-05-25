<?php
/**
 * API 4 - Ventas | SGIVPOS - MyC El Puente
 * MÉTODO DEMOSTRADO: GET ?id=N (obtener venta con detalle completo)
 *
 * Columnas reales ventas:        id_venta, folio, fecha_hora, total,
 *                                id_usuario, id_cliente, metodo_pago, estado
 * Columnas reales detalles_venta: id_detalle, id_venta, id_producto,
 *                                 cantidad, precio_unitario, subtotal
 *                                 (SIN columna descuento en detalles)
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

    // ══ GET — MÉTODO DEMOSTRACIÓN ════════════════════════════════════════════
    case 'GET':
        if ($id) {
            // ── GET ONE: venta individual con todos sus detalles ──────────────
            $stmtVenta = $pdo->prepare("
                SELECT
                    v.id_venta,
                    v.folio,
                    v.fecha_hora,
                    v.total,
                    v.metodo_pago,
                    v.estado,
                    uv.nombre AS vendedor,
                    uc.nombre AS cliente
                FROM ventas v
                LEFT JOIN usuarios uv ON v.id_usuario = uv.id_usuario
                LEFT JOIN usuarios uc ON v.id_cliente = uc.id_usuario
                WHERE v.id_venta = :id
            ");
            $stmtVenta->execute([':id' => $id]);
            $venta = $stmtVenta->fetch();

            if (!$venta) {
                http_response_code(404);
                echo json_encode(["error" => "Venta no encontrada"]);
                exit;
            }

            // Detalle de productos (tabla detalles_venta, sin columna descuento)
            $stmtDet = $pdo->prepare("
                SELECT
                    dv.id_detalle,
                    dv.cantidad,
                    dv.precio_unitario,
                    dv.subtotal,
                    p.nombre       AS producto,
                    p.codigo_barras,
                    c.nombre       AS categoria
                FROM detalles_venta dv
                JOIN  productos  p ON dv.id_producto  = p.id_producto
                LEFT JOIN categorias c ON p.id_categoria = c.id_categoria
                WHERE dv.id_venta = :id
                ORDER BY dv.id_detalle ASC
            ");
            $stmtDet->execute([':id' => $id]);
            $detalle = $stmtDet->fetchAll();

            $venta['items']           = $detalle;
            $venta['total_lineas']    = count($detalle);
            $venta['total_unidades']  = (int)array_sum(array_column($detalle, 'cantidad'));

            http_response_code(200);
            echo json_encode(["success" => true, "data" => $venta],
                             JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

        } else {
            // ── GET ALL: listar ventas con filtros opcionales ─────────────────
            $where  = "WHERE 1=1";
            $params = [];

            if (!empty($_GET['fecha_inicio'])) {
                $where .= " AND DATE(v.fecha_hora) >= :fi";
                $params[':fi'] = $_GET['fecha_inicio'];
            }
            if (!empty($_GET['fecha_fin'])) {
                $where .= " AND DATE(v.fecha_hora) <= :ff";
                $params[':ff'] = $_GET['fecha_fin'];
            }
            if (!empty($_GET['estado'])) {
                $where .= " AND v.estado = :estado";
                $params[':estado'] = $_GET['estado'];
            }
            if (!empty($_GET['metodo_pago'])) {
                $where .= " AND v.metodo_pago = :mp";
                $params[':mp'] = $_GET['metodo_pago'];
            }

            $limit  = min((int)($_GET['limit']  ?? 20), 100);
            $offset = (int)($_GET['offset'] ?? 0);

            $stmt = $pdo->prepare("
                SELECT
                    v.id_venta,
                    v.folio,
                    v.fecha_hora,
                    v.total,
                    v.metodo_pago,
                    v.estado,
                    u.nombre AS vendedor
                FROM ventas v
                LEFT JOIN usuarios u ON v.id_usuario = u.id_usuario
                $where
                ORDER BY v.fecha_hora DESC
                LIMIT :lim OFFSET :off
            ");
            foreach ($params as $k => $v2) $stmt->bindValue($k, $v2);
            $stmt->bindValue(':lim', $limit,  PDO::PARAM_INT);
            $stmt->bindValue(':off', $offset, PDO::PARAM_INT);
            $stmt->execute();
            $ventas = $stmt->fetchAll();

            // Totales del período filtrado
            $stmtT = $pdo->prepare("
                SELECT COUNT(*) AS total_ventas, SUM(v.total) AS ingresos
                FROM ventas v $where
            ");
            foreach ($params as $k => $v2) $stmtT->bindValue($k, $v2);
            $stmtT->execute();
            $totales = $stmtT->fetch();

            http_response_code(200);
            echo json_encode([
                "success"       => true,
                "total_ventas"  => (int)$totales['total_ventas'],
                "ingresos"      => number_format((float)$totales['ingresos'], 2),
                "count"         => count($ventas),
                "limit"         => $limit,
                "offset"        => $offset,
                "data"          => $ventas
            ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        }
        break;

    // ── POST (registrar venta) ────────────────────────────────────────────────
    case 'POST':
        $body = $_POST;

        if (empty($body['items']) || !is_array($body['items'])) {
            http_response_code(400);
            echo json_encode(["error" => "Se requiere al menos un item"]);
            exit;
        }

        $pdo->beginTransaction();
        try {
            $total = 0;
            foreach ($body['items'] as $item) {
                $total += $item['cantidad'] * $item['precio_unitario'];
            }

            $folio = 'VTA-' . date('Ymd') . '-' . str_pad(rand(1,9999), 4, '0', STR_PAD_LEFT);

            $stmtV = $pdo->prepare("
                INSERT INTO ventas (folio, fecha_hora, total, id_usuario, id_cliente, metodo_pago, estado)
                VALUES (:folio, NOW(), :total, :id_usuario, :id_cliente, :metodo_pago, 'completada')
            ");
            $stmtV->execute([
                ':folio'       => $folio,
                ':total'       => $total,
                ':id_usuario'  => $body['id_usuario']  ?? 1,
                ':id_cliente'  => $body['id_cliente']  ?? null,
                ':metodo_pago' => $body['metodo_pago'] ?? 'efectivo',
            ]);
            $idVenta = $pdo->lastInsertId();

            $stmtD = $pdo->prepare("
                INSERT INTO detalles_venta (id_venta, id_producto, cantidad, precio_unitario, subtotal)
                VALUES (:id_venta, :id_producto, :cantidad, :precio_unitario, :subtotal)
            ");
            $stmtS = $pdo->prepare("
                UPDATE productos SET stock_actual = stock_actual - :cantidad WHERE id_producto = :id
            ");
            foreach ($body['items'] as $item) {
                $sub = $item['cantidad'] * $item['precio_unitario'];
                $stmtD->execute([
                    ':id_venta'        => $idVenta,
                    ':id_producto'     => $item['id_producto'],
                    ':cantidad'        => $item['cantidad'],
                    ':precio_unitario' => $item['precio_unitario'],
                    ':subtotal'        => $sub,
                ]);
                $stmtS->execute([':cantidad' => $item['cantidad'], ':id' => $item['id_producto']]);
            }

            $pdo->commit();

            http_response_code(201);
            echo json_encode([
                "success"  => true,
                "message"  => "Venta registrada",
                "id_venta" => (int)$idVenta,
                "folio"    => $folio,
                "total"    => number_format($total, 2)
            ], JSON_UNESCAPED_UNICODE);

        } catch (Exception $e) {
            $pdo->rollBack();
            http_response_code(500);
            echo json_encode(["error" => "Error al registrar venta: " . $e->getMessage()]);
        }
        break;

    // ── PUT (cambiar estado) ──────────────────────────────────────────────────
    case 'PUT':
        if (!$id) { http_response_code(400); echo json_encode(["error" => "Se requiere id"]); exit; }

        $body   = $_POST;
        $estado = $body['estado'] ?? null;
        $validos = ['pendiente', 'completada', 'cancelada'];

        if (!in_array($estado, $validos)) {
            http_response_code(400);
            echo json_encode(["error" => "Estado inválido", "validos" => $validos]);
            exit;
        }

        $pdo->prepare("UPDATE ventas SET estado = :estado WHERE id_venta = :id")
            ->execute([':estado' => $estado, ':id' => $id]);

        http_response_code(200);
        echo json_encode(["success" => true, "message" => "Estado actualizado a: $estado"], JSON_UNESCAPED_UNICODE);
        break;

    // ── DELETE (cancelar) ─────────────────────────────────────────────────────
    case 'DELETE':
        if (!$id) { http_response_code(400); echo json_encode(["error" => "Se requiere id"]); exit; }

        $stmt = $pdo->prepare("UPDATE ventas SET estado = 'cancelada' WHERE id_venta = :id");
        $stmt->execute([':id' => $id]);

        if ($stmt->rowCount() === 0) { http_response_code(404); echo json_encode(["error" => "Venta no encontrada"]); exit; }

        http_response_code(200);
        echo json_encode(["success" => true, "message" => "Venta cancelada"], JSON_UNESCAPED_UNICODE);
        break;

    default:
        http_response_code(405);
        echo json_encode(["error" => "Método no permitido"]);
}
