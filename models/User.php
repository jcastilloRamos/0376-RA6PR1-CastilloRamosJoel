<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/db.php';

/**
 * Clase User para gestionar operaciones de usuarios
 */
class User {
    private $db;
    private $table = 'users';

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Registrar un nuevo usuario
     * @param string $username Nombre de usuario
     * @param string $password Contraseña (será hasheada)
     * @param string $role Rol del usuario (empleado o admin)
     * @return array Resultado de la operación
     */
    public function register($username, $password, $role = 'empleado') {
        try {
            // Verificar si el usuario ya existe
            $checkStmt = $this->db->prepare("SELECT id FROM {$this->table} WHERE username = ?");
            $checkStmt->execute([$username]);
            
            if ($checkStmt->fetch()) {
                return [
                    'success' => false,
                    'message' => 'El nombre de usuario ya está en uso'
                ];
            }

            // Hashear la contraseña
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            // Insertar nuevo usuario
            $stmt = $this->db->prepare(
                "INSERT INTO {$this->table} (username, password, role) VALUES (?, ?, ?)"
            );
            
            $result = $stmt->execute([$username, $hashedPassword, $role]);

            if ($result) {
                return [
                    'success' => true,
                    'message' => 'Usuario registrado exitosamente'
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Error al registrar el usuario'
                ];
            }
        } catch (PDOException $e) {
            error_log("Error en registro: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error en el servidor. Intente más tarde.'
            ];
        }
    }

    /**
     * Iniciar sesión
     * @param string $username Nombre de usuario
     * @param string $password Contraseña proporcionada
     * @return array Resultado de la autenticación
     */
    public function login($username, $password) {
        try {
            // Buscar usuario por nombre
            $stmt = $this->db->prepare(
                "SELECT id, username, password, role FROM {$this->table} WHERE username = ?"
            );
            $stmt->execute([$username]);
            
            $user = $stmt->fetch();

            if (!$user) {
                return [
                    'success' => false,
                    'message' => 'Usuario no encontrado'
                ];
            }

            // Verificar contraseña
            if (!password_verify($password, $user['password'])) {
                return [
                    'success' => false,
                    'message' => 'Contraseña incorrecta'
                ];
            }

            // Establecer variables de sesión
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['logged_in'] = true;

            return [
                'success' => true,
                'message' => 'Inicio de sesión exitoso',
                'user' => [
                    'id' => $user['id'],
                    'username' => $user['username'],
                    'role' => $user['role']
                ]
            ];
        } catch (PDOException $e) {
            error_log("Error en login: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error en el servidor. Intente más tarde.'
            ];
        }
    }

    /**
     * Cerrar sesión
     */
    public function logout() {
        // Destruir todas las variables de sesión
        $_SESSION = array();
        
        // Destruir la cookie de sesión
        if (isset($_COOKIE[session_name()])) {
            setcookie(session_name(), '', time() - 3600, '/');
        }
        
        // Destruir la sesión
        session_destroy();
    }

    /**
     * Verificar si el usuario está autenticado
     * @return bool
     */
    public function isLoggedIn() {
        return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
    }

    /**
     * Verificar si el usuario es administrador
     * @return bool
     */
    public function isAdmin() {
        return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
    }

    /**
     * Obtener datos del usuario actual
     * @return array|null
     */
    public function getCurrentUser() {
        if (!$this->isLoggedIn()) {
            return null;
        }

        try {
            $stmt = $this->db->prepare(
                "SELECT id, username, role, created_at FROM {$this->table} WHERE id = ?"
            );
            $stmt->execute([$_SESSION['user_id']]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Error obteniendo usuario: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Obtener todos los usuarios (solo admin)
     * @return array
     */
    public function getAllUsers() {
        if (!$this->isAdmin()) {
            return [];
        }

        try {
            $stmt = $this->db->query(
                "SELECT id, username, role, created_at FROM {$this->table} ORDER BY created_at DESC"
            );
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Error obteniendo usuarios: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Actualizar usuario
     * @param int $id ID del usuario
     * @param array $data Datos a actualizar
     * @return array Resultado de la operación
     */
    public function update($id, $data) {
        if (!$this->isAdmin()) {
            return [
                'success' => false,
                'message' => 'No tiene permisos para realizar esta acción'
            ];
        }

        try {
            $fields = [];
            $values = [];

            if (isset($data['username'])) {
                $fields[] = "username = ?";
                $values[] = htmlspecialchars($data['username']);
            }

            if (isset($data['password']) && !empty($data['password'])) {
                $fields[] = "password = ?";
                $values[] = password_hash($data['password'], PASSWORD_DEFAULT);
            }

            if (isset($data['role'])) {
                $fields[] = "role = ?";
                $values[] = $data['role'];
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
                'message' => $result ? 'Usuario actualizado exitosamente' : 'Error al actualizar usuario'
            ];
        } catch (PDOException $e) {
            error_log("Error actualizando usuario: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error en el servidor'
            ];
        }
    }

    /**
     * Eliminar usuario
     * @param int $id ID del usuario
     * @return array Resultado de la operación
     */
    public function delete($id) {
        if (!$this->isAdmin()) {
            return [
                'success' => false,
                'message' => 'No tiene permisos para realizar esta acción'
            ];
        }

        // No permitir eliminarse a sí mismo
        if ($id == $_SESSION['user_id']) {
            return [
                'success' => false,
                'message' => 'No puede eliminar su propia cuenta'
            ];
        }

        try {
            $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE id = ?");
            $result = $stmt->execute([$id]);

            return [
                'success' => $result,
                'message' => $result ? 'Usuario eliminado exitosamente' : 'Error al eliminar usuario'
            ];
        } catch (PDOException $e) {
            error_log("Error eliminando usuario: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error en el servidor'
            ];
        }
    }

    /**
     * Obtener usuario por ID
     * @param int $id ID del usuario
     * @return array|null
     */
    public function getById($id) {
        try {
            $stmt = $this->db->prepare(
                "SELECT id, username, role, created_at FROM {$this->table} WHERE id = ?"
            );
            $stmt->execute([$id]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Error obteniendo usuario: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Contar total de usuarios
     * @return int
     */
    public function count() {
        try {
            $stmt = $this->db->query("SELECT COUNT(*) as total FROM {$this->table}");
            $result = $stmt->fetch();
            return (int)$result['total'];
        } catch (PDOException $e) {
            error_log("Error contando usuarios: " . $e->getMessage());
            return 0;
        }
    }
}