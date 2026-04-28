<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/TimeRecord.php';
require_once __DIR__ . '/../models/Project.php';

/**
 * Controlador de administración
 * Maneja operaciones de admin (usuarios, proyectos, reportes)
 */

$userModel = new User();
$timeRecordModel = new TimeRecord();
$projectModel = new Project();

// Verificar autenticación
if (!$userModel->isLoggedIn()) {
    header("Location: ../controllers/auth.php?action=login");
    exit();
}

// Verificar permisos de administrador
if (!$userModel->isAdmin()) {
    header("Location: ../views/dashboard.php");
    exit();
}

// Acción a realizar
$action = isset($_GET['action']) ? $_GET['action'] : 'index';

switch ($action) {
    case 'users':
        handleUsers($userModel);
        break;
    
    case 'user-update':
        handleUserUpdate($userModel);
        break;
    
    case 'user-delete':
        handleUserDelete($userModel);
        break;
    
    case 'projects':
        handleProjects($projectModel);
        break;
    
    case 'project-create':
        handleProjectCreate($projectModel);
        break;
    
    case 'project-update':
        handleProjectUpdate($projectModel);
        break;
    
    case 'project-delete':
        handleProjectDelete($projectModel);
        break;
    
    case 'records':
        handleRecords($timeRecordModel);
        break;
    
    case 'record-delete':
        handleRecordDelete($timeRecordModel);
        break;
    
    case 'stats':
        handleStats($userModel, $timeRecordModel, $projectModel);
        break;
    
    default:
        header("Location: ../views/admin/crud.php");
        exit();
}

/**
 * Manejar lista de usuarios
 */
function handleUsers($userModel) {
    $users = $userModel->getAllUsers();
    include __DIR__ . '/../views/admin/crud.php';
}

/**
 * Manejar actualización de usuario
 */
function handleUserUpdate($userModel) {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header("Location: ../views/admin/crud.php");
        exit();
    }

    $userId = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;
    $data = [
        'username' => $_POST['username'] ?? '',
        'password' => $_POST['password'] ?? '',
        'role' => $_POST['role'] ?? 'empleado'
    ];

    $result = $userModel->update($userId, $data);

    if ($result['success']) {
        $_SESSION['success_message'] = $result['message'];
    } else {
        $_SESSION['error_message'] = $result['message'];
    }

    header("Location: ../views/admin/crud.php");
    exit();
}

/**
 * Manejar eliminación de usuario
 */
function handleUserDelete($userModel) {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header("Location: ../views/admin/crud.php");
        exit();
    }

    $userId = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;
    $result = $userModel->delete($userId);

    if ($result['success']) {
        $_SESSION['success_message'] = $result['message'];
    } else {
        $_SESSION['error_message'] = $result['message'];
    }

    header("Location: ../views/admin/crud.php");
    exit();
}

/**
 * Manejar lista de proyectos
 */
function handleProjects($projectModel) {
    $projects = $projectModel->getAll();
    include __DIR__ . '/../views/admin/crud.php';
}

/**
 * Manejar creación de proyecto
 */
function handleProjectCreate($projectModel) {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header("Location: ../views/admin/crud.php");
        exit();
    }

    $name = $_POST['name'] ?? '';
    $expectedHours = isset($_POST['expected_hours']) ? (int)$_POST['expected_hours'] : 40;

    if (empty($name)) {
        $_SESSION['error_message'] = 'El nombre del proyecto es requerido';
        header("Location: ../views/admin/crud.php");
        exit();
    }

    $result = $projectModel->create($name, $expectedHours);

    if ($result['success']) {
        $_SESSION['success_message'] = $result['message'];
    } else {
        $_SESSION['error_message'] = $result['message'];
    }

    header("Location: ../views/admin/crud.php");
    exit();
}

/**
 * Manejar actualización de proyecto
 */
function handleProjectUpdate($projectModel) {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header("Location: ../views/admin/crud.php");
        exit();
    }

    $projectId = isset($_POST['project_id']) ? (int)$_POST['project_id'] : 0;
    $data = [
        'name' => $_POST['name'] ?? '',
        'expected_hours' => isset($_POST['expected_hours']) ? (int)$_POST['expected_hours'] : 40
    ];

    $result = $projectModel->update($projectId, $data);

    if ($result['success']) {
        $_SESSION['success_message'] = $result['message'];
    } else {
        $_SESSION['error_message'] = $result['message'];
    }

    header("Location: ../views/admin/crud.php");
    exit();
}

/**
 * Manejar eliminación de proyecto
 */
function handleProjectDelete($projectModel) {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header("Location: ../views/admin/crud.php");
        exit();
    }

    $projectId = isset($_POST['project_id']) ? (int)$_POST['project_id'] : 0;
    $result = $projectModel->delete($projectId);

    if ($result['success']) {
        $_SESSION['success_message'] = $result['message'];
    } else {
        $_SESSION['error_message'] = $result['message'];
    }

    header("Location: ../views/admin/crud.php");
    exit();
}

/**
 * Manejar lista de registros
 */
function handleRecords($timeRecordModel) {
    $startDate = $_GET['start_date'] ?? null;
    $endDate = $_GET['end_date'] ?? null;
    
    $records = $timeRecordModel->getAllRecords($startDate, $endDate);
    include __DIR__ . '/../views/admin/crud.php';
}

/**
 * Manejar eliminación de registro
 */
function handleRecordDelete($timeRecordModel) {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header("Location: ../views/admin/crud.php");
        exit();
    }

    $recordId = isset($_POST['record_id']) ? (int)$_POST['record_id'] : 0;
    $result = $timeRecordModel->delete($recordId);

    if ($result['success']) {
        $_SESSION['success_message'] = $result['message'];
    } else {
        $_SESSION['error_message'] = $result['message'];
    }

    header("Location: ../views/admin/crud.php");
    exit();
}

/**
 * Manejar estadísticas (para AJAX)
 */
function handleStats($userModel, $timeRecordModel, $projectModel) {
    header('Content-Type: application/json');
    
    $stats = [
        'total_users' => $userModel->count(),
        'total_records' => $timeRecordModel->count(),
        'total_projects' => $projectModel->count()
    ];
    
    echo json_encode($stats);
    exit();
}