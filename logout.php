<?php
session_start();

/**
 * YONE Time Tracker - Cerrar Sesión
 * Destruye la sesión y redirige al login
 */

// Incluir el modelo de usuario para usar el método logout
require_once __DIR__ . '/models/User.php';

$user = new User();
$user->logout();

// Redirigir al login
header("Location: controllers/auth.php?action=login");
exit();