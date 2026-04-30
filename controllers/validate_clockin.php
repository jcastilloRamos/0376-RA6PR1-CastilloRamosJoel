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
$action = $_POST['action'] ?? '';
$reason = filter_var($_POST['reason'] ?? '', FILTER_SANITIZE_STRING);

if (!$id || !in_array($action, ['approve', 'reject'])) {
    echo json_encode(['error' => 'Datos inválidos']);
    exit;
}

if ($action === 'reject' && empty($reason)) {
    echo json_encode(['error' => 'El motivo de rechazo es obligatorio']);
    exit;
}

$status = $action === 'approve' ? 'approved' : 'rejected';
$db = Database::getInstance()->getConnection();

try {
    $stmt = $db->prepare("
        UPDATE time_records
        SET validation_status = :status,
            validation_note = :reason,
            validated_by = :admin_id,
            validated_at = NOW()
        WHERE id = :id
    ");
    $stmt->execute([
        ':status'   => $status,
        ':reason'   => $reason,
        ':admin_id' => $_SESSION['user_id'],
        ':id'       => $id
    ]);

    // Si se rechaza, crear incidencia automáticamente
    if ($action === 'reject') {
        $get = $db->prepare("SELECT user_id, entry_time FROM time_records WHERE id = :id");
        $get->execute([':id' => $id]);
        $record = $get->fetch();
        
        if ($record) {
            $ins = $db->prepare("
                INSERT INTO incidents (user_id, type, affected_date, description, status, created_at)
                VALUES (:uid, 'missing_punch', :date, :desc, 'pending', NOW())
            ");
            $ins->execute([
                ':uid'  => $record['user_id'],
                ':date' => $record['entry_time'],
                ':desc' => 'Fichaje rechazado por administrador. Motivo: ' . $reason
            ]);
        }
    }

    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Error al validar: ' . $e->getMessage()]);
}
?>