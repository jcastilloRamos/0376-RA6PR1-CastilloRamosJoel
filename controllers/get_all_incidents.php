<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/User.php';

$userModel = new User();

// Verificar autenticación y permisos admin
if (!$userModel->isLoggedIn() || !$userModel->isAdmin()) {
    http_response_code(403);
    exit;
}

header('Content-Type: application/json');
$db = Database::getInstance()->getConnection();

$status = $_GET['status'] ?? '';
$params = [];
$where = '';

if ($status) {
    $where = 'WHERE i.status = :status';
    $params[':status'] = $status;
}

$stmt = $db->prepare("
    SELECT i.id, u.username as employee_name, i.type, i.affected_date,
           i.description, i.attachment, i.status, i.resolution_note,
           i.created_at
    FROM incidents i
    JOIN users u ON u.id = i.user_id
    $where
    ORDER BY i.created_at DESC
");
$stmt->execute($params);
echo json_encode(['success' => true, 'incidents' => $stmt->fetchAll()]);
?>