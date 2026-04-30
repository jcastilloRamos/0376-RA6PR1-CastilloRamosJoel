<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/User.php';

$userModel = new User();

// Verificar autenticación
if (!$userModel->isLoggedIn()) {
    http_response_code(403);
    echo json_encode(['error' => 'No autorizado']);
    exit;
}

header('Content-Type: application/json');

// Validar datos
$type = filter_var($_POST['type'] ?? '', FILTER_SANITIZE_STRING);
$date = filter_var($_POST['affected_date'] ?? '', FILTER_SANITIZE_STRING);
$description = filter_var($_POST['description'] ?? '', FILTER_SANITIZE_STRING);

if (empty($type) || empty($date) || strlen(trim($description)) < 5) {
    echo json_encode(['error' => 'Datos incompletos o descripción muy corta']);
    exit;
}

// Manejar archivo adjunto opcional
$attachmentPath = null;
if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
    $allowed = ['image/jpeg', 'image/png', 'application/pdf'];
    if (in_array($_FILES['attachment']['type'], $allowed)) {
        $uploadDir = __DIR__ . '/../uploads/incidents/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
        $filename = uniqid() . '_' . basename($_FILES['attachment']['name']);
        move_uploaded_file($_FILES['attachment']['tmp_name'], $uploadDir . $filename);
        $attachmentPath = $filename;
    }
}

$db = Database::getInstance()->getConnection();

try {
    $stmt = $db->prepare("
        INSERT INTO incidents (user_id, type, affected_date, description, attachment, status, created_at)
        VALUES (:user_id, :type, :date, :description, :attachment, 'pending', NOW())
    ");
    $stmt->execute([
        ':user_id'     => $_SESSION['user_id'],
        ':type'        => $type,
        ':date'        => $date,
        ':description' => $description,
        ':attachment'  => $attachmentPath
    ]);
    echo json_encode(['success' => true, 'message' => 'Incidencia enviada correctamente']);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Error al guardar la incidencia: ' . $e->getMessage()]);
}
?>