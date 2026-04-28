<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/User.php';

/**
 * Controlador de autenticación
 * Maneja login, registro y logout
 */

// Acción a realizar
$action = isset($_GET['action']) ? $_GET['action'] : 'login';

$userModel = new User();

switch ($action) {
    case 'login':
        handleLogin($userModel);
        break;
    
    case 'register':
        handleRegister($userModel);
        break;
    
    case 'logout':
        handleLogout($userModel);
        break;
    
    default:
        redirect('views/login.php');
}

/**
 * Manejar inicio de sesión
 */
function handleLogin($userModel) {
    // Si ya está logueado, redirigir al dashboard
    if ($userModel->isLoggedIn()) {
        redirect('views/dashboard.php');
        return;
    }

    // Si no es POST, mostrar formulario de login
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        include __DIR__ . '/../views/login.php';
        return;
    }

    // Sanitizar entrada
    $username = isset($_POST['username']) ? htmlspecialchars(trim($_POST['username'])) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';

    // Validaciones
    $errors = [];
    
    if (empty($username)) {
        $errors[] = 'El nombre de usuario es requerido';
    }
    
    if (empty($password)) {
        $errors[] = 'La contraseña es requerida';
    }

    if (!empty($errors)) {
        include __DIR__ . '/../views/login.php';
        return;
    }

    // Intentar login
    $result = $userModel->login($username, $password);

    if ($result['success']) {
        // Redirigir según rol
        $_SESSION['success_message'] = $result['message'];
        redirect('views/dashboard.php');
    } else {
        $error = $result['message'];
        include __DIR__ . '/../views/login.php';
    }
}

/**
 * Manejar registro de usuario
 */
function handleRegister($userModel) {
    // Si ya está logueado, redirigir al dashboard
    if ($userModel->isLoggedIn()) {
        redirect('views/dashboard.php');
        return;
    }

    // Si no es POST, mostrar formulario de registro
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        include __DIR__ . '/../views/register.php';
        return;
    }

    // Sanitizar entrada
    $username = isset($_POST['username']) ? htmlspecialchars(trim($_POST['username'])) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    $confirm_password = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';
    $role = isset($_POST['role']) ? $_POST['role'] : 'empleado';

    // Validaciones
    $errors = [];
    
    if (empty($username)) {
        $errors[] = 'El nombre de usuario es requerido';
    } elseif (strlen($username) < 3 || strlen($username) > 50) {
        $errors[] = 'El nombre de usuario debe tener entre 3 y 50 caracteres';
    } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        $errors[] = 'El nombre de usuario solo puede contener letras, números y guiones bajos';
    }
    
    if (empty($password)) {
        $errors[] = 'La contraseña es requerida';
    } elseif (strlen($password) < 6) {
        $errors[] = 'La contraseña debe tener al menos 6 caracteres';
    }
    
    if ($password !== $confirm_password) {
        $errors[] = 'Las contraseñas no coinciden';
    }

    // Validar rol (solo empleado por defecto, admin lo asigna otro admin)
    if (!in_array($role, ['empleado'])) {
        $role = 'empleado';
    }

    if (!empty($errors)) {
        include __DIR__ . '/../views/register.php';
        return;
    }

    // Intentar registrar
    $result = $userModel->register($username, $password, $role);

    if ($result['success']) {
        $_SESSION['success_message'] = $result['message'];
        redirect('controllers/auth.php?action=login');
    } else {
        $error = $result['message'];
        include __DIR__ . '/../views/register.php';
    }
}

/**
 * Manejar cierre de sesión
 */
function handleLogout($userModel) {
    $userModel->logout();
    redirect('controllers/auth.php?action=login');
}

/**
 * Redireccionar a una URL
 */
function redirect($url) {
    // Convertir URLs relativas a absolutas para Apache Ubuntu
    if (strpos($url, '/') !== 0 && strpos($url, 'http') !== 0) {
        $url = '/0376-RA6PR1-CastilloRamosJoel/' . $url;
    }
    header("Location: " . $url);
    exit();
}

/**
 * Verificar si el usuario está autenticado
 * Si no, redirigir al login
 */
function requireAuth($userModel) {
    if (!$userModel->isLoggedIn()) {
        redirect('controllers/auth.php?action=login');
    }
}

/**
 * Verificar si el usuario es admin
 * Si no, redirigir al dashboard
 */
function requireAdmin($userModel) {
    if (!$userModel->isAdmin()) {
        redirect('views/dashboard.php');
    }
}