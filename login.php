<?php
require_once 'config.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = hash('sha256', $_POST['password']);

    $sql  = "SELECT u.*, m.name FROM users u LEFT JOIN members m ON u.member_id = m.member_id WHERE u.username = ? AND u.password_hash = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'ss', $username, $password);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if ($row = mysqli_fetch_assoc($result)) {
        $_SESSION['user_id']  = $row['user_id'];
        $_SESSION['username'] = $row['username'];
        $_SESSION['role']     = $row['role'];
        $_SESSION['name']     = $row['name'] ?? 'Admin';

        // Update last login
        mysqli_query($conn, "UPDATE users SET last_login = NOW() WHERE user_id = {$row['user_id']}");

        if ($row['role'] === 'admin') {
            header('Location: admin_dashboard.php');
        } else {
            header('Location: member_dashboard.php');
        }
        exit;
    } else {
        $error = 'Invalid username or password!';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Library Management System — Login</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<style>
  :root {
    --bg: #0f1117;
    --card: #181c2a;
    --border: #252a3d;
    --accent: #4f8ef7;
    --accent2: #f7a24f;
    --text: #e8eaf6;
    --muted: #6b7399;
    --error: #f74f6a;
    --success: #4ff7a2;
  }
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body {
    background: var(--bg);
    font-family: 'DM Sans', sans-serif;
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
    background-image: radial-gradient(ellipse at 20% 50%, rgba(79,142,247,0.07) 0%, transparent 60%),
                      radial-gradient(ellipse at 80% 20%, rgba(247,162,79,0.05) 0%, transparent 50%);
  }
  .container {
    width: 100%;
    max-width: 420px;
    animation: fadeUp 0.6s ease;
  }
  @keyframes fadeUp {
    from { opacity: 0; transform: translateY(24px); }
    to   { opacity: 1; transform: translateY(0); }
  }
  .logo {
    text-align: center;
    margin-bottom: 32px;
  }
  .logo-icon { font-size: 3rem; margin-bottom: 8px; }
  .logo h1 {
    font-family: 'Playfair Display', serif;
    color: var(--text);
    font-size: 1.6rem;
  }
  .logo p { color: var(--muted); font-size: 0.82rem; margin-top: 4px; }

  .card {
    background: var(--card);
    border: 1.5px solid var(--border);
    border-radius: 16px;
    padding: 36px 32px;
  }
  .card h2 {
    font-size: 1.1rem;
    color: var(--text);
    margin-bottom: 24px;
    font-weight: 600;
  }
  .form-group { margin-bottom: 18px; }
  label {
    display: block;
    font-size: 0.78rem;
    color: var(--muted);
    margin-bottom: 7px;
    font-weight: 500;
    text-transform: uppercase;
    letter-spacing: 0.5px;
  }
  input {
    width: 100%;
    padding: 12px 16px;
    background: var(--bg);
    border: 1.5px solid var(--border);
    border-radius: 10px;
    color: var(--text);
    font-family: 'DM Sans', sans-serif;
    font-size: 0.92rem;
    transition: border-color 0.2s;
    outline: none;
  }
  input:focus { border-color: var(--accent); }
  .btn {
    width: 100%;
    padding: 13px;
    background: var(--accent);
    color: #fff;
    border: none;
    border-radius: 10px;
    font-size: 0.95rem;
    font-weight: 600;
    cursor: pointer;
    margin-top: 8px;
    transition: background 0.2s, transform 0.1s;
    font-family: 'DM Sans', sans-serif;
  }
  .btn:hover { background: #3a7de8; transform: translateY(-1px); }
  .btn:active { transform: translateY(0); }
  .error {
    background: rgba(247,79,106,0.1);
    border: 1px solid rgba(247,79,106,0.3);
    color: var(--error);
    padding: 10px 14px;
    border-radius: 8px;
    font-size: 0.82rem;
    margin-bottom: 18px;
  }
  .divider {
    text-align: center;
    color: var(--muted);
    font-size: 0.78rem;
    margin: 20px 0;
    position: relative;
  }
  .divider::before, .divider::after {
    content: '';
    position: absolute;
    top: 50%; width: 42%;
    height: 1px;
    background: var(--border);
  }
  .divider::before { left: 0; }
  .divider::after  { right: 0; }
  .link-btn {
    display: block;
    text-align: center;
    color: var(--accent2);
    text-decoration: none;
    font-size: 0.85rem;
    font-weight: 500;
    transition: opacity 0.2s;
  }
  .link-btn:hover { opacity: 0.8; }
  .demo-box {
    margin-top: 24px;
    background: rgba(79,142,247,0.06);
    border: 1px solid rgba(79,142,247,0.15);
    border-radius: 10px;
    padding: 14px 16px;
    font-size: 0.75rem;
    color: var(--muted);
    line-height: 1.8;
  }
  .demo-box strong { color: var(--accent); }
</style>
</head>
<body>
<div class="container">
  <div class="logo">
    <div class="logo-icon">📚</div>
    <h1>Library MS</h1>
    <p>Bapuji Institute of Engineering & Technology</p>
  </div>

  <div class="card">
    <h2>Sign in to your account</h2>

    <?php if ($error): ?>
      <div class="error">⚠️ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST">
      <div class="form-group">
        <label>Username</label>
        <input type="text" name="username" placeholder="Enter your username" required autofocus>
      </div>
      <div class="form-group">
        <label>Password</label>
        <input type="password" name="password" placeholder="Enter your password" required>
      </div>
      <button type="submit" class="btn">Login →</button>
    </form>

    <div class="divider">or</div>
    <a href="register.php" class="link-btn">New member? Register here</a>

    <div class="demo-box">
      <strong>Demo Credentials:</strong><br>
      Admin &nbsp;→ admin / admin123<br>
      Member → rahul / rahul123
    </div>
  </div>
</div>
</body>
</html>
