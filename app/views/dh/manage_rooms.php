<?php
require_once __DIR__ . '/../../helpers/session_helper.php';
require_role('department_head');
require_once __DIR__ . '/../../models/RoomModel.php';
$rm = new RoomModel();
$rooms = $rm->getAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Manage Rooms</title>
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

.actions-bar{
    background:#fff;
    padding:18px;
    border-radius:12px;
    box-shadow:0 4px 12px rgba(21,56,79,0.08);
    margin-bottom:24px;
    display:flex;
    gap:12px;
    align-items:center;
    flex-wrap:wrap;
}
.add-btn{
    padding:10px 20px;
    background:#d9a24a;
    color:#1e3557;
    border:none;
    border-radius:8px;
    cursor:pointer;
    font-weight:700;
    display:flex;
    align-items:center;
    gap:8px;
    transition:0.3s;
}
.add-btn:hover{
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
}
.form-modal.active{display:flex;}
.form-card{
    background:#fff;
    border-radius:12px;
    padding:32px;
    max-width:450px;
    width:100%;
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
.form-group input{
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

.rooms-grid{
    display:grid;
    grid-template-columns:repeat(auto-fill,minmax(280px,1fr));
    gap:20px;
    margin-top:24px;
}
.room-card{
    background:#fff;
    border-radius:12px;
    overflow:hidden;
    box-shadow:0 4px 12px rgba(21,56,79,0.08);
    transition:0.3s;
    display:flex;
    flex-direction:column;
}
.room-card:hover{
    box-shadow:0 8px 24px rgba(21,56,79,0.12);
    transform:translateY(-4px);
}
.room-header{
    background:linear-gradient(135deg,#1e3557 0%,#2a4a6f 100%);
    color:#fff;
    padding:20px;
    display:flex;
    justify-content:space-between;
    align-items:flex-start;
}
.room-location{
    font-size:1.4rem;
    font-weight:700;
}
.room-building{
    font-size:0.9rem;
    color:rgba(255,255,255,0.9);
    margin-top:4px;
}
.room-badge{
    background:rgba(255,255,255,0.2);
    padding:4px 10px;
    border-radius:6px;
    font-size:0.8rem;
    font-weight:600;
}
.room-body{
    padding:18px;
    flex:1;
    display:flex;
    flex-direction:column;
}
.room-detail{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:12px;
    padding-bottom:12px;
    border-bottom:1px solid #f0f0f0;
}
.room-detail-label{
    color:#6b7280;
    font-size:0.9rem;
    font-weight:600;
}
.room-detail-value{
    color:#1e3557;
    font-size:1rem;
    font-weight:700;
}
.room-actions{
    display:flex;
    gap:8px;
    margin-top:auto;
}
.action-btn{
    flex:1;
    padding:8px 12px;
    background:#1e3557;
    color:#fff;
    border:none;
    border-radius:6px;
    cursor:pointer;
    font-weight:600;
    font-size:0.85rem;
    text-decoration:none;
    text-align:center;
    transition:0.3s;
    display:flex;
    align-items:center;
    justify-content:center;
    gap:4px;
}
.action-btn:hover{
    background:#d9a24a;
    color:#1e3557;
}
.action-btn-danger{
    background:#e74c3c;
}
.action-btn-danger:hover{
    background:#c0392b;
    color:#fff;
}

.qr-modal{
    display:none;
    position:fixed;
    top:0;
    left:0;
    width:100%;
    height:100%;
    background:rgba(0,0,0,0.5);
    z-index:2000;
    align-items:center;
    justify-content:center;
    padding:20px;
}
.qr-modal.active{display:flex;}
.qr-content{
    background:#fff;
    border-radius:12px;
    padding:32px;
    max-width:400px;
    width:100%;
    text-align:center;
}
.qr-content h2{
    margin-bottom:20px;
    color:#1e3557;
}
.qr-image{
    width:100%;
    border-radius:8px;
    margin-bottom:20px;
}
.qr-actions{
    display:flex;
    gap:12px;
}
.qr-actions a{
    flex:1;
    padding:10px;
    background:#1e3557;
    color:#fff;
    text-decoration:none;
    border-radius:8px;
    font-weight:700;
    text-align:center;
    transition:0.3s;
}
.qr-actions a:hover{
    background:#d9a24a;
    color:#1e3557;
}

.rooms-header{
    margin-bottom:20px;
}
.rooms-header h2{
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

.no-rooms{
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
    .actions-bar{flex-direction:column;padding:14px;}
    .add-btn{width:100%;justify-content:center;padding:10px 16px;font-size:0.9rem;}
    .form-card{padding:20px;max-width:90vw;}
    .form-card h2{font-size:1.1rem;}
    .form-group label{font-size:0.95rem;}
    .form-group input{font-size:0.9rem;padding:10px;}
    .form-actions{gap:8px;}
    .form-actions button,.form-actions a{padding:10px;font-size:0.85rem;}
    .rooms-grid{grid-template-columns:1fr;gap:16px;}
    .room-card{padding:14px;}
    .room-header{font-size:1rem;}
    .room-info{font-size:0.85rem;}
    .room-capacity,.room-floor{font-size:0.8rem;}
    .state-badge{font-size:0.8rem;padding:4px 8px;}
    .card-actions{flex-direction:column;}
    .card-actions a{width:100%;padding:10px;font-size:0.85rem;}
}
</style>
<script>
function openAddForm(){
    document.getElementById('addFormModal').classList.add('active');
}
function closeModal(){
    document.getElementById('addFormModal').classList.remove('active');
}
function showQR(roomId, building, room, qrImagePath){
    document.getElementById('qrRoomLabel').innerText = building + ' ' + room;
    document.getElementById('qrImage').src = '/facoms/' + qrImagePath;
    document.getElementById('qrDownloadLink').href = '/facoms/' + qrImagePath;
    document.getElementById('qrModal').classList.add('active');
}
function closeQRModal(){
    document.getElementById('qrModal').classList.remove('active');
}
function confirmDelete(roomId){
    if(confirm('Are you sure you want to delete this room?')){
        window.location.href = '/facoms/app/controllers/RoomController.php?action=delete&id=' + roomId;
    }
}
window.addEventListener('click', function(event){
    let addModal = document.getElementById('addFormModal');
    let qrModal = document.getElementById('qrModal');
    if(event.target === addModal) closeModal();
    if(event.target === qrModal) closeQRModal();
});
</script>
</head>
<body>
<div class="header">
    <h1>Manage Rooms</h1>
    <a href="/facoms/app/views/dh/dashboard.php" class="back-btn">
        <i class="fa-solid fa-arrow-left"></i> Back to Dashboard
    </a>
</div>

<div class="actions-bar">
    <button class="add-btn" onclick="openAddForm()">
        <i class="fa-solid fa-plus"></i> Add New Room
    </button>
</div>

<!-- Add Room Modal -->
<div class="form-modal" id="addFormModal">
    <div class="form-card">
        <h2>Add New Room</h2>
        <form method="POST" action="/facoms/app/controllers/RoomController.php?action=add">
            <div class="form-group">
                <label>Building Name *</label>
                <input type="text" name="building" placeholder="e.g., ICT, Science Block" required />
            </div>
            <div class="form-group">
                <label>Room Number *</label>
                <input type="text" name="room_number" placeholder="e.g., 102, 205" required />
            </div>
            <div class="form-group">
                <label>Capacity</label>
                <input type="number" name="capacity" value="0" placeholder="e.g., 50" />
            </div>
            <div class="form-actions">
                <button type="submit" class="btn-submit">Add Room</button>
                <a class="btn-cancel" onclick="closeModal();">Cancel</a>
            </div>
        </form>
    </div>
</div>

<!-- QR Modal -->
<div class="qr-modal" id="qrModal">
    <div class="qr-content">
        <h2 id="qrRoomLabel">Room QR Code</h2>
        <img id="qrImage" src="" alt="QR Code" class="qr-image" />
        <div class="qr-actions">
            <a id="qrDownloadLink" download="room-qr.png">
                <i class="fa-solid fa-download"></i> Download
            </a>
            <a onclick="closeQRModal();" style="background:#6b7280;cursor:pointer;">
                <i class="fa-solid fa-times"></i> Close
            </a>
        </div>
    </div>
</div>

<!-- Rooms List -->
<div class="rooms-header">
    <h2>
        <i class="fa-solid fa-door-open"></i> Existing Rooms
        <span class="count-badge"><?php echo count($rooms); ?></span>
    </h2>
</div>

<?php if (empty($rooms)): ?>
    <div class="no-rooms">
        <i class="fa-solid fa-inbox" style="font-size:2rem;margin-bottom:10px;"></i>
        <p>No rooms found. Add one to get started!</p>
    </div>
<?php else: ?>
    <div class="rooms-grid">
        <?php foreach($rooms as $r): ?>
            <div class="room-card" data-qr-<?php echo $r['id']; ?>="<?php echo htmlspecialchars($r['qr_image'] ?? ''); ?>">
                <div class="room-header">
                    <div>
                        <div class="room-location"><?php echo htmlspecialchars($r['room_number']); ?></div>
                        <div class="room-building"><?php echo htmlspecialchars($r['building']); ?></div>
                    </div>
                    <div class="room-badge"><?php echo htmlspecialchars($r['id']); ?></div>
                </div>
                <div class="room-body">
                    <div class="room-detail">
                        <span class="room-detail-label"><i class="fa-solid fa-people-group"></i> Capacity</span>
                        <span class="room-detail-value"><?php echo intval($r['capacity']); ?> pax</span>
                    </div>
                    <div class="room-detail">
                        <span class="room-detail-label"><i class="fa-solid fa-qrcode"></i> QR Code</span>
                        <span class="room-detail-value"><?php echo !empty($r['qr_image']) ? '✓ Ready' : '✗ None'; ?></span>
                    </div>
                    <div class="room-actions">
                        <?php if(!empty($r['qr_image'])): ?>
                            <button class="action-btn" onclick="showQR(<?php echo $r['id']; ?>, '<?php echo htmlspecialchars($r['building'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($r['room_number'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($r['qr_image'], ENT_QUOTES); ?>')">
                                <i class="fa-solid fa-eye"></i> View QR
                            </button>
                        <?php endif; ?>
                        <button class="action-btn action-btn-danger" onclick="confirmDelete(<?php echo intval($r['id']); ?>)">
                            <i class="fa-solid fa-trash"></i> Delete
                        </button>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

</body>
</html>
