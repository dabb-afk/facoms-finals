<?php
session_start();
if (!isset($_SESSION['id']) || $_SESSION['role'] !== 'department_head') {
    header("Location: /facoms/index.php");
    exit;
}

require_once __DIR__ . '/../../controllers/QRController.php';
require_once __DIR__ . '/../../models/RoomModel.php';

$qrController = new QRController();
$roomModel = new RoomModel();

$rooms = $roomModel->getAllRooms();
$message = '';
$messageType = '';
$qrInfo = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['room_id'])) {
    $result = $qrController->generateQRCode($_POST['room_id']);
    
    if ($result['status'] === 'success') {
        $messageType = 'success';
        $message = $result['message'];
        $qrInfo = $result['qr_info'];
    } else {
        $messageType = 'error';
        $message = $result['message'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Generate QR Codes - Faculty Companion</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f4f7f9;
        }
        .container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 20px;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            background-color: white;
            padding: 15px 20px;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .back-btn {
            background-color: #0056b3;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
        }
        .content {
            display: flex;
            gap: 20px;
        }
        .room-list {
            flex: 1;
            background-color: white;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .qr-display {
            flex: 1;
            background-color: white;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            text-align: center;
        }
        .room-item {
            padding: 10px;
            border-bottom: 1px solid #eee;
            cursor: pointer;
        }
        .room-item:hover {
            background-color: #f5f5f5;
        }
        .room-item form {
            margin: 0;
        }
        .room-item button {
            background-color: #0056b3;
            color: white;
            border: none;
            padding: 5px 10px;
            border-radius: 4px;
            cursor: pointer;
            width: 100%;
        }
        .qr-code {
            margin: 20px auto;
            max-width: 200px;
        }
        .qr-value {
            word-break: break-all;
            background-color: #f5f5f5;
            padding: 10px;
            border-radius: 4px;
            margin-top: 20px;
        }
        .message {
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
        }
        .success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .print-btn {
            background-color: #28a745;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 4px;
            cursor: pointer;
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Generate QR Codes</h1>
            <a href="/facoms/app/views/dh/dashboard.php" class="back-btn">Back to Dashboard</a>
        </div>
        
        <?php if (!empty($message)): ?>
            <div class="message <?php echo $messageType; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>
        
        <div class="content">
            <div class="room-list">
                <h2>Select a Room</h2>
                <?php if (count($rooms) > 0): ?>
                    <?php foreach ($rooms as $room): ?>
                        <div class="room-item">
                            <form method="POST" action="">
                                <input type="hidden" name="room_id" value="<?php echo $room['id']; ?>">
                                <button type="submit">
                                    <?php echo $room['building'] . ' - Room ' . $room['room_number']; ?>
                                </button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>No rooms available. Please add rooms first.</p>
                <?php endif; ?>
            </div>
            
            <div class="qr-display">
                <h2>QR Code</h2>
                <?php if ($qrInfo): ?>
                    <div class="qr-code">
                        <!-- Using Google Charts API to generate QR code image -->
                        <img 
  src="https://chart.googleapis.com/chart?chs=300x300&cht=qr&chl=<?php echo urlencode($r['qr_image']); ?>" 
  alt="QR">

                    </div>
                    <div class="qr-value">
                        <p><strong>QR Value:</strong> <?php echo $qrInfo['qr_value']; ?></p>
                    </div>
                    <button class="print-btn" onclick="window.print()">Print QR Code</button>
                <?php else: ?>
                    <p>Select a room to generate its QR code.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>