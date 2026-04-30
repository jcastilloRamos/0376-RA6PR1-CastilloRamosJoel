<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/TimeRecord.php';
require_once __DIR__ . '/../models/Project.php';

$userModel = new User();
$timeRecordModel = new TimeRecord();
$projectModel = new Project();

// Verificar autenticación y permisos admin
if (!$userModel->isLoggedIn() || !$userModel->isAdmin()) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

header('Content-Type: application/json');

$id = filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT);
if (!$id) {
    echo json_encode(['error' => 'Invalid ID']);
    exit;
}

$db = Database::getInstance()->getConnection();

try {
    // Datos principales del empleado (columnas que realmente existen en la tabla)
    $stmt = $db->prepare("
        SELECT u.id, u.username, u.role, u.created_at
        FROM users u
        WHERE u.id = :id
        GROUP BY u.id
    ");
    $stmt->execute([':id' => $id]);
    $employee = $stmt->fetch();

    if (!$employee) {
        echo json_encode(['error' => 'Employee not found']);
        exit;
    }

    // Calcular horas este mes
    $monthHours = $timeRecordModel->getMonthTotalHours($id);
    
    // Obtener proyectos del empleado con horas
    $stmt2 = $db->prepare("
        SELECT p.id, p.name, 
               (SELECT SUM(hours) FROM time_records WHERE user_id = :id AND project_id = p.id) as hours_logged
        FROM projects p
        ORDER BY p.name
    ");
    $stmt2->execute([':id' => $id]);
    $projects = $stmt2->fetchAll();

    // Obtener incidencias del empleado
    $stmt3 = $db->prepare("
        SELECT type, description, status, created_at
        FROM incidents
        WHERE user_id = :id
        ORDER BY created_at DESC
        LIMIT 10
    ");
    $stmt3->execute([':id' => $id]);
    $incidents = $stmt3->fetchAll();

    echo json_encode([
        'success' => true,
        'employee' => $employee,
        'month_hours' => $monthHours,
        'projects' => $projects,
        'incidents' => $incidents
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>