<?php
/**
 * Adaptador para convertir archivos API antiguos en controladores
 * Ubicación: app/controllers/ApiAdapter.php
 * 
 * Este archivo actúa como puente entre las rutas nuevas y los archivos API antiguos
 * Manteniendo 100% de compatibilidad con tu código original
 */

class ApiAdapter {
    protected $pdo;
    protected $user = null;
    
    public function __construct() {
        global $pdo;
        $this->pdo = $pdo;
        session_start();
        
        if (isset($_SESSION['usuario_id'])) {
            $this->user = [
                'id' => $_SESSION['usuario_id'],
                'nombre' => $_SESSION['nombre'] ?? '',
                'email' => $_SESSION['email'] ?? '',
                'rol' => $_SESSION['rol'] ?? ''
            ];
        }
    }
    
    /**
     * Ejecutar archivo API legado
     */
    protected function executeApiFile($relativePath) {
        $filePath = __DIR__ . '/../../api/endpoints/' . $relativePath;
        
        if (!file_exists($filePath)) {
            $this->error("Archivo no encontrado: $filePath", 404);
        }
        
        // Capturar salida
        ob_start();
        try {
            require $filePath;
            $output = ob_get_clean();
            echo $output;
        } catch (Exception $e) {
            ob_end_clean();
            $this->error("Error: " . $e->getMessage(), 500);
        }
    }
    
    protected function success($message, $data = null, $code = 200) {
        http_response_code($code);
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'message' => $message,
            'data' => $data
        ]);
        exit;
    }
    
    protected function error($message, $code = 400) {
        http_response_code($code);
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'error' => $message
        ]);
        exit;
    }
}
?>
