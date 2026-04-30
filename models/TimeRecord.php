<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/db.php';

/**
 * Clase TimeRecord para gestionar registros de tiempo
 */
class TimeRecord {
    private $db;
    private $table = 'time_records';

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Registrar entrada (clock in)
     * @param int $userId ID del usuario
     * @param int|null $projectId ID del proyecto (opcional)
     * @return array Resultado de la operación
     */
    public function clockIn($userId, $projectId = null) {
        try {
            // Verificar si ya tiene un registro activo (sin exit_time)
            $checkStmt = $this->db->prepare(
                "SELECT id FROM {$this->table} WHERE user_id = ? AND exit_time IS NULL"
            );
            $checkStmt->execute([$userId]);
            
            if ($checkStmt->fetch()) {
                return [
                    'success' => false,
                    'message' => 'Ya tienes un registro de entrada activo'
                ];
            }

            // Crear nuevo registro
            $stmt = $this->db->prepare(
                "INSERT INTO {$this->table} (user_id, project_id, entry_time) VALUES (?, ?, NOW())"
            );
            
            $result = $stmt->execute([$userId, $projectId]);

            if ($result) {
                return [
                    'success' => true,
                    'message' => 'Entrada registrada exitosamente',
                    'entry_time' => date('Y-m-d H:i:s')
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Error al registrar entrada'
                ];
            }
        } catch (PDOException $e) {
            error_log("Error en clockIn: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error en el servidor'
            ];
        }
    }

    /**
     * Registrar salida (clock out)
     * @param int $userId ID del usuario
     * @return array Resultado de la operación
     */
    public function clockOut($userId) {
        try {
            // Buscar registro activo
            $checkStmt = $this->db->prepare(
                "SELECT id, entry_time FROM {$this->table} WHERE user_id = ? AND exit_time IS NULL"
            );
            $checkStmt->execute([$userId]);
            
            $record = $checkStmt->fetch();

            if (!$record) {
                return [
                    'success' => false,
                    'message' => 'No tienes un registro de entrada activo'
                ];
            }

            // Calcular horas trabajadas usando TIMESTAMPDIFF
            $entryTime = new DateTime($record['entry_time']);
            $exitTime = new DateTime();
            $interval = $entryTime->diff($exitTime);
            $hours = $interval->h + ($interval->i / 60) + ($interval->s / 3600);

            // Actualizar registro con salida y horas
            $stmt = $this->db->prepare(
                "UPDATE {$this->table} SET exit_time = NOW(), hours = ? WHERE id = ?"
            );
            
            $result = $stmt->execute([$hours, $record['id']]);

            if ($result) {
                return [
                    'success' => true,
                    'message' => 'Salida registrada exitosamente',
                    'hours' => round($hours, 2),
                    'entry_time' => $record['entry_time'],
                    'exit_time' => date('Y-m-d H:i:s')
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Error al registrar salida'
                ];
            }
        } catch (PDOException $e) {
            error_log("Error en clockOut: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error en el servidor'
            ];
        }
    }

    /**
     * Asignar proyecto a registro activo
     * @param int $userId ID del usuario
     * @param int $projectId ID del proyecto
     * @return array Resultado de la operación
     */
    public function assignProject($userId, $projectId) {
        try {
            // Buscar registro activo
            $checkStmt = $this->db->prepare(
                "SELECT id FROM {$this->table} WHERE user_id = ? AND exit_time IS NULL"
            );
            $checkStmt->execute([$userId]);
            
            $record = $checkStmt->fetch();

            if (!$record) {
                return [
                    'success' => false,
                    'message' => 'No tienes un registro de entrada activo'
                ];
            }

            // Actualizar proyecto
            $stmt = $this->db->prepare(
                "UPDATE {$this->table} SET project_id = ? WHERE id = ?"
            );
            
            $result = $stmt->execute([$projectId, $record['id']]);

            if ($result) {
                return [
                    'success' => true,
                    'message' => 'Proyecto asignado exitosamente'
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Error al asignar proyecto'
                ];
            }
        } catch (PDOException $e) {
            error_log("Error asignando proyecto: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error en el servidor'
            ];
        }
    }

    /**
     * Obtener registro activo de un usuario
     * @param int $userId ID del usuario
     * @return array|null
     */
    public function getActiveRecord($userId) {
        try {
            $stmt = $this->db->prepare(
                "SELECT tr.*, p.name as project_name 
                 FROM {$this->table} tr 
                 LEFT JOIN projects p ON tr.project_id = p.id 
                 WHERE tr.user_id = ? AND tr.exit_time IS NULL"
            );
            $stmt->execute([$userId]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Error obteniendo registro activo: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Obtener registros de un usuario
     * @param int $userId ID del usuario
     * @param string $startDate Fecha de inicio (opcional)
     * @param string $endDate Fecha de fin (opcional)
     * @return array
     */
    public function getUserRecords($userId, $startDate = null, $endDate = null) {
        try {
            $sql = "SELECT tr.*, p.name as project_name 
                    FROM {$this->table} tr 
                    LEFT JOIN projects p ON tr.project_id = p.id 
                    WHERE tr.user_id = ?";
            
            $params = [$userId];

            if ($startDate) {
                $sql .= " AND DATE(tr.entry_time) >= ?";
                $params[] = $startDate;
            }

            if ($endDate) {
                $sql .= " AND DATE(tr.entry_time) <= ?";
                $params[] = $endDate;
            }

            $sql .= " ORDER BY tr.entry_time DESC";

            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Error obteniendo registros: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Obtener total de horas de un usuario en un período
     * @param int $userId ID del usuario
     * @param string $startDate Fecha de inicio
     * @param string $endDate Fecha de fin
     * @return float
     */
    public function getTotalHours($userId, $startDate, $endDate) {
        try {
            $stmt = $this->db->prepare(
                "SELECT COALESCE(SUM(hours), 0) as total 
                 FROM {$this->table} 
                 WHERE user_id = ? 
                 AND DATE(entry_time) BETWEEN ? AND ?
                 AND exit_time IS NOT NULL"
            );
            $stmt->execute([$userId, $startDate, $endDate]);
            $result = $stmt->fetch();
            return (float)$result['total'];
        } catch (PDOException $e) {
            error_log("Error calculando horas totales: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Obtener todos los registros (para admin)
     * @param string $startDate Fecha de inicio (opcional)
     * @param string $endDate Fecha de fin (opcional)
     * @return array
     */
    public function getAllRecords($startDate = null, $endDate = null) {
        try {
            $sql = "SELECT tr.*, u.username, p.name as project_name 
                    FROM {$this->table} tr 
                    JOIN users u ON tr.user_id = u.id 
                    LEFT JOIN projects p ON tr.project_id = p.id 
                    WHERE 1=1";
            
            $params = [];

            if ($startDate) {
                $sql .= " AND DATE(tr.entry_time) >= ?";
                $params[] = $startDate;
            }

            if ($endDate) {
                $sql .= " AND DATE(tr.entry_time) <= ?";
                $params[] = $endDate;
            }

            $sql .= " ORDER BY tr.entry_time DESC";

            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Error obteniendo todos los registros: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Eliminar registro
     * @param int $id ID del registro
     * @return array Resultado de la operación
     */
    public function delete($id) {
        try {
            $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE id = ?");
            $result = $stmt->execute([$id]);

            return [
                'success' => $result,
                'message' => $result ? 'Registro eliminado exitosamente' : 'Error al eliminar registro'
            ];
        } catch (PDOException $e) {
            error_log("Error eliminando registro: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error en el servidor'
            ];
        }
    }

    /**
     * Contar registros de un usuario
     * @param int $userId ID del usuario
     * @return int
     */
    public function count($userId = null) {
        try {
            $sql = "SELECT COUNT(*) as total FROM {$this->table}";
            $params = [];

            if ($userId) {
                $sql .= " WHERE user_id = ?";
                $params[] = $userId;
            }

            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $result = $stmt->fetch();
            return (int)$result['total'];
        } catch (PDOException $e) {
            error_log("Error contando registros: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Obtener horas trabajadas hoy
     * @param int $userId ID del usuario
     * @return float
     */
    public function getTodayHours($userId) {
        try {
            $stmt = $this->db->prepare(
                "SELECT COALESCE(SUM(hours), 0) as total 
                 FROM {$this->table} 
                 WHERE user_id = ? 
                 AND DATE(entry_time) = CURDATE()
                 AND exit_time IS NOT NULL"
            );
            $stmt->execute([$userId]);
            $result = $stmt->fetch();
            return (float)$result['total'];
        } catch (PDOException $e) {
            error_log("Error calculando horas de hoy: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Obtener registros de la semana actual
     * @param int $userId ID del usuario
     * @return array
     */
    public function getWeekRecords($userId) {
        try {
            $stmt = $this->db->prepare(
                "SELECT * FROM {$this->table} 
                 WHERE user_id = ? 
                 AND YEARWEEK(entry_time) = YEARWEEK(NOW())
                 AND exit_time IS NOT NULL
                 ORDER BY entry_time DESC"
            );
            $stmt->execute([$userId]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Error obteniendo registros de la semana: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Obtener total de horas de la semana
     * @param int $userId ID del usuario
     * @return float
     */
    public function getWeekTotalHours($userId) {
        try {
            $stmt = $this->db->prepare(
                "SELECT COALESCE(SUM(hours), 0) as total 
                 FROM {$this->table} 
                 WHERE user_id = ? 
                 AND YEARWEEK(entry_time) = YEARWEEK(NOW())
                 AND exit_time IS NOT NULL"
            );
            $stmt->execute([$userId]);
            $result = $stmt->fetch();
            return (float)$result['total'];
        } catch (PDOException $e) {
            error_log("Error calculando horas de la semana: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Obtener total de horas del mes
     * @param int $userId ID del usuario
     * @return float
     */
    public function getMonthTotalHours($userId) {
        try {
            $stmt = $this->db->prepare(
                "SELECT COALESCE(SUM(hours), 0) as total 
                 FROM {$this->table} 
                 WHERE user_id = ? 
                 AND MONTH(entry_time) = MONTH(NOW())
                 AND YEAR(entry_time) = YEAR(NOW())
                 AND exit_time IS NOT NULL"
            );
            $stmt->execute([$userId]);
            $result = $stmt->fetch();
            return (float)$result['total'];
        } catch (PDOException $e) {
            error_log("Error calculando horas del mes: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Obtener horas por día de la semana actual
     * @param int $userId ID del usuario
     * @return array
     */
    public function getWeekDaysHours($userId) {
        try {
            $stmt = $this->db->prepare(
                "SELECT DAYNAME(entry_time) as day, COALESCE(SUM(hours), 0) as hours 
                 FROM {$this->table} 
                 WHERE user_id = ? 
                 AND YEARWEEK(entry_time) = YEARWEEK(NOW())
                 AND exit_time IS NOT NULL
                 GROUP BY DAYNAME(entry_time), DAYOFWEEK(entry_time)
                 ORDER BY DAYOFWEEK(entry_time)"
            );
            $stmt->execute([$userId]);
            $results = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
            
            $days = ['Monday' => 0, 'Tuesday' => 0, 'Wednesday' => 0, 'Thursday' => 0, 'Friday' => 0, 'Saturday' => 0, 'Sunday' => 0];
            foreach($results as $day => $hours) {
                $days[$day] = (float)$hours;
            }
            
            return array_values($days);
        } catch (PDOException $e) {
            error_log("Error calculando horas por día: " . $e->getMessage());
            return [0,0,0,0,0,0,0];
        }
    }

    /**
     * Obtener registros pendientes de validación
     * @return array
     */
    public function getPendingValidation() {
        try {
            $stmt = $this->db->prepare("
                SELECT tr.*, u.username, p.name as project_name
                FROM {$this->table} tr
                JOIN users u ON tr.user_id = u.id
                LEFT JOIN projects p ON tr.project_id = p.id
                WHERE tr.validation_status = 'pending' OR tr.validation_status IS NULL
                ORDER BY tr.entry_time DESC
            ");
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Error obteniendo registros pendientes: " . $e->getMessage());
            return [];
        }
    }
}
