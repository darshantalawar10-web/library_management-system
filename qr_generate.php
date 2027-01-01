<?php
require_once 'config.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php'); exit;
}

$books = mysqli_query($conn,
    "SELECT b.*, c.category_name FROM books b
     LEFT JOIN categories c ON b.category_id = c.category_id
     ORDER BY b.title ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>QR Codes — Library MS</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<style>
  :root{--bg:#0f1117;--card:#181c2a;--border:#252a3d;--accent:#4f8ef7;--accent2:#f7a24f;--accent3:#4ff7a2;--accent4:#f74f8e;--accent5:#a24ff7;--text:#e8eaf6;--muted:#6b7399;}
  *{box-sizing:border-box;margin:0;padding:0;}
  body{background:var(--bg);font-family:'DM Sans',sans-serif;color:var(--text);min-height:100vh;}

  /* Sidebar */
  .sidebar{width:240px;background:var(--card);border-right:1px solid var(--border);display:flex;flex-direction:column;padding:24px 0;position:fixed;height:100vh;top:0;left:0;z-index:100;}
  .sidebar-logo{padding:0 24px 24px;border-bottom:1px solid var(--border);margin-bottom:16px;}
  .sidebar-logo h2{font-family:'Playfair Display',serif;font-size:1.1rem;}
  .sidebar-logo p{font-size:0.72rem;color:var(--muted);margin-top:2px;}
  .nav-item{display:flex;align-items:center;gap:12px;padding:11px 24px;color:var(--muted);text-decoration:none;font-size:0.88rem;font-weight:500;transition:all 0.2s;border-left:3px solid transparent;}
  .nav-item:hover,.nav-item.active{color:var(--text);background:rgba(79,142,247,0.07);border-left-color:var(--accent);}
  .nav-icon{font-size:1.1rem;width:20px;}
  .nav-section{padding:16px 24px 6px;font-size:0.65rem;color:var(--muted);text-transform:uppercase;letter-spacing:1px;}
  .sidebar-bottom{margin-top:auto;padding:16px 24px;border-top:1px solid var(--border);}
  .logout-btn{display:block;margin-top:12px;text-align:center;background:rgba(247,79,110,0.1);color:#f74f6e;border:1px solid rgba(247,79,110,0.25);border-radius:8px;padding:8px;font-size:0.8rem;text-decoration:none;}

  /* Main - fills full remaining width */
  .main{margin-left:240px;width:calc(100% - 240px);min-height:100vh;padding:32px;}
  .page-header{margin-bottom:28px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;}
  .page-header h1{font-family:'Playfair Display',serif;font-size:1.5rem;}
  .page-header p{color:var(--muted);font-size:0.85rem;margin-top:4px;}
  .btn{padding:10px 20px;background:var(--accent);color:#fff;border:none;border-radius:10px;font-size:0.88rem;font-weight:600;cursor:pointer;font-family:'DM Sans',sans-serif;text-decoration:none;transition:background 0.2s;display:inline-flex;align-items:center;gap:8px;}
  .btn:hover{background:#3a7de8;}
  .btn-green{background:rgba(79,247,162,0.15);color:var(--accent3);border:1px solid rgba(79,247,162,0.3);}
  .btn-green:hover{background:rgba(79,247,162,0.25);}
  .info-box{background:rgba(79,142,247,0.06);border:1px solid rgba(79,142,247,0.15);border-radius:12px;padding:16px 20px;margin-bottom:28px;font-size:0.82rem;color:var(--muted);line-height:1.8;}
  .info-box strong{color:var(--accent);}

  /* QR Grid - fills full width */
  .qr-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:20px;}
  .qr-card{background:var(--card);border:1.5px solid var(--border);border-radius:14px;padding:20px;text-align:center;animation:fadeUp 0.4s ease both;transition:transform 0.2s,border-color 0.2s;}
  .qr-card:hover{transform:translateY(-3px);border-color:var(--accent);}
  @keyframes fadeUp{from{opacity:0;transform:translateY(14px);}to{opacity:1;transform:translateY(0);}}
  .qr-box{background:#fff;border-radius:10px;padding:12px;display:inline-block;margin-bottom:14px;}
  .qr-book-id{font-size:0.65rem;color:var(--muted);margin-bottom:4px;text-transform:uppercase;letter-spacing:1px;}
  .qr-title{font-size:0.88rem;font-weight:600;margin-bottom:4px;line-height:1.3;}
  .qr-author{font-size:0.75rem;color:var(--muted);margin-bottom:10px;}
  .qr-cat{font-size:0.68rem;padding:2px 8px;background:rgba(79,142,247,0.1);color:var(--accent);border-radius:4px;display:inline-block;margin-bottom:12px;}
  .avail-ok{font-size:0.72rem;color:var(--accent3);font-weight:600;display:block;margin-bottom:12px;}
  .avail-no{font-size:0.72rem;color:#f74f6a;font-weight:600;display:block;margin-bottom:12px;}
  .btn-print{width:100%;padding:8px;background:rgba(79,142,247,0.1);color:var(--accent);border:1px solid rgba(79,142,247,0.2);border-radius:8px;font-size:0.78rem;font-weight:600;cursor:pointer;font-family:'DM Sans',sans-serif;transition:background 0.2s;}
  .btn-print:hover{background:rgba(79,142,247,0.2);}

  @media print {.sidebar,.page-header,.info-box,.btn-print{display:none!important;}.main{margin:0;width:100%;padding:10px;}.qr-grid{grid-template-columns:repeat(3,1fr);gap:10px;}.qr-card{border:1px solid #ccc;break-inside:avoid;}.qr-box{background:#fff;}}
</style>
</head>
<body>

<?php require_once 'sidebar_admin.php'; ?>

<main class="main">
  <div class="page-header">
    <div>
      <h1>📱 Book QR Codes</h1>
      <p>Each book has a unique QR code. Print and stick on the book cover.</p>
    </div>
    <div style="display:flex;gap:10px;">
      <a href="qr_scanner.php" class="btn btn-green">📷 Open Scanner</a>
      <button class="btn" onclick="window.print()">🖨️ Print All</button>
    </div>
  </div>

  <div class="info-box">
    <strong>How it works:</strong><br>
    1. Print the QR code cards below and stick them on each book.<br>
    2. When issuing or returning, open the <strong>QR Scanner</strong> page.<br>
    3. Scan the book's QR code — the form auto-fills instantly!
  </div>

  <div class="qr-grid" id="qrGrid">
    <?php while ($b = mysqli_fetch_assoc($books)): ?>
    <div class="qr-card">
      <div class="qr-book-id">Book #<?= $b['book_id'] ?></div>
      <div class="qr-box">
        <div id="qr_<?= $b['book_id'] ?>"></div>
      </div>
      <div class="qr-title"><?= htmlspecialchars($b['title']) ?></div>
      <div class="qr-author">by <?= htmlspecialchars($b['author'] ?? 'Unknown') ?></div>
      <span class="qr-cat"><?= htmlspecialchars($b['category_name'] ?? 'General') ?></span>
      <?php if ($b['available_copies'] > 0): ?>
        <span class="avail-ok">✅ <?= $b['available_copies'] ?> copies available</span>
      <?php else: ?>
        <span class="avail-no">❌ Not available</span>
      <?php endif; ?>
      <button class="btn-print" onclick="printSingle(<?= $b['book_id'] ?>, '<?= addslashes($b['title']) ?>')">🖨️ Print This</button>
    </div>
    <?php endwhile; ?>
  </div>
</main>

<script>
const bookIds = <?php
    mysqli_data_seek($books, 0);
    $arr = [];
    while ($r = mysqli_fetch_assoc($books)) $arr[] = $r['book_id'];
    echo json_encode($arr);
?>;

bookIds.forEach(id => {
  new QRCode(document.getElementById('qr_' + id), {
    text: 'LIBRARY_BOOK_' + id,
    width: 140,
    height: 140,
    colorDark: '#000000',
    colorLight: '#ffffff',
    correctLevel: QRCode.CorrectLevel.H
  });
});

function printSingle(id, title) {
  const qrEl = document.getElementById('qr_' + id);
  const canvas = qrEl.querySelector('canvas') || qrEl.querySelector('img');
  const src = canvas ? (canvas.toDataURL ? canvas.toDataURL() : canvas.src) : '';
  const win = window.open('', '_blank');
  win.document.write(`
    <html><head><title>QR - ${title}</title>
    <style>body{font-family:Arial,sans-serif;text-align:center;padding:30px;}
    img{width:200px;height:200px;} h3{margin:10px 0 4px;} p{color:#666;font-size:13px;}</style>
    </head><body>
    <img src="${src}">
    <h3>${title}</h3>
    <p>Book ID: ${id} | BIET Library</p>
    <script>window.print();<\/script>
    </body></html>
  `);
}
</script>
</body>
</html>
