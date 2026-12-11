<?php
require_once __DIR__ . '/../config/database.php';

class RoomModel {
    private $conn;

    public function __construct() {
        $db = new Database();
        $this->conn = $db->getConnection();
    }

    public function getAll() {
        $sql = "SELECT * FROM rooms ORDER BY created_at DESC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById($id) {
        $sql = "SELECT * FROM rooms WHERE id=:id LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':id'=>$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function addRoom($building, $room_number, $capacity=0) {
        $sql = "INSERT INTO rooms (building, room_number, capacity, created_at)
                VALUES (:b, :r, :c, NOW())";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            ':b'=>$building,
            ':r'=>$room_number,
            ':c'=>$capacity
        ]);
        return $this->conn->lastInsertId();
    }

    public function updateRoom($id, $building, $room_number, $capacity=0) {
        $sql = "UPDATE rooms
                SET building=:b, room_number=:r, capacity=:c
                WHERE id=:id";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            ':b'=>$building,
            ':r'=>$room_number,
            ':c'=>$capacity,
            ':id'=>$id
        ]);
    }

    public function deleteRoom($id) {
        $sql = "DELETE FROM rooms WHERE id=:id";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([':id'=>$id]);
    }

    public function updateQRImage($id, $path) {
        $stmt = $this->conn->prepare(
            "UPDATE rooms SET qr_image = :qr WHERE id = :id"
        );
        return $stmt->execute([
            ':qr' => $path,
            ':id' => $id
        ]);
    }
}
