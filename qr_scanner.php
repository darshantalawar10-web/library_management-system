<?php
require_once 'config.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php'); exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>QR Scanner — Library MS</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<script src="jsQR.min.js"></script>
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
  .page-header{margin-bottom:28px;text-align:center;}
  .page-header h1{font-family:'Playfair Display',serif;font-size:1.5rem;}
  .page-header p{color:var(--muted);font-size:0.85rem;margin-top:4px;}
  .mode-tabs{display:flex;gap:0;background:var(--card);border:1.5px solid var(--border);border-radius:12px;padding:4px;margin-bottom:28px;justify-content:center;}
  .mode-tab{padding:10px 28px;border-radius:9px;border:none;background:transparent;color:var(--muted);font-family:'DM Sans',sans-serif;font-size:0.88rem;font-weight:500;cursor:pointer;transition:all 0.2s;}
  .mode-tab.active{background:var(--accent);color:#fff;}
  .scanner-wrap{width:100%;max-width:520px;margin:0 auto;}
  .scanner-box{background:var(--card);border:1.5px solid var(--border);border-radius:16px;padding:24px;margin-bottom:20px;}
  .scanner-box h3{font-size:0.95rem;font-weight:600;margin-bottom:18px;color:var(--text);}
  .camera-area{position:relative;width:100%;aspect-ratio:4/3;background:#000;border-radius:12px;overflow:hidden;margin-bottom:16px;border:2px solid var(--border);}
  #video{width:100%;height:100%;object-fit:cover;display:block;}
  .scan-overlay{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;pointer-events:none;}
  .scan-frame{width:60%;height:60%;border:2px solid var(--accent3);border-radius:12px;position:relative;box-shadow:0 0 20px rgba(79,247,162,0.2);}
  .scan-frame::before,.scan-frame::after{content:'';position:absolute;width:24px;height:24px;border-color:var(--accent3);border-style:solid;}
  .scan-frame::before{top:-2px;left:-2px;border-width:4px 0 0 4px;border-radius:4px 0 0 0;}
  .scan-frame::after{bottom:-2px;right:-2px;border-width:0 4px 4px 0;border-radius:0 0 4px 0;}
  .scan-line{position:absolute;left:5%;width:90%;height:2px;background:var(--accent3);animation:scanline 2s linear infinite;opacity:0.8;box-shadow:0 0 8px var(--accent3);}
  @keyframes scanline{0%{top:10%;}100%{top:90%;}}
  canvas#qrCanvas{display:none;}
  .camera-btn{width:100%;padding:12px;background:var(--accent);color:#fff;border:none;border-radius:10px;font-size:0.92rem;font-weight:600;cursor:pointer;font-family:'DM Sans',sans-serif;transition:background 0.2s;margin-bottom:10px;}
  .camera-btn:hover{background:#3a7de8;}
  .camera-btn.stop{background:rgba(247,79,110,0.15);color:#f74f6e;border:1px solid rgba(247,79,110,0.3);}
  .scan-status{text-align:center;font-size:0.82rem;color:var(--muted);padding:8px;min-height:32px;}
  .scan-status.scanning{color:var(--accent3);}
  .scan-status.found{color:var(--accent2);}
  .scan-status.error{color:var(--accent4);}
  .debug-panel{background:rgba(0,0,0,0.3);border:1px solid var(--border);border-radius:8px;padding:10px 14px;margin-bottom:12px;font-size:0.75rem;color:var(--muted);font-family:monospace;}
  .debug-panel div{margin:2px 0;}
  .debug-panel .ok{color:var(--accent3);}
  .debug-panel .err{color:var(--accent4);}
  .tips{background:rgba(79,142,247,0.06);border:1px solid rgba(79,142,247,0.15);border-radius:10px;padding:14px 18px;margin-bottom:16px;font-size:0.8rem;color:var(--muted);line-height:1.7;}
  .tips strong{color:var(--accent);}
  .tips ul{margin:6px 0 0 18px;}
  .tips li{margin:3px 0;}
  .manual-input{display:flex;gap:10px;margin-bottom:16px;}
  .manual-input input{flex:1;padding:11px 14px;background:var(--bg);border:1.5px solid var(--border);border-radius:10px;color:var(--text);font-family:'DM Sans',sans-serif;font-size:0.88rem;outline:none;transition:border-color 0.2s;}
  .manual-input input:focus{border-color:var(--accent);}
  .manual-input button{padding:11px 18px;background:var(--accent);color:#fff;border:none;border-radius:10px;font-size:0.88rem;font-weight:600;cursor:pointer;font-family:'DM Sans',sans-serif;}
  .result-card{display:none;background:var(--bg);border:1.5px solid var(--accent3);border-radius:12px;padding:18px;margin-bottom:16px;animation:fadeUp 0.3s ease;}
  .result-card.show{display:block;}
  @keyframes fadeUp{from{opacity:0;transform:translateY(10px);}to{opacity:1;transform:translateY(0);}}
  .result-title{font-size:1rem;font-weight:600;margin-bottom:4px;}
  .result-author{font-size:0.8rem;color:var(--muted);margin-bottom:12px;}
  .result-row{display:flex;justify-content:space-between;font-size:0.8rem;padding:5px 0;border-bottom:1px solid rgba(255,255,255,0.05);}
  .result-row:last-of-type{border-bottom:none;}
  .result-row span:first-child{color:var(--muted);}
  .action-btns{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:14px;}
  .action-btn{padding:12px;border:none;border-radius:10px;font-size:0.88rem;font-weight:600;cursor:pointer;font-family:'DM Sans',sans-serif;text-decoration:none;text-align:center;transition:all 0.2s;}
  .btn-issue{background:var(--accent);color:#fff;}
  .btn-issue:hover{background:#3a7de8;}
  .btn-return{background:rgba(79,247,162,0.15);color:var(--accent3);border:1px solid rgba(79,247,162,0.3);}
  .btn-return:hover{background:rgba(79,247,162,0.25);}
  .not-found{background:rgba(247,79,110,0.08);border:1px solid rgba(247,79,110,0.2);border-radius:10px;padding:14px;text-align:center;color:#f74f6a;font-size:0.85rem;display:none;}
  .not-found.show{display:block;}
</style>
</head>
<body>

<?php require_once 'sidebar_admin.php'; ?>

<main class="main">
  <div class="page-header">
    <h1>📷 QR Scanner</h1>
    <p>Scan a book's QR code to instantly issue or return it.</p>
  </div>

  <div class="mode-tabs">
    <button class="mode-tab active" onclick="switchMode('camera')">📷 Camera Scan</button>
    <button class="mode-tab" onclick="switchMode('manual')">⌨️ Manual Entry</button>
  </div>

  <div class="scanner-wrap">

    <div id="cameraMode">
      <div class="scanner-box">
        <h3>Point camera at book's QR code</h3>

        <div class="debug-panel" id="debugPanel">
          <div id="dbgLibrary">⏳ Checking jsQR library...</div>
          <div id="dbgCamera">⏳ Camera: waiting...</div>
          <div id="dbgScan">⏳ Scans: 0 attempts</div>
          <div id="dbgRes">⏳ Resolution: --</div>
        </div>

        <div class="tips">
          <strong>💡 Scanning Tips:</strong>
          <ul>
            <li>Hold the QR code 15-25 cm from camera</li>
            <li>Ensure good lighting (avoid glare on screen)</li>
            <li>Keep the QR code steady inside the green box</li>
            <li>If scanning from screen, increase brightness</li>
            <li>Try tilting the code slightly if not detected</li>
          </ul>
        </div>

        <div class="camera-area">
          <video id="video" playsinline muted></video>
          <canvas id="qrCanvas"></canvas>
          <div class="scan-overlay">
            <div class="scan-frame">
              <div class="scan-line"></div>
            </div>
          </div>
        </div>
        <button class="camera-btn" id="startBtn" onclick="startCamera()">📷 Start Camera</button>
        <button class="camera-btn stop" id="stopBtn" onclick="stopCamera()" style="display:none;">⏹ Stop Camera</button>
        <div class="scan-status" id="scanStatus">Click "Start Camera" to begin scanning</div>
      </div>
    </div>

    <div id="manualMode" style="display:none;">
      <div class="scanner-box">
        <h3>Enter Book ID manually</h3>
        <div class="manual-input">
          <input type="number" id="manualBookId" placeholder="Enter Book ID (e.g. 1, 2, 3...)" min="1">
          <button onclick="lookupBook(document.getElementById('manualBookId').value)">Search</button>
        </div>
        <p style="font-size:0.78rem;color:var(--muted);">You can find the Book ID on the QR code card or in the Books page.</p>
      </div>
    </div>

    <div class="result-card" id="resultCard">
      <div style="font-size:0.7rem;color:var(--accent3);text-transform:uppercase;letter-spacing:1px;margin-bottom:8px;">✅ Book Found</div>
      <div class="result-title" id="res_title"></div>
      <div class="result-author" id="res_author"></div>
      <div class="result-row"><span>Category</span><span id="res_cat"></span></div>
      <div class="result-row"><span>Available Copies</span><span id="res_avail"></span></div>
      <div class="result-row"><span>Total Copies</span><span id="res_total"></span></div>
      <div class="result-row"><span>ISBN</span><span id="res_isbn"></span></div>
      <div class="action-btns">
        <a href="#" id="issueLink" class="action-btn btn-issue">📤 Issue This Book</a>
        <a href="#" id="returnLink" class="action-btn btn-return">↩️ Return This Book</a>
      </div>
    </div>

    <div class="not-found" id="notFound">
      ⚠️ Book not found! Please check the QR code or Book ID.
    </div>

  </div>
</main>

<script>
let scanning = false;
let stream   = null;
let animFrame = null;
let scanAttempts = 0;

window.addEventListener('load', function() {
    const dbgLib = document.getElementById('dbgLibrary');
    if (typeof jsQR === 'function') {
        dbgLib.innerHTML = '✅ jsQR library loaded (local file)';
        dbgLib.className = 'ok';
    } else {
        dbgLib.innerHTML = '❌ jsQR library FAILED to load. Make sure jsQR.min.js is in the same folder.';
        dbgLib.className = 'err';
    }
});

function switchMode(mode) {
  document.querySelectorAll('.mode-tab').forEach((t,i) => {
    t.classList.toggle('active', (mode==='camera'&&i===0)||(mode==='manual'&&i===1));
  });
  document.getElementById('cameraMode').style.display = mode==='camera' ? 'block' : 'none';
  document.getElementById('manualMode').style.display = mode==='manual' ? 'block' : 'none';
  if (mode === 'manual') stopCamera();
}

async function startCamera() {
  const dbgCam = document.getElementById('dbgCamera');
  const dbgRes = document.getElementById('dbgRes');
  const status = document.getElementById('scanStatus');

  if (typeof jsQR !== 'function') {
    status.textContent = '❌ jsQR library not loaded. Make sure jsQR.min.js is in your library folder.';
    status.className = 'scan-status error';
    return;
  }

  try {
    const constraints = {
      video: {
        facingMode: 'environment',
        width: { ideal: 1280 },
        height: { ideal: 720 }
      }
    };

    try {
      stream = await navigator.mediaDevices.getUserMedia(constraints);
    } catch(e) {
      stream = await navigator.mediaDevices.getUserMedia({ video: { width: { ideal: 1280 }, height: { ideal: 720 } } });
    }

    const video = document.getElementById('video');
    video.srcObject = stream;
    await video.play();

    const settings = stream.getVideoTracks()[0].getSettings();
    dbgCam.innerHTML = '✅ Camera active';
    dbgCam.className = 'ok';
    dbgRes.innerHTML = '✅ Resolution: ' + settings.width + 'x' + settings.height;
    dbgRes.className = 'ok';

    document.getElementById('startBtn').style.display = 'none';
    document.getElementById('stopBtn').style.display  = 'block';
    status.textContent = '🔍 Scanning... point QR code at green box';
    status.className   = 'scan-status scanning';
    scanning = true;
    scanAttempts = 0;
    requestAnimationFrame(scanFrame);
  } catch(e) {
    dbgCam.innerHTML = '❌ Camera error: ' + e.message;
    dbgCam.className = 'err';
    status.textContent = '❌ Camera access denied or not available. Use Manual Entry instead.';
    status.className = 'scan-status error';
    console.error('Camera error:', e);
  }
}

function stopCamera() {
  scanning = false;
  if (stream) { stream.getTracks().forEach(t => t.stop()); stream = null; }
  if (animFrame) cancelAnimationFrame(animFrame);
  document.getElementById('startBtn').style.display = 'block';
  document.getElementById('stopBtn').style.display  = 'none';
  document.getElementById('scanStatus').textContent = 'Camera stopped.';
  document.getElementById('scanStatus').className   = 'scan-status';
  document.getElementById('dbgCamera').innerHTML = '⏳ Camera: waiting...';
  document.getElementById('dbgCamera').className = '';
}

function scanFrame() {
  if (!scanning) return;

  const video  = document.getElementById('video');
  const canvas = document.getElementById('qrCanvas');
  const dbgScan = document.getElementById('dbgScan');

  if (video.readyState === video.HAVE_ENOUGH_DATA) {
    canvas.width  = video.videoWidth;
    canvas.height = video.videoHeight;
    const ctx = canvas.getContext('2d');
    ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
    const imageData = ctx.getImageData(0, 0, canvas.width, canvas.height);

    scanAttempts++;
    dbgScan.innerHTML = '🔄 Scans: ' + scanAttempts + ' attempts';

    try {
      const code = jsQR(imageData.data, imageData.width, imageData.height, {
        inversionAttempts: 'dontInvert'
      });

      if (code && code.data) {
        const text = code.data.trim();
        console.log('QR detected:', text);

        if (text.startsWith('LIBRARY_BOOK_')) {
          const bookId = text.replace('LIBRARY_BOOK_', '');
          document.getElementById('scanStatus').textContent = '✅ QR Code detected! ID: ' + bookId;
          document.getElementById('scanStatus').className   = 'scan-status found';
          document.getElementById('dbgScan').innerHTML = '✅ Found: ' + text;
          document.getElementById('dbgScan').className = 'ok';
          stopCamera();
          lookupBook(bookId);
          return;
        } else {
          document.getElementById('scanStatus').textContent = '⚠️ QR detected but not a library code';
          document.getElementById('scanStatus').className = 'scan-status error';
        }
      }
    } catch(e) {
      console.error('Scan error:', e);
    }
  }

  animFrame = requestAnimationFrame(scanFrame);
}

function lookupBook(bookId) {
  if (!bookId) return;
  document.getElementById('resultCard').classList.remove('show');
  document.getElementById('notFound').classList.remove('show');

  fetch('qr_action.php?book_id=' + bookId)
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        document.getElementById('res_title').textContent  = data.title;
        document.getElementById('res_author').textContent = 'by ' + data.author;
        document.getElementById('res_cat').textContent    = data.category;
        document.getElementById('res_avail').textContent  = data.available_copies + ' copies';
        document.getElementById('res_total').textContent  = data.total_copies + ' copies';
        document.getElementById('res_isbn').textContent   = data.isbn || '—';
        document.getElementById('issueLink').href  = 'issue_book.php?book_id=' + data.book_id;
        document.getElementById('returnLink').href = 'return_book.php?book_id=' + data.book_id;
        document.getElementById('resultCard').classList.add('show');
      } else {
        document.getElementById('notFound').textContent = '⚠️ ' + (data.message || 'Book not found');
        document.getElementById('notFound').classList.add('show');
      }
    })
    .catch(err => {
      console.error('Fetch error:', err);
      document.getElementById('notFound').textContent = '⚠️ Network error. Please try again.';
      document.getElementById('notFound').classList.add('show');
    });
}
</script>
</body>
</html>
