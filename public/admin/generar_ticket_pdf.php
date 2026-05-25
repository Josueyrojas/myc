<?php
require_once '../../config/database.php';
require_once '../../lib/fpdf/fpdf.php';

if (!isLoggedIn()) {
    redirect('../login.php');
}

$id_venta = intval($_GET['id'] ?? 0);

if ($id_venta <= 0) {
    die('ID de venta inválido');
}

$pdo = getDBConnection();

// Obtener información de la venta
$stmt = $pdo->prepare("
    SELECT v.*, u.nombre as vendedor
    FROM ventas v
    LEFT JOIN usuarios u ON v.id_usuario = u.id_usuario
    WHERE v.id_venta = ?
");
$stmt->execute([$id_venta]);
$venta = $stmt->fetch();

if (!$venta) {
    die('Venta no encontrada');
}

// Obtener detalles de la venta
$stmt = $pdo->prepare("
    SELECT dv.*, p.nombre as nombre_producto, p.codigo_barras
    FROM detalles_venta dv
    JOIN productos p ON dv.id_producto = p.id_producto
    WHERE dv.id_venta = ?
");
$stmt->execute([$id_venta]);
$detalles = $stmt->fetchAll();

// Crear PDF
class TicketPDF extends FPDF
{
    function Header()
    {
        // Logo (puedes agregar uno después)
        $this->SetFont('Arial', 'B', 16);
        $this->Cell(0, 10, 'MyC "El Puente"', 0, 1, 'C');
        $this->SetFont('Arial', '', 10);
        $this->Cell(0, 5, 'Mangueras y Conexiones Hidraulicas', 0, 1, 'C');
        $this->Cell(0, 5, 'Celaya, Guanajuato', 0, 1, 'C');
        $this->Ln(5);
    }
    
    function Footer()
    {
        $this->SetY(-15);
        $this->SetFont('Arial', 'I', 8);
        $this->Cell(0, 10, 'Gracias por su compra - Pagina ' . $this->PageNo(), 0, 0, 'C');
    }
}

$pdf = new TicketPDF('P', 'mm', array(80, 200)); // Tamaño ticket
$pdf->AddPage();
$pdf->SetFont('Arial', '', 9);

// Información de la venta
$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(0, 5, 'TICKET DE VENTA', 0, 1, 'C');
$pdf->Ln(2);

$pdf->SetFont('Arial', '', 8);
$pdf->Cell(30, 5, 'Folio:', 0, 0);
$pdf->Cell(0, 5, $venta['folio'], 0, 1);

$pdf->Cell(30, 5, 'Fecha:', 0, 0);
$pdf->Cell(0, 5, date('d/m/Y H:i', strtotime($venta['fecha_hora'])), 0, 1);

$pdf->Cell(30, 5, 'Vendedor:', 0, 0);
$pdf->Cell(0, 5, $venta['vendedor'], 0, 1);

$pdf->Cell(30, 5, 'Pago:', 0, 0);
$pdf->Cell(0, 5, ucfirst($venta['metodo_pago']), 0, 1);

$pdf->Ln(3);
$pdf->Cell(0, 0, '', 'T', 1); // Línea separadora
$pdf->Ln(2);

// Productos
$pdf->SetFont('Arial', 'B', 8);
$pdf->Cell(35, 5, 'Producto', 0, 0);
$pdf->Cell(10, 5, 'Cant', 0, 0, 'C');
$pdf->Cell(12, 5, 'Precio', 0, 0, 'R');
$pdf->Cell(15, 5, 'Total', 0, 1, 'R');

$pdf->SetFont('Arial', '', 7);
foreach ($detalles as $detalle) {
    // Nombre del producto (puede ser largo, lo acortamos)
    $nombre = substr($detalle['nombre_producto'], 0, 25);
    $pdf->Cell(35, 4, $nombre, 0, 0);
    $pdf->Cell(10, 4, $detalle['cantidad'], 0, 0, 'C');
    $pdf->Cell(12, 4, '$' . number_format($detalle['precio_unitario'], 2), 0, 0, 'R');
    $pdf->Cell(15, 4, '$' . number_format($detalle['subtotal'], 2), 0, 1, 'R');
}

$pdf->Ln(2);
$pdf->Cell(0, 0, '', 'T', 1);
$pdf->Ln(2);

// Total
$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(47, 5, 'TOTAL:', 0, 0, 'R');
$pdf->Cell(15, 5, '$' . number_format($venta['total'], 2), 0, 1, 'R');

$pdf->Ln(5);
$pdf->SetFont('Arial', 'I', 7);
$pdf->MultiCell(0, 3, 'Este ticket es un comprobante de compra. Conservelo para cualquier aclaracion.', 0, 'C');

// Salida del PDF
$pdf->Output('D', 'Ticket_' . $venta['folio'] . '.pdf');
?>