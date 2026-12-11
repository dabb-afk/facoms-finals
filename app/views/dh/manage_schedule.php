<?php
require_once __DIR__ . '/../../helpers/session_helper.php';
require_role('department_head');
require_once __DIR__ . '/../../models/ScheduleModel.php';
require_once __DIR__ . '/../../models/RoomModel.php';
require_once __DIR__ . '/../../models/FacultyModel.php';

$sm = new ScheduleModel();
$rm = new RoomModel();
$fm = new FacultyModel();

$schedules = $sm->getAll();
$rooms = $rm->getAll();
$faculties = $fm->getAll();
$error = $_GET['error'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Manage Schedule</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
*{box-sizing:border-box;margin:0;padding:0;}
body{
    font-family:"Poppins",sans-serif;
    background:#f4f7f9;
    color:#1e3557;
    padding:20px;
}
.header{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:24px;
}
.header h1{font-size:2rem;font-weight:700;}
.back-btn{
    color:#1e3557;
    text-decoration:none;
    font-weight:700;
    display:flex;
    align-items:center;
    gap:8px;
    transition:0.3s;
}
.back-btn:hover{color:#d9a24a;}

.create-btn-container{
    margin-bottom:24px;
    display:flex;
    justify-content:center;
}
.create-btn{
    padding:12px 24px;
    background:#d9a24a;
    color:#1e3557;
    border:none;
    border-radius:8px;
    font-weight:700;
    font-size:1rem;
    cursor:pointer;
    display:flex;
    align-items:center;
    gap:8px;
    transition:0.3s;
}
.create-btn:hover{
    background:#1e3557;
    color:#d9a24a;
}

.form-modal{
    display:none;
    position:fixed;
    top:0;
    left:0;
    width:100%;
    height:100%;
    background:rgba(0,0,0,0.5);
    z-index:1000;
    align-items:center;
    justify-content:center;
    padding:20px;
    overflow-y:auto;
}
.form-modal.active{display:flex;}
.form-card{
    background:#fff;
    border-radius:12px;
    padding:32px;
    max-width:600px;
    width:100%;
    max-height:90vh;
    overflow-y:auto;
    box-shadow:0 8px 32px rgba(0,0,0,0.2);
}
.form-card h2{
    margin-bottom:20px;
    color:#1e3557;
}
.form-group{
    margin-bottom:16px;
}
.form-group label{
    display:block;
    margin-bottom:6px;
    font-weight:600;
    color:#1e3557;
}
.form-group input,
.form-group select{
    width:100%;
    padding:10px 12px;
    border:1px solid #e5e7eb;
    border-radius:8px;
    font-family:"Poppins",sans-serif;
}
.form-actions{
    display:flex;
    gap:12px;
    margin-top:24px;
}
.form-actions button,
.form-actions a{
    flex:1;
    padding:10px;
    border:none;
    border-radius:8px;
    font-weight:700;
    cursor:pointer;
    text-align:center;
    text-decoration:none;
    transition:0.3s;
}
.btn-submit{background:#1e3557;color:#fff;}
.btn-submit:hover{background:#d9a24a;color:#1e3557;}
.btn-cancel{background:#e5e7eb;color:#1e3557;}
.btn-cancel:hover{background:#d1d5db;}

.error-msg{
    background:#fee;
    color:#c33;
    padding:12px 16px;
    border-radius:8px;
    margin-bottom:16px;
    border-left:4px solid #c33;
}

.schedules-header{
    margin-bottom:20px;
}
.schedules-header h2{
    color:#1e3557;
    display:flex;
    align-items:center;
    gap:10px;
}
.count-badge{
    background:#d9a24a;
    color:#1e3557;
    padding:4px 12px;
    border-radius:20px;
    font-size:0.9rem;
    font-weight:700;
}

.schedules-container{
    background:#fff;
    border-radius:12px;
    box-shadow:0 4px 12px rgba(21,56,79,0.08);
    overflow:hidden;
}
.schedule-table{
    width:100%;
    border-collapse:collapse;
}
.schedule-table thead th{
    background:#1e3557;
    color:#fff;
    padding:14px;
    text-align:left;
    font-weight:700;
    border-bottom:2px solid #0d3b66;
}
.schedule-table tbody td{
    padding:14px;
    border-bottom:1px solid #f0f0f0;
}
.schedule-table tbody tr:hover{
    background:#f9fafb;
}
.schedule-table tbody tr:last-child td{
    border-bottom:none;
}

.schedule-info{
    color:#1e3557;
    font-weight:600;
}
.schedule-time{
    color:#6b7280;
    font-size:0.95rem;
}
.schedule-room{
    background:#f0f4f8;
    display:inline-block;
    padding:4px 8px;
    border-radius:4px;
    font-size:0.9rem;
    font-weight:600;
}
.schedule-faculty{
    color:#6b7280;
    font-size:0.95rem;
}

.action-link{
    color:#1e3557;
    text-decoration:none;
    font-weight:700;
    cursor:pointer;
    transition:0.3s;
}
.action-link:hover{color:#d9a24a;}
.action-link-danger{color:#e74c3c;}
.action-link-danger:hover{color:#c0392b;}

.no-schedules{
    text-align:center;
    padding:40px 20px;
    color:#6b7280;
    font-size:1.1rem;
}

@media (max-width:768px){
    body{padding:12px;}
    .header{flex-direction:column;align-items:flex-start;gap:12px;margin-bottom:16px;}
    .header h1{font-size:1.5rem;}
    .back-btn{font-size:0.9rem;}
    .create-btn-container{margin-bottom:16px;}
    .create-btn{padding:10px 14px;font-size:0.9rem;width:100%;justify-content:center;}
    .form-card{padding:20px;max-width:90vw;}
    .form-card h2{font-size:1.1rem;}
    .form-group label{font-size:0.95rem;}
    .form-group input,.form-group select{font-size:0.9rem;padding:10px;}
    .form-actions{gap:8px;}
    .form-actions button,.form-actions a{padding:10px;font-size:0.85rem;}
    .schedules-header{margin-bottom:16px;}
    .schedules-header h2{font-size:1.1rem;}
    .count-badge{font-size:0.8rem;padding:4px 8px;}
    .schedule-table{font-size:0.75rem;}
    .schedule-table thead th{padding:8px 4px;font-size:0.7rem;}
    .schedule-table tbody td{padding:8px 4px;font-size:0.75rem;}
    .schedule-info{font-size:0.85rem;font-weight:600;}
    .schedule-time,.schedule-faculty{font-size:0.75rem;}
    .schedule-room{font-size:0.7rem;padding:2px 4px;}
    .action-link{font-size:0.75rem;padding:4px 6px;}
    .no-schedules{font-size:0.9rem;padding:20px 12px;}
}
</style>
<script>
function openCreateForm(){
    document.getElementById('createModal').classList.add('active');
}
function closeModal(){
    document.getElementById('createModal').classList.remove('active');
}
function confirmAndSubmit(){
    const form = document.getElementById('scheduleForm');
    const data = {
        academic_period: form.academic_period.value,
        course_code: form.course_code.value,
        course_title: form.course_title.value,
        room: form.room_id.options[form.room_id.selectedIndex].text,
        time_start: form.time_start.value,
        time_end: form.time_end.value,
        day: form.day.value,
        faculty: form.faculty_id.options[form.faculty_id.selectedIndex].text
    };
    const msg = `Please confirm schedule:\n\nPeriod: ${data.academic_period}\nCourse: ${data.course_code} - ${data.course_title}\nRoom: ${data.room}\nDay: ${data.day}\nTime: ${data.time_start} - ${data.time_end}\nFaculty: ${data.faculty}`;
    if(!confirm(msg)) return false;
    form.submit();
}
function confirmDelete(scheduleId){
    if(confirm('Are you sure you want to delete this schedule?')){
        window.location.href = '/facoms/app/controllers/ScheduleController.php?action=delete&id=' + scheduleId;
    }
}
window.addEventListener('click', function(event){
    let modal = document.getElementById('createModal');
    if(event.target === modal) closeModal();
});
</script>
</head>
<body>
<div class="header">
    <h1>Manage Schedule</h1>
    <a href="/facoms/app/views/dh/dashboard.php" class="back-btn">
        <i class="fa-solid fa-arrow-left"></i> Back to Dashboard
    </a>
</div>

<!-- Existing Schedules Section -->
<div class="schedules-header">
    <h2>
        <i class="fa-solid fa-calendar-days"></i> Existing Schedules
        <span class="count-badge"><?php echo count($schedules); ?></span>
    </h2>
</div>

<?php if (empty($schedules)): ?>
    <div class="no-schedules">
        <i class="fa-solid fa-inbox" style="font-size:2rem;margin-bottom:10px;"></i>
        <p>No schedules found yet.</p>
    </div>
<?php else: ?>
    <div class="schedules-container">
        <table class="schedule-table">
            <thead>
                <tr>
                    <th>Period</th>
                    <th>Course</th>
                    <th>Room</th>
                    <th>Day & Time</th>
                    <th>Faculty</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($schedules as $s): ?>
                    <tr>
                        <td>
                            <div class="schedule-info"><?php echo htmlspecialchars($s['academic_period']); ?></div>
                        </td>
                        <td>
                            <div class="schedule-info"><?php echo htmlspecialchars($s['course_code']); ?></div>
                            <div class="schedule-time"><?php echo htmlspecialchars($s['course_title']); ?></div>
                        </td>
                        <td>
                            <span class="schedule-room"><?php echo htmlspecialchars($s['building'] . ' ' . $s['room_number']); ?></span>
                        </td>
                        <td>
                            <div class="schedule-info"><?php echo htmlspecialchars($s['day']); ?></div>
                            <div class="schedule-time"><?php echo htmlspecialchars($s['time_start'] . ' - ' . $s['time_end']); ?></div>
                        </td>
                        <td>
                            <div class="schedule-faculty"><?php echo htmlspecialchars($s['first_name'] . ' ' . $s['last_name']); ?></div>
                        </td>
                        <td>
                            <a class="action-link action-link-danger" onclick="confirmDelete(<?php echo intval($s['id']); ?>)">
                                <i class="fa-solid fa-trash"></i> Delete
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<!-- Create Schedule Button -->
<div class="create-btn-container" style="margin-top:32px;">
    <button class="create-btn" onclick="openCreateForm()">
        <i class="fa-solid fa-plus"></i> Create New Schedule
    </button>
</div>

<!-- Create Schedule Modal -->
<div class="form-modal" id="createModal">
    <div class="form-card">
        <h2>Create New Schedule</h2>
        
        <?php if ($error): ?>
            <div class="error-msg"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <form id="scheduleForm" method="POST" action="/facoms/app/controllers/ScheduleController.php?action=add">
            <div class="form-group">
                <label>Academic Period *</label>
                <input type="text" name="academic_period" placeholder="2nd Semester, 2025 - 2026" required />
            </div>

            <div class="form-group">
                <label>Course Code *</label>
                <input type="text" name="course_code" placeholder="e.g., CS101" required />
            </div>

            <div class="form-group">
                <label>Course Title *</label>
                <input type="text" name="course_title" placeholder="e.g., Introduction to Computer Science" required />
            </div>

            <div class="form-group">
                <label>Room *</label>
                <select name="room_id" required>
                    <option value="">-- select room --</option>
                    <?php foreach($rooms as $r): ?>
                        <option value="<?php echo intval($r['id']); ?>"><?php echo htmlspecialchars($r['building'].' '.$r['room_number']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Time Start *</label>
                <input type="time" name="time_start" required />
            </div>

            <div class="form-group">
                <label>Time End *</label>
                <input type="time" name="time_end" required />
            </div>

            <div class="form-group">
                <label>Day *</label>
                <select name="day" required>
                    <option>Monday</option>
                    <option>Tuesday</option>
                    <option>Wednesday</option>
                    <option>Thursday</option>
                    <option>Friday</option>
                    <option>Saturday</option>
                </select>
            </div>

            <div class="form-group">
                <label>Program</label>
                <input type="text" name="program" placeholder="e.g., BS Computer Science" />
            </div>

            <div class="form-group">
                <label>Year Level</label>
                <input type="text" name="year_level" placeholder="e.g., 2nd Year" />
            </div>

            <div class="form-group">
                <label>Section</label>
                <input type="text" name="section" placeholder="e.g., A, B, C" />
            </div>

            <div class="form-group">
                <label>Faculty *</label>
                <select name="faculty_id" required>
                    <option value="">-- select faculty --</option>
                    <?php foreach($faculties as $f): ?>
                        <option value="<?php echo intval($f['id']); ?>"><?php echo htmlspecialchars($f['first_name'].' '.$f['last_name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-actions">
                <button type="button" onclick="confirmAndSubmit()" class="btn-submit">Create Schedule</button>
                <a class="btn-cancel" onclick="closeModal();">Cancel</a>
            </div>
        </form>
    </div>
</div>

</body>
</html>