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
    case 'user-save':
        handleUserSave($userModel);
        break;
    
    case 'user-delete':
        handleUserDelete($userModel);
        break;
    
    case 'project-save':
        handleProjectSave($projectModel);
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
        
    case 'export-employees':
        handleExportEmployees($userModel, $timeRecordModel);
        break;
    
    default:
        header("Location: ../views/admin/crud.php");
        exit();
}

/**
 * Manejar guardar usuario (crear o actualizar)
 */
function handleUserSave($userModel) {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header("Location: ../views/admin/crud.php");
        exit();
    }

    $userId = isset($_POST['user_id']) && !empty($_POST['user_id']) ? (int)$_POST['user_id'] : 0;
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'empleado';

    // Validaciones
    if (empty($username)) {
        $_SESSION['error_message'] = 'El nombre de usuario es requerido';
        header("Location: ../views/admin/crud.php?view=users");
        exit();
    }

    if ($userId === 0) {
        // Crear nuevo usuario
        if (empty($password)) {
            $_SESSION['error_message'] = 'La contraseña es requerida para nuevos usuarios';
            header("Location: ../views/admin/crud.php?view=users");
            exit();
        }

        $result = $userModel->register($username, $password, $role);
        
        if ($result['success']) {
            $_SESSION['success_message'] = 'Usuario creado exitosamente';
        } else {
            $_SESSION['error_message'] = $result['message'];
        }
    } else {
        // Actualizar usuario existente
        $data = [
            'username' => $username,
            'password' => $password,
            'role' => $role,
            'department' => $_POST['department'] ?? null,
            'position' => $_POST['position'] ?? null,
            'phone' => $_POST['phone'] ?? null,
            'emergency_contact' => $_POST['emergency_contact'] ?? null,
            'address' => $_POST['address'] ?? null,
            'bio' => $_POST['bio'] ?? null,
            'status' => $_POST['status'] ?? 'active'
        ];

        $result = $userModel->update($userId, $data);
        
        if ($result['success']) {
            $_SESSION['success_message'] = 'Usuario actualizado exitosamente';
        } else {
            $_SESSION['error_message'] = $result['message'];
        }
    }

    header("Location: ../views/admin/crud.php?view=users");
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

    header("Location: ../views/admin/crud.php?view=users");
    exit();
}

/**
 * Manejar guardar proyecto (crear o actualizar)
 */
function handleProjectSave($projectModel) {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header("Location: ../views/admin/crud.php");
        exit();
    }

    $projectId = isset($_POST['project_id']) && !empty($_POST['project_id']) ? (int)$_POST['project_id'] : 0;
    $name = $_POST['name'] ?? '';
    $expectedHours = isset($_POST['expected_hours']) ? (int)$_POST['expected_hours'] : 40;

    // Validaciones
    if (empty($name)) {
        $_SESSION['error_message'] = 'El nombre del proyecto es requerido';
        header("Location: ../views/admin/crud.php?view=projects");
        exit();
    }

    if ($projectId === 0) {
        // Crear nuevo proyecto
        $result = $projectModel->create($name, $expectedHours);
        
        if ($result['success']) {
            $_SESSION['success_message'] = 'Proyecto creado exitosamente';
        } else {
            $_SESSION['error_message'] = $result['message'];
        }
    } else {
        // Actualizar proyecto existente
        $data = [
            'name' => $name,
            'expected_hours' => $expectedHours
        ];

        $result = $projectModel->update($projectId, $data);
        
        if ($result['success']) {
            $_SESSION['success_message'] = 'Proyecto actualizado exitosamente';
        } else {
            $_SESSION['error_message'] = $result['message'];
        }
    }

    header("Location: ../views/admin/crud.php?view=projects");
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

    header("Location: ../views/admin/crud.php?view=projects");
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

/**
 * Exportar listado de empleados a CSV
 */
function handleExportEmployees($userModel, $timeRecordModel) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="empleados_' . date('Y-m-d') . '.csv"');

    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF)); // UTF-8 BOM para Excel

    // Cabeceras CSV
    fputcsv($output, [
        'ID', 'Nombre de Usuario', 'Nombre', 'Apellidos', 
        'Departamento', 'Puesto', 'Teléfono', 'Estado', 
        'Horas Este Mes', 'Horas Esperadas', 'Incidencias'
    ]);

    $users = $userModel->getAllUsers();
    
    foreach ($users as $user) {
        $monthHours = $timeRecordModel->getMonthTotalHours($user['id']);
        
        fputcsv($output, [
            $user['id'],
            $user['username'],
            $user['first_name'] ?? '',
            $user['last_name'] ?? '',
            $user['department'] ?? '',
            $user['position'] ?? '',
            $user['phone'] ?? '',
            $user['status'] ?? 'active',
            $monthHours,
            '160',
            '0'
        ]);
    }

    fclose($output);
    exit();
}
