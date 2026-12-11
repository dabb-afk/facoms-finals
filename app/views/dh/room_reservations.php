<?php
require_once __DIR__ . '/../../helpers/session_helper.php';
require_role('department_head');
require_once __DIR__ . '/../../models/ReservationModel.php';

$rm = new ReservationModel();
$reservations = $rm->getAll('Waiting'); // pending
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Room Reservations</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
:root{
    --navy:#1e3557;
    --mustard:#d9a24a;
    --bg:#f4f7f9;
    --card:#fff;
    --muted:#6b7280;
    --success:#2fa14a;
    --danger:#dc3545;
    --shadow:0 4px 12px rgba(21,56,79,0.08);
}
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:"Poppins",sans-serif;background:var(--bg);color:var(--navy)}
.wrap{max-width:1100px;margin:0 auto;padding:20px}
header{
    background:var(--navy);
    color:#fff;
    padding:22px;
    border-radius:12px;
    margin-bottom:24px;
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:16px;
}
header h1{font-size:1.8rem;font-weight:700}
.back-btn{color:#fff;text-decoration:none;font-weight:700;display:flex;align-items:center;gap:8px;transition:0.3s;background:rgba(255,255,255,0.1);padding:8px 12px;border-radius:8px}
.back-btn:hover{background:var(--mustard);color:var(--navy)}
.card{background:var(--card);padding:20px;border-radius:12px;box-shadow:var(--shadow);margin-bottom:24px}
.card h3{color:var(--navy);margin-bottom:16px;font-size:1.1rem}
.count-badge{background:var(--mustard);color:var(--navy);padding:6px 12px;border-radius:20px;font-weight:700;font-size:0.9rem}
.table{width:100%;border-collapse:collapse}
thead th{
    background:var(--navy);
    color:#fff;
    padding:12px;
    text-align:left;
    font-weight:700;
}
tbody td{
    padding:12px;
    border-bottom:1px solid #f0f0f0;
    vertical-align:middle;
}
tbody tr:hover{background:#f9fafb}
.faculty-name{font-weight:700;color:var(--navy)}
.room-info{color:var(--muted);font-size:0.95rem}
.btn{padding:8px 14px;border-radius:8px;border:none;cursor:pointer;font-weight:700;font-size:0.9rem;text-decoration:none;text-align:center;transition:0.3s;display:inline-flex;align-items:center;gap:6px}
.btn-approve{background:var(--success);color:#fff}
.btn-approve:hover{background:#238636}
.btn-decline{background:var(--danger);color:#fff}
.btn-decline:hover{background:#c0392b}
.btn-group{display:flex;gap:8px;flex-wrap:wrap}
.no-data{text-align:center;padding:40px 20px;color:var(--muted)}
.table-responsive{overflow-x:auto;-webkit-overflow-scrolling:touch}
@media(max-width:768px){
    .wrap{padding:10px}
    header{
        flex-direction:column;
        align-items:flex-start;
        padding:14px;
        margin-bottom:16px;
        gap:10px;
        border-radius:8px;
    }
    header h1{font-size:1.2rem}
    .back-btn{font-size:0.85rem;padding:6px 10px}
    .card{padding:12px;margin-bottom:12px;border-radius:8px}
    .card h3{font-size:0.95rem;margin-bottom:10px}
    .count-badge{font-size:0.75rem;padding:4px 8px}
    .table{font-size:0.75rem}
    .table-responsive{overflow-x:auto;overflow-y:visible;max-height:60vh;-webkit-overflow-scrolling:touch}
    thead th{padding:8px 4px;font-size:0.7rem}
    tbody td{padding:8px 4px;font-size:0.75rem}
    .faculty-name{font-size:0.85rem}
    .room-info{font-size:0.75rem}
    .table th:nth-child(5),.table td:nth-child(5){display:none}
    .btn-group{flex-direction:column;width:100%;gap:6px}
    .btn{width:100%;padding:10px;font-size:0.8rem;display:flex;justify-content:center}
    .btn i{display:none}
    .no-data{padding:20px 12px;font-size:0.95rem}
    .no-data i{font-size:2rem}
}
</style>
</head>
<body>
<div class="wrap">
    <header>
        <h1><i class="fa-solid fa-calendar-check"></i> Room Reservation Requests</h1>
        <a href="/facoms/app/views/dh/dashboard.php" class="back-btn">
            <i class="fa-solid fa-arrow-left"></i> Back
        </a>
    </header>

    <div class="card">
        <h3>
            <i class="fa-solid fa-hourglass-end"></i> Pending Requests
            <span class="count-badge"><?php echo count($reservations); ?></span>
        </h3>

        <?php if (empty($reservations)): ?>
            <div class="no-data">
                <i class="fa-solid fa-check-circle" style="font-size:3rem;color:var(--success);margin-bottom:12px;display:block"></i>
                <p>No pending requests. All reservations are approved!</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Faculty</th>
                        <th>Room</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Reason</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($reservations as $r): ?>
                        <tr>
                            <td><span class="faculty-name"><?php echo htmlspecialchars($r['faculty_first'].' '.$r['faculty_last']); ?></span></td>
                            <td><span class="room-info"><?php echo htmlspecialchars($r['building'].' '.$r['room_number']); ?></span></td>
                            <td><?php echo htmlspecialchars($r['date']); ?></td>
                            <td><span class="room-info"><?php echo htmlspecialchars($r['time_start'].' - '.$r['time_end']); ?></span></td>
                            <td><?php echo htmlspecialchars($r['reason']); ?></td>
                            <td>
                                <div class="btn-group">
                                    <a class="btn btn-approve" href="/facoms/app/controllers/ReservationController.php?action=approve&id=<?php echo intval($r['id']); ?>" onclick="return confirm('Approve this reservation?')">
                                        <i class="fa-solid fa-check"></i> Approve
                                    </a>
                                    <a class="btn btn-decline" href="/facoms/app/controllers/ReservationController.php?action=decline&id=<?php echo intval($r['id']); ?>" onclick="return confirm('Decline this reservation?')">
                                        <i class="fa-solid fa-times"></i> Decline
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>