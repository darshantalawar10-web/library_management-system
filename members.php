<?php
require_once 'config.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php'); exit;
}

$success = ''; $error = '';

// Add Member
if (isset($_POST['add_member'])) {
    $name     = trim($_POST['name']);
    $email    = trim($_POST['email']);
    $phone    = trim($_POST['phone']);
    $address  = trim($_POST['address']);
    $username = trim($_POST['username']);
    $password = hash('sha256', $_POST['password']);

    $check = mysqli_query($conn, "SELECT user_id FROM users WHERE username='$username'");
    if (mysqli_num_rows($check) > 0) {
        $error = 'Username already taken!';
    } else {
        $sql  = "INSERT INTO members (name, email, phone, address, membership_date, status) VALUES (?,?,?,?,CURDATE(),'active')";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'ssss', $name, $email, $phone, $address);
        mysqli_stmt_execute($stmt);
        $mid = mysqli_insert_id($conn);

        $sql2  = "INSERT INTO users (member_id, username, password_hash, role) VALUES (?,?,?,'member')";
        $stmt2 = mysqli_prepare($conn, $sql2);
        mysqli_stmt_bind_param($stmt2, 'iss', $mid, $username, $password);
        mysqli_stmt_execute($stmt2);
        $success = 'Member added successfully!';
    }
}

// Toggle Status
if (isset($_GET['toggle'])) {
    $id  = intval($_GET['toggle']);
    $row = mysqli_fetch_assoc(mysqli_query($conn, "SELECT status FROM members WHERE member_id=$id"));
    $new = $row['status'] === 'active' ? 'inactive' : 'active';
    mysqli_query($conn, "UPDATE members SET status='$new' WHERE member_id=$id");
    $success = 'Member status updated!';
}

// Delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    mysqli_query($conn, "DELETE FROM members WHERE member_id=$id");
    $success = 'Member deleted!';
}

// Search
$search  = isset($_GET['search']) ? trim($_GET['search']) : '';
$where   = $search ? "WHERE m.name LIKE '%$search%' OR m.email LIKE '%$search%'" : '';
$members = mysqli_query($conn, "SELECT m.*, u.username FROM members m LEFT JOIN users u ON m.member_id=u.member_id $where ORDER BY m.member_id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Members — Library MS</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<style>
  :root{--bg:#0f1117;--card:#181c2a;--border:#252a3d;--accent:#4f8ef7;--accent2:#f7a24f;--accent3:#4ff7a2;--accent4:#f74f8e;--text:#e8eaf6;--muted:#6b7399;}
  *{box-sizing:border-box;margin:0;padding:0;}
  body{background:var(--bg);font-family:'DM Sans',sans-serif;color:var(--text);display:flex;min-height:100vh;}
  .sidebar{width:240px;background:var(--card);border-right:1px solid var(--border);display:flex;flex-direction:column;padding:24px 0;position:fixed;height:100vh;}
  .sidebar-logo{padding:0 24px 24px;border-bottom:1px solid var(--border);margin-bottom:16px;}
  .sidebar-logo h2{font-family:'Playfair Display',serif;font-size:1.1rem;}
  .sidebar-logo p{font-size:0.72rem;color:var(--muted);margin-top:2px;}
  .nav-item{display:flex;align-items:center;gap:12px;padding:11px 24px;color:var(--muted);text-decoration:none;font-size:0.88rem;font-weight:500;transition:all 0.2s;border-left:3px solid transparent;}
  .nav-item:hover,.nav-item.active{color:var(--text);background:rgba(79,142,247,0.07);border-left-color:var(--accent);}
  .nav-icon{font-size:1.1rem;width:20px;}
  .nav-section{padding:16px 24px 6px;font-size:0.65rem;color:var(--muted);text-transform:uppercase;letter-spacing:1px;}
  .sidebar-bottom{margin-top:auto;padding:16px 24px;border-top:1px solid var(--border);}
  .logout-btn{display:block;margin-top:12px;text-align:center;background:rgba(247,79,110,0.1);color:#f74f6e;border:1px solid rgba(247,79,110,0.25);border-radius:8px;padding:8px;font-size:0.8rem;text-decoration:none;}
  .main{margin-left:240px;flex:1;padding:32px;}
  .page-header{margin-bottom:24px;display:flex;justify-content:space-between;align-items:center;}
  .page-header h1{font-family:'Playfair Display',serif;font-size:1.5rem;}
  .btn{padding:10px 20px;background:var(--accent);color:#fff;border:none;border-radius:10px;font-size:0.88rem;font-weight:600;cursor:pointer;font-family:'DM Sans',sans-serif;text-decoration:none;transition:background 0.2s;}
  .btn:hover{background:#3a7de8;}
  .btn-sm{padding:5px 12px;border-radius:7px;font-size:0.75rem;text-decoration:none;font-weight:600;cursor:pointer;border:none;font-family:'DM Sans',sans-serif;}
  .btn-danger{background:rgba(247,79,110,0.15);color:#f74f6e;border:1px solid rgba(247,79,110,0.3);}
  .btn-warning{background:rgba(247,162,79,0.15);color:var(--accent2);border:1px solid rgba(247,162,79,0.3);}
  .btn-success{background:rgba(79,247,162,0.12);color:var(--accent3);border:1px solid rgba(79,247,162,0.25);}
  .success{background:rgba(79,247,162,0.08);border:1px solid rgba(79,247,162,0.25);color:var(--accent3);padding:10px 16px;border-radius:8px;font-size:0.85rem;margin-bottom:18px;}
  .error{background:rgba(247,79,106,0.1);border:1px solid rgba(247,79,106,0.3);color:#f74f6a;padding:10px 16px;border-radius:8px;font-size:0.85rem;margin-bottom:18px;}
  .modal-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,0.7);z-index:100;align-items:center;justify-content:center;}
  .modal-overlay.open{display:flex;}
  .modal{background:var(--card);border:1.5px solid var(--border);border-radius:16px;padding:32px;width:100%;max-width:480px;animation:fadeUp 0.3s ease;}
  @keyframes fadeUp{from{opacity:0;transform:translateY(20px);}to{opacity:1;transform:translateY(0);}}
  .modal h3{font-size:1.05rem;margin-bottom:22px;font-weight:600;}
  .form-row{display:grid;grid-template-columns:1fr 1fr;gap:14px;}
  .form-group{margin-bottom:16px;}
  label{display:block;font-size:0.73rem;color:var(--muted);margin-bottom:6px;text-transform:uppercase;letter-spacing:0.5px;}
  input,textarea{width:100%;padding:10px 14px;background:var(--bg);border:1.5px solid var(--border);border-radius:9px;color:var(--text);font-family:'DM Sans',sans-serif;font-size:0.88rem;outline:none;transition:border-color 0.2s;resize:none;}
  input:focus,textarea:focus{border-color:var(--accent);}
  .modal-actions{display:flex;gap:12px;margin-top:6px;}
  .btn-cancel{padding:10px 20px;background:transparent;color:var(--muted);border:1.5px solid var(--border);border-radius:10px;font-size:0.88rem;cursor:pointer;font-family:'DM Sans',sans-serif;}
  .search-bar{display:flex;gap:12px;margin-bottom:22px;}
  .search-bar input{max-width:340px;}
  .table-card{background:var(--card);border:1.5px solid var(--border);border-radius:14px;overflow:hidden;}
  table{width:100%;border-collapse:collapse;}
  th{padding:12px 16px;text-align:left;font-size:0.7rem;color:var(--muted);text-transform:uppercase;letter-spacing:0.5px;border-bottom:1px solid var(--border);background:rgba(255,255,255,0.02);}
  td{padding:13px 16px;font-size:0.83rem;border-bottom:1px solid rgba(255,255,255,0.04);}
  tr:last-child td{border-bottom:none;}
  tr:hover td{background:rgba(255,255,255,0.02);}
  .badge-active{background:rgba(79,247,162,0.12);color:var(--accent3);border-radius:6px;padding:3px 10px;font-size:0.7rem;font-weight:600;}
  .badge-inactive{background:rgba(247,79,110,0.12);color:#f74f6e;border-radius:6px;padding:3px 10px;font-size:0.7rem;font-weight:600;}
  .avatar{width:32px;height:32px;border-radius:50%;background:var(--accent);display:inline-flex;align-items:center;justify-content:center;font-size:0.8rem;font-weight:700;margin-right:8px;vertical-align:middle;}
  .actions{display:flex;gap:8px;}
</style>
</head>
<body>
<aside class="sidebar">
  <div class="sidebar-logo"><h2>📚 Library MS</h2><p>Admin Panel</p></div>
  <span class="nav-section">Main</span>
  <a href="admin_dashboard.php" class="nav-item"><span class="nav-icon">🏠</span> Dashboard</a>
  <a href="books.php"           class="nav-item"><span class="nav-icon">📖</span> Books</a>
  <a href="members.php"         class="nav-item active"><span class="nav-icon">👥</span> Members</a>
  <span class="nav-section">Transactions</span>
  <a href="issue_book.php"      class="nav-item"><span class="nav-icon">📋</span> Issue Book</a>
  <a href="return_book.php"     class="nav-item"><span class="nav-icon">↩️</span> Return Book</a>
  <a href="fines.php"           class="nav-item"><span class="nav-icon">💰</span> Fines</a>
  <span class="nav-section">QR System</span>
  <a href="qr_generate.php"     class="nav-item"><span class="nav-icon">📱</span> QR Codes</a>
  <a href="qr_scanner.php"      class="nav-item"><span class="nav-icon">📷</span> QR Scanner</a>
  <div class="sidebar-bottom">
    <a href="logout.php" class="logout-btn">🚪 Logout</a>
  </div>
</aside>

<main class="main">
  <div class="page-header">
    <h1>👥 Members</h1>
    <button class="btn" onclick="document.getElementById('addModal').classList.add('open')">+ Add Member</button>
  </div>

  <?php if ($success): ?><div class="success">✅ <?= $success ?></div><?php endif; ?>
  <?php if ($error):   ?><div class="error">⚠️ <?= $error ?></div><?php endif; ?>

  <form method="GET" class="search-bar">
    <input type="text" name="search" placeholder="🔍 Search by name or email..." value="<?= htmlspecialchars($search) ?>">
    <button type="submit" class="btn">Search</button>
    <?php if ($search): ?><a href="members.php" class="btn" style="background:var(--border);">Clear</a><?php endif; ?>
  </form>

  <div class="table-card">
    <table>
      <thead>
        <tr><th>#</th><th>Name</th><th>Email</th><th>Phone</th><th>Username</th><th>Joined</th><th>Status</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php while ($m = mysqli_fetch_assoc($members)): ?>
        <tr>
          <td><?= $m['member_id'] ?></td>
          <td>
            <span class="avatar"><?= strtoupper(substr($m['name'],0,1)) ?></span>
            <?= htmlspecialchars($m['name']) ?>
          </td>
          <td><?= htmlspecialchars($m['email']) ?></td>
          <td><?= htmlspecialchars($m['phone']) ?></td>
          <td><?= htmlspecialchars($m['username'] ?? '—') ?></td>
          <td><?= $m['membership_date'] ?></td>
          <td><span class="badge-<?= $m['status'] ?>"><?= ucfirst($m['status']) ?></span></td>
          <td>
            <div class="actions">
              <a href="members.php?toggle=<?= $m['member_id'] ?>" class="btn-sm <?= $m['status']==='active' ? 'btn-warning' : 'btn-success' ?>">
                <?= $m['status']==='active' ? 'Deactivate' : 'Activate' ?>
              </a>
              <a href="members.php?delete=<?= $m['member_id'] ?>" class="btn-sm btn-danger" onclick="return confirm('Delete this member?')">Delete</a>
            </div>
          </td>
        </tr>
        <?php endwhile; ?>
        <?php if (mysqli_num_rows($members) === 0): ?>
        <tr><td colspan="8" style="text-align:center;color:var(--muted);padding:30px;">No members found</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</main>

<!-- Add Member Modal -->
<div class="modal-overlay" id="addModal">
  <div class="modal">
    <h3>👤 Add New Member</h3>
    <form method="POST">
      <div class="form-row">
        <div class="form-group">
          <label>Full Name</label>
          <input type="text" name="name" placeholder="Full name" required>
        </div>
        <div class="form-group">
          <label>Phone</label>
          <input type="text" name="phone" placeholder="Phone number">
        </div>
      </div>
      <div class="form-group">
        <label>Email</label>
        <input type="email" name="email" placeholder="Email address" required>
      </div>
      <div class="form-group">
        <label>Address</label>
        <textarea name="address" rows="2" placeholder="Address"></textarea>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label>Username</label>
          <input type="text" name="username" placeholder="Login username" required>
        </div>
        <div class="form-group">
          <label>Password</label>
          <input type="password" name="password" placeholder="Password" required>
        </div>
      </div>
      <div class="modal-actions">
        <button type="submit" name="add_member" class="btn">Add Member</button>
        <button type="button" class="btn-cancel" onclick="document.getElementById('addModal').classList.remove('open')">Cancel</button>
      </div>
    </form>
  </div>
</div>
</body>
</html>
