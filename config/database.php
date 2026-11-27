<?php
/**
 * Clase Database con patrón Singleton para una única conexión segura.
 */
class Database {
    private static $instance = null;
    private $pdo;
    
    // Cargar credenciales desde variables de entorno con valores por defecto
    private $host;
    private $db_name;
    private $username;
    private $password;
    private $charset = 'utf8mb4';

    private function __construct() {
        // Cargar variables de entorno con valores por defecto
        $this->host = $_ENV['DB_HOST'] ?? 'localhost';
        $this->db_name = $_ENV['DB_NAME'] ?? 'cin';
        $this->username = $_ENV['DB_USER'] ?? 'root';
        $this->password = $_ENV['DB_PASS'] ?? '';
        
        $this->connect();
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function connect() {
        $dsn = "mysql:host={$this->host};dbname={$this->db_name};charset={$this->charset}";
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            // Añadir timeout para evitar conexiones colgadas
            PDO::ATTR_TIMEOUT            => 10,
            // Configurar para manejar caracteres especiales
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_general_ci"
        ];

        try {
            $this->pdo = new PDO($dsn, $this->username, $this->password, $options);
        } catch (PDOException $e) {
            // Registrar error detallado
            error_log("Error de conexión a la base de datos: " . $e->getMessage());
            
            // Obtener entorno de forma segura con valor por defecto
            $app_env = $_ENV['APP_ENV'] ?? 'development';
            
            // No mostrar detalles de la conexión en producción
            if ($app_env === 'production') {
                throw new Exception("Error de conexión a la base de datos. Por favor contacte al administrador.");
            } else {
                // En desarrollo, mostrar información útil para depurar
                throw new Exception("Error de conexión: " . $e->getMessage() . 
                                     "<br>Host: {$this->host}<br>Base de datos: {$this->db_name}<br>Usuario: {$this->username}");
            }
        }
    }

    public function getConnection() {
        // Verificar si la conexión sigue activa
        try {
            $this->pdo->query("SELECT 1");
        } catch (PDOException $e) {
            // Registrar error de reconexión
            error_log("Error en la conexión, intentando reconectar: " . $e->getMessage());
            // Reconectar si la conexión se perdió
            $this->connect();
        }
        return $this->pdo;
    }

    // Prevenir clonación
    private function __clone() {}
    public function __wakeup() {
        throw new Exception("Cannot unserialize singleton");
    }
}
?>