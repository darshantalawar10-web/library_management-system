<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<aside class="sidebar">
  <div class="sidebar-logo">
    <h2>📚 Library MS</h2>
    <p>Admin Panel</p>
  </div>
  <span class="nav-section">Main</span>
  <a href="admin_dashboard.php" class="nav-item <?= $current_page=='admin_dashboard.php'?'active':'' ?>">
    <span class="nav-icon">🏠</span> Dashboard
  </a>
  <a href="books.php" class="nav-item <?= $current_page=='books.php'?'active':'' ?>">
    <span class="nav-icon">📖</span> Books
  </a>
  <a href="members.php" class="nav-item <?= $current_page=='members.php'?'active':'' ?>">
    <span class="nav-icon">👥</span> Members
  </a>
  <span class="nav-section">Transactions</span>
  <a href="issue_book.php" class="nav-item <?= $current_page=='issue_book.php'?'active':'' ?>">
    <span class="nav-icon">📋</span> Issue Book
  </a>
  <a href="return_book.php" class="nav-item <?= $current_page=='return_book.php'?'active':'' ?>">
    <span class="nav-icon">↩️</span> Return Book
  </a>
  <a href="fines.php" class="nav-item <?= $current_page=='fines.php'?'active':'' ?>">
    <span class="nav-icon">💰</span> Fines
  </a>
  <span class="nav-section">QR System</span>
  <a href="qr_generate.php" class="nav-item <?= $current_page=='qr_generate.php'?'active':'' ?>">
    <span class="nav-icon">📱</span> QR Codes
  </a>
  <a href="qr_scanner.php" class="nav-item <?= $current_page=='qr_scanner.php'?'active':'' ?>">
    <span class="nav-icon">📷</span> QR Scanner
  </a>
  <span class="nav-section">Reports</span>
  <a href="analytics.php" class="nav-item <?= $current_page=='analytics.php'?'active':'' ?>">
    <span class="nav-icon">📊</span> Analytics
  </a>
  <div class="sidebar-bottom">
    <a href="logout.php" class="logout-btn">🚪 Logout</a>
  </div>
</aside>
