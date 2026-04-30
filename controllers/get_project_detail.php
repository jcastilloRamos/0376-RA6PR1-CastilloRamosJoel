<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Project.php';

$userModel = new User();
$projectModel = new Project();

// Verificar autenticación
if (!$userModel->isLoggedIn()) {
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
    // Datos principales del proyecto
    $stmt = $db->prepare("
        SELECT p.id, p.name, p.expected_hours, p.created_at
        FROM projects p
        WHERE p.id = :id
    ");
    $stmt->execute([':id' => $id]);
    $project = $stmt->fetch();

    if (!$project) {
        echo json_encode(['error' => 'Project not found']);
        exit;
    }

    // Horas consumidas totales
    $hoursSpent = $projectModel->getTotalHours($id);
    
    // Obtener empleados en el proyecto con horas
    $stmt2 = $db->prepare("
        SELECT u.id, u.username, u.first_name, u.last_name,
               SUM(tr.hours) as hours_logged
        FROM time_records tr
        JOIN users u ON u.id = tr.user_id
        WHERE tr.project_id = :id
        GROUP BY u.id, u.username, u.first_name, u.last_name
        ORDER BY hours_logged DESC
    ");
    $stmt2->execute([':id' => $id]);
    $team = $stmt2->fetchAll();

    // Obtener registros propios del usuario en este proyecto
    $stmt3 = $db->prepare("
        SELECT * FROM time_records 
        WHERE project_id = :id AND user_id = :user_id
        ORDER BY entry_time DESC
    ");
    $stmt3->execute([':id' => $id, ':user_id' => $_SESSION['user_id']]);
    $my_records = $stmt3->fetchAll();

    $progress = $project['expected_hours'] > 0 ? min(($hoursSpent / $project['expected_hours']) * 100, 100) : 0;

    echo json_encode([
        'success' => true,
        'project' => $project,
        'hours_spent' => $hoursSpent,
        'team' => $team,
        'my_records' => $my_records,
        'progress' => round($progress, 1)
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>