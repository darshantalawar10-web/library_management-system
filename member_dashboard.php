<?php
require_once 'config.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'member') {
    header('Location: login.php'); exit;
}

// Get member details with gamification stats
$user_id = $_SESSION['user_id'];
$member  = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT m.* FROM members m
     JOIN users u ON m.member_id = u.member_id
     WHERE u.user_id = $user_id"));

if (!$member) { header('Location: logout.php'); exit; }
$member_id = $member['member_id'];

// Stats
$currently_issued = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM issue_records WHERE member_id=$member_id AND status='issued'"))[0];
$total_borrowed   = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM issue_records WHERE member_id=$member_id"))[0];
$overdue_books    = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM issue_records WHERE member_id=$member_id AND status='overdue'"))[0];
$pending_fine     = mysqli_fetch_row(mysqli_query($conn, "SELECT COALESCE(SUM(fine_amount),0) FROM fines WHERE member_id=$member_id AND paid_status='unpaid'"))[0];

// GAMIFICATION STATS (New)
$total_points     = $member['total_points'] ?? 0;
$current_streak   = $member['current_streak'] ?? 0;
$books_read       = $member['books_read'] ?? 0;

// Get earned badges
$earned_badges = mysqli_query($conn,
    "SELECT b.badge_name, b.badge_icon, b.badge_color 
     FROM user_badges ub 
     JOIN badges b ON ub.badge_id = b.badge_id 
     WHERE ub.member_id = $member_id 
     ORDER BY ub.earned_date DESC LIMIT 5");

// Currently issued books
$issued_books = mysqli_query($conn,
    "SELECT ir.issue_id, ir.issue_date, ir.due_date, ir.status,
            b.title, b.author, c.category_name,
            DATEDIFF(CURDATE(), ir.due_date) AS days_late
     FROM issue_records ir
     JOIN books b ON ir.book_id = b.book_id
     LEFT JOIN categories c ON b.category_id = c.category_id
     WHERE ir.member_id = $member_id AND ir.status IN ('issued','overdue')
     ORDER BY ir.due_date ASC");

// Reading history
$history = mysqli_query($conn,
    "SELECT ir.issue_date, ir.due_date, ir.return_date, ir.status,
            b.title, b.author, c.category_name
     FROM issue_records ir
     JOIN books b ON ir.book_id = b.book_id
     LEFT JOIN categories c ON b.category_id = c.category_id
     WHERE ir.member_id = $member_id AND ir.status = 'returned'
     ORDER BY ir.return_date DESC LIMIT 10");

// Unpaid fines
$fines = mysqli_query($conn,
    "SELECT f.*, b.title, ir.due_date
     FROM fines f
     JOIN issue_records ir ON f.issue_id = ir.issue_id
     JOIN books b ON ir.book_id = b.book_id
     WHERE f.member_id = $member_id AND f.paid_status = 'unpaid'");

// Available books for browsing
$available = mysqli_query($conn,
    "SELECT b.*, c.category_name FROM books b
     LEFT JOIN categories c ON b.category_id = c.category_id
     WHERE b.available_copies > 0
     ORDER BY b.title LIMIT 8");

// Check for new badges (session flash)
$new_badges_display = '';
if (isset($_SESSION['new_badges']) && !empty($_SESSION['new_badges'])) {
    $new_badges_display = '<div class="badge-popup">🏆 New Badge Earned!</div>';
    unset($_SESSION['new_badges']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Library — <?= htmlspecialchars($member['name']) ?></title>
<link rel="manifest" href="manifest.json">
<meta name="theme-color" content="#2a5298">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<style>
  :root{--bg:#0f1117;--card:#181c2a;--border:#252a3d;--accent:#4f8ef7;--accent2:#f7a24f;--accent3:#4ff7a2;--accent4:#f74f8e;--accent5:#a24ff7;--text:#e8eaf6;--muted:#6b7399;}
  *{box-sizing:border-box;margin:0;padding:0;}
  body{background:var(--bg);font-family:'DM Sans',sans-serif;color:var(--text);display:flex;min-height:100vh;}

  /* Sidebar */
  .sidebar{width:240px;background:var(--card);border-right:1px solid var(--border);display:flex;flex-direction:column;padding:24px 0;position:fixed;height:100vh;}
  .sidebar-logo{padding:0 24px 24px;border-bottom:1px solid var(--border);margin-bottom:16px;}
  .sidebar-logo h2{font-family:'Playfair Display',serif;font-size:1.1rem;}
  .sidebar-logo p{font-size:0.72rem;color:var(--muted);margin-top:2px;}
  .nav-item{display:flex;align-items:center;gap:12px;padding:11px 24px;color:var(--muted);text-decoration:none;font-size:0.88rem;font-weight:500;transition:all 0.2s;border-left:3px solid transparent;}
  .nav-item:hover,.nav-item.active{color:var(--text);background:rgba(79,142,247,0.07);border-left-color:var(--accent);}
  .nav-icon{font-size:1.1rem;width:20px;}
  .nav-section{padding:16px 24px 6px;font-size:0.65rem;color:var(--muted);text-transform:uppercase;letter-spacing:1px;}
  .sidebar-bottom{margin-top:auto;padding:16px 24px;border-top:1px solid var(--border);}
  .user-info{display:flex;align-items:center;gap:10px;margin-bottom:12px;}
  .user-avatar{width:38px;height:38px;border-radius:50%;background:var(--accent5);display:flex;align-items:center;justify-content:center;font-size:1rem;font-weight:700;flex-shrink:0;}
  .user-name{font-size:0.85rem;font-weight:500;}
  .user-role{font-size:0.7rem;color:var(--muted);}
  .logout-btn{display:block;text-align:center;background:rgba(247,79,110,0.1);color:#f74f6e;border:1px solid rgba(247,79,110,0.25);border-radius:8px;padding:8px;font-size:0.8rem;text-decoration:none;}

  /* Gamification Stats in Sidebar */
  .gamification-card{background:rgba(79,142,247,0.1);border:1px solid rgba(79,142,247,0.2);border-radius:10px;padding:12px;margin:16px 24px;}
  .gamification-row{display:flex;justify-content:space-between;padding:4px 0;font-size:0.8rem;}
  .gamification-row span:first-child{color:var(--muted);}
  .gamification-row span:last-child{font-weight:600;}
  .streak-hot{color:#f7a24f;}
  .points-gem{color:#4ff7a2;}
  .books-icon{color:#4f8ef7;}

  /* Badges display */
  .badges-row{display:flex;gap:8px;margin-top:8px;flex-wrap:wrap;}
  .badge-icon{font-size:1.4rem;}

  /* Main */
  .main{margin-left:240px;flex:1;padding:32px;}
  .page-header{margin-bottom:28px;}
  .page-header h1{font-family:'Playfair Display',serif;font-size:1.5rem;}
  .page-header p{color:var(--muted);font-size:0.85rem;margin-top:4px;}

  /* Stats */
  .stats{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:28px;}
  .stat-card{background:var(--card);border:1.5px solid var(--border);border-radius:14px;padding:20px;animation:fadeUp 0.4s ease both;}
  @keyframes fadeUp{from{opacity:0;transform:translateY(14px);}to{opacity:1;transform:translateY(0);}}
  .stat-card:nth-child(1){border-top:3px solid var(--accent);animation-delay:0.05s;}
  .stat-card:nth-child(2){border-top:3px solid var(--accent3);animation-delay:0.10s;}
  .stat-card:nth-child(3){border-top:3px solid var(--accent4);animation-delay:0.15s;}
  .stat-card:nth-child(4){border-top:3px solid var(--accent2);animation-delay:0.20s;}
  .stat-icon{font-size:1.5rem;margin-bottom:8px;}
  .stat-value{font-size:1.8rem;font-weight:700;}
  .stat-label{font-size:0.73rem;color:var(--muted);margin-top:4px;}

  /* Alert */
  .alert{background:rgba(247,79,110,0.08);border:1px solid rgba(247,79,110,0.25);border-radius:10px;padding:14px 18px;margin-bottom:24px;font-size:0.85rem;color:#f74f6a;}

  /* Badge Popup */
  .badge-popup{position:fixed;top:20px;right:20px;background:linear-gradient(45deg,#f093fb,#f5576c);color:white;padding:16px 24px;border-radius:12px;box-shadow:0 10px30px rgba(0,0,0,0.3);animation:slideIn 0.5s ease;z-index:1000;font-weight:600;}
  @keyframes slideIn{from{transform:translateX(400px);}to{transform:translateX(0);}}

  /* Section */
  .section-title{font-size:1rem;font-weight:600;margin-bottom:16px;display:flex;align-items:center;gap:8px;}
  .grid2{display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:28px;}

  /* Table card */
  .table-card{background:var(--card);border:1.5px solid var(--border);border-radius:14px;overflow:hidden;margin-bottom:24px;}
  .table-header{padding:16px 20px;border-bottom:1px solid var(--border);}
  table{width:100%;border-collapse:collapse;}
  th{padding:11px 16px;text-align:left;font-size:0.7rem;color:var(--muted);text-transform:uppercase;letter-spacing:0.5px;border-bottom:1px solid var(--border);background:rgba(255,255,255,0.02);}
  td{padding:12px 16px;font-size:0.82rem;border-bottom:1px solid rgba(255,255,255,0.04);}
  tr:last-child td{border-bottom:none;}
  tr:hover td{background:rgba(255,255,255,0.02);}
  .badge{display:inline-block;padding:3px 10px;border-radius:20px;font-size:0.7rem;font-weight:600;}
  .badge-issued{background:rgba(79,142,247,0.15);color:var(--accent);}
  .badge-returned{background:rgba(79,247,162,0.12);color:var(--accent3);}
  .badge-overdue{background:rgba(247,79,110,0.12);color:var(--accent4);}
  .fine-tag{color:#f74f6a;font-weight:600;}
  .ok-tag{color:var(--accent3);}
  .due-warn{color:var(--accent2);font-weight:600;}

  /* Book browse cards */
  .books-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:14px;margin-bottom:28px;}
  .book-card{background:var(--card);border:1.5px solid var(--border);border-radius:12px;padding:18px;transition:transform 0.2s,border-color 0.2s;}
  .book-card:hover{transform:translateY(-3px);border-color:var(--accent);}
  .book-cover{width:40px;height:52px;background:linear-gradient(135deg,var(--accent),var(--accent5));border-radius:4px;margin-bottom:12px;display:flex;align-items:center;justify-content:center;font-size:1.2rem;}
  .book-title{font-size:0.85rem;font-weight:600;margin-bottom:4px;line-height:1.3;}
  .book-author{font-size:0.75rem;color:var(--muted);margin-bottom:8px;}
  .book-cat{font-size:0.68rem;padding:2px 8px;background:rgba(79,142,247,0.1);color:var(--accent);border-radius:4px;display:inline-block;}
  .avail-badge{font-size:0.68rem;color:var(--accent3);margin-top:6px;display:block;}

  /* Profile card */
  .profile-card{background:var(--card);border:1.5px solid var(--border);border-radius:14px;padding:24px;}
  .profile-avatar{width:60px;height:60px;border-radius:50%;background:var(--accent5);display:flex;align-items:center;justify-content:center;font-size:1.5rem;font-weight:700;margin-bottom:14px;}
  .profile-name{font-size:1.1rem;font-weight:600;margin-bottom:4px;}
  .profile-email{font-size:0.8rem;color:var(--muted);margin-bottom:16px;}
  .profile-row{display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid rgba(255,255,255,0.05);font-size:0.82rem;}
  .profile-row:last-child{border-bottom:none;}
  .profile-row span:first-child{color:var(--muted);}
  .status-active{color:var(--accent3);font-weight:600;}
</style>
</head>
<body>
<?= $new_badges_display ?>
<aside class="sidebar">
  <div class="sidebar-logo"><h2>📚 Library MS</h2><p>Member Portal</p></div>
  <span class="nav-section">Menu</span>
  <a href="member_dashboard.php" class="nav-item active"><span class="nav-icon">🏠</span> Dashboard</a>
  <a href="browse_books.php"     class="nav-item"><span class="nav-icon">🔍</span> Browse Books</a>
  <a href="recommendations.php"  class="nav-item"><span class="nav-icon">🤖</span> AI Recommendations</a>
  <a href="leaderboard.php"      class="nav-item"><span class="nav-icon">🏆</span> Leaderboard</a>

  <div class="gamification-card">
    <div class="gamification-row">
      <span>💎 Points</span>
      <span class="points-gem"><?= number_format($total_points) ?></span>
    </div>
    <div class="gamification-row">
      <span>🔥 Streak</span>
      <span class="streak-hot"><?= $current_streak ?> days</span>
    </div>
    <div class="gamification-row">
      <span>📚 Read</span>
      <span class="books-icon"><?= $books_read ?> books</span>
    </div>
    <?php if (mysqli_num_rows($earned_badges) > 0): ?>
    <div style="margin-top:8px;border-top:1px solid rgba(255,255,255,0.1);padding-top:8px;">
      <span style="font-size:0.7rem;color:var(--muted);display:block;margin-bottom:4px;">Badges:</span>
      <div class="badges-row">
        <?php while ($badge = mysqli_fetch_assoc($earned_badges)): ?>
          <span class="badge-icon" title="<?= $badge['badge_name'] ?>"><?= $badge['badge_icon'] ?></span>
        <?php endwhile; ?>
      </div>
    </div>
    <?php endif; ?>
  </div>

  <div class="sidebar-bottom">
    <div class="user-info">
      <div class="user-avatar"><?= strtoupper(substr($member['name'],0,1)) ?></div>
      <div>
        <div class="user-name"><?= htmlspecialchars($member['name']) ?></div>
        <div class="user-role">Member</div>
      </div>
    </div>
    <a href="logout.php" class="logout-btn">🚪 Logout</a>
  </div>
</aside>

<main class="main">
  <div class="page-header">
    <h1>Welcome, <?= htmlspecialchars(explode(' ', $member['name'])[0]) ?>! 👋</h1>
    <p>Here's your library activity overview.</p>
  </div>

  <?php if ($overdue_books > 0): ?>
  <div class="alert">
    ⚠️ You have <strong><?= $overdue_books ?> overdue book(s)</strong>! Please return them immediately to avoid more fines.
  </div>
  <?php endif; ?>

  <?php if ($pending_fine > 0): ?>
  <div class="alert">
    💰 You have an unpaid fine of <strong>₹<?= number_format($pending_fine,2) ?></strong>. Please pay at the library counter.
  </div>
  <?php endif; ?>

  <!-- Stats -->
  <div class="stats">
    <div class="stat-card">
      <div class="stat-icon">📖</div>
      <div class="stat-value"><?= $currently_issued ?></div>
      <div class="stat-label">Books Issued</div>
    </div>
    <div class="stat-card">
      <div class="stat-icon">📚</div>
      <div class="stat-value"><?= $total_borrowed ?></div>
      <div class="stat-label">Total Borrowed</div>
    </div>
    <div class="stat-card">
      <div class="stat-icon">⚠️</div>
      <div class="stat-value" style="color:#f74f6a;"><?= $overdue_books ?></div>
      <div class="stat-label">Overdue Books</div>
    </div>
    <div class="stat-card">
      <div class="stat-icon">💰</div>
      <div class="stat-value" style="color:var(--accent2);">₹<?= number_format($pending_fine,2) ?></div>
      <div class="stat-label">Pending Fine</div>
    </div>
  </div>

  <div class="grid2">
    <!-- Currently Issued -->
    <div>
      <div class="section-title">📋 Currently Issued Books</div>
      <div class="table-card">
        <table>
          <thead><tr><th>Book</th><th>Due Date</th><th>Status</th><th>Fine</th></tr></thead>
          <tbody>
            <?php
            $has = false;
            while ($b = mysqli_fetch_assoc($issued_books)):
              $has = true;
              $late = max(0, intval($b['days_late']));
              $fine = $late * 2;
            ?>
            <tr>
              <td>
                <div style="font-weight:500;"><?= htmlspecialchars($b['title']) ?></div>
                <div style="font-size:0.75rem;color:var("muted");"><?= htmlspecialchars($b['author']) ?></div>
              </td>
              <td class="<?= $late > 0 ? 'due-warn' : '' ?>"><?= $b['due_date'] ?></td>
              <td><span class="badge badge-<?= $b['status'] ?>"><?= ucfirst($b['status']) ?></span></td>
              <td><?= $fine > 0 ? '<span class="fine-tag">₹'.$fine.'</span>' : '<span class="ok-tag">None</span>' ?></td>
            </tr>
            <?php endwhile; ?>
            <?php if (!$has): ?>
            <tr><td colspan="4" style="text-align:center;color:var(--muted);padding:24px;">No books currently issued</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Profile Card -->
    <div>
      <div class="section-title">👤 My Profile</div>
      <div class="profile-card">
        <div class="profile-avatar"><?= strtoupper(substr($member['name'],0,1)) ?></div>
        <div class="profile-name"><?= htmlspecialchars($member['name']) ?></div>
        <div class="profile-email"><?= htmlspecialchars($member['email']) ?></div>
        <div class="profile-row"><span>Phone</span><span><?= htmlspecialchars($member['phone'] ?? '—') ?></span></div>
        <div class="profile-row"><span>Member Since</span><span><?= date('d M Y', strtotime($member['membership_date'])) ?></span></div>
        <div class="profile-row"><span>Status</span><span class="status-active">● Active</span></div>
        <div class="profile-row"><span>Total Books Read</span><span><?= $books_read ?></span></div>
      </div>

      <?php if (mysqli_num_rows($fines) > 0): ?>
      <div style="margin-top:16px;">
        <div class="section-title">💰 Pending Fines</div>
        <div class="table-card">
          <table>
            <thead><tr><th>Book</th><th>Days Late</th><th>Fine</th></tr></thead>
            <tbody>
              <?php while ($f = mysqli_fetch_assoc($fines)): ?>
              <tr>
                <td><?= htmlspecialchars($f['title']) ?></td>
                <td><?= $f['days_overdue'] ?> days</td>
                <td class="fine-tag">₹<?= number_format($f['fine_amount'],2) ?></td>
              </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Reading History -->
  <div class="section-title">📜 Reading History</div>
  <div class="table-card">
    <table>
      <thead><tr><th>Book</th><th>Author</th><th>Category</th><th>Issued</th><th>Returned</th></tr></thead>
      <tbody>
        <?php
        $has2 = false;
        while ($h = mysqli_fetch_assoc($history)):
          $has2 = true;
        ?>
        <tr>
          <td><strong><?= htmlspecialchars($h['title']) ?></strong></td>
          <td><?= htmlspecialchars($h['author']) ?></td>
          <td><?= htmlspecialchars($h['category_name'] ?? '—') ?></td>
          <td><?= $h['issue_date'] ?></td>
          <td><?= $h['return_date'] ?? '—' ?></td>
        </tr>
        <?php endwhile; ?>
        <?php if (!$has2): ?>
        <tr><td colspan="5" style="text-align:center;color:var(--muted);padding:24px;">No reading history yet</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <!-- Browse Available Books -->
  <div class="section-title">🔍 Available Books</div>
  <div class="books-grid">
    <?php while ($bk = mysqli_fetch_assoc($available)): ?>
    <div class="book-card">
      <div class="book-cover">📖</div>
      <div class="book-title"><?= htmlspecialchars($bk['title']) ?></div>
      <div class="book-author"><?= htmlspecialchars($bk['author']) ?></div>
      <span class="book-cat"><?= htmlspecialchars($bk['category_name'] ?? 'General') ?></span>
      <span class="avail-badge">✅ <?= $bk['available_copies'] ?> available</span>
    </div>
    <?php endwhile; ?>
  </div>

</main>

<script src="pwa-installer.js"></script>
</body>
</html>