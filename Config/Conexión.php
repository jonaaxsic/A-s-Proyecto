<?php

/**
 * Configuración de conexión a la base de datos
 * STGO Joven - Sistema de gestión
 */

class Database
{
    private $host = "localhost";
    private $db_name = "stgo_joven_db";
    private $username = "root";
    private $password = "";
    private $charset = "utf8mb4";
    public $conn;

    // Obtener la conexión a la base de datos
    public function getConnection()
    {
        $this->conn = null;

        try {
            $dsn = "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=" . $this->charset;
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];

            $this->conn = new PDO($dsn, $this->username, $this->password, $options);
        } catch (PDOException $exception) {
            // No exponer errores en pantalla. Registrar para debugging y devolver null.
            error_log("Error de conexión PDO: " . $exception->getMessage());
            $this->conn = null;
        }

        return $this->conn;
    }
}

// Función helper para obtener la conexión
function getDB()
{
    $database = new Database();
    return $database->getConnection();
}
