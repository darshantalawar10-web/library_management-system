<?php
require_once 'config.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php'); exit;
}

$success = ''; $error = '';
$preselected_book = isset($_GET['book_id']) ? intval($_GET['book_id']) : 0;

// Issue Book
if (isset($_POST['issue_book'])) {
    $member_id = intval($_POST['member_id']);
    $book_id   = intval($_POST['book_id']);
    $due_date  = $_POST['due_date'];

    // Check if book is available
    $book = mysqli_fetch_assoc(mysqli_query($conn, "SELECT available_copies, title FROM books WHERE book_id=$book_id"));
    if ($book['available_copies'] <= 0) {
        $error = "Sorry! '{$book['title']}' is not available right now.";
    } else {
        // Check if member already has this book
        $already = mysqli_query($conn, "SELECT issue_id FROM issue_records WHERE member_id=$member_id AND book_id=$book_id AND status='issued'");
        if (mysqli_num_rows($already) > 0) {
            $error = "This member already has this book issued!";
        } else {
            $sql  = "INSERT INTO issue_records (member_id, book_id, issue_date, due_date, status) VALUES (?, ?, CURDATE(), ?, 'issued')";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 'iis', $member_id, $book_id, $due_date);
            if (mysqli_stmt_execute($stmt)) {
                $success = "Book issued successfully!";
            } else {
                $error = "Error: " . mysqli_error($conn);
            }
        }
    }
}

// Fetch members and books for dropdowns
$members = mysqli_query($conn, "SELECT member_id, name, email FROM members WHERE status='active' ORDER BY name");
$books   = mysqli_query($conn, "SELECT b.book_id, b.title, b.author, b.available_copies, c.category_name FROM books b LEFT JOIN categories c ON b.category_id=c.category_id ORDER BY b.title");

// Recent issues
$recent = mysqli_query($conn, "SELECT ir.*, m.name AS member_name, b.title AS book_title 
    FROM issue_records ir 
    JOIN members m ON ir.member_id=m.member_id 
    JOIN books b ON ir.book_id=b.book_id 
    ORDER BY ir.issue_id DESC LIMIT 10");

// Default due date = 14 days from today
$default_due = date('Y-m-d', strtotime('+14 days'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Issue Book — Library MS</title>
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
  .layout{display:grid;grid-template-columns:420px 1fr;gap:24px;align-items:start;}
  
  /* Issue Form Card */
  .form-card{background:var(--card);border:1.5px solid var(--border);border-radius:16px;overflow:hidden;}
  .form-card-header{padding:18px 24px;border-bottom:1px solid var(--border);background:rgba(79,142,247,0.05);display:flex;align-items:center;gap:10px;}
  .form-card-header h3{font-size:1rem;font-weight:600;}
  .form-card-body{padding:24px;}
  .form-group{margin-bottom:18px;}
  label{display:block;font-size:0.73rem;color:var(--muted);margin-bottom:7px;text-transform:uppercase;letter-spacing:0.5px;font-weight:500;}
  select,input{width:100%;padding:11px 14px;background:var(--bg);border:1.5px solid var(--border);border-radius:10px;color:var(--text);font-family:'DM Sans',sans-serif;font-size:0.88rem;outline:none;transition:border-color 0.2s;}
  select:focus,input:focus{border-color:var(--accent);}
  select option{background:var(--card);}
  .btn{width:100%;padding:13px;background:var(--accent);color:#fff;border:none;border-radius:10px;font-size:0.95rem;font-weight:600;cursor:pointer;font-family:'DM Sans',sans-serif;transition:background 0.2s;}
  .btn:hover{background:#3a7de8;}
  .success{background:rgba(79,247,162,0.08);border:1px solid rgba(79,247,162,0.25);color:var(--accent3);padding:12px 16px;border-radius:8px;font-size:0.85rem;margin-bottom:18px;}
  .error{background:rgba(247,79,106,0.1);border:1px solid rgba(247,79,106,0.3);color:#f74f6a;padding:12px 16px;border-radius:8px;font-size:0.85rem;margin-bottom:18px;}

  /* Book preview */
  .book-preview{background:rgba(79,142,247,0.05);border:1px solid rgba(79,142,247,0.15);border-radius:10px;padding:14px 16px;margin-bottom:18px;display:none;}
  .book-preview.show{display:block;}
  .book-preview p{font-size:0.8rem;color:var(--muted);margin-bottom:4px;}
  .book-preview .book-title{font-size:0.95rem;font-weight:600;color:var(--text);}
  .book-preview .avail{font-size:0.8rem;margin-top:6px;}
  .avail-ok{color:var(--accent3);}
  .avail-no{color:#f74f6a;}

  /* Info box */
  .info-box{background:rgba(247,162,79,0.07);border:1px solid rgba(247,162,79,0.2);border-radius:10px;padding:14px 16px;margin-bottom:18px;}
  .info-box p{font-size:0.78rem;color:var(--accent2);line-height:1.7;}

  /* Table */
  .table-card{background:var(--card);border:1.5px solid var(--border);border-radius:14px;overflow:hidden;}
  .table-header{padding:16px 20px;border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;}
  .table-header h3{font-size:0.95rem;font-weight:600;}
  table{width:100%;border-collapse:collapse;}
  th{padding:11px 16px;text-align:left;font-size:0.7rem;color:var(--muted);text-transform:uppercase;letter-spacing:0.5px;border-bottom:1px solid var(--border);background:rgba(255,255,255,0.02);}
  td{padding:12px 16px;font-size:0.82rem;border-bottom:1px solid rgba(255,255,255,0.04);}
  tr:last-child td{border-bottom:none;}
  tr:hover td{background:rgba(255,255,255,0.02);}
  .badge{display:inline-block;padding:3px 10px;border-radius:20px;font-size:0.7rem;font-weight:600;}
  .badge-issued{background:rgba(79,142,247,0.15);color:var(--accent);}
  .badge-returned{background:rgba(79,247,162,0.12);color:var(--accent3);}
  .badge-overdue{background:rgba(247,79,110,0.12);color:var(--accent4);}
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
  <a href="issue_book.php"      class="nav-item active"><span class="nav-icon">📋</span> Issue Book</a>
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
    <h1>📋 Issue Book</h1>
    <p>Issue a book to a member. Default loan period is 14 days.</p>
  </div>

  <div class="layout">
    <!-- Left: Form -->
    <div>
      <div class="form-card">
        <div class="form-card-header">
          <span>📤</span>
          <h3>Issue New Book</h3>
        </div>
        <div class="form-card-body">
          <?php if ($success): ?><div class="success">✅ <?= $success ?></div><?php endif; ?>
          <?php if ($error):   ?><div class="error">⚠️ <?= $error ?></div><?php endif; ?>

          <div class="info-box">
            <p>📌 Default loan period: <strong>14 days</strong><br>
               💰 Fine: <strong>₹2 per day</strong> after due date<br>
               📧 Auto email reminder sent 1 day before due</p>
          </div>

          <form method="POST" id="issueForm">
            <div class="form-group">
              <label>Select Member</label>
              <select name="member_id" id="memberSelect" required onchange="updateMember(this)">
                <option value="">-- Choose Member --</option>
                <?php while ($m = mysqli_fetch_assoc($members)): ?>
                <option value="<?= $m['member_id'] ?>"><?= htmlspecialchars($m['name']) ?> (<?= htmlspecialchars($m['email']) ?>)</option>
                <?php endwhile; ?>
              </select>
            </div>

            <div class="form-group">
              <label>Select Book</label>
              <select name="book_id" id="bookSelect" required onchange="updateBookPreview(this)">
                <option value="">-- Choose Book --</option>
                <?php
                mysqli_data_seek($books, 0);
                while ($b = mysqli_fetch_assoc($books)):
                    $avail = $b['available_copies'] > 0 ? "✅ Available ({$b['available_copies']})" : "❌ Not Available";
                ?>
                <option value="<?= $b['book_id'] ?>"
                        data-title="<?= htmlspecialchars($b['title']) ?>"
                        data-author="<?= htmlspecialchars($b['author']) ?>"
                        data-cat="<?= htmlspecialchars($b['category_name']) ?>"
                        data-avail="<?= $b['available_copies'] ?>"
                        <?= $preselected_book == $b['book_id'] ? 'selected' : '' ?>>
                  <?= htmlspecialchars($b['title']) ?> — <?= $avail ?>
                </option>
                <?php endwhile; ?>
              </select>
            </div>

            <!-- Book Preview -->
            <div class="book-preview" id="bookPreview">
              <p>Selected Book</p>
              <div class="book-title" id="previewTitle"></div>
              <div style="font-size:0.78rem;color:var(--muted);margin-top:4px;" id="previewAuthor"></div>
              <div class="avail" id="previewAvail"></div>
            </div>

            <div class="form-group">
              <label>Due Date</label>
              <input type="date" name="due_date" id="dueDate" value="<?= $default_due ?>" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" required>
            </div>

            <button type="submit" name="issue_book" class="btn">📤 Issue Book</button>
          </form>
        </div>
      </div>
    </div>

    <!-- Right: Recent Issues -->
    <div class="table-card">
      <div class="table-header">
        <h3>📋 Recent Issues</h3>
      </div>
      <table>
        <thead>
          <tr><th>ID</th><th>Member</th><th>Book</th><th>Issue Date</th><th>Due Date</th><th>Status</th></tr>
        </thead>
        <tbody>
          <?php while ($r = mysqli_fetch_assoc($recent)): ?>
          <tr>
            <td><?= $r['issue_id'] ?></td>
            <td><?= htmlspecialchars($r['member_name']) ?></td>
            <td><?= htmlspecialchars($r['book_title']) ?></td>
            <td><?= $r['issue_date'] ?></td>
            <td><?= $r['due_date'] ?></td>
            <td><span class="badge badge-<?= $r['status'] ?>"><?= ucfirst($r['status']) ?></span></td>
          </tr>
          <?php endwhile; ?>
          <?php if (mysqli_num_rows($recent) === 0): ?>
          <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:30px;">No issues yet</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function() {
  const bookSelect = document.getElementById('bookSelect');
  if (bookSelect && bookSelect.value) {
    updateBookPreview(bookSelect);
  }
});
function updateBookPreview(select) {
  const opt    = select.options[select.selectedIndex];
  const preview = document.getElementById('bookPreview');
  if (!opt.value) { preview.classList.remove('show'); return; }
  document.getElementById('previewTitle').textContent  = opt.dataset.title;
  document.getElementById('previewAuthor').textContent = 'By ' + opt.dataset.author + ' | ' + opt.dataset.cat;
  const availEl = document.getElementById('previewAvail');
  const avail   = parseInt(opt.dataset.avail);
  availEl.textContent  = avail > 0 ? '✅ ' + avail + ' copies available' : '❌ Not available';
  availEl.className    = 'avail ' + (avail > 0 ? 'avail-ok' : 'avail-no');
  preview.classList.add('show');
}
</script>
</body>
</html>
