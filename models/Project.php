<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/db.php';

/**
 * Clase Project para gestionar proyectos
 */
class Project {
    private $db;
    private $table = 'projects';

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Obtener todos los proyectos
     * @return array
     */
    public function getAll() {
        try {
            $stmt = $this->db->query("SELECT * FROM {$this->table} ORDER BY name ASC");
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Error obteniendo proyectos: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Obtener proyecto por ID
     * @param int $id ID del proyecto
     * @return array|null
     */
    public function getById($id) {
        try {
            $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE id = ?");
            $stmt->execute([$id]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Error obteniendo proyecto: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Crear nuevo proyecto
     * @param string $name Nombre del proyecto
     * @param int $expectedHours Horas esperadas
     * @return array Resultado de la operación
     */
    public function create($name, $expectedHours = 40) {
        try {
            $stmt = $this->db->prepare(
                "INSERT INTO {$this->table} (name, expected_hours) VALUES (?, ?)"
            );
            
            $result = $stmt->execute([$name, $expectedHours]);

            if ($result) {
                return [
                    'success' => true,
                    'message' => 'Proyecto creado exitosamente',
                    'id' => $this->db->lastInsertId()
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Error al crear proyecto'
                ];
            }
        } catch (PDOException $e) {
            error_log("Error creando proyecto: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error en el servidor'
            ];
        }
    }

    /**
     * Actualizar proyecto
     * @param int $id ID del proyecto
     * @param array $data Datos a actualizar
     * @return array Resultado de la operación
     */
    public function update($id, $data) {
        try {
            $fields = [];
            $values = [];

            if (isset($data['name'])) {
                $fields[] = "name = ?";
                $values[] = htmlspecialchars($data['name']);
            }

            if (isset($data['expected_hours'])) {
                $fields[] = "expected_hours = ?";
                $values[] = (int)$data['expected_hours'];
            }

            if (empty($fields)) {
                return [
                    'success' => false,
                    'message' => 'No hay datos para actualizar'
                ];
            }

            $values[] = $id;
            $sql = "UPDATE {$this->table} SET " . implode(', ', $fields) . " WHERE id = ?";
            
            $stmt = $this->db->prepare($sql);
            $result = $stmt->execute($values);

            return [
                'success' => $result,
                'message' => $result ? 'Proyecto actualizado exitosamente' : 'Error al actualizar proyecto'
            ];
        } catch (PDOException $e) {
            error_log("Error actualizando proyecto: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error en el servidor'
            ];
        }
    }

    /**
     * Eliminar proyecto
     * @param int $id ID del proyecto
     * @return array Resultado de la operación
     */
    public function delete($id) {
        try {
            $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE id = ?");
            $result = $stmt->execute([$id]);

            return [
                'success' => $result,
                'message' => $result ? 'Proyecto eliminado exitosamente' : 'Error al eliminar proyecto'
            ];
        } catch (PDOException $e) {
            error_log("Error eliminando proyecto: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error en el servidor'
            ];
        }
    }

    /**
     * Contar total de proyectos
     * @return int
     */
    public function count() {
        try {
            $stmt = $this->db->query("SELECT COUNT(*) as total FROM {$this->table}");
            $result = $stmt->fetch();
            return (int)$result['total'];
        } catch (PDOException $e) {
            error_log("Error contando proyectos: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Obtener horas totales registradas en un proyecto
     * @param int $projectId ID del proyecto
     * @return float
     */
    public function getTotalHours($projectId) {
        try {
            $stmt = $this->db->prepare(
                "SELECT COALESCE(SUM(hours), 0) as total 
                 FROM time_records 
                 WHERE project_id = ? AND exit_time IS NOT NULL"
            );
            $stmt->execute([$projectId]);
            $result = $stmt->fetch();
            return (float)$result['total'];
        } catch (PDOException $e) {
            error_log("Error calculando horas del proyecto: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Obtener horas de un usuario en un proyecto
     * @param int $projectId ID del proyecto
     * @param int $userId ID del usuario
     * @return float
     */
    public function getUserHours($projectId, $userId) {
        try {
            $stmt = $this->db->prepare(
                "SELECT COALESCE(SUM(hours), 0) as total 
                 FROM time_records 
                 WHERE project_id = ? AND user_id = ? AND exit_time IS NOT NULL"
            );
            $stmt->execute([$projectId, $userId]);
            $result = $stmt->fetch();
            return (float)$result['total'];
        } catch (PDOException $e) {
            error_log("Error calculando horas de usuario en proyecto: " . $e->getMessage());
            return 0;
        }
    }
}
