<?php
require_once __DIR__ . '/../../helpers/session_helper.php';
require_role('department_head');

require_once __DIR__ . '/../../models/FacultyModel.php';
$fm = new FacultyModel();

$search = trim($_GET['q'] ?? '');
$faculties = $fm->getAll($search);
$editing = null;
if (isset($_GET['edit_id'])) {
    $editing = $fm->getById(intval($_GET['edit_id']));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Faculty</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        *{box-sizing:border-box;margin:0;padding:0;}
        body{
            font-family:"Poppins",sans-serif;
            padding:20px;
            background:#f4f7f9;
            color:#1e3557;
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
        
        .search-section{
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
        .search-section input{
            flex:1;
            min-width:250px;
            padding:10px 14px;
            border:1px solid #e5e7eb;
            border-radius:8px;
            font-family:"Poppins",sans-serif;
        }
        .search-section button{
            padding:10px 20px;
            background:#1e3557;
            color:#fff;
            border:none;
            border-radius:8px;
            cursor:pointer;
            font-weight:700;
            transition:0.3s;
        }
        .search-section button:hover{
            background:#d9a24a;
            color:#1e3557;
        }
        
        .add-btn-container{
            margin-bottom:24px;
            display:flex;
            justify-content:center;
        }
        .add-btn{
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
            max-width:500px;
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
        
        .faculty-grid{
            display:grid;
            grid-template-columns:1fr;
            gap:16px;
            margin-top:24px;
        }
        .faculty-card{
            background:#fff;
            border-radius:12px;
            padding:18px;
            box-shadow:0 4px 12px rgba(21,56,79,0.08);
            transition:0.3s;
            display:flex;
            align-items:center;
            gap:20px;
        }
        .faculty-card:hover{
            box-shadow:0 8px 24px rgba(21,56,79,0.12);
            transform:translateY(-2px);
        }
        .faculty-photo{
            width:120px;
            height:120px;
            min-width:120px;
            border-radius:50%;
            background:#f0f0f0;
            object-fit:cover;
            flex-shrink:0;
        }
        .faculty-photo-placeholder{
            width:120px;
            height:120px;
            min-width:120px;
            border-radius:50%;
            background:#f0f0f0;
            display:flex;
            align-items:center;
            justify-content:center;
            color:#999;
            font-size:2.5rem;
            flex-shrink:0;
        }
        .faculty-info{
            flex:1;
        }
        .faculty-name{
            font-size:1.2rem;
            font-weight:700;
            color:#1e3557;
            margin-bottom:8px;
        }
        .faculty-detail{
            font-size:0.9rem;
            color:#6b7280;
            margin-bottom:6px;
        }
        .faculty-actions{
            display:flex;
            gap:8px;
            margin-top:14px;
            flex-wrap:wrap;
        }
        .action-btn{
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
        }
        
        @media (max-width:768px){
            body{padding:12px;}
            .header{flex-direction:column;align-items:flex-start;gap:12px;margin-bottom:16px;}
            .header h1{font-size:1.5rem;}
            .back-btn{font-size:0.9rem;}
            .search-section{flex-direction:column;padding:14px;}
            .search-section input,.search-section button{min-width:100%;width:100%;}
            .add-btn{padding:10px 16px;font-size:0.9rem;width:100%;justify-content:center;}
            .form-card{padding:20px;}
            .form-card h2{font-size:1.1rem;}
            .faculty-grid{grid-template-columns:1fr;gap:12px;margin-top:16px;}
            .faculty-card{flex-direction:column;text-align:center;gap:12px;padding:14px;}
            .faculty-photo,.faculty-photo-placeholder{width:100px;height:100px;min-width:100px;font-size:2rem;}
            .faculty-name{font-size:1.05rem;}
            .faculty-detail{font-size:0.85rem;}
            .faculty-info{width:100%;}
            .faculty-actions{width:100%;justify-content:center;flex-direction:column;}
            .action-btn{width:100%;padding:10px;font-size:0.85rem;}
        }
    </style>
    <script>
        function openAddForm(){
            document.getElementById('addFormModal').classList.add('active');
            document.getElementById('editFormModal').classList.remove('active');
        }
        function closeModal(){
            document.getElementById('addFormModal').classList.remove('active');
            document.getElementById('editFormModal').classList.remove('active');
        }
        function openEditForm(id, firstname, lastname, email, username){
            document.getElementById('editId').value = id;
            document.getElementById('editFirstName').value = firstname;
            document.getElementById('editLastName').value = lastname;
            document.getElementById('editEmail').value = email;
            document.getElementById('editUsername').value = username;
            // reset password field for security — leave blank to keep current password
            var pwdInput = document.getElementById('editPassword');
            if(pwdInput){ pwdInput.value = ''; pwdInput.placeholder = 'Leave blank to keep current password'; }
            document.getElementById('editFormModal').classList.add('active');
            document.getElementById('addFormModal').classList.remove('active');
        }
        function confirmDelete(facultyId, facultyName){
            if(confirm('Are you sure you want to delete ' + facultyName + '?')){
                window.location.href = '/facoms/app/controllers/DhController.php?action=delete&id=' + facultyId;
            }
        }
        // Close modals when clicking outside
        window.addEventListener('click', function(event){
            let addModal = document.getElementById('addFormModal');
            let editModal = document.getElementById('editFormModal');
            if(event.target === addModal) closeModal();
            if(event.target === editModal) closeModal();
        });
        function toggleEditPw(){
            var p = document.getElementById('editPassword');
            var ic = document.getElementById('editPwIcon');
            if(!p) return;
            if(p.type === 'password'){
                p.type = 'text';
                if(ic) ic.className = 'fa-solid fa-eye-slash';
            } else {
                p.type = 'password';
                if(ic) ic.className = 'fa-solid fa-eye';
            }
        }
    </script>
</head>
<body>
    <div class="header">
        <h1>Manage Faculty</h1>
        <a href="/facoms/app/views/dh/dashboard.php" class="back-btn">
            <i class="fa-solid fa-arrow-left"></i> Back to Dashboard
        </a>
    </div>

    <div class="search-section">
        <form method="GET" action="" style="display:flex;gap:12px;width:100%;align-items:center;flex-wrap:wrap;">
            <input type="text" name="q" placeholder="Search faculty by name, username or email" value="<?php echo htmlspecialchars($search); ?>" />
            <button type="submit">Search</button>
            <?php if($search): ?>
                <a href="/facoms/app/views/dh/manage_faculty.php" style="color:#1e3557;text-decoration:none;font-weight:700;">Clear</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="add-btn-container">
        <button class="add-btn" onclick="openAddForm()">
            <i class="fa-solid fa-plus"></i> Add New Faculty
        </button>
    </div>

    <!-- Add Faculty Modal -->
    <div class="form-modal" id="addFormModal">
        <div class="form-card">
            <h2>Add New Faculty</h2>
            <form method="POST" action="/facoms/app/controllers/DhController.php?action=add" enctype="multipart/form-data">
                <div class="form-group">
                    <label>First Name *</label>
                    <input type="text" name="first_name" required />
                </div>
                <div class="form-group">
                    <label>Last Name *</label>
                    <input type="text" name="last_name" required />
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" />
                </div>
                <div class="form-group">
                    <label>Username *</label>
                    <input type="text" name="username" required />
                </div>
                <div class="form-group">
                    <label>Password *</label>
                    <input type="text" name="password" required />
                </div>
                <div class="form-group">
                    <label>Photo (.jpg/.png)</label>
                    <input type="file" name="photo" accept=".jpg,.jpeg,.png" />
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn-submit">Add Faculty</button>
                    <a class="btn-cancel" onclick="closeModal();">Cancel</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Faculty Modal -->
    <div class="form-modal" id="editFormModal">
        <div class="form-card">
            <h2>Edit Faculty</h2>
            <form method="POST" action="/facoms/app/controllers/DhController.php?action=edit" enctype="multipart/form-data">
                <input type="hidden" id="editId" name="id" />
                <div class="form-group">
                    <label>First Name *</label>
                    <input type="text" id="editFirstName" name="first_name" required />
                </div>
                <div class="form-group">
                    <label>Last Name *</label>
                    <input type="text" id="editLastName" name="last_name" required />
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" id="editEmail" name="email" />
                </div>
                <div class="form-group">
                    <label>Username *</label>
                    <input type="text" id="editUsername" name="username" required />
                </div>
                <div class="form-group" style="position:relative;">
                    <label>Password</label>
                    <input type="password" id="editPassword" name="password" />
                    <span onclick="toggleEditPw()" style="position:absolute;right:12px;top:38px;cursor:pointer;color:#6b7280;"> 
                        <i id="editPwIcon" class="fa-solid fa-eye"></i>
                    </span>
                    <div style="font-size:0.85rem;color:#6b7280;margin-top:6px;">Leave blank to keep current password</div>
                </div>
                <div class="form-group">
                    <label>Photo (.jpg/.png)</label>
                    <input type="file" name="photo" accept=".jpg,.jpeg,.png" />
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn-submit">Save Changes</button>
                    <a class="btn-cancel" onclick="closeModal();">Cancel</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Faculty List -->
    <div class="faculty-header">
        <h2>
            <i class="fa-solid fa-users"></i> Existing Faculty
            <span class="count-badge"><?php echo count($faculties); ?></span>
        </h2>
    </div>

    <?php if (empty($faculties)): ?>
        <div class="no-faculty">
            <i class="fa-solid fa-inbox" style="font-size:2rem;margin-bottom:10px;"></i>
            <p>No faculty found. Add one to get started!</p>
        </div>
    <?php else: ?>
        <div class="faculty-grid">
            <?php foreach ($faculties as $f): ?>
                <div class="faculty-card">
                    <?php if (!empty($f['photo'])): ?>
                        <img src="/facoms/app/public/assets/uploads/<?php echo htmlspecialchars($f['photo']); ?>" alt="<?php echo htmlspecialchars($f['first_name']); ?>" class="faculty-photo" onerror="this.src='/facoms/app/public/assets/uploads/default.png'">
                    <?php else: ?>
                        <div class="faculty-photo-placeholder">
                            <i class="fa-solid fa-user"></i>
                        </div>
                    <?php endif; ?>
                    <div class="faculty-info">
                        <div class="faculty-name"><?php echo htmlspecialchars($f['first_name'] . ' ' . $f['last_name']); ?></div>
                        <div class="faculty-detail"><strong>Username:</strong> <?php echo htmlspecialchars($f['username']); ?></div>
                        <div class="faculty-detail"><strong>Email:</strong> <?php echo htmlspecialchars($f['email']); ?></div>
                        <?php if(!empty($f['password_request'])): ?>
                            <div class="faculty-detail"><span style="display:inline-block;padding:6px 10px;background:#fff3f3;color:#c72f2f;border-radius:8px;font-weight:700;"><i class="fa-solid fa-flag"></i> Requested a Password</span></div>
                        <?php endif; ?>
                        <div class="faculty-actions">
                            <a href="/facoms/app/views/dh/faculty_detail.php?id=<?php echo intval($f['id']); ?>" class="action-btn" style="background:#2fa14a;">
                                <i class="fa-solid fa-eye"></i> View Details
                            </a>
                            <button class="action-btn" onclick="openEditForm(<?php echo intval($f['id']); ?>, '<?php echo htmlspecialchars($f['first_name'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($f['last_name'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($f['email'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($f['username'], ENT_QUOTES); ?>')">
                                <i class="fa-solid fa-pen-to-square"></i> Edit
                            </button>
                            <button class="action-btn action-btn-danger" onclick="confirmDelete(<?php echo intval($f['id']); ?>, '<?php echo htmlspecialchars($f['first_name'] . ' ' . $f['last_name'], ENT_QUOTES); ?>')">
                                <i class="fa-solid fa-trash"></i> Remove
                            </button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif;?>
</body>
</html>
