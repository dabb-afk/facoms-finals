<?php
// Lightweight controller to handle forgot password requests
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/NotificationModel.php';
require_once __DIR__ . '/../models/UserModel.php';

$action = $_GET['action'] ?? '';

if ($action === 'request_reset') {
    // accept POST
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => 'Invalid request']);
        exit;
    }

    $username = trim($_POST['username'] ?? '');
    if (!$username) {
        echo json_encode(['ok' => false, 'message' => 'Username is required']);
        exit;
    }

    $db = new Database();
    $conn = $db->getConnection();

    // find user
    $stmt = $conn->prepare("SELECT * FROM users WHERE username = :u LIMIT 1");
    $stmt->execute([':u' => $username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // create notification for department heads regardless of user existence to avoid enumeration
    $nm = new NotificationModel();

    $title = 'Password Reset Request';
    if ($user) {
        $message = "User {$user['first_name']} {$user['last_name']} (username: {$user['username']}) requested a password reset.";
    } else {
        $message = "A user with username '{$username}' requested a password reset.";
    }

    // notify all department heads
    $um = new UserModel();
    $dheads = $um->getDepartmentHeads();
    foreach ($dheads as $dh) {
        $nm->createNotification($dh['id'], $title, $message, '/facoms/app/views/dh/manage_faculty.php');
    }

    echo json_encode(['ok' => true, 'message' => 'Password reset request sent. Department Head will handle this.']);
    exit;
}

echo json_encode(['ok' => false, 'message' => 'Invalid action']);
exit;
