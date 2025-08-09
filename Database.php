<?php

require_once 'env.php';

class Database
{
    protected $conn;

    public function __construct()
    {
        loadEnv();
    }

    public function getConnection()
    {
        $this->conn = null;

        try {
            // Use default values if environment variables are not set
            $host = $_ENV['DB_HOST'] ?? '127.0.0.1';
            $dbname = $_ENV['DB_NAME'] ?? 'php2025';
            $user = $_ENV['DB_USER'] ?? 'root';
            $pass = $_ENV['DB_PASS'] ?? '';
            
            $this->conn = new PDO(
                "mysql:host=" . $host . ";dbname=" . $dbname,
                $user,
                $pass
            );
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch (PDOException $exception) {
            echo "Connection error: " . $exception->getMessage();
        }

        return $this->conn;
    }
}