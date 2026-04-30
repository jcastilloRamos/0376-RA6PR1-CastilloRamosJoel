<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Project.php';

$userModel = new User();
$projectModel = new Project();

// Verificar autenticación y permisos admin
if (!$userModel->isLoggedIn() || !$userModel->isAdmin()) {
    http_response_code(403);
    exit;
}

header('Content-Type: application/json');
$db = Database::getInstance()->getConnection();

$alerts = [];
$expectedMonthlyHours = 160;

// ALERTA 1: Empleados con menos del 85% de horas este mes
$stmt = $db->query("
    SELECT u.id, u.username,
           COALESCE(SUM(tr.hours), 0) as worked_hours,
           $expectedMonthlyHours as expected_hours
    FROM users u
    LEFT JOIN time_records tr ON tr.user_id = u.id
        AND MONTH(tr.entry_time) = MONTH(NOW())
        AND YEAR(tr.entry_time) = YEAR(NOW())
        AND tr.exit_time IS NOT NULL
    WHERE u.role = 'empleado'
    GROUP BY u.id, u.username
    HAVING worked_hours < (expected_hours * 0.85)
    ORDER BY worked_hours ASC
");
$belowHours = $stmt->fetchAll();
foreach ($belowHours as $e) {
    $pct = round(($e['worked_hours'] / $e['expected_hours']) * 100, 1);
    $alerts[] = [
        'type'     => 'below_hours',
        'severity' => $pct < 70 ? 'critical' : 'warning',
        'employee' => $e['username'],
        'message'  => "Solo ha trabajado {$e['worked_hours']}h de {$e['expected_hours']}h esperadas este mes ({$pct}%)",
        'employee_id' => $e['id']
    ];
}

// ALERTA 2: Empleados con llegadas tarde esta semana (después de las 9:15)
$stmt2 = $db->query("
    SELECT u.id, u.username, COUNT(*) as late_count
    FROM time_records tr
    JOIN users u ON u.id = tr.user_id
    WHERE TIME(tr.entry_time) > '09:15:00'
      AND WEEK(tr.entry_time) = WEEK(NOW())
      AND u.role = 'empleado'
    GROUP BY u.id, u.username
    HAVING late_count >= 2
    ORDER BY late_count DESC
");
$lateArrivals = $stmt2->fetchAll();
foreach ($lateArrivals as $e) {
    $alerts[] = [
        'type'     => 'late_arrivals',
        'severity' => $e['late_count'] >= 4 ? 'critical' : 'warning',
        'employee' => $e['username'],
        'message'  => "Ha llegado tarde {$e['late_count']} veces esta semana",
        'employee_id' => $e['id']
    ];
}

// ALERTA 3: Empleados con salidas tempranas esta semana (antes de las 17:45)
$stmt3 = $db->query("
    SELECT u.id, u.username, COUNT(*) as early_count
    FROM time_records tr
    JOIN users u ON u.id = tr.user_id
    WHERE TIME(tr.exit_time) < '17:45:00'
      AND tr.exit_time IS NOT NULL
      AND WEEK(tr.entry_time) = WEEK(NOW())
      AND u.role = 'empleado'
    GROUP BY u.id, u.username
    HAVING early_count >= 2
    ORDER BY early_count DESC
");
$earlyOuts = $stmt3->fetchAll();
foreach ($earlyOuts as $e) {
    $alerts[] = [
        'type'     => 'early_out',
        'severity' => 'warning',
        'employee' => $e['username'],
        'message'  => "Ha salido antes de hora {$e['early_count']} veces esta semana",
        'employee_id' => $e['id']
    ];
}

// ALERTA 4: Proyectos sobre presupuesto (>=90% consumido)
$stmt4 = $db->query("
    SELECT p.id, p.name, p.expected_hours,
           COALESCE(SUM(tr.hours), 0) as consumed_hours
    FROM projects p
    LEFT JOIN time_records tr ON tr.project_id = p.id
    WHERE p.status = 'activo'
    GROUP BY p.id, p.name, p.expected_hours
    HAVING consumed_hours >= (p.expected_hours * 0.9)
    ORDER BY (consumed_hours / p.expected_hours) DESC
");
$overBudget = $stmt4->fetchAll();
foreach ($overBudget as $p) {
    $pct = round(($p['consumed_hours'] / $p['expected_hours']) * 100, 1);
    $alerts[] = [
        'type'     => 'project_budget',
        'severity' => $pct >= 100 ? 'critical' : 'warning',
        'project'  => $p['name'],
        'message'  => "Ha consumido {$p['consumed_hours']}h de {$p['expected_hours']}h presupuestadas ({$pct}%)",
        'project_id' => $p['id']
    ];
}

// Ordenar: críticas primero, luego avisos
usort($alerts, fn($a, $b) => ($b['severity'] === 'critical') <=> ($a['severity'] === 'critical'));

echo json_encode(['success' => true, 'alerts' => $alerts, 'total' => count($alerts)]);
?>