<?php
require_once 'config.php';
require_once 'gamification_engine.php'; // ADD THIS LINE

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php'); exit;
}

$success = ''; $error = '';
$preselected_book = isset($_GET['book_id']) ? intval($_GET['book_id']) : 0;
define('FINE_PER_DAY', 2);

// Process Return
if (isset($_POST['return_book'])) {
    $issue_id   = intval($_POST['issue_id']);
    $return_date = date('Y-m-d');

    // Get issue details
    $issue = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT ir.*, b.title, m.name, m.member_id FROM issue_records ir
         JOIN books b ON ir.book_id = b.book_id
         JOIN members m ON ir.member_id = m.member_id
         WHERE ir.issue_id = $issue_id"));

    if (!$issue) {
        $error = "Issue record not found!";
    } elseif ($issue['status'] === 'returned') {
        $error = "This book has already been returned!";
    } else {
        // Mark as returned
        mysqli_query($conn, "UPDATE issue_records SET status='returned', return_date='$return_date' WHERE issue_id=$issue_id");

        // INCREASE BOOK COPIES
        mysqli_query($conn, "UPDATE books SET available_copies = available_copies + 1 WHERE book_id = {$issue['book_id']}");

        // ============================================
        // GAMIFICATION SYSTEM - ADD THIS ENTIRE BLOCK
        // ============================================
        $gamification = new GamificationEngine($conn);
        $member_id = $issue['member_id'];

        // Award points for returning
        $gamification->awardPoints($member_id, 20, "Book Returned", $issue_id);

        // Check for early return bonus (within 3 days)
        $issue_date = $issue['issue_date'];
        $days_taken = (strtotime($return_date) - strtotime($issue_date)) / (60*60*24);
        if ($days_taken <= 3) {
            $gamification->awardPoints($member_id, 30, "Speed Reader Bonus", $issue_id);
        }

        // Update streak
        $gamification->updateStreak($member_id);

        // Check for new badges
        $new_badges = $gamification->checkBadges($member_id);
        if (!empty($new_badges)) {
            $_SESSION['new_badges'] = $new_badges;
        }

        // Update books_read count
        $conn->query("UPDATE members SET books_read = books_read + 1 WHERE member_id = $member_id");
        // ============================================
        // END GAMIFICATION BLOCK
        // ============================================

        // Calculate fine
        $days_overdue = max(0, (strtotime($return_date) - strtotime($issue['due_date'])) / 86400);
        $fine_amount  = $days_overdue * FINE_PER_DAY;

        if ($days_overdue > 0) {
            $check = mysqli_query($conn, "SELECT fine_id FROM fines WHERE issue_id=$issue_id");
            if (mysqli_num_rows($check) === 0) {
                mysqli_query($conn, "INSERT INTO fines (issue_id, member_id, fine_amount, days_overdue, paid_status)
                    VALUES ($issue_id, {$issue['member_id']}, $fine_amount, $days_overdue, 'unpaid')");
            } else {
                mysqli_query($conn, "UPDATE fines SET fine_amount=$fine_amount, days_overdue=$days_overdue WHERE issue_id=$issue_id");
            }
            $success = "Book returned! Fine of ₹{$fine_amount} charged for {$days_overdue} overdue day(s).";
        } else {
            $success = "Book '{$issue['title']}' returned successfully by {$issue['name']}. No fine!";
        }
    }
}

// Search issued books
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$book_filter = $preselected_book ? "AND b.book_id = $preselected_book" : "";
$where  = $search
    ? "AND (m.name LIKE '%$search%' OR b.title LIKE '%$search%' OR ir.issue_id = '$search')"
    : '';
$where .= $book_filter;

$issued = mysqli_query($conn,
    "SELECT ir.issue_id, ir.issue_date, ir.due_date, ir.status,
            m.name AS member_name, m.member_id,
            b.title AS book_title, b.book_id,
            DATEDIFF(CURDATE(), ir.due_date) AS days_late
     FROM issue_records ir
     JOIN members m ON ir.member_id = m.member_id
     JOIN books   b ON ir.book_id   = b.book_id
     WHERE ir.status IN ('issued','overdue') $where
     ORDER BY ir.due_date ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Return Book — Library MS</title>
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
  .page-header{margin-bottom:28px;}
  .page-header h1{font-family:'Playfair Display',serif;font-size:1.5rem;}
  .page-header p{color:var(--muted);font-size:0.85rem;margin-top:4px;}
  .success{background:rgba(79,247,162,0.08);border:1px solid rgba(79,247,162,0.25);color:var(--accent3);padding:12px 16px;border-radius:8px;font-size:0.85rem;margin-bottom:20px;}
  .error{background:rgba(247,79,106,0.1);border:1px solid rgba(247,79,106,0.3);color:#f74f6a;padding:12px 16px;border-radius:8px;font-size:0.85rem;margin-bottom:20px;}
  .search-bar{display:flex;gap:12px;margin-bottom:22px;}
  input[type=text]{padding:10px 14px;background:var(--bg);border:1.5px solid var(--border);border-radius:10px;color:var(--text);font-family:'DM Sans',sans-serif;font-size:0.88rem;outline:none;transition:border-color 0.2s;width:320px;}
  input[type=text]:focus{border-color:var(--accent);}
  .btn{padding:10px 20px;background:var(--accent);color:#fff;border:none;border-radius:10px;font-size:0.88rem;font-weight:600;cursor:pointer;font-family:'DM Sans',sans-serif;text-decoration:none;transition:background 0.2s;}
  .btn:hover{background:#3a7de8;}
  .table-card{background:var(--card);border:1.5px solid var(--border);border-radius:14px;overflow:hidden;}
  .table-header{padding:16px 22px;border-bottom:1px solid var(--border);}
  .table-header h3{font-size:0.95rem;font-weight:600;}
  table{width:100%;border-collapse:collapse;}
  th{padding:12px 16px;text-align:left;font-size:0.7rem;color:var(--muted);text-transform:uppercase;letter-spacing:0.5px;border-bottom:1px solid var(--border);background:rgba(255,255,255,0.02);}
  td{padding:13px 16px;font-size:0.82rem;border-bottom:1px solid rgba(255,255,255,0.04);vertical-align:middle;}
  tr:last-child td{border-bottom:none;}
  tr:hover td{background:rgba(255,255,255,0.02);}
  .badge{display:inline-block;padding:3px 10px;border-radius:20px;font-size:0.7rem;font-weight:600;}
  .badge-issued{background:rgba(79,142,247,0.15);color:var(--accent);}
  .badge-overdue{background:rgba(247,79,110,0.12);color:var(--accent4);}
  .fine-tag{color:#f74f6a;font-weight:600;font-size:0.82rem;}
  .ok-tag{color:var(--accent3);font-size:0.82rem;}

  /* Return Modal */
  .modal-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,0.75);z-index:100;align-items:center;justify-content:center;}
  .modal-overlay.open{display:flex;}
  .modal{background:var(--card);border:1.5px solid var(--border);border-radius:16px;padding:32px;width:100%;max-width:440px;animation:fadeUp 0.3s ease;}
  @keyframes fadeUp{from{opacity:0;transform:translateY(20px);}to{opacity:1;transform:translateY(0);}}
  .modal h3{font-size:1.05rem;font-weight:600;margin-bottom:6px;}
  .modal p{font-size:0.82rem;color:var(--muted);margin-bottom:22px;}
  .return-info{background:var(--bg);border:1px solid var(--border);border-radius:10px;padding:16px;margin-bottom:20px;}
  .return-info-row{display:flex;justify-content:space-between;padding:6px 0;font-size:0.82rem;border-bottom:1px solid rgba(255,255,255,0.05);}
  .return-info-row:last-child{border-bottom:none;}
  .return-info-row span:first-child{color:var(--muted);}
  .return-info-row span:last-child{font-weight:500;}
  .fine-highlight{color:#f74f6a;font-size:1rem;font-weight:700;}
  .modal-actions{display:flex;gap:12px;}
  .btn-confirm{flex:1;padding:12px;background:#4ff7a2;color:#0f1117;border:none;border-radius:10px;font-size:0.92rem;font-weight:700;cursor:pointer;font-family:'DM Sans',sans-serif;}
  .btn-cancel{flex:1;padding:12px;background:transparent;color:var(--muted);border:1.5px solid var(--border);border-radius:10px;font-size:0.92rem;cursor:pointer;font-family:'DM Sans',sans-serif;}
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
  <a href="return_book.php"     class="nav-item active"><span class="nav-icon">↩️</span> Return Book</a>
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
    <h1>↩️ Return Book</h1>
    <p>Process book returns. Fine is auto-calculated at ₹2/day for overdue books.</p>
  </div>

  <?php if ($success): ?><div class="success">✅ <?= $success ?></div><?php endif; ?>
  <?php if ($error):   ?><div class="error">⚠️ <?= $error ?></div><?php endif; ?>
  <?php if ($preselected_book): ?>
  <div class="success" style="background:rgba(79,142,247,0.08);border-color:rgba(79,142,247,0.25);color:var(--accent);">
    🔍 Showing results for scanned Book ID: <?= $preselected_book ?> — <a href="return_book.php" style="color:var(--accent);text-decoration:underline;">Show all</a>
  </div>
  <?php endif; ?>

  <form method="GET" class="search-bar">
    <input type="text" name="search" placeholder="🔍 Search by member name, book title or issue ID..." value="<?= htmlspecialchars($search) ?>">
    <button type="submit" class="btn">Search</button>
    <?php if ($search): ?><a href="return_book.php" class="btn" style="background:var(--border);">Clear</a><?php endif; ?>
  </form>

  <div class="table-card">
    <div class="table-header">
      <h3>📋 Currently Issued Books</h3>
    </div>
    <table>
      <thead>
        <tr><th>#</th><th>Member</th><th>Book</th><th>Issue Date</th><th>Due Date</th><th>Status</th><th>Fine</th><th>Action</th></tr>
      </thead>
      <tbody>
        <?php while ($r = mysqli_fetch_assoc($issued)):
          $days_late  = max(0, intval($r['days_late']));
          $fine       = $days_late * FINE_PER_DAY;
        ?>
        <tr>
          <td><?= $r['issue_id'] ?></td>
          <td><?= htmlspecialchars($r['member_name']) ?></td>
          <td><?= htmlspecialchars($r['book_title']) ?></td>
          <td><?= $r['issue_date'] ?></td>
          <td><?= $r['due_date'] ?></td>
          <td><span class="badge badge-<?= $r['status'] ?>"><?= ucfirst($r['status']) ?></span></td>
          <td>
            <?php if ($days_late > 0): ?>
              <span class="fine-tag">₹<?= $fine ?> (<?= $days_late ?>d)</span>
            <?php else: ?>
              <span class="ok-tag">No fine</span>
            <?php endif; ?>
          </td>
          <td>
            <button class="btn" style="padding:6px 16px;font-size:0.78rem;"
              onclick="openReturn(<?= $r['issue_id'] ?>, '<?= addslashes($r['member_name']) ?>', '<?= addslashes($r['book_title']) ?>', '<?= $r['due_date'] ?>', <?= $days_late ?>, <?= $fine ?>)">
              Return
            </button>
          </td>
        </tr>
        <?php endwhile; ?>
        <?php if (mysqli_num_rows($issued) === 0): ?>
        <tr><td colspan="8" style="text-align:center;color:var(--muted);padding:30px;">No books currently issued</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</main>

<!-- Return Confirmation Modal -->
<div class="modal-overlay" id="returnModal">
  <div class="modal">
    <h3>↩️ Confirm Book Return</h3>
    <p>Please verify the details before processing return.</p>
    <div class="return-info">
      <div class="return-info-row"><span>Member</span><span id="m_name"></span></div>
      <div class="return-info-row"><span>Book</span><span id="m_book"></span></div>
      <div class="return-info-row"><span>Due Date</span><span id="m_due"></span></div>
      <div class="return-info-row"><span>Return Date</span><span><?= date('Y-m-d') ?></span></div>
      <div class="return-info-row"><span>Days Overdue</span><span id="m_days"></span></div>
      <div class="return-info-row"><span>Fine Amount</span><span id="m_fine"></span></div>
    </div>
    <form method="POST">
      <input type="hidden" name="issue_id" id="m_issue_id">
      <div class="modal-actions">
        <button type="submit" name="return_book" class="btn-confirm">✅ Confirm Return</button>
        <button type="button" class="btn-cancel" onclick="document.getElementById('returnModal').classList.remove('open')">Cancel</button>
      </div>
    </form>
  </div>
</div>

<script>
// Auto-open return modal if coming from QR scanner with exactly 1 result
window.addEventListener('load', function() {
  const rows = document.querySelectorAll('tbody tr');
  const validRows = Array.from(rows).filter(r => !r.querySelector('td[colspan]'));
  if (validRows.length === 1) {
    const btn = validRows[0].querySelector('button[onclick^="openReturn"]');
    if (btn) btn.click();
  }
});

function openReturn(id, member, book, due, days, fine) {
  document.getElementById('m_issue_id').value = id;
  document.getElementById('m_name').textContent = member;
  document.getElementById('m_book').textContent = book;
  document.getElementById('m_due').textContent  = due;
  document.getElementById('m_days').textContent = days > 0 ? days + ' days late' : 'On time ✅';
  const fineEl = document.getElementById('m_fine');
  fineEl.textContent  = fine > 0 ? '₹' + fine : 'No fine ✅';
  fineEl.className    = fine > 0 ? 'fine-highlight' : '';
  document.getElementById('returnModal').classList.add('open');
}
</script>
</body>
</html>