<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/User.php';

$userModel = new User();

// Verificar autenticación
if (!$userModel->isLoggedIn()) {
    http_response_code(403);
    exit;
}

header('Content-Type: application/json');
$db = Database::getInstance()->getConnection();

$stmt = $db->prepare("
    SELECT id, type, affected_date, description, attachment, status, 
           resolution_note, created_at
    FROM incidents
    WHERE user_id = :uid
    ORDER BY created_at DESC
");
$stmt->execute([':uid' => $_SESSION['user_id']]);
echo json_encode(['success' => true, 'incidents' => $stmt->fetchAll()]);
?>