<?php
require_once 'config.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php'); exit;
}

// Stats
$total_books   = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM books"))[0];
$total_members = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM members"))[0];
$issued_books  = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM issue_records WHERE status='issued'"))[0];
$unpaid_fines  = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM fines WHERE paid_status='unpaid'"))[0];
$overdue       = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM issue_records WHERE status='issued' AND due_date < CURDATE()"))[0];

// Recent issues
$recent = mysqli_query($conn, "SELECT ir.issue_id, m.name, b.title, ir.issue_date, ir.due_date, ir.status 
    FROM issue_records ir 
    JOIN members m ON ir.member_id = m.member_id 
    JOIN books b ON ir.book_id = b.book_id 
    ORDER BY ir.issue_id DESC LIMIT 7");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard — Library MS</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<style>
  :root {
    --bg: #0f1117; --card: #181c2a; --border: #252a3d;
    --accent: #4f8ef7; --accent2: #f7a24f; --accent3: #4ff7a2;
    --accent4: #f74f8e; --accent5: #a24ff7;
    --text: #e8eaf6; --muted: #6b7399;
  }
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body { background: var(--bg); font-family: 'DM Sans', sans-serif; color: var(--text); display: flex; min-height: 100vh; }

  /* Sidebar */
  .sidebar {
    width: 240px; background: var(--card); border-right: 1px solid var(--border);
    display: flex; flex-direction: column; padding: 24px 0; position: fixed; height: 100vh; z-index: 10;
  }
  .sidebar-logo { padding: 0 24px 24px; border-bottom: 1px solid var(--border); margin-bottom: 16px; }
  .sidebar-logo h2 { font-family: 'Playfair Display', serif; font-size: 1.1rem; color: var(--text); }
  .sidebar-logo p { font-size: 0.72rem; color: var(--muted); margin-top: 2px; }
  .nav-item {
    display: flex; align-items: center; gap: 12px;
    padding: 11px 24px; color: var(--muted); text-decoration: none;
    font-size: 0.88rem; font-weight: 500; transition: all 0.2s;
    border-left: 3px solid transparent;
  }
  .nav-item:hover, .nav-item.active {
    color: var(--text); background: rgba(79,142,247,0.07);
    border-left-color: var(--accent);
  }
  .nav-icon { font-size: 1.1rem; width: 20px; }
  .nav-section { padding: 16px 24px 6px; font-size: 0.65rem; color: var(--muted); text-transform: uppercase; letter-spacing: 1px; }
  .sidebar-bottom { margin-top: auto; padding: 16px 24px; border-top: 1px solid var(--border); }
  .user-info { display: flex; align-items: center; gap: 10px; }
  .user-avatar { width: 34px; height: 34px; border-radius: 50%; background: var(--accent); display: flex; align-items: center; justify-content: center; font-size: 0.9rem; font-weight: 700; }
  .user-name { font-size: 0.82rem; color: var(--text); font-weight: 500; }
  .user-role { font-size: 0.7rem; color: var(--muted); }
  .logout-btn { display: block; margin-top: 12px; text-align: center; background: rgba(247,79,110,0.1); color: #f74f6e; border: 1px solid rgba(247,79,110,0.25); border-radius: 8px; padding: 8px; font-size: 0.8rem; text-decoration: none; transition: background 0.2s; }
  .logout-btn:hover { background: rgba(247,79,110,0.2); }

  /* Main */
  .main { margin-left: 240px; flex: 1; padding: 32px; }
  .page-header { margin-bottom: 28px; }
  .page-header h1 { font-family: 'Playfair Display', serif; font-size: 1.6rem; color: var(--text); }
  .page-header p { color: var(--muted); font-size: 0.85rem; margin-top: 4px; }

  /* Stats */
  .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 18px; margin-bottom: 28px; }
  .stat-card {
    background: var(--card); border: 1.5px solid var(--border);
    border-radius: 14px; padding: 22px 20px;
    transition: transform 0.2s; cursor: default;
    animation: fadeUp 0.5s ease both;
  }
  .stat-card:hover { transform: translateY(-3px); }
  @keyframes fadeUp { from { opacity:0; transform:translateY(16px); } to { opacity:1; transform:translateY(0); } }
  .stat-card:nth-child(1) { border-top: 3px solid var(--accent);  animation-delay:0.05s; }
  .stat-card:nth-child(2) { border-top: 3px solid var(--accent3); animation-delay:0.10s; }
  .stat-card:nth-child(3) { border-top: 3px solid var(--accent2); animation-delay:0.15s; }
  .stat-card:nth-child(4) { border-top: 3px solid var(--accent4); animation-delay:0.20s; }
  .stat-card:nth-child(5) { border-top: 3px solid var(--accent5); animation-delay:0.25s; }
  .stat-icon { font-size: 1.6rem; margin-bottom: 10px; }
  .stat-value { font-size: 2rem; font-weight: 700; color: var(--text); line-height: 1; }
  .stat-label { font-size: 0.75rem; color: var(--muted); margin-top: 6px; }

  /* Quick Actions */
  .actions-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 12px; margin-bottom: 28px; }
  .action-btn {
    background: var(--card); border: 1.5px solid var(--border);
    border-radius: 12px; padding: 16px; text-align: center;
    text-decoration: none; color: var(--text); font-size: 0.82rem;
    font-weight: 500; transition: all 0.2s; display: block;
  }
  .action-btn:hover { border-color: var(--accent); background: rgba(79,142,247,0.07); transform: translateY(-2px); }
  .action-btn .icon { font-size: 1.4rem; margin-bottom: 8px; display: block; }

  /* Table */
  .section-card { background: var(--card); border: 1.5px solid var(--border); border-radius: 14px; overflow: hidden; }
  .section-header { padding: 18px 22px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; }
  .section-header h3 { font-size: 0.95rem; font-weight: 600; }
  .section-header a { font-size: 0.78rem; color: var(--accent); text-decoration: none; }
  table { width: 100%; border-collapse: collapse; }
  th { padding: 12px 18px; text-align: left; font-size: 0.72rem; color: var(--muted); text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 1px solid var(--border); background: rgba(255,255,255,0.02); }
  td { padding: 13px 18px; font-size: 0.83rem; border-bottom: 1px solid rgba(255,255,255,0.04); }
  tr:last-child td { border-bottom: none; }
  tr:hover td { background: rgba(255,255,255,0.02); }
  .badge { display: inline-block; padding: 3px 10px; border-radius: 20px; font-size: 0.7rem; font-weight: 600; }
  .badge-issued   { background: rgba(79,142,247,0.15);  color: var(--accent); }
  .badge-returned { background: rgba(79,247,162,0.12);  color: var(--accent3); }
  .badge-overdue  { background: rgba(247,79,110,0.12);  color: var(--accent4); }
</style>
</head>
<body>

<!-- Sidebar -->
<aside class="sidebar">
  <div class="sidebar-logo">
    <h2>📚 Library MS</h2>
    <p>Admin Panel</p>
  </div>
  <span class="nav-section">Main</span>
  <a href="admin_dashboard.php" class="nav-item active"><span class="nav-icon">🏠</span> Dashboard</a>
  <a href="books.php"           class="nav-item"><span class="nav-icon">📖</span> Books</a>
  <a href="members.php"         class="nav-item"><span class="nav-icon">👥</span> Members</a>
  <span class="nav-section">Transactions</span>
  <a href="issue_book.php"      class="nav-item"><span class="nav-icon">📋</span> Issue Book</a>
  <a href="return_book.php"     class="nav-item"><span class="nav-icon">↩️</span> Return Book</a>
  <a href="fines.php"           class="nav-item"><span class="nav-icon">💰</span> Fines</a>
  <span class="nav-section">QR System</span>
  <a href="qr_generate.php"     class="nav-item"><span class="nav-icon">📱</span> QR Codes</a>
  <a href="qr_scanner.php"      class="nav-item"><span class="nav-icon">📷</span> QR Scanner</a>
  <div class="sidebar-bottom">
    <div class="user-info">
      <div class="user-avatar">A</div>
      <div>
        <div class="user-name"><?= htmlspecialchars($_SESSION['name']) ?></div>
        <div class="user-role">Administrator</div>
      </div>
    </div>
    <a href="logout.php" class="logout-btn">🚪 Logout</a>
  </div>
</aside>

<!-- Main Content -->
<main class="main">
  <div class="page-header">
    <h1>Dashboard</h1>
    <p>Welcome back, <?= htmlspecialchars($_SESSION['name']) ?>! Here's what's happening today.</p>
  </div>

  <!-- Stats -->
  <div class="stats-grid">
    <div class="stat-card">
      <div class="stat-icon">📖</div>
      <div class="stat-value"><?= $total_books ?></div>
      <div class="stat-label">Total Books</div>
    </div>
    <div class="stat-card">
      <div class="stat-icon">👥</div>
      <div class="stat-value"><?= $total_members ?></div>
      <div class="stat-label">Total Members</div>
    </div>
    <div class="stat-card">
      <div class="stat-icon">📋</div>
      <div class="stat-value"><?= $issued_books ?></div>
      <div class="stat-label">Books Issued</div>
    </div>
    <div class="stat-card">
      <div class="stat-icon">⚠️</div>
      <div class="stat-value"><?= $overdue ?></div>
      <div class="stat-label">Overdue Books</div>
    </div>
    <div class="stat-card">
      <div class="stat-icon">💰</div>
      <div class="stat-value"><?= $unpaid_fines ?></div>
      <div class="stat-label">Unpaid Fines</div>
    </div>
  </div>

  <!-- Quick Actions -->
  <div class="actions-grid" style="margin-bottom:28px;">
    <a href="books.php?action=add"   class="action-btn"><span class="icon">➕</span>Add Book</a>
    <a href="members.php?action=add" class="action-btn"><span class="icon">👤</span>Add Member</a>
    <a href="issue_book.php"         class="action-btn"><span class="icon">📤</span>Issue Book</a>
    <a href="return_book.php"        class="action-btn"><span class="icon">📥</span>Return Book</a>
    <a href="fines.php"              class="action-btn"><span class="icon">💳</span>View Fines</a>
  </div>

  <!-- Recent Issues Table -->
  <div class="section-card">
    <div class="section-header">
      <h3>📋 Recent Issue Records</h3>
      <a href="issue_book.php">View All →</a>
    </div>
    <table>
      <thead>
        <tr>
          <th>#</th><th>Member</th><th>Book</th><th>Issue Date</th><th>Due Date</th><th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php while ($row = mysqli_fetch_assoc($recent)): ?>
        <tr>
          <td><?= $row['issue_id'] ?></td>
          <td><?= htmlspecialchars($row['name']) ?></td>
          <td><?= htmlspecialchars($row['title']) ?></td>
          <td><?= $row['issue_date'] ?></td>
          <td><?= $row['due_date'] ?></td>
          <td><span class="badge badge-<?= $row['status'] ?>"><?= ucfirst($row['status']) ?></span></td>
        </tr>
        <?php endwhile; ?>
        <?php if (mysqli_num_rows($recent) === 0): ?>
        <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:30px;">No records yet</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</main>

</body>
</html>
