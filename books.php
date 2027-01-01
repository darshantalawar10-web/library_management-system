<?php
require_once 'config.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php'); exit;
}

$success = ''; $error = '';

// Add Book
if (isset($_POST['add_book'])) {
    $isbn      = trim($_POST['isbn']);
    $title     = trim($_POST['title']);
    $author    = trim($_POST['author']);
    $cat_id    = intval($_POST['category_id']);
    $publisher = trim($_POST['publisher']);
    $year      = intval($_POST['year']);
    $copies    = intval($_POST['total_copies']);

    $sql  = "INSERT INTO books (isbn, title, author, category_id, publisher, year, total_copies, available_copies) VALUES (?,?,?,?,?,?,?,?)";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'sssisiii', $isbn, $title, $author, $cat_id, $publisher, $year, $copies, $copies);
    if (mysqli_stmt_execute($stmt)) $success = 'Book added successfully!';
    else $error = 'Error: ' . mysqli_error($conn);
}

// Delete Book
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    mysqli_query($conn, "DELETE FROM books WHERE book_id=$id");
    $success = 'Book deleted!';
}

// Search
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$where  = $search ? "WHERE b.title LIKE '%$search%' OR b.author LIKE '%$search%' OR b.isbn LIKE '%$search%'" : '';
$books  = mysqli_query($conn, "SELECT b.*, c.category_name FROM books b LEFT JOIN categories c ON b.category_id=c.category_id $where ORDER BY b.book_id DESC");
$categories = mysqli_query($conn, "SELECT * FROM categories ORDER BY category_name");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Books — Library MS</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<style>
  :root { --bg:#0f1117;--card:#181c2a;--border:#252a3d;--accent:#4f8ef7;--accent2:#f7a24f;--accent3:#4ff7a2;--accent4:#f74f8e;--text:#e8eaf6;--muted:#6b7399; }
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
  .btn-danger{background:rgba(247,79,110,0.15);color:#f74f6e;border:1px solid rgba(247,79,110,0.3);padding:6px 14px;border-radius:7px;font-size:0.78rem;text-decoration:none;font-weight:600;}
  .btn-danger:hover{background:rgba(247,79,110,0.25);}
  .success{background:rgba(79,247,162,0.08);border:1px solid rgba(79,247,162,0.25);color:var(--accent3);padding:10px 16px;border-radius:8px;font-size:0.85rem;margin-bottom:18px;}
  .error{background:rgba(247,79,106,0.1);border:1px solid rgba(247,79,106,0.3);color:#f74f6a;padding:10px 16px;border-radius:8px;font-size:0.85rem;margin-bottom:18px;}

  /* Modal */
  .modal-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,0.7);z-index:100;align-items:center;justify-content:center;}
  .modal-overlay.open{display:flex;}
  .modal{background:var(--card);border:1.5px solid var(--border);border-radius:16px;padding:32px;width:100%;max-width:500px;animation:fadeUp 0.3s ease;}
  @keyframes fadeUp{from{opacity:0;transform:translateY(20px);}to{opacity:1;transform:translateY(0);}}
  .modal h3{font-size:1.05rem;margin-bottom:22px;font-weight:600;}
  .form-row{display:grid;grid-template-columns:1fr 1fr;gap:14px;}
  .form-group{margin-bottom:16px;}
  label{display:block;font-size:0.73rem;color:var(--muted);margin-bottom:6px;text-transform:uppercase;letter-spacing:0.5px;}
  input,select{width:100%;padding:10px 14px;background:var(--bg);border:1.5px solid var(--border);border-radius:9px;color:var(--text);font-family:'DM Sans',sans-serif;font-size:0.88rem;outline:none;transition:border-color 0.2s;}
  input:focus,select:focus{border-color:var(--accent);}
  select option{background:var(--card);}
  .modal-actions{display:flex;gap:12px;margin-top:6px;}
  .btn-cancel{padding:10px 20px;background:transparent;color:var(--muted);border:1.5px solid var(--border);border-radius:10px;font-size:0.88rem;cursor:pointer;font-family:'DM Sans',sans-serif;}

  /* Search */
  .search-bar{display:flex;gap:12px;margin-bottom:22px;}
  .search-bar input{max-width:340px;}

  /* Table */
  .table-card{background:var(--card);border:1.5px solid var(--border);border-radius:14px;overflow:hidden;}
  table{width:100%;border-collapse:collapse;}
  th{padding:12px 16px;text-align:left;font-size:0.7rem;color:var(--muted);text-transform:uppercase;letter-spacing:0.5px;border-bottom:1px solid var(--border);background:rgba(255,255,255,0.02);}
  td{padding:13px 16px;font-size:0.83rem;border-bottom:1px solid rgba(255,255,255,0.04);}
  tr:last-child td{border-bottom:none;}
  tr:hover td{background:rgba(255,255,255,0.02);}
  .avail{color:var(--accent3);font-weight:600;}
  .unavail{color:#f74f6a;font-weight:600;}
  .badge-cat{background:rgba(79,142,247,0.1);color:var(--accent);border-radius:6px;padding:2px 8px;font-size:0.7rem;}
</style>
</head>
<body>
<aside class="sidebar">
  <div class="sidebar-logo"><h2>📚 Library MS</h2><p>Admin Panel</p></div>
  <span class="nav-section">Main</span>
  <a href="admin_dashboard.php" class="nav-item"><span class="nav-icon">🏠</span> Dashboard</a>
  <a href="books.php"           class="nav-item active"><span class="nav-icon">📖</span> Books</a>
  <a href="members.php"         class="nav-item"><span class="nav-icon">👥</span> Members</a>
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
    <h1>📖 Books</h1>
    <button class="btn" onclick="document.getElementById('addModal').classList.add('open')">+ Add Book</button>
  </div>

  <?php if ($success): ?><div class="success">✅ <?= $success ?></div><?php endif; ?>
  <?php if ($error):   ?><div class="error">⚠️ <?= $error ?></div><?php endif; ?>

  <!-- Search -->
  <form method="GET" class="search-bar">
    <input type="text" name="search" placeholder="🔍 Search by title, author or ISBN..." value="<?= htmlspecialchars($search) ?>">
    <button type="submit" class="btn">Search</button>
    <?php if ($search): ?><a href="books.php" class="btn" style="background:var(--border);">Clear</a><?php endif; ?>
  </form>

  <!-- Table -->
  <div class="table-card">
    <table>
      <thead>
        <tr><th>#</th><th>Title</th><th>Author</th><th>Category</th><th>ISBN</th><th>Year</th><th>Copies</th><th>Available</th><th>Action</th></tr>
      </thead>
      <tbody>
        <?php while ($b = mysqli_fetch_assoc($books)): ?>
        <tr>
          <td><?= $b['book_id'] ?></td>
          <td><strong><?= htmlspecialchars($b['title']) ?></strong></td>
          <td><?= htmlspecialchars($b['author']) ?></td>
          <td><span class="badge-cat"><?= htmlspecialchars($b['category_name'] ?? 'N/A') ?></span></td>
          <td><?= htmlspecialchars($b['isbn']) ?></td>
          <td><?= $b['year'] ?></td>
          <td><?= $b['total_copies'] ?></td>
          <td class="<?= $b['available_copies'] > 0 ? 'avail' : 'unavail' ?>"><?= $b['available_copies'] ?></td>
          <td><a href="books.php?delete=<?= $b['book_id'] ?>" class="btn-danger" onclick="return confirm('Delete this book?')">Delete</a></td>
        </tr>
        <?php endwhile; ?>
        <?php if (mysqli_num_rows($books) === 0): ?>
        <tr><td colspan="9" style="text-align:center;color:var(--muted);padding:30px;">No books found</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</main>

<!-- Add Book Modal -->
<div class="modal-overlay" id="addModal">
  <div class="modal">
    <h3>➕ Add New Book</h3>
    <form method="POST">
      <div class="form-group">
        <label>Book Title</label>
        <input type="text" name="title" placeholder="Enter book title" required>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label>Author</label>
          <input type="text" name="author" placeholder="Author name">
        </div>
        <div class="form-group">
          <label>ISBN</label>
          <input type="text" name="isbn" placeholder="ISBN number">
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label>Category</label>
          <select name="category_id">
            <option value="">-- Select --</option>
            <?php
            mysqli_data_seek($categories, 0);
            while ($cat = mysqli_fetch_assoc($categories)):
            ?>
            <option value="<?= $cat['category_id'] ?>"><?= htmlspecialchars($cat['category_name']) ?></option>
            <?php endwhile; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Publisher</label>
          <input type="text" name="publisher" placeholder="Publisher">
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label>Year</label>
          <input type="number" name="year" placeholder="2024" min="1900" max="2026">
        </div>
        <div class="form-group">
          <label>Total Copies</label>
          <input type="number" name="total_copies" placeholder="1" min="1" value="1">
        </div>
      </div>
      <div class="modal-actions">
        <button type="submit" name="add_book" class="btn">Add Book</button>
        <button type="button" class="btn-cancel" onclick="document.getElementById('addModal').classList.remove('open')">Cancel</button>
      </div>
    </form>
  </div>
</div>
</body>
</html>
