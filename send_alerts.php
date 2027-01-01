<?php
// ============================================================
//  LIBRARY MANAGEMENT SYSTEM — EMAIL ALERT SYSTEM
//  File: send_alerts.php
//  Run this file daily using Windows Task Scheduler
//  URL: http://localhost/library/send_alerts.php
// ============================================================

require_once 'config.php';

// ---- Email Configuration ----
define('LIBRARY_NAME',  'BIET Library');
define('LIBRARY_EMAIL', 'library@biet.ac.in');  // Change to your email
define('FINE_PER_DAY',  2);                      // Rs. 2 per day fine

$sent_reminders = 0;
$sent_overdue   = 0;
$errors         = [];

// ============================================================
// 1. TOMORROW DUE — Send reminder 1 day before due date
// ============================================================
$tomorrow = date('Y-m-d', strtotime('+1 day'));

$sql = "SELECT ir.issue_id, ir.due_date, ir.book_id, ir.member_id,
               m.name AS member_name, m.email AS member_email,
               b.title AS book_title, b.author
        FROM issue_records ir
        JOIN members m ON ir.member_id = m.member_id
        JOIN books   b ON ir.book_id   = b.book_id
        WHERE ir.status = 'issued'
          AND ir.due_date = '$tomorrow'
          AND m.email IS NOT NULL AND m.email != ''";

$result = mysqli_query($conn, $sql);

while ($row = mysqli_fetch_assoc($result)) {
    $subject = "📚 Reminder: Book Due Tomorrow — " . LIBRARY_NAME;
    $body    = buildReminderEmail($row);
    
    if (sendMail($row['member_email'], $row['member_name'], $subject, $body)) {
        $sent_reminders++;
        // Log alert
        logAlert($conn, $row['issue_id'], 'reminder');
    } else {
        $errors[] = "Failed to send reminder to: " . $row['member_email'];
    }
}

// ============================================================
// 2. OVERDUE — Books past due date
// ============================================================
$today = date('Y-m-d');

$sql2 = "SELECT ir.issue_id, ir.due_date, ir.book_id, ir.member_id,
                m.name AS member_name, m.email AS member_email,
                b.title AS book_title, b.author,
                DATEDIFF('$today', ir.due_date) AS days_overdue
         FROM issue_records ir
         JOIN members m ON ir.member_id = m.member_id
         JOIN books   b ON ir.book_id   = b.book_id
         WHERE ir.status = 'issued'
           AND ir.due_date < '$today'
           AND m.email IS NOT NULL AND m.email != ''";

$result2 = mysqli_query($conn, $sql2);

while ($row = mysqli_fetch_assoc($result2)) {
    // Update status to overdue
    mysqli_query($conn, "UPDATE issue_records SET status='overdue' WHERE issue_id={$row['issue_id']}");
    
    // Calculate fine
    $fine = $row['days_overdue'] * FINE_PER_DAY;
    
    // Insert/update fine record
    $check = mysqli_query($conn, "SELECT fine_id FROM fines WHERE issue_id={$row['issue_id']}");
    if (mysqli_num_rows($check) === 0) {
        mysqli_query($conn, "INSERT INTO fines (issue_id, member_id, fine_amount, days_overdue, paid_status)
                             VALUES ({$row['issue_id']}, {$row['member_id']}, $fine, {$row['days_overdue']}, 'unpaid')");
    } else {
        mysqli_query($conn, "UPDATE fines SET fine_amount=$fine, days_overdue={$row['days_overdue']} WHERE issue_id={$row['issue_id']}");
    }

    $subject = "⚠️ Overdue Notice: Please Return Your Book — " . LIBRARY_NAME;
    $body    = buildOverdueEmail($row, $fine);

    if (sendMail($row['member_email'], $row['member_name'], $subject, $body)) {
        $sent_overdue++;
        logAlert($conn, $row['issue_id'], 'overdue');
    } else {
        $errors[] = "Failed to send overdue notice to: " . $row['member_email'];
    }
}

// ============================================================
// HELPER: Send Email
// ============================================================
function sendMail($to_email, $to_name, $subject, $html_body) {
    $headers  = "MIME-Version: 1.0\r\n";
    $headers .= "Content-type: text/html; charset=UTF-8\r\n";
    $headers .= "From: " . LIBRARY_NAME . " <" . LIBRARY_EMAIL . ">\r\n";
    $headers .= "Reply-To: " . LIBRARY_EMAIL . "\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion();

    return mail($to_email, $subject, $html_body, $headers);
}

// ============================================================
// HELPER: Log Alert to DB
// ============================================================
function logAlert($conn, $issue_id, $type) {
    mysqli_query($conn, "INSERT INTO email_logs (issue_id, alert_type, sent_at)
                         VALUES ($issue_id, '$type', NOW())
                         ON DUPLICATE KEY UPDATE sent_at = NOW()");
}

// ============================================================
// HELPER: Build Reminder Email HTML
// ============================================================
function buildReminderEmail($row) {
    $due = date('d M Y', strtotime($row['due_date']));
    return "
    <div style='font-family:Arial,sans-serif;max-width:600px;margin:auto;background:#f9f9f9;border-radius:12px;overflow:hidden;border:1px solid #e0e0e0;'>
      <div style='background:#1a237e;padding:28px 32px;text-align:center;'>
        <h1 style='color:#fff;margin:0;font-size:22px;'>📚 " . LIBRARY_NAME . "</h1>
        <p style='color:#9fa8da;margin:6px 0 0;font-size:13px;'>Book Return Reminder</p>
      </div>
      <div style='padding:32px;background:#fff;'>
        <p style='color:#333;font-size:15px;'>Dear <strong>{$row['member_name']}</strong>,</p>
        <p style='color:#555;font-size:14px;line-height:1.7;'>This is a friendly reminder that the following book is due for return <strong>tomorrow</strong>. Please return it on time to avoid any fines.</p>
        <div style='background:#e8eaf6;border-left:4px solid #3f51b5;border-radius:8px;padding:18px 20px;margin:24px 0;'>
          <p style='margin:0 0 6px;font-size:13px;color:#666;'>Book Title</p>
          <p style='margin:0 0 12px;font-size:16px;font-weight:bold;color:#1a237e;'>{$row['book_title']}</p>
          <p style='margin:0 0 4px;font-size:13px;color:#666;'>Author: <strong style='color:#333;'>{$row['author']}</strong></p>
          <p style='margin:0;font-size:13px;color:#666;'>Due Date: <strong style='color:#e53935;'>{$due}</strong></p>
        </div>
        <p style='color:#555;font-size:13px;line-height:1.7;'>A fine of <strong>₹" . FINE_PER_DAY . " per day</strong> will be charged for late returns. Please visit the library before closing time tomorrow.</p>
        <div style='background:#e8f5e9;border-radius:8px;padding:14px 18px;margin-top:20px;'>
          <p style='margin:0;font-size:13px;color:#2e7d32;'>✅ <strong>Tip:</strong> You can also renew your book at the library counter if you need more time.</p>
        </div>
      </div>
      <div style='background:#f5f5f5;padding:18px 32px;text-align:center;border-top:1px solid #e0e0e0;'>
        <p style='margin:0;font-size:12px;color:#999;'>This is an automated message from " . LIBRARY_NAME . ". Please do not reply.</p>
      </div>
    </div>";
}

// ============================================================
// HELPER: Build Overdue Email HTML
// ============================================================
function buildOverdueEmail($row, $fine) {
    $due  = date('d M Y', strtotime($row['due_date']));
    $days = $row['days_overdue'];
    return "
    <div style='font-family:Arial,sans-serif;max-width:600px;margin:auto;background:#f9f9f9;border-radius:12px;overflow:hidden;border:1px solid #e0e0e0;'>
      <div style='background:#b71c1c;padding:28px 32px;text-align:center;'>
        <h1 style='color:#fff;margin:0;font-size:22px;'>⚠️ " . LIBRARY_NAME . "</h1>
        <p style='color:#ef9a9a;margin:6px 0 0;font-size:13px;'>Overdue Book Notice</p>
      </div>
      <div style='padding:32px;background:#fff;'>
        <p style='color:#333;font-size:15px;'>Dear <strong>{$row['member_name']}</strong>,</p>
        <p style='color:#555;font-size:14px;line-height:1.7;'>Your borrowed book is <strong style='color:#c62828;'>{$days} day(s) overdue</strong>. Please return it immediately to avoid further fines.</p>
        <div style='background:#ffebee;border-left:4px solid #e53935;border-radius:8px;padding:18px 20px;margin:24px 0;'>
          <p style='margin:0 0 6px;font-size:13px;color:#666;'>Book Title</p>
          <p style='margin:0 0 12px;font-size:16px;font-weight:bold;color:#b71c1c;'>{$row['book_title']}</p>
          <p style='margin:0 0 4px;font-size:13px;color:#666;'>Author: <strong style='color:#333;'>{$row['author']}</strong></p>
          <p style='margin:0 0 4px;font-size:13px;color:#666;'>Was Due: <strong style='color:#c62828;'>{$due}</strong></p>
          <p style='margin:0 0 4px;font-size:13px;color:#666;'>Days Overdue: <strong style='color:#c62828;'>{$days} days</strong></p>
          <p style='margin:0;font-size:15px;font-weight:bold;color:#b71c1c;'>Total Fine: ₹{$fine}</p>
        </div>
        <p style='color:#555;font-size:13px;line-height:1.7;'>Fine of <strong>₹" . FINE_PER_DAY . "/day</strong> is being applied. Return the book immediately to stop the fine from growing.</p>
        <div style='background:#fff3e0;border-radius:8px;padding:14px 18px;margin-top:20px;'>
          <p style='margin:0;font-size:13px;color:#e65100;'>⚠️ <strong>Warning:</strong> Continued delay may result in suspension of your library membership.</p>
        </div>
      </div>
      <div style='background:#f5f5f5;padding:18px 32px;text-align:center;border-top:1px solid #e0e0e0;'>
        <p style='margin:0;font-size:12px;color:#999;'>This is an automated message from " . LIBRARY_NAME . ". Please do not reply.</p>
      </div>
    </div>";
}

// ============================================================
// OUTPUT RESULT (visible when you open in browser)
// ============================================================
?>
<!DOCTYPE html>
<html>
<head>
<title>Email Alert System — Library MS</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<style>
  body { background:#0f1117; font-family:'DM Sans',sans-serif; color:#e8eaf6; display:flex; justify-content:center; align-items:center; min-height:100vh; margin:0; }
  .box { background:#181c2a; border:1.5px solid #252a3d; border-radius:16px; padding:36px 40px; max-width:500px; width:100%; }
  h2 { font-size:1.3rem; margin-bottom:24px; color:#4f8ef7; }
  .stat { display:flex; justify-content:space-between; align-items:center; padding:14px 0; border-bottom:1px solid #252a3d; }
  .stat:last-of-type { border-bottom:none; }
  .stat-label { color:#6b7399; font-size:0.88rem; }
  .stat-value { font-size:1.4rem; font-weight:600; }
  .green { color:#4ff7a2; }
  .orange { color:#f7a24f; }
  .red { color:#f74f6a; }
  .errors { margin-top:20px; background:rgba(247,79,106,0.08); border:1px solid rgba(247,79,106,0.2); border-radius:10px; padding:14px 18px; }
  .errors p { font-size:0.8rem; color:#f74f6a; margin:4px 0; }
  .success-box { margin-top:20px; background:rgba(79,247,162,0.07); border:1px solid rgba(79,247,162,0.2); border-radius:10px; padding:14px 18px; }
  .success-box p { font-size:0.85rem; color:#4ff7a2; margin:0; }
  .back { display:inline-block; margin-top:22px; color:#4f8ef7; font-size:0.85rem; text-decoration:none; }
</style>
</head>
<body>
<div class="box">
  <h2>📧 Email Alert Report</h2>
  <div class="stat">
    <span class="stat-label">Date Run</span>
    <span class="stat-value" style="font-size:0.95rem;color:#e8eaf6;"><?= date('d M Y, h:i A') ?></span>
  </div>
  <div class="stat">
    <span class="stat-label">Reminder Emails Sent</span>
    <span class="stat-value green"><?= $sent_reminders ?></span>
  </div>
  <div class="stat">
    <span class="stat-label">Overdue Notices Sent</span>
    <span class="stat-value orange"><?= $sent_overdue ?></span>
  </div>
  <div class="stat">
    <span class="stat-label">Total Emails Sent</span>
    <span class="stat-value green"><?= $sent_reminders + $sent_overdue ?></span>
  </div>
  <div class="stat">
    <span class="stat-label">Errors</span>
    <span class="stat-value <?= count($errors) > 0 ? 'red' : 'green' ?>"><?= count($errors) ?></span>
  </div>

  <?php if (count($errors) > 0): ?>
  <div class="errors">
    <?php foreach ($errors as $e): ?>
    <p>⚠️ <?= htmlspecialchars($e) ?></p>
    <?php endforeach; ?>
  </div>
  <?php else: ?>
  <div class="success-box">
    <p>✅ All alerts sent successfully!</p>
  </div>
  <?php endif; ?>

  <a href="admin_dashboard.php" class="back">← Back to Dashboard</a>
</div>
</body>
</html>
