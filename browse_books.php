<?php
require_once 'config.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'member') {
    header('Location: login.php'); exit;
}

$user_id = $_SESSION['user_id'];
$member  = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT m.* FROM members m
     JOIN users u ON m.member_id = u.member_id
     WHERE u.user_id = $user_id"));
$member_id = $member['member_id'];

// Search & Filter
$search   = isset($_GET['search'])   ? trim($_GET['search'])        : '';
$cat_filter = isset($_GET['category']) ? intval($_GET['category'])  : 0;

$where = "WHERE b.available_copies >= 0";
if ($search)     $where .= " AND (b.title LIKE '%$search%' OR b.author LIKE '%$search%' OR b.isbn LIKE '%$search%')";
if ($cat_filter) $where .= " AND b.category_id = $cat_filter";

$books      = mysqli_query($conn, "SELECT b.*, c.category_name FROM books b LEFT JOIN categories c ON b.category_id=c.category_id $where ORDER BY b.title ASC");
$categories = mysqli_query($conn, "SELECT * FROM categories ORDER BY category_name");
$total      = mysqli_num_rows($books);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Browse Books — Library MS</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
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
  .user-info{display:flex;align-items:center;gap:10px;margin-bottom:12px;}
  .user-avatar{width:38px;height:38px;border-radius:50%;background:var(--accent5);display:flex;align-items:center;justify-content:center;font-size:1rem;font-weight:700;flex-shrink:0;}
  .user-name{font-size:0.85rem;font-weight:500;}
  .user-role{font-size:0.7rem;color:var(--muted);}
  .logout-btn{display:block;text-align:center;background:rgba(247,79,110,0.1);color:#f74f6e;border:1px solid rgba(247,79,110,0.25);border-radius:8px;padding:8px;font-size:0.8rem;text-decoration:none;}
  .main{margin-left:240px;flex:1;padding:32px;}
  .page-header{margin-bottom:24px;}
  .page-header h1{font-family:'Playfair Display',serif;font-size:1.5rem;}
  .page-header p{color:var(--muted);font-size:0.85rem;margin-top:4px;}

  /* Search bar */
  .toolbar{display:flex;gap:12px;flex-wrap:wrap;margin-bottom:24px;align-items:center;}
  .search-wrap{flex:1;min-width:240px;position:relative;}
  .search-wrap input{width:100%;padding:11px 16px 11px 42px;background:var(--card);border:1.5px solid var(--border);border-radius:10px;color:var(--text);font-family:'DM Sans',sans-serif;font-size:0.88rem;outline:none;transition:border-color 0.2s;}
  .search-wrap input:focus{border-color:var(--accent);}
  .search-icon{position:absolute;left:14px;top:50%;transform:translateY(-50%);color:var(--muted);font-size:1rem;}
  select.cat-filter{padding:11px 14px;background:var(--card);border:1.5px solid var(--border);border-radius:10px;color:var(--text);font-family:'DM Sans',sans-serif;font-size:0.88rem;outline:none;cursor:pointer;}
  select.cat-filter option{background:var(--card);}
  .btn{padding:10px 20px;background:var(--accent);color:#fff;border:none;border-radius:10px;font-size:0.88rem;font-weight:600;cursor:pointer;font-family:'DM Sans',sans-serif;text-decoration:none;}
  .btn:hover{background:#3a7de8;}
  .btn-clear{background:var(--border);color:var(--muted);}

  /* Results info */
  .results-info{font-size:0.82rem;color:var(--muted);margin-bottom:18px;}
  .results-info strong{color:var(--text);}

  /* Books grid */
  .books-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:18px;}
  .book-card{background:var(--card);border:1.5px solid var(--border);border-radius:14px;overflow:hidden;transition:transform 0.2s,border-color 0.2s;animation:fadeUp 0.4s ease both;}
  @keyframes fadeUp{from{opacity:0;transform:translateY(14px);}to{opacity:1;transform:translateY(0);}}
  .book-card:hover{transform:translateY(-4px);border-color:var(--accent);}
  .book-cover{height:100px;display:flex;align-items:center;justify-content:center;font-size:2.5rem;}
  .book-cover.c0{background:linear-gradient(135deg,#1a237e,#4f8ef7);}
  .book-cover.c1{background:linear-gradient(135deg,#1b5e20,#4ff7a2);}
  .book-cover.c2{background:linear-gradient(135deg,#4a148c,#a24ff7);}
  .book-cover.c3{background:linear-gradient(135deg,#b71c1c,#f74f8e);}
  .book-cover.c4{background:linear-gradient(135deg,#e65100,#f7a24f);}
  .book-body{padding:16px;}
  .book-title{font-size:0.9rem;font-weight:600;line-height:1.3;margin-bottom:4px;}
  .book-author{font-size:0.75rem;color:var(--muted);margin-bottom:10px;}
  .book-meta{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:6px;}
  .cat-badge{font-size:0.68rem;padding:3px 8px;background:rgba(79,142,247,0.1);color:var(--accent);border-radius:4px;}
  .avail-ok{font-size:0.72rem;color:var(--accent3);font-weight:600;}
  .avail-no{font-size:0.72rem;color:#f74f6a;font-weight:600;}
  .book-footer{padding:12px 16px;border-top:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;}
  .isbn{font-size:0.68rem;color:var(--muted);}
  .copies{font-size:0.72rem;color:var(--muted);}

  /* Empty state */
  .empty{text-align:center;padding:60px 20px;color:var(--muted);}
  .empty-icon{font-size:3rem;margin-bottom:12px;}
  .empty p{font-size:0.9rem;}
</style>
</head>
<body>

<aside class="sidebar">
  <div class="sidebar-logo"><h2>📚 Library MS</h2><p>Member Portal</p></div>
  <span class="nav-section">Menu</span>
  <a href="member_dashboard.php" class="nav-item"><span class="nav-icon">🏠</span> Dashboard</a>
  <a href="browse_books.php"     class="nav-item active"><span class="nav-icon">🔍</span> Browse Books</a>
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
    <h1>🔍 Browse Books</h1>
    <p>Search and explore all books available in the library.</p>
  </div>

  <!-- Search & Filter -->
  <form method="GET" class="toolbar">
    <div class="search-wrap">
      <span class="search-icon">🔍</span>
      <input type="text" name="search" placeholder="Search by title, author or ISBN..." value="<?= htmlspecialchars($search) ?>">
    </div>
    <select name="category" class="cat-filter">
      <option value="0">All Categories</option>
      <?php while ($cat = mysqli_fetch_assoc($categories)): ?>
      <option value="<?= $cat['category_id'] ?>" <?= $cat_filter == $cat['category_id'] ? 'selected' : '' ?>>
        <?= htmlspecialchars($cat['category_name']) ?>
      </option>
      <?php endwhile; ?>
    </select>
    <button type="submit" class="btn">Search</button>
    <?php if ($search || $cat_filter): ?>
    <a href="browse_books.php" class="btn btn-clear">Clear</a>
    <?php endif; ?>
  </form>

  <p class="results-info">Showing <strong><?= $total ?></strong> book(s)
    <?= $search ? " matching <strong>\"".htmlspecialchars($search)."\"</strong>" : "" ?>
    <?= $cat_filter ? " in selected category" : "" ?>
  </p>

  <!-- Books Grid -->
  <?php if ($total > 0): ?>
  <div class="books-grid">
    <?php
    $i = 0;
    mysqli_data_seek($books, 0);
    while ($b = mysqli_fetch_assoc($books)):
      $color = 'c' . ($i % 5);
      $i++;
    ?>
    <div class="book-card">
      <div class="book-cover <?= $color ?>">📖</div>
      <div class="book-body">
        <div class="book-title"><?= htmlspecialchars($b['title']) ?></div>
        <div class="book-author">by <?= htmlspecialchars($b['author'] ?? 'Unknown') ?></div>
        <div class="book-meta">
          <span class="cat-badge"><?= htmlspecialchars($b['category_name'] ?? 'General') ?></span>
          <?php if ($b['available_copies'] > 0): ?>
            <span class="avail-ok">✅ <?= $b['available_copies'] ?> available</span>
          <?php else: ?>
            <span class="avail-no">❌ Not available</span>
          <?php endif; ?>
        </div>
      </div>
      <div class="book-footer">
        <span class="isbn"><?= htmlspecialchars($b['isbn'] ?? '—') ?></span>
        <span class="copies"><?= $b['total_copies'] ?> total copies</span>
      </div>
    </div>
    <?php endwhile; ?>
  </div>

  <?php else: ?>
  <div class="empty">
    <div class="empty-icon">📭</div>
    <p>No books found. Try a different search or category.</p>
  </div>
  <?php endif; ?>

</main>
</body>
</html>
