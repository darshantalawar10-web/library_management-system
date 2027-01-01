<?php
require_once 'config.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php'); exit;
}

// ---- Stats ----
$total_books   = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM books"))[0];
$total_members = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM members"))[0];
$total_issued  = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM issue_records"))[0];
$total_fines   = mysqli_fetch_row(mysqli_query($conn, "SELECT COALESCE(SUM(fine_amount),0) FROM fines WHERE paid_status='unpaid'"))[0];

// ---- Monthly Borrowing (last 6 months) ----
$monthly = mysqli_query($conn,
    "SELECT DATE_FORMAT(issue_date,'%b %Y') AS month,
            COUNT(*) AS total
     FROM issue_records
     WHERE issue_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
     GROUP BY DATE_FORMAT(issue_date,'%Y-%m')
     ORDER BY MIN(issue_date) ASC");
$monthly_labels = []; $monthly_data = [];
while ($r = mysqli_fetch_assoc($monthly)) {
    $monthly_labels[] = $r['month'];
    $monthly_data[]   = $r['total'];
}

// ---- Top 5 Most Borrowed Books ----
$top_books = mysqli_query($conn,
    "SELECT b.title, COUNT(*) AS borrow_count
     FROM issue_records ir JOIN books b ON ir.book_id=b.book_id
     GROUP BY ir.book_id ORDER BY borrow_count DESC LIMIT 5");
$book_labels = []; $book_data = [];
while ($r = mysqli_fetch_assoc($top_books)) {
    $book_labels[] = strlen($r['title']) > 25 ? substr($r['title'],0,25).'...' : $r['title'];
    $book_data[]   = $r['borrow_count'];
}

// ---- Books by Category ----
$by_cat = mysqli_query($conn,
    "SELECT c.category_name, COUNT(*) AS total
     FROM books b JOIN categories c ON b.category_id=c.category_id
     GROUP BY b.category_id ORDER BY total DESC");
$cat_labels = []; $cat_data = [];
while ($r = mysqli_fetch_assoc($by_cat)) {
    $cat_labels[] = $r['category_name'];
    $cat_data[]   = $r['total'];
}

// ---- Issue Status Breakdown ----
$status = mysqli_query($conn,
    "SELECT status, COUNT(*) AS total FROM issue_records GROUP BY status");
$status_labels = []; $status_data = [];
while ($r = mysqli_fetch_assoc($status)) {
    $status_labels[] = ucfirst($r['status']);
    $status_data[]   = $r['total'];
}

// ---- Top 5 Active Members ----
$top_members = mysqli_query($conn,
    "SELECT m.name, COUNT(*) AS borrow_count
     FROM issue_records ir JOIN members m ON ir.member_id=m.member_id
     GROUP BY ir.member_id ORDER BY borrow_count DESC LIMIT 5");
$mem_labels = []; $mem_data = [];
while ($r = mysqli_fetch_assoc($top_members)) {
    $mem_labels[] = $r['name'];
    $mem_data[]   = $r['borrow_count'];
}

// ---- Fine Collection (paid vs unpaid) ----
$fine_paid   = mysqli_fetch_row(mysqli_query($conn, "SELECT COALESCE(SUM(fine_amount),0) FROM fines WHERE paid_status='paid'"))[0];
$fine_unpaid = mysqli_fetch_row(mysqli_query($conn, "SELECT COALESCE(SUM(fine_amount),0) FROM fines WHERE paid_status='unpaid'"))[0];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Analytics — Library MS</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<style>
  :root{--bg:#0f1117;--card:#181c2a;--border:#252a3d;--accent:#4f8ef7;--accent2:#f7a24f;--accent3:#4ff7a2;--accent4:#f74f8e;--accent5:#a24ff7;--text:#e8eaf6;--muted:#6b7399;}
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
  .page-header{margin-bottom:28px;}
  .page-header h1{font-family:'Playfair Display',serif;font-size:1.5rem;}
  .page-header p{color:var(--muted);font-size:0.85rem;margin-top:4px;}

  /* Stats */
  .stats{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:28px;}
  .stat-card{background:var(--card);border:1.5px solid var(--border);border-radius:14px;padding:20px;animation:fadeUp 0.4s ease both;}
  @keyframes fadeUp{from{opacity:0;transform:translateY(14px);}to{opacity:1;transform:translateY(0);}}
  .stat-card:nth-child(1){border-top:3px solid var(--accent);animation-delay:0.05s;}
  .stat-card:nth-child(2){border-top:3px solid var(--accent3);animation-delay:0.10s;}
  .stat-card:nth-child(3){border-top:3px solid var(--accent2);animation-delay:0.15s;}
  .stat-card:nth-child(4){border-top:3px solid var(--accent4);animation-delay:0.20s;}
  .stat-icon{font-size:1.5rem;margin-bottom:8px;}
  .stat-value{font-size:1.8rem;font-weight:700;}
  .stat-label{font-size:0.73rem;color:var(--muted);margin-top:4px;}

  /* Charts Grid */
  .charts-grid{display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:20px;}
  .chart-card{background:var(--card);border:1.5px solid var(--border);border-radius:14px;padding:22px;animation:fadeUp 0.5s ease both;}
  .chart-card.full{grid-column:1/-1;}
  .chart-title{font-size:0.92rem;font-weight:600;margin-bottom:18px;color:var(--text);}
  .chart-wrap{position:relative;height:240px;}
  .chart-wrap-sm{position:relative;height:200px;}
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
  <a href="fines.php"           class="nav-item"><span class="nav-icon">💰</span> Fines</a>
  <span class="nav-section">Reports</span>
  <a href="analytics.php"       class="nav-item active"><span class="nav-icon">📊</span> Analytics</a>
  <div class="sidebar-bottom">
    <a href="logout.php" class="logout-btn">🚪 Logout</a>
  </div>
</aside>

<main class="main">
  <div class="page-header">
    <h1>📊 Analytics</h1>
    <p>Visual insights into your library's performance.</p>
  </div>

  <!-- Stats -->
  <div class="stats">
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
      <div class="stat-value"><?= $total_issued ?></div>
      <div class="stat-label">Total Issues</div>
    </div>
    <div class="stat-card">
      <div class="stat-icon">💰</div>
      <div class="stat-value" style="color:#f74f6a;">₹<?= number_format($total_fines,2) ?></div>
      <div class="stat-label">Pending Fines</div>
    </div>
  </div>

  <!-- Charts -->
  <div class="charts-grid">

    <!-- Monthly Borrowing Trend -->
    <div class="chart-card full">
      <div class="chart-title">📈 Monthly Borrowing Trend (Last 6 Months)</div>
      <div class="chart-wrap">
        <canvas id="monthlyChart"></canvas>
      </div>
    </div>

    <!-- Top 5 Most Borrowed Books -->
    <div class="chart-card">
      <div class="chart-title">📚 Top 5 Most Borrowed Books</div>
      <div class="chart-wrap">
        <canvas id="topBooksChart"></canvas>
      </div>
    </div>

    <!-- Issue Status -->
    <div class="chart-card">
      <div class="chart-title">📋 Issue Status Breakdown</div>
      <div class="chart-wrap">
        <canvas id="statusChart"></canvas>
      </div>
    </div>

    <!-- Books by Category -->
    <div class="chart-card">
      <div class="chart-title">🗂️ Books by Category</div>
      <div class="chart-wrap">
        <canvas id="categoryChart"></canvas>
      </div>
    </div>

    <!-- Top Members -->
    <div class="chart-card">
      <div class="chart-title">👥 Top 5 Most Active Members</div>
      <div class="chart-wrap">
        <canvas id="membersChart"></canvas>
      </div>
    </div>

  </div>
</main>

<script>
Chart.defaults.color = '#6b7399';
Chart.defaults.borderColor = '#252a3d';
Chart.defaults.font.family = 'DM Sans';

const colors = ['#4f8ef7','#4ff7a2','#f7a24f','#f74f8e','#a24ff7','#4ff7f0'];

// 1. Monthly Borrowing Line Chart
new Chart(document.getElementById('monthlyChart'), {
  type: 'line',
  data: {
    labels: <?= json_encode($monthly_labels) ?>,
    datasets: [{
      label: 'Books Borrowed',
      data: <?= json_encode($monthly_data) ?>,
      borderColor: '#4f8ef7',
      backgroundColor: 'rgba(79,142,247,0.1)',
      borderWidth: 2.5,
      pointBackgroundColor: '#4f8ef7',
      pointRadius: 5,
      tension: 0.4,
      fill: true
    }]
  },
  options: {
    responsive: true, maintainAspectRatio: false,
    plugins: { legend: { display: false } },
    scales: {
      y: { beginAtZero: true, ticks: { stepSize: 1 }, grid: { color: '#252a3d' } },
      x: { grid: { color: '#252a3d' } }
    }
  }
});

// 2. Top Books Bar Chart
new Chart(document.getElementById('topBooksChart'), {
  type: 'bar',
  data: {
    labels: <?= json_encode($book_labels) ?>,
    datasets: [{
      label: 'Times Borrowed',
      data: <?= json_encode($book_data) ?>,
      backgroundColor: colors,
      borderRadius: 8,
      borderSkipped: false
    }]
  },
  options: {
    responsive: true, maintainAspectRatio: false,
    plugins: { legend: { display: false } },
    scales: {
      y: { beginAtZero: true, ticks: { stepSize: 1 }, grid: { color: '#252a3d' } },
      x: { grid: { display: false }, ticks: { font: { size: 11 } } }
    }
  }
});

// 3. Status Doughnut
new Chart(document.getElementById('statusChart'), {
  type: 'doughnut',
  data: {
    labels: <?= json_encode($status_labels) ?>,
    datasets: [{
      data: <?= json_encode($status_data) ?>,
      backgroundColor: ['#4f8ef7','#4ff7a2','#f74f8e'],
      borderWidth: 0,
      hoverOffset: 8
    }]
  },
  options: {
    responsive: true, maintainAspectRatio: false,
    plugins: {
      legend: { position: 'bottom', labels: { padding: 16, font: { size: 12 } } }
    },
    cutout: '65%'
  }
});

// 4. Category Pie Chart
new Chart(document.getElementById('categoryChart'), {
  type: 'pie',
  data: {
    labels: <?= json_encode($cat_labels) ?>,
    datasets: [{
      data: <?= json_encode($cat_data) ?>,
      backgroundColor: colors,
      borderWidth: 0,
      hoverOffset: 8
    }]
  },
  options: {
    responsive: true, maintainAspectRatio: false,
    plugins: {
      legend: { position: 'bottom', labels: { padding: 14, font: { size: 12 } } }
    }
  }
});

// 5. Top Members Bar Chart
new Chart(document.getElementById('membersChart'), {
  type: 'bar',
  data: {
    labels: <?= json_encode($mem_labels) ?>,
    datasets: [{
      label: 'Books Borrowed',
      data: <?= json_encode($mem_data) ?>,
      backgroundColor: '#a24ff7',
      borderRadius: 8,
      borderSkipped: false
    }]
  },
  options: {
    responsive: true, maintainAspectRatio: false,
    indexAxis: 'y',
    plugins: { legend: { display: false } },
    scales: {
      x: { beginAtZero: true, ticks: { stepSize: 1 }, grid: { color: '#252a3d' } },
      y: { grid: { display: false } }
    }
  }
});
</script>
</body>
</html>
