<?php
require_once 'config.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php'); exit;
}

$success = ''; $error = '';

// Mark fine as paid
if (isset($_GET['pay'])) {
    $fine_id = intval($_GET['pay']);
    mysqli_query($conn, "UPDATE fines SET paid_status='paid', paid_date=CURDATE() WHERE fine_id=$fine_id");
    $success = 'Fine marked as paid!';
}

// Mark all fines paid for a member
if (isset($_GET['pay_all'])) {
    $member_id = intval($_GET['pay_all']);
    mysqli_query($conn, "UPDATE fines SET paid_status='paid', paid_date=CURDATE() WHERE member_id=$member_id AND paid_status='unpaid'");
    $success = 'All fines for member marked as paid!';
}

// Stats
$total_fine    = mysqli_fetch_row(mysqli_query($conn, "SELECT COALESCE(SUM(fine_amount),0) FROM fines"))[0];
$unpaid_fine   = mysqli_fetch_row(mysqli_query($conn, "SELECT COALESCE(SUM(fine_amount),0) FROM fines WHERE paid_status='unpaid'"))[0];
$paid_fine     = mysqli_fetch_row(mysqli_query($conn, "SELECT COALESCE(SUM(fine_amount),0) FROM fines WHERE paid_status='paid'"))[0];
$unpaid_count  = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM fines WHERE paid_status='unpaid'"))[0];

// Filter
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$where  = $filter === 'unpaid' ? "WHERE f.paid_status='unpaid'" : ($filter === 'paid' ? "WHERE f.paid_status='paid'" : '');
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
if ($search) {
    $where = $where ? "$where AND m.name LIKE '%$search%'" : "WHERE m.name LIKE '%$search%'";
}

$fines = mysqli_query($conn,
    "SELECT f.*, m.name AS member_name, m.email,
            b.title AS book_title, ir.issue_date, ir.due_date, ir.return_date
     FROM fines f
     JOIN members m       ON f.member_id = m.member_id
     JOIN issue_records ir ON f.issue_id  = ir.issue_id
     JOIN books b          ON ir.book_id  = b.book_id
     $where
     ORDER BY f.paid_status ASC, f.fine_id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Fines — Library MS</title>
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
  .page-header{margin-bottom:24px;}
  .page-header h1{font-family:'Playfair Display',serif;font-size:1.5rem;}
  .page-header p{color:var(--muted);font-size:0.85rem;margin-top:4px;}

  /* Stats */
  .stats{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:28px;}
  .stat-card{background:var(--card);border:1.5px solid var(--border);border-radius:14px;padding:20px;animation:fadeUp 0.4s ease both;}
  @keyframes fadeUp{from{opacity:0;transform:translateY(14px);}to{opacity:1;transform:translateY(0);}}
  .stat-card:nth-child(1){border-top:3px solid var(--accent);animation-delay:0.05s;}
  .stat-card:nth-child(2){border-top:3px solid var(--accent4);animation-delay:0.10s;}
  .stat-card:nth-child(3){border-top:3px solid var(--accent3);animation-delay:0.15s;}
  .stat-card:nth-child(4){border-top:3px solid var(--accent2);animation-delay:0.20s;}
  .stat-icon{font-size:1.4rem;margin-bottom:8px;}
  .stat-value{font-size:1.7rem;font-weight:700;}
  .stat-label{font-size:0.73rem;color:var(--muted);margin-top:4px;}

  /* Toolbar */
  .toolbar{display:flex;gap:12px;margin-bottom:20px;flex-wrap:wrap;align-items:center;}
  .filter-btn{padding:8px 18px;border-radius:20px;border:1px solid var(--border);background:transparent;color:var(--muted);font-size:0.82rem;cursor:pointer;text-decoration:none;font-family:'DM Sans',sans-serif;transition:all 0.2s;}
  .filter-btn.active,.filter-btn:hover{background:rgba(79,142,247,0.1);color:var(--text);border-color:var(--accent);}
  .search-input{padding:9px 14px;background:var(--bg);border:1.5px solid var(--border);border-radius:10px;color:var(--text);font-family:'DM Sans',sans-serif;font-size:0.85rem;outline:none;width:240px;transition:border-color 0.2s;}
  .search-input:focus{border-color:var(--accent);}
  .btn{padding:9px 18px;background:var(--accent);color:#fff;border:none;border-radius:10px;font-size:0.85rem;font-weight:600;cursor:pointer;font-family:'DM Sans',sans-serif;}

  .success{background:rgba(79,247,162,0.08);border:1px solid rgba(79,247,162,0.25);color:var(--accent3);padding:12px 16px;border-radius:8px;font-size:0.85rem;margin-bottom:18px;}
  .error{background:rgba(247,79,106,0.1);border:1px solid rgba(247,79,106,0.3);color:#f74f6a;padding:12px 16px;border-radius:8px;font-size:0.85rem;margin-bottom:18px;}

  .table-card{background:var(--card);border:1.5px solid var(--border);border-radius:14px;overflow:hidden;}
  .table-header{padding:16px 22px;border-bottom:1px solid var(--border);}
  .table-header h3{font-size:0.95rem;font-weight:600;}
  table{width:100%;border-collapse:collapse;}
  th{padding:12px 16px;text-align:left;font-size:0.7rem;color:var(--muted);text-transform:uppercase;letter-spacing:0.5px;border-bottom:1px solid var(--border);background:rgba(255,255,255,0.02);}
  td{padding:13px 16px;font-size:0.82rem;border-bottom:1px solid rgba(255,255,255,0.04);vertical-align:middle;}
  tr:last-child td{border-bottom:none;}
  tr:hover td{background:rgba(255,255,255,0.02);}
  .badge{display:inline-block;padding:3px 10px;border-radius:20px;font-size:0.7rem;font-weight:600;}
  .badge-unpaid{background:rgba(247,79,110,0.15);color:var(--accent4);}
  .badge-paid{background:rgba(79,247,162,0.12);color:var(--accent3);}
  .fine-amt{font-weight:700;color:#f74f6a;}
  .fine-amt-paid{font-weight:700;color:var(--accent3);}
  .btn-pay{padding:5px 14px;background:rgba(79,247,162,0.1);color:var(--accent3);border:1px solid rgba(79,247,162,0.25);border-radius:7px;font-size:0.75rem;font-weight:600;text-decoration:none;cursor:pointer;white-space:nowrap;}
  .btn-pay:hover{background:rgba(79,247,162,0.2);}
  .btn-payall{padding:5px 14px;background:rgba(247,162,79,0.1);color:var(--accent2);border:1px solid rgba(247,162,79,0.25);border-radius:7px;font-size:0.75rem;font-weight:600;text-decoration:none;}
  .avatar{width:30px;height:30px;border-radius:50%;background:var(--accent);display:inline-flex;align-items:center;justify-content:center;font-size:0.75rem;font-weight:700;margin-right:8px;vertical-align:middle;}
</style>
</head>
<body>
<aside class="sidebar">
  <div class="sidebar-logo"><h2>📚 Library MS</h2><p>Admin Panel</p></div>
  <span class="nav-section">Main</span>
  <a href="admin_dashboard.php" class="nav-item"><span class="nav-icon">🏠</span> Dashboard</a>
  <a href="books.php"           class="nav-item"><span class="nav-icon">📖</span> Books</a>
  <a href="members.php"         class="nav-item"><span class="nav-icon">👥</span> Members</a>
  <span class="nav-section">Transactions</span>
  <a href="issue_book.php"      class="nav-item"><span class="nav-icon">📋</span> Issue Book</a>
  <a href="return_book.php"     class="nav-item"><span class="nav-icon">↩️</span> Return Book</a>
  <a href="fines.php"           class="nav-item active"><span class="nav-icon">💰</span> Fines</a>
  <span class="nav-section">QR System</span>
  <a href="qr_generate.php"     class="nav-item"><span class="nav-icon">📱</span> QR Codes</a>
  <a href="qr_scanner.php"      class="nav-item"><span class="nav-icon">📷</span> QR Scanner</a>
  <div class="sidebar-bottom">
    <a href="logout.php" class="logout-btn">🚪 Logout</a>
  </div>
</aside>

<main class="main">
  <div class="page-header">
    <h1>💰 Fines</h1>
    <p>Track and collect overdue fines from members.</p>
  </div>

  <?php if ($success): ?><div class="success">✅ <?= $success ?></div><?php endif; ?>
  <?php if ($error):   ?><div class="error">⚠️ <?= $error ?></div><?php endif; ?>

  <!-- Stats -->
  <div class="stats">
    <div class="stat-card">
      <div class="stat-icon">💰</div>
      <div class="stat-value">₹<?= number_format($total_fine, 2) ?></div>
      <div class="stat-label">Total Fines</div>
    </div>
    <div class="stat-card">
      <div class="stat-icon">⚠️</div>
      <div class="stat-value" style="color:#f74f6a;">₹<?= number_format($unpaid_fine, 2) ?></div>
      <div class="stat-label">Unpaid Amount</div>
    </div>
    <div class="stat-card">
      <div class="stat-icon">✅</div>
      <div class="stat-value" style="color:#4ff7a2;">₹<?= number_format($paid_fine, 2) ?></div>
      <div class="stat-label">Collected Amount</div>
    </div>
    <div class="stat-card">
      <div class="stat-icon">📋</div>
      <div class="stat-value" style="color:var(--accent2);"><?= $unpaid_count ?></div>
      <div class="stat-label">Pending Fines</div>
    </div>
  </div>

  <!-- Toolbar -->
  <form method="GET" class="toolbar">
    <a href="fines.php?filter=all"    class="filter-btn <?= $filter==='all'    ? 'active':'' ?>">All</a>
    <a href="fines.php?filter=unpaid" class="filter-btn <?= $filter==='unpaid' ? 'active':'' ?>">Unpaid</a>
    <a href="fines.php?filter=paid"   class="filter-btn <?= $filter==='paid'   ? 'active':'' ?>">Paid</a>
    <input type="hidden" name="filter" value="<?= $filter ?>">
    <input type="text" name="search" class="search-input" placeholder="🔍 Search member..." value="<?= htmlspecialchars($search) ?>">
    <button type="submit" class="btn">Search</button>
    <?php if ($search): ?><a href="fines.php" class="btn" style="background:var(--border);">Clear</a><?php endif; ?>
  </form>

  <!-- Fines Table -->
  <div class="table-card">
    <div class="table-header">
      <h3>💳 Fine Records</h3>
    </div>
    <table>
      <thead>
        <tr><th>#</th><th>Member</th><th>Book</th><th>Days Late</th><th>Fine</th><th>Status</th><th>Paid Date</th><th>Action</th></tr>
      </thead>
      <tbody>
        <?php while ($f = mysqli_fetch_assoc($fines)): ?>
        <tr>
          <td><?= $f['fine_id'] ?></td>
          <td>
            <span class="avatar"><?= strtoupper(substr($f['member_name'],0,1)) ?></span>
            <?= htmlspecialchars($f['member_name']) ?>
          </td>
          <td><?= htmlspecialchars($f['book_title']) ?></td>
          <td><?= $f['days_overdue'] ?> days</td>
          <td class="<?= $f['paid_status']==='paid' ? 'fine-amt-paid' : 'fine-amt' ?>">₹<?= number_format($f['fine_amount'],2) ?></td>
          <td><span class="badge badge-<?= $f['paid_status'] ?>"><?= ucfirst($f['paid_status']) ?></span></td>
          <td><?= $f['paid_date'] ?? '—' ?></td>
          <td>
            <?php if ($f['paid_status'] === 'unpaid'): ?>
            <div style="display:flex;gap:8px;">
              <a href="fines.php?pay=<?= $f['fine_id'] ?>&filter=<?= $filter ?>" class="btn-pay">✅ Mark Paid</a>
              <a href="fines.php?pay_all=<?= $f['member_id'] ?>&filter=<?= $filter ?>" class="btn-payall">Pay All</a>
            </div>
            <?php else: ?>
            <span style="color:var(--muted);font-size:0.78rem;">Cleared</span>
            <?php endif; ?>
          </td>
        </tr>
        <?php endwhile; ?>
        <?php if (mysqli_num_rows($fines) === 0): ?>
        <tr><td colspan="8" style="text-align:center;color:var(--muted);padding:30px;">No fine records found</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</main>
</body>
</html>
