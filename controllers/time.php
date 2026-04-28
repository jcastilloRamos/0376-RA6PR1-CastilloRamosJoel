<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/TimeRecord.php';
require_once __DIR__ . '/../models/Project.php';

/**
 * Controlador de gestión de tiempo
 * Maneja registro de entrada/salida y asignación de proyectos
 */

$userModel = new User();
$timeRecordModel = new TimeRecord();
$projectModel = new Project();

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
    
    case 'assign-project':
        handleAssignProject($timeRecordModel, $userId);
        break;
    
    case 'status':
        getStatus($timeRecordModel, $projectModel, $userId);
        break;
    
    default:
        showClockView($timeRecordModel, $projectModel, $userId);
        break;
}

/**
 * Mostrar vista de reloj
 */
function showClockView($timeRecordModel, $projectModel, $userId) {
    $activeRecord = $timeRecordModel->getActiveRecord($userId);
    $projects = $projectModel->getAll();
    $todayHours = $timeRecordModel->getTodayHours($userId);
    $weekHours = $timeRecordModel->getWeekTotalHours($userId);
    
    include __DIR__ . '/../views/clock.php';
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
        $_SESSION['success_message'] = $result['message'] . " - Horas trabajadas: " . number_format($result['hours'], 2) . "h";
    } else {
        $_SESSION['error_message'] = $result['message'];
    }

    header("Location: ../views/clock.php");
    exit();
}

/**
 * Manejar asignación de proyecto
 */
function handleAssignProject($timeRecordModel, $userId) {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header("Location: ../views/clock.php");
        exit();
    }

    $projectId = isset($_POST['project_id']) ? (int)$_POST['project_id'] : 0;

    if ($projectId === 0) {
        $_SESSION['error_message'] = 'Debe seleccionar un proyecto';
        header("Location: ../views/clock.php");
        exit();
    }

    $result = $timeRecordModel->assignProject($userId, $projectId);

    if ($result['success']) {
        $_SESSION['success_message'] = $result['message'];
    } else {
        $_SESSION['error_message'] = $result['message'];
    }

    header("Location: ../views/clock.php");
    exit();
}

/**
 * Obtener estado actual (para AJAX)
 */
function getStatus($timeRecordModel, $projectModel, $userId) {
    header('Content-Type: application/json');
    
    $activeRecord = $timeRecordModel->getActiveRecord($userId);
    
    if ($activeRecord) {
        echo json_encode([
            'status' => 'clocked_in',
            'entry_time' => $activeRecord['entry_time'],
            'project_id' => $activeRecord['project_id'],
            'project_name' => $activeRecord['project_name']
        ]);
    } else {
        echo json_encode([
            'status' => 'clocked_out'
        ]);
    }
    exit();
}