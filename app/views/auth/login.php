<?php
session_start();
require_once __DIR__ . '/../../controllers/AuthController.php';
$auth = new AuthController();
$auth->login();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Faculty Companion - Login</title>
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
            --shadow:0 12px 30px rgba(21,56,79,0.08);
        }
        *{box-sizing:border-box}
        body{
            font-family:"Poppins",sans-serif;
            background:linear-gradient(135deg,rgba(21,56,79,0.7) 0%,rgba(21,56,79,0.6) 100%),url('/facoms/app/public/assets/uploads/background.jpg') center/cover no-repeat;
            margin:0;
            min-height:100vh;
            display:flex;
            align-items:center;
            justify-content:center;
            color:var(--navy)
        }
        .card{
            width:90%;
            max-width:420px;
            background:var(--card);
            border-radius:18px;
            padding:32px;
            box-shadow:var(--shadow);
            text-align:center
        }
        .brand{font-size:32px;font-weight:800;color:var(--mustard);letter-spacing:1px}
        .tag{font-size:13px;color:var(--muted);margin-bottom:20px;margin-top:8px}
        input{width:100%;padding:12px;margin:10px 0;border-radius:10px;border:1px solid #e6e9ef;font-family:"Poppins",sans-serif;font-size:0.95rem}
        .btn{
            width:100%;
            padding:12px;
            border-radius:10px;
            border:none;
            background:var(--mustard);
            color:var(--navy);
            font-weight:800;
            cursor:pointer;
            margin-top:8px;
            font-size:0.95rem;
            transition:0.3s ease;
        }
        .btn:hover{
            background:var(--navy);
            color:var(--mustard);
            transform:translateY(-2px);
            box-shadow:0 6px 20px rgba(21,56,79,0.3);
        }
        .btn:active{
            transform:translateY(0);
        }
        .eye{position:relative;display:inline-block;float:right;margin-top:-44px;margin-right:12px;color:var(--muted);cursor:pointer;transition:0.3s}
        .eye:hover{color:var(--navy)}
        .error{color:#c62828;margin-top:10px;font-weight:600}
        .forgot{display:block;margin-top:12px;color:var(--muted);font-size:0.95rem;text-decoration:none;transition:0.3s}
        .forgot:hover{color:var(--mustard)}
        .brand-section{display:flex;align-items:center;justify-content:center;gap:12px;margin-bottom:8px}
        .brand-section img{height:50px;object-fit:contain}
    </style>
    <script>
      function togglePw(){
        var p = document.getElementById('password');
        if(p.type === 'password') p.type = 'text';
        else p.type = 'password';
      }
    </script>
</head>
<body>
    <div class="card">
        <div class="brand-section">
            <img src="/facoms/app/public/assets/uploads/ISAT_U_logo.png" alt="ISAT U Logo" onerror="this.style.display='none'">
            <div class="brand">FACOM</div>
            <img src="/facoms/app/public/assets/uploads/CCI_logo.png" alt="CCI Logo" onerror="this.style.display='none'">
        </div>
        <div class="tag">Smart Classroom and Faculty Task Manager.<br> ISAT U Iloilo city / CCI</div>

        <form method="POST" action="">
            <input type="text" name="username" placeholder="Username" required />
            <div style="position:relative">
                <input id="password" type="password" name="password" placeholder="Password" required />
                <span class="eye" onclick="togglePw()"><i class="fa-solid fa-eye"></i></span>
            </div>

            <button type="submit" class="btn">Log In</button>
        </form>

        <?php if (!empty($auth->error)): ?>
            <div class="error"><?php echo htmlspecialchars($auth->error); ?></div>
        <?php endif; ?>

                <a class="forgot" href="#" onclick="openForgotModal();return false;">Forgot password? Contact Department Head.</a>
        </div>

        <!-- Forgot Password Modal -->
        <div id="forgotModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.5);align-items:center;justify-content:center;z-index:1000;">
                <div style="background:#fff;padding:22px;border-radius:12px;max-width:420px;width:90%;margin:0 auto;">
                        <h3 style="margin-top:0;margin-bottom:8px;">Forgot Password</h3>
                        <p style="margin-top:0;margin-bottom:12px;">Enter your username and the Department Head will be notified to reset your password.</p>
                        <form id="forgotForm">
                                <input type="text" id="forgotUsername" name="username" placeholder="Username" required style="width:100%;padding:10px;border:1px solid #e6e9ef;border-radius:8px;margin-bottom:10px;" />
                                <div style="display:flex;gap:8px;">
                                        <button type="submit" class="btn" style="flex:1;">Request Reset</button>
                                        <button type="button" onclick="closeForgotModal();" class="btn" style="background:#e5e7eb;color:var(--navy);flex:1;">Cancel</button>
                                </div>
                        </form>
                        <div id="forgotMsg" style="margin-top:10px;color:#c62828;font-weight:600"></div>
                </div>
        </div>

        <script>
            function openForgotModal(){
                document.getElementById('forgotModal').style.display = 'flex';
            }
            function closeForgotModal(){
                document.getElementById('forgotModal').style.display = 'none';
                document.getElementById('forgotMsg').textContent = '';
            }
            document.getElementById('forgotForm').addEventListener('submit', function(e){
                e.preventDefault();
                var f = new FormData(this);
                var btn = this.querySelector('button[type=submit]');
                btn.disabled = true;
                fetch('/facoms/app/controllers/PasswordController.php?action=request_reset', {
                        method: 'POST',
                        body: f
                }).then(r=>r.json()).then(j=>{
                        document.getElementById('forgotMsg').style.color = j.ok ? '#2fa14a' : '#c62828';
                        document.getElementById('forgotMsg').textContent = j.message || 'Request sent.';
                        if (j.ok) setTimeout(function(){ closeForgotModal(); }, 2000);
                }).catch(err=>{
                        document.getElementById('forgotMsg').textContent = 'Error sending request.';
                }).finally(()=> btn.disabled = false);
            });
        </script>
</body>
</html>
