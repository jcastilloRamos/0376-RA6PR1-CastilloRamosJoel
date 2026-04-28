<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/TimeRecord.php';

/**
 * Controlador de gestión de tiempo
 * Maneja registro de entrada/salida
 */

$userModel = new User();
$timeRecordModel = new TimeRecord();

// Verificar autenticación
if (!$userModel->isLoggedIn()) {
    header("Location: ../controllers/auth.php?action=login");
    exit();
}

// Acción a realizar
$action = isset($_GET['action']) ? $_GET['action'] : 'index';
$userId = $_SESSION['user_id'];

switch ($action) {
    case 'clock-in':
        handleClockIn($timeRecordModel, $userId);
        break;
    
    case 'clock-out':
        handleClockOut($timeRecordModel, $userId);
        break;
    
    case 'status':
        getStatus($timeRecordModel, $userId);
        break;
    
    default:
        header("Location: ../views/clock.php");
        exit();
}

/**
 * Manejar registro de entrada
 */
function handleClockIn($timeRecordModel, $userId) {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header("Location: ../views/clock.php");
        exit();
    }

    $projectId = isset($_POST['project_id']) && !empty($_POST['project_id']) 
        ? (int)$_POST['project_id'] 
        : null;

    $result = $timeRecordModel->clockIn($userId, $projectId);

    if ($result['success']) {
        $_SESSION['success_message'] = $result['message'];
    } else {
        $_SESSION['error_message'] = $result['message'];
    }

    header("Location: ../views/clock.php");
    exit();
}

/**
 * Manejar registro de salida
 */
function handleClockOut($timeRecordModel, $userId) {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header("Location: ../views/clock.php");
        exit();
    }

    $result = $timeRecordModel->clockOut($userId);

    if ($result['success']) {
        $_SESSION['success_message'] = $result['message'] . " - Horas trabajadas: " . number_format($result['hours'], 2);
    } else {
        $_SESSION['error_message'] = $result['message'];
    }

    header("Location: ../views/clock.php");
    exit();
}

/**
 * Obtener estado actual (para AJAX)
 */
function getStatus($timeRecordModel, $userId) {
    header('Content-Type: application/json');
    
    $activeRecord = $timeRecordModel->getActiveRecord($userId);
    
    if ($activeRecord) {
        echo json_encode([
            'status' => 'clocked_in',
            'entry_time' => $activeRecord['entry_time'],
            'project_id' => $activeRecord['project_id']
        ]);
    } else {
        echo json_encode([
            'status' => 'clocked_out'
        ]);
    }
    exit();
}