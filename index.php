<?php
session_start();

/**
 * YONE Time Tracker - Punto de entrada principal
 * Redirige al dashboard si está autenticado, sino al login
 */

// Verificar si el usuario está autenticado
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    // Redirigir al dashboard
    header("Location: views/dashboard.php");
    exit();
} else {
    // Redirigir al login
    header("Location: controllers/auth.php?action=login");
    exit();
}