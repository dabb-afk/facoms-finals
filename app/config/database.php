<?php
if (!date_default_timezone_get() || date_default_timezone_get() === 'UTC') {
    date_default_timezone_set('Asia/Manila');
}

class Database {
    private $host = "localhost";
    private $db_name = "faculty_companion_db";
    private $username = "root";
    private $password = "";
    private $conn;

    public function getConnection() {
        $this->conn = null;
        try {
            $this->conn = new PDO(
                "mysql:host={$this->host};dbname={$this->db_name};charset=utf8mb4",
                $this->username,
                $this->password,
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
            );
            // Set timezone for MySQL session to ensure consistent time handling
            $this->conn->exec("SET SESSION time_zone = '+08:00'");
        } catch (PDOException $e) {
            die("Database connection failed: " . $e->getMessage());
        }
        return $this->conn;
    }
}
?>