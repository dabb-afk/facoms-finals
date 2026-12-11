<?php
// Simple forgot password page — asks for username and notifies Department Heads
?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>Forgot Password</title>
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <style>
        body{font-family:Arial,Helvetica,sans-serif;padding:24px}
        .wrap{max-width:420px;margin:40px auto}
        label,input{display:block;width:100%;margin:8px 0}
        button{padding:10px 14px}
        .msg{margin-top:12px}
    </style>
</head>
<body>
<div class="wrap">
    <h2>Forgot Password</h2>
    <p>Enter your username and the Department Head will be notified to reset your password.</p>
    <form id="frm">
        <label for="username">Username</label>
        <input id="username" name="username" placeholder="username" required />
        <button type="submit">Request Reset</button>
    </form>
    <div class="msg" id="msg"></div>
</div>
<script>
document.getElementById('frm').addEventListener('submit', function(e){
    e.preventDefault();
    var f = new FormData(this);
    var btn = this.querySelector('button');
    btn.disabled = true;
    fetch('/facoms/app/controllers/PasswordController.php?action=request_reset', {
        method: 'POST',
        body: f
    }).then(r=>r.json()).then(j=>{
        document.getElementById('msg').textContent = j.message || 'Request sent.';
        if (j.ok) setTimeout(()=>{ window.location = '/facoms/index.php'; }, 2500);
    }).catch(err=>{
        document.getElementById('msg').textContent = 'Error sending request.';
    }).finally(()=> btn.disabled = false);
});
</script>
</body>
</html>
