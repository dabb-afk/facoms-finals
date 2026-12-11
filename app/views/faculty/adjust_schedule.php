<?php
session_start();
require_once __DIR__ . '/../../helpers/session_helper.php';
require_role('faculty');

require_once __DIR__ . '/../../models/UserModel.php';
$um = new UserModel();
$faculty = $um->getById(current_user_id());
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Adjust Schedule (Leave Request)</title>
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root{
            --navy:#15384f;
            --mustard:#d9a24a;
            --bg:#f7f5ea;
            --card:#fff;
            --muted:#6b7280;
            --shadow:0 8px 24px rgba(21,56,79,0.06);
        }
        *{box-sizing:border-box}
        body{font-family:"Poppins",sans-serif;background:var(--bg);margin:0;color:var(--navy)}
        .wrap{max-width:820px;margin:30px auto;padding:18px}
        header.app-header{background:var(--navy);color:#fff;padding:20px;border-radius:12px;display:flex;align-items:center;justify-content:space-between}
        .title{font-weight:700;font-size:1.1rem}
        .card{background:var(--card);padding:18px;border-radius:12px;box-shadow:var(--shadow);margin-top:18px}
        label{display:block;margin-top:12px;font-weight:600}
        input, select, textarea {width:100%;padding:10px;margin-top:6px;border-radius:8px;border:1px solid #e6e9ef;font-size:0.95rem}
        .actions{margin-top:16px;display:flex;gap:10px;justify-content:flex-start}
        .btn{padding:10px 14px;border-radius:10px;border:none;color:var(--navy);background:var(--mustard);font-weight:700;cursor:pointer}
        .btn.secondary{background:#e6eef8;color:var(--navy);border:1px solid rgba(21,56,79,0.06)}
        @media (max-width:720px){
            .actions{flex-direction:column;align-items:stretch}
        }
    </style>
</head>
<body>
<div class="wrap">
    <header class="app-header">
        <div>
            <div class="title">Adjust Schedule — Leave Request</div>
            <div style="font-size:0.95rem;color:rgba(255,255,255,0.9)">Faculty: <?php echo htmlspecialchars($faculty['first_name'] . ' ' . $faculty['last_name']); ?></div>
        </div>
    </header>

    <div class="card">
        <form method="POST" action="/facoms/app/controllers/FacultyController.php?action=submit_leave">
            <label>Type of Leave</label>
            <select name="leave_type" required>
                <option value="">-- Select leave type --</option>
                <option value="Vacation">Vacation</option>
                <option value="Sick Leave">Sick Leave</option>
                <option value="Maternity">Maternity</option>
                <option value="Professional Development">Professional Development</option>
                <option value="Other">Other</option>
            </select>

            <label>Reason</label>
            <textarea name="reason" rows="4" required></textarea>

            <label>Start Date</label>
            <input type="date" name="start_date" required>

            <label>End Date</label>
            <input type="date" name="end_date" required>

            <div class="actions">
                <button type="submit" class="btn">Submit</button>
                <a href="/facoms/app/views/faculty/dashboard.php" class="btn secondary" style="text-decoration:none;display:inline-flex;align-items:center;justify-content:center">Back</a>
            </div>
        </form>
    </div>
</div>
</body>
</html>
