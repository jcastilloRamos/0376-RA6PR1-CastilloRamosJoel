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

$stmt = $db->query("
    SELECT tr.id, u.username as employee_name, tr.entry_time, tr.exit_time,
           tr.hours, tr.project_id, p.name as project_name, tr.validation_status
    FROM time_records tr
    JOIN users u ON u.id = tr.user_id
    LEFT JOIN projects p ON p.id = tr.project_id
    WHERE tr.validation_status = 'pending' OR tr.validation_status IS NULL
    ORDER BY tr.entry_time DESC
    LIMIT 100
");
echo json_encode(['success' => true, 'records' => $stmt->fetchAll()]);
?>