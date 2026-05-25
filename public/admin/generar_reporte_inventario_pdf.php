<?php
require_once '../../config/database.php';
require_once '../../lib/fpdf/fpdf.php';

if (!isLoggedIn() || isCliente()) {
    redirect('../login.php');
}

$pdo = getDBConnection();

// Obtener productos
$stmt = $pdo->query("
    SELECT p.*, c.nombre as categoria, pr.nombre as proveedor
    FROM productos p
    LEFT JOIN categorias c ON p.id_categoria = c.id_categoria
    LEFT JOIN proveedores pr ON p.id_proveedor = pr.id_proveedor
    WHERE p.activo = TRUE
    ORDER BY p.nombre ASC
");
$productos = $stmt->fetchAll();

// Crear PDF
class ReportePDF extends FPDF
{
    function Header()
    {
        $this->SetFont('Arial', 'B', 16);
        $this->SetTextColor(255, 107, 53);
        $this->Cell(0, 10, 'MyC "El Puente"', 0, 1, 'C');
        
        $this->SetFont('Arial', 'B', 14);
        $this->SetTextColor(0, 0, 0);
        $this->Cell(0, 8, 'Reporte de Inventario', 0, 1, 'C');
        
        $this->SetFont('Arial', '', 10);
        $this->Cell(0, 6, 'Fecha: ' . date('d/m/Y H:i'), 0, 1, 'C');
        $this->Ln(5);
        
        // Encabezados de tabla
        $this->SetFont('Arial', 'B', 9);
        $this->SetFillColor(211, 47, 47);
        $this->SetTextColor(255, 255, 255);
        $this->Cell(15, 7, 'ID', 1, 0, 'C', true);
        $this->Cell(70, 7, 'Producto', 1, 0, 'C', true);
        $this->Cell(40, 7, 'Categoria', 1, 0, 'C', true);
        $this->Cell(25, 7, 'Precio', 1, 0, 'C', true);
        $this->Cell(20, 7, 'Stock', 1, 0, 'C', true);
        $this->Cell(20, 7, 'Estado', 1, 1, 'C', true);
        $this->SetTextColor(0, 0, 0);
    }
    
    function Footer()
    {
        $this->SetY(-15);
        $this->SetFont('Arial', 'I', 8);
        $this->SetTextColor(128, 128, 128);
        $this->Cell(0, 10, 'Página ' . $this->PageNo() . ' - Sistema SGIVPOS', 0, 0, 'C');
    }
}

$pdf = new ReportePDF();
$pdf->AddPage();
$pdf->SetFont('Arial', '', 8);

$total_productos = 0;
$valor_total = 0;

foreach ($productos as $producto) {
    $pdf->Cell(15, 6, $producto['id_producto'], 1, 0, 'C');
    
    // Nombre del producto (acortar si es muy largo)
    $nombre = strlen($producto['nombre']) > 40 ? 
              substr($producto['nombre'], 0, 37) . '...' : 
              $producto['nombre'];
    $pdf->Cell(70, 6, $nombre, 1, 0);
    
    $categoria = $producto['categoria'] ?? 'Sin categoria';
    $pdf->Cell(40, 6, substr($categoria, 0, 20), 1, 0);
    
    $pdf->Cell(25, 6, '$' . number_format($producto['precio_venta'], 2), 1, 0, 'R');
    $pdf->Cell(20, 6, $producto['stock_actual'], 1, 0, 'C');
    
    // Estado del stock
    if ($producto['stock_actual'] <= 0) {
        $pdf->SetTextColor(231, 76, 60); // Rojo
        $estado = 'AGOTADO';
    } elseif ($producto['stock_actual'] <= $producto['stock_minimo']) {
        $pdf->SetTextColor(243, 156, 18); // Naranja
        $estado = 'BAJO';
    } else {
        $pdf->SetTextColor(39, 174, 96); // Verde
        $estado = 'OK';
    }
    
    $pdf->Cell(20, 6, $estado, 1, 1, 'C');
    $pdf->SetTextColor(0, 0, 0);
    
    $total_productos++;
    $valor_total += $producto['precio_venta'] * $producto['stock_actual'];
}

// Resumen
$pdf->Ln(5);
$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(0, 8, 'RESUMEN DEL INVENTARIO', 0, 1);
$pdf->SetFont('Arial', '', 9);
$pdf->Cell(60, 6, 'Total de productos diferentes:', 0, 0);
$pdf->Cell(0, 6, $total_productos, 0, 1);
$pdf->Cell(60, 6, 'Valor total del inventario:', 0, 0);
$pdf->Cell(0, 6, '$' . number_format($valor_total, 2) . ' MXN', 0, 1);

// Salida del PDF
$pdf->Output('D', 'Inventario_' . date('Y-m-d') . '.pdf');
?>