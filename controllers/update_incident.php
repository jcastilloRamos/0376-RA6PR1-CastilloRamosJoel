<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/User.php';

$userModel = new User();

// Verificar autenticación y permisos admin
if (!$userModel->isLoggedIn() || !$userModel->isAdmin()) {
    http_response_code(403);
    echo json_encode(['error' => 'No autorizado']);
    exit;
}

header('Content-Type: application/json');

$id = filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT);
$status = $_POST['status'] ?? '';
$note = filter_var($_POST['note'] ?? '', FILTER_SANITIZE_STRING);
$allowed = ['in_review', 'resolved', 'rejected'];

if (!$id || !in_array($status, $allowed)) {
    echo json_encode(['error' => 'Datos inválidos']);
    exit;
}

if (in_array($status, ['resolved', 'rejected']) && empty($note)) {
    echo json_encode(['error' => 'La nota de resolución es obligatoria']);
    exit;
}

$db = Database::getInstance()->getConnection();

try {
    $stmt = $db->prepare("
        UPDATE incidents
        SET status = :status,
            resolution_note = :note,
            resolved_by = :admin_id,
            resolved_at = NOW()
        WHERE id = :id
    ");
    $stmt->execute([
        ':status'   => $status,
        ':note'     => $note,
        ':admin_id' => $_SESSION['user_id'],
        ':id'       => $id
    ]);
    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Error al actualizar: ' . $e->getMessage()]);
}
?>