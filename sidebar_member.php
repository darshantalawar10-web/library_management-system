<?php
// Shared Member Sidebar — include this in every member page
// Usage: <?php require_once 'sidebar_member.php'; ?>
// Place this where your member <aside class="sidebar">...</aside> currently is

$current_page = basename($_SERVER['PHP_SELF']);
?>
<aside class="sidebar">
  <div class="sidebar-logo">
    <h2>📚 Library MS</h2>
    <p>Member Portal</p>
  </div>

  <span class="nav-section">Menu</span>
  <a href="member_dashboard.php" class="nav-item <?= $current_page=='member_dashboard.php'?'active':'' ?>">
    <span class="nav-icon">🏠</span> Dashboard
  </a>
  <a href="browse_books.php" class="nav-item <?= $current_page=='browse_books.php'?'active':'' ?>">
    <span class="nav-icon">🔍</span> Browse Books
  </a>
  <a href="ai_recommendations.php" class="nav-item <?= $current_page=='ai_recommendations.php'?'active':'' ?>">
    <span class="nav-icon">🤖</span> AI Recommendations
  </a>
  <a href="leaderboard.php" class="nav-item <?= $current_page=='leaderboard.php'?'active':'' ?>">
    <span class="nav-icon">🏆</span> Leaderboard
  </a>

  <span class="nav-section">Tools</span>
  <a href="qr_scanner.php" class="nav-item <?= $current_page=='qr_scanner.php'?'active':'' ?>">
    <span class="nav-icon">📷</span> QR Scanner
  </a>

  <div class="sidebar-bottom">
    <div style="display:flex;align-items:center;gap:10px;margin-bottom:12px;">
      <div style="width:36px;height:36px;border-radius:50%;background:var(--accent5);display:flex;align-items:center;justify-content:center;font-weight:700;color:#fff;">
        <?= strtoupper(substr($_SESSION['username'] ?? 'M', 0, 1)) ?>
      </div>
      <div>
        <div style="font-size:0.85rem;font-weight:600;"><?= htmlspecialchars($_SESSION['full_name'] ?? 'Member') ?></div>
        <div style="font-size:0.72rem;color:var(--muted);">Member</div>
      </div>
    </div>
    <a href="logout.php" class="logout-btn">🚪 Logout</a>
  </div>
</aside>
