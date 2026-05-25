<?php
require_once '../../lib/fpdf/fpdf.php';

// Crear PDF simple de prueba
$pdf = new FPDF();
$pdf->AddPage();
$pdf->SetFont('Arial', 'B', 16);
$pdf->Cell(0, 10, 'FPDF Funciona Correctamente!', 0, 1, 'C');
$pdf->Ln(10);
$pdf->SetFont('Arial', '', 12);
$pdf->Cell(0, 10, 'Sistema SGIVPOS', 0, 1, 'C');
$pdf->Cell(0, 10, 'Mangueras y Conexiones Hidraulicas', 0, 1, 'C');

// Salida del PDF
$pdf->Output('D', 'prueba.pdf');
?>
```

Guarda este archivo en:
```
C:\Users\josue\OneDrive\Documentos\Final_web\pos_php\public\admin\test_pdf.php
```

---

## 🌐 **PROBAR EN EL NAVEGADOR**

Abre tu navegador y ve a:
```
http://localhost:8081/public/admin/test_pdf.php