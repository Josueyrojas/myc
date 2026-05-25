<?php
require_once '../../config/database.php';
require_once '../../lib/fpdf/fpdf.php';

if (!isLoggedIn() || isCliente()) {
    redirect('../login.php');
}

$pdo = getDBConnection();

// Filtros
$fecha_inicio = $_GET['fecha_inicio'] ?? date('Y-m-01');
$fecha_fin = $_GET['fecha_fin'] ?? date('Y-m-d');

// Obtener métricas del período
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_ventas,
        SUM(total) as ingresos_totales,
        AVG(total) as ticket_promedio
    FROM ventas
    WHERE DATE(fecha_hora) BETWEEN ? AND ?
    AND estado = 'completada'
");
$stmt->execute([$fecha_inicio, $fecha_fin]);
$metricas = $stmt->fetch();

// Obtener ventas por día
$stmt = $pdo->prepare("
    SELECT 
        DATE(fecha_hora) as fecha,
        COUNT(*) as num_ventas,
        SUM(total) as total_dia
    FROM ventas
    WHERE DATE(fecha_hora) BETWEEN ? AND ?
    AND estado = 'completada'
    GROUP BY DATE(fecha_hora)
    ORDER BY fecha DESC
");
$stmt->execute([$fecha_inicio, $fecha_fin]);
$ventas_por_dia = $stmt->fetchAll();

// Obtener productos más vendidos
$stmt = $pdo->prepare("
    SELECT 
        p.nombre,
        SUM(dv.cantidad) as total_vendido,
        SUM(dv.subtotal) as ingresos
    FROM detalles_venta dv
    JOIN productos p ON dv.id_producto = p.id_producto
    JOIN ventas v ON dv.id_venta = v.id_venta
    WHERE DATE(v.fecha_hora) BETWEEN ? AND ?
    AND v.estado = 'completada'
    GROUP BY p.id_producto
    ORDER BY total_vendido DESC
    LIMIT 10
");
$stmt->execute([$fecha_inicio, $fecha_fin]);
$productos_vendidos = $stmt->fetchAll();

// Crear PDF
class ReporteVentasPDF extends FPDF
{
    private $fecha_inicio;
    private $fecha_fin;

    public function setFechas($inicio, $fin) {
        $this->fecha_inicio = $inicio;
        $this->fecha_fin = $fin;
    }

    function Header()
    {
        $this->SetFont('Arial', 'B', 16);
        $this->SetTextColor(255, 107, 53);
        $this->Cell(0, 10, 'MyC "El Puente"', 0, 1, 'C');
        
        $this->SetFont('Arial', 'B', 14);
        $this->SetTextColor(0, 0, 0);
        $this->Cell(0, 8, 'Reporte de Ventas', 0, 1, 'C');
        
        $this->SetFont('Arial', '', 10);
        $this->Cell(0, 6, 'Periodo: ' . $this->fecha_inicio . ' al ' . $this->fecha_fin, 0, 1, 'C');
        $this->Cell(0, 6, 'Generado: ' . date('d/m/Y H:i:s'), 0, 1, 'C');
        $this->Ln(5);
    }
    
    function Footer()
    {
        $this->SetY(-15);
        $this->SetFont('Arial', 'I', 8);
        $this->SetTextColor(128, 128, 128);
        $this->Cell(0, 10, "Pagina " . $this->PageNo(), 0, 0, 'C');
    }
}

$pdf = new ReporteVentasPDF('L'); // Landscape
$pdf->setFechas($fecha_inicio, $fecha_fin);
$pdf->AddPage();
$pdf->SetFont('Arial', 'B', 12);

// === SECCIÓN 1: MÉTRICAS GENERALES ===
$pdf->SetTextColor(255, 107, 53);
$pdf->Cell(0, 8, 'METRICAS GENERALES DEL PERIODO', 0, 1);
$pdf->SetTextColor(0, 0, 0);
$pdf->SetFont('Arial', '', 10);

$pdf->SetFillColor(240, 240, 240);
$metricas_datos = [
    ['Total de Ventas:', $metricas['total_ventas'] ?? 0],
    ['Ingresos Totales:', '$' . number_format($metricas['ingresos_totales'] ?? 0, 2)],
    ['Ticket Promedio:', '$' . number_format($metricas['ticket_promedio'] ?? 0, 2)],
];

foreach ($metricas_datos as $dato) {
    $pdf->Cell(90, 7, $dato[0], 1, 0, 'L', true);
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->Cell(0, 7, $dato[1], 1, 1, 'R', true);
    $pdf->SetFont('Arial', '', 10);
}

$pdf->Ln(5);

// === SECCIÓN 2: VENTAS POR DÍA ===
if (count($ventas_por_dia) > 0) {
    $pdf->SetTextColor(255, 107, 53);
    $pdf->SetFont('Arial', 'B', 12);
    $pdf->Cell(0, 8, '📅 VENTAS POR DÍA', 0, 1);
    
    $pdf->SetFont('Arial', 'B', 9);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetFillColor(211, 47, 47);
    $pdf->Cell(70, 7, 'Fecha', 1, 0, 'C', true);
    $pdf->Cell(70, 7, 'Cantidad de Ventas', 1, 0, 'C', true);
    $pdf->Cell(70, 7, 'Total del Día', 1, 1, 'C', true);
    
    $pdf->SetTextColor(0, 0, 0);
    $pdf->SetFont('Arial', '', 9);
    
    foreach ($ventas_por_dia as $venta) {
        $pdf->Cell(70, 6, date('d/m/Y', strtotime($venta['fecha'])), 1, 0, 'C');
        $pdf->Cell(70, 6, $venta['num_ventas'], 1, 0, 'C');
        $pdf->Cell(70, 6, '$' . number_format($venta['total_dia'], 2), 1, 1, 'R');
    }
    
    $pdf->Ln(3);
}

// === SECCIÓN 3: PRODUCTOS MÁS VENDIDOS ===
if (count($productos_vendidos) > 0) {
    $pdf->SetTextColor(255, 107, 53);
    $pdf->SetFont('Arial', 'B', 12);
    $pdf->Cell(0, 8, '🏆 TOP 10 PRODUCTOS MÁS VENDIDOS', 0, 1);
    
    $pdf->SetFont('Arial', 'B', 9);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetFillColor(211, 47, 47);
    $pdf->Cell(110, 7, 'Producto', 1, 0, 'L', true);
    $pdf->Cell(40, 7, 'Cantidad', 1, 0, 'C', true);
    $pdf->Cell(50, 7, 'Ingresos', 1, 1, 'R', true);
    
    $pdf->SetTextColor(0, 0, 0);
    $pdf->SetFont('Arial', '', 9);
    
    foreach ($productos_vendidos as $prod) {
        $nombre = substr($prod['nombre'], 0, 35);
        $pdf->Cell(110, 6, $nombre, 1, 0, 'L');
        $pdf->Cell(40, 6, $prod['total_vendido'], 1, 0, 'C');
        $pdf->Cell(50, 6, '$' . number_format($prod['ingresos'], 2), 1, 1, 'R');
    }
}

$pdf->Output('D', 'Reporte_Ventas_' . $fecha_inicio . '_' . $fecha_fin . '.pdf');
?>
