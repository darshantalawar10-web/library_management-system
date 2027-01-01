<?php
require_once 'config.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name']);
    $email    = trim($_POST['email']);
    $phone    = trim($_POST['phone']);
    $address  = trim($_POST['address']);
    $username = trim($_POST['username']);
    $password = hash('sha256', $_POST['password']);

    // Check if username or email already exists
    $check = mysqli_query($conn, "SELECT user_id FROM users WHERE username='$username'");
    if (mysqli_num_rows($check) > 0) {
        $error = 'Username already taken!';
    } else {
        // Insert into members
        $sql = "INSERT INTO members (name, email, phone, address, membership_date, status) VALUES (?, ?, ?, ?, CURDATE(), 'active')";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'ssss', $name, $email, $phone, $address);
        mysqli_stmt_execute($stmt);
        $member_id = mysqli_insert_id($conn);

        // Insert into users
        $sql2 = "INSERT INTO users (member_id, username, password_hash, role) VALUES (?, ?, ?, 'member')";
        $stmt2 = mysqli_prepare($conn, $sql2);
        mysqli_stmt_bind_param($stmt2, 'iss', $member_id, $username, $password);
        mysqli_stmt_execute($stmt2);

        $success = 'Registration successful! You can now login.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Register — Library MS</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<style>
  :root {
    --bg: #0f1117; --card: #181c2a; --border: #252a3d;
    --accent: #4f8ef7; --accent2: #f7a24f;
    --text: #e8eaf6; --muted: #6b7399;
    --error: #f74f6a; --success: #4ff7a2;
  }
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body {
    background: var(--bg); font-family: 'DM Sans', sans-serif;
    min-height: 100vh; display: flex; align-items: center;
    justify-content: center; padding: 30px 20px;
    background-image: radial-gradient(ellipse at 80% 50%, rgba(247,162,79,0.06) 0%, transparent 60%);
  }
  .container { width: 100%; max-width: 460px; animation: fadeUp 0.6s ease; }
  @keyframes fadeUp { from { opacity:0; transform:translateY(24px); } to { opacity:1; transform:translateY(0); } }
  .logo { text-align:center; margin-bottom:28px; }
  .logo-icon { font-size:2.5rem; }
  .logo h1 { font-family:'Playfair Display',serif; color:var(--text); font-size:1.5rem; }
  .logo p { color:var(--muted); font-size:0.8rem; margin-top:4px; }
  .card { background:var(--card); border:1.5px solid var(--border); border-radius:16px; padding:32px; }
  .card h2 { font-size:1.1rem; color:var(--text); margin-bottom:22px; font-weight:600; }
  .form-row { display:grid; grid-template-columns:1fr 1fr; gap:14px; }
  .form-group { margin-bottom:16px; }
  label { display:block; font-size:0.75rem; color:var(--muted); margin-bottom:6px; font-weight:500; text-transform:uppercase; letter-spacing:0.5px; }
  input, textarea {
    width:100%; padding:11px 14px;
    background:var(--bg); border:1.5px solid var(--border);
    border-radius:10px; color:var(--text);
    font-family:'DM Sans',sans-serif; font-size:0.9rem;
    transition:border-color 0.2s; outline:none; resize:none;
  }
  input:focus, textarea:focus { border-color:var(--accent); }
  .btn { width:100%; padding:13px; background:var(--accent2); color:#fff; border:none; border-radius:10px; font-size:0.95rem; font-weight:600; cursor:pointer; margin-top:6px; transition:background 0.2s,transform 0.1s; font-family:'DM Sans',sans-serif; }
  .btn:hover { background:#e8912a; transform:translateY(-1px); }
  .error { background:rgba(247,79,106,0.1); border:1px solid rgba(247,79,106,0.3); color:var(--error); padding:10px 14px; border-radius:8px; font-size:0.82rem; margin-bottom:16px; }
  .success { background:rgba(79,247,162,0.08); border:1px solid rgba(79,247,162,0.25); color:var(--success); padding:10px 14px; border-radius:8px; font-size:0.82rem; margin-bottom:16px; }
  .back-link { text-align:center; margin-top:18px; }
  .back-link a { color:var(--accent); font-size:0.85rem; text-decoration:none; }
  .back-link a:hover { text-decoration:underline; }
</style>
</head>
<body>
<div class="container">
  <div class="logo">
    <div class="logo-icon">📚</div>
    <h1>Library MS</h1>
    <p>Create your member account</p>
  </div>
  <div class="card">
    <h2>Member Registration</h2>

    <?php if ($error):   ?><div class="error">⚠️ <?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="success">✅ <?= htmlspecialchars($success) ?></div><?php endif; ?>

    <form method="POST">
      <div class="form-row">
        <div class="form-group">
          <label>Full Name</label>
          <input type="text" name="name" placeholder="Your name" required>
        </div>
        <div class="form-group">
          <label>Phone</label>
          <input type="text" name="phone" placeholder="10-digit number">
        </div>
      </div>
      <div class="form-group">
        <label>Email</label>
        <input type="email" name="email" placeholder="your@email.com" required>
      </div>
      <div class="form-group">
        <label>Address</label>
        <textarea name="address" rows="2" placeholder="Your address"></textarea>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label>Username</label>
          <input type="text" name="username" placeholder="Choose username" required>
        </div>
        <div class="form-group">
          <label>Password</label>
          <input type="password" name="password" placeholder="Choose password" required>
        </div>
      </div>
      <button type="submit" class="btn">Register →</button>
    </form>
  </div>
  <div class="back-link"><a href="login.php">← Back to Login</a></div>
</div>
</body>
</html>
