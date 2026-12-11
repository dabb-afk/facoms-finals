<?php

require_once __DIR__ . '/../config/database.php';

class QRModel
{
    private $conn;

    public function __construct()
    {
        $db = new Database();
        $this->conn = $db->getConnection();
    }

    /**
     * (Optional future use)
     * Save QR info if you want QR history
     */
    public function updateQRImage($id, $value) {
    $stmt = $this->conn->prepare(
        "UPDATE rooms SET qr_image = :qr WHERE id = :id"
    );
    return $stmt->execute([
        ':qr' => $value,
        ':id' => $id
    ]);
}

    public function saveQR($room_id, $qr_value)
    {
        $stmt = $this->conn->prepare(
            "INSERT INTO qr_codes (room_id, qr_value, created_at)
             VALUES (:room_id, :qr_value, NOW())"
        );

        return $stmt->execute([
            ':room_id' => $room_id,
            ':qr_value' => $qr_value
        ]);
    }
}
