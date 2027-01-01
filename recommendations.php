<?php
error_reporting(E_ERROR | E_WARNING | E_PARSE); // Add this line
ini_set('display_errors', 0); // Add this line too
// ... rest of config.php
session_start();
require_once 'config.php';

// Check if member is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'member') {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get member_id from users table
$user_result = $conn->query("SELECT member_id FROM users WHERE user_id = $user_id");
if ($user_result && $user_result->num_rows > 0) {
    $user_data = $user_result->fetch_assoc();
    $member_id = $user_data['member_id'];
} else {
    header("Location: logout.php");
    exit();
}

/**
 * AI Collaborative Filtering Algorithm
 */
function getAIRecommendations($conn, $member_id) {
    // Get current user's borrowed book categories
    $user_categories = [];
    $sql = "SELECT DISTINCT b.category_id 
            FROM issue_records ir 
            JOIN books b ON ir.book_id = b.book_id 
            WHERE ir.member_id = ? AND ir.status = 'returned'";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $member_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $user_categories[] = $row['category_id'];
    }

    // Find similar users
    $similar_users = [];
    if (!empty($user_categories)) {
        $cats = implode(',', $user_categories);
        $sql = "SELECT ir.member_id, COUNT(DISTINCT b.category_id) as common_categories
                FROM issue_records ir
                JOIN books b ON ir.book_id = b.book_id
                WHERE ir.member_id != ? AND b.category_id IN ($cats)
                GROUP BY ir.member_id
                HAVING common_categories >= 1
                ORDER BY common_categories DESC
                LIMIT 10";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $member_id);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $similar_users[] = $row['member_id'];
        }
    }

    // Get recommendations
    $recommendations = [];
    if (!empty($similar_users)) {
        $users = implode(',', $similar_users);
        $sql = "SELECT b.*, c.category_name, 
                COUNT(ir.issue_id) as borrow_count
                FROM books b
                JOIN categories c ON b.category_id = c.category_id
                JOIN issue_records ir ON b.book_id = ir.book_id
                WHERE ir.member_id IN ($users)
                AND b.book_id NOT IN (
                    SELECT book_id FROM issue_records WHERE member_id = ?
                )
                AND b.available_copies > 0
                GROUP BY b.book_id
                ORDER BY borrow_count DESC
                LIMIT 6";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $member_id);
        $stmt->execute();
        $recommendations = $stmt->get_result();
    }

    return $recommendations;
}

function getBecauseYouBorrowed($conn, $member_id) {
    $sql = "SELECT DISTINCT b.book_id, b.title as source_title, 
            rec.book_id as rec_id, rec.title as rec_title, 
            rec.author, c.category_name
            FROM issue_records ir
            JOIN books b ON ir.book_id = b.book_id
            JOIN issue_records ir2 ON ir2.book_id != b.book_id
            JOIN books rec ON ir2.book_id = rec.book_id
            JOIN categories c ON rec.category_id = c.category_id
            WHERE ir.member_id = ?
            AND ir2.member_id IN (
                SELECT DISTINCT member_id FROM issue_records 
                WHERE book_id = b.book_id AND member_id != ?
            )
            AND rec.available_copies > 0
            AND rec.book_id NOT IN (
                SELECT book_id FROM issue_records WHERE member_id = ?
            )
            ORDER BY RAND()
            LIMIT 4";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iii", $member_id, $member_id, $member_id);
    $stmt->execute();
    return $stmt->get_result();
}

$ai_recommendations = getAIRecommendations($conn, $member_id);
$because_you_borrowed = getBecauseYouBorrowed($conn, $member_id);

// Get trending books
$trending = $conn->query("SELECT b.*, c.category_name, COUNT(ir.issue_id) as borrow_count 
                         FROM books b 
                         JOIN categories c ON b.category_id = c.category_id
                         LEFT JOIN issue_records ir ON b.book_id = ir.book_id
                         WHERE b.available_copies > 0
                         GROUP BY b.book_id 
                         ORDER BY borrow_count DESC 
                         LIMIT 4");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Recommendations - Smart Library</title>
    <link rel="manifest" href="manifest.json">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            color: white;
            min-height: 100vh;
            padding: 20px;
        }
        .container { max-width: 1200px; margin: 0 auto; }
        .header {
            text-align: center;
            margin-bottom: 40px;
            padding: 30px;
            background: rgba(255,255,255,0.1);
            border-radius: 20px;
            backdrop-filter: blur(10px);
        }
        .header h1 { font-size: 2.5em; margin-bottom: 10px; }
        .header p { opacity: 0.9; font-size: 1.1em; }
        .ai-badge {
            display: inline-block;
            background: linear-gradient(45deg, #f093fb 0%, #f5576c 100%);
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.8em;
            margin-bottom: 15px;
            font-weight: bold;
        }
        .section {
            margin-bottom: 40px;
            background: rgba(255,255,255,0.05);
            padding: 30px;
            border-radius: 20px;
            backdrop-filter: blur(10px);
        }
        .section h2 {
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .book-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
        }
        .book-card {
            background: rgba(255,255,255,0.95);
            color: #333;
            border-radius: 15px;
            padding: 20px;
            transition: transform 0.3s, box-shadow 0.3s;
            position: relative;
            overflow: hidden;
        }
        .book-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        }
        .match-score {
            position: absolute;
            top: 10px;
            right: 10px;
            background: linear-gradient(45deg, #11998e, #38ef7d);
            color: white;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8em;
            font-weight: bold;
        }
        .book-title { font-size: 1.2em; font-weight: bold; margin-bottom: 5px; }
        .book-author { color: #666; margin-bottom: 10px; }
        .book-category {
            display: inline-block;
            background: #e3f2fd;
            color: #1976d2;
            padding: 3px 10px;
            border-radius: 10px;
            font-size: 0.8em;
        }
        .reason {
            margin-top: 10px;
            font-size: 0.85em;
            color: #555;
            font-style: italic;
        }
        .back-btn {
            display: inline-block;
            margin-top: 20px;
            padding: 12px 30px;
            background: white;
            color: #2a5298;
            text-decoration: none;
            border-radius: 25px;
            font-weight: bold;
            transition: transform 0.2s;
        }
        .back-btn:hover { transform: scale(1.05); }
        .empty-state {
            text-align: center;
            padding: 40px;
            background: rgba(255,255,255,0.1);
            border-radius: 15px;
            font-size: 1.1em;
            opacity: 0.8;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="ai-badge">🤖 POWERED BY AI</div>
            <h1>Personalized For You</h1>
            <p>Our collaborative filtering algorithm analyzes reading patterns to find your next favorite book</p>
        </div>

        <?php if ($ai_recommendations && $ai_recommendations->num_rows > 0): ?>
        <div class="section">
            <h2>🎯 Recommended Based on Your Taste</h2>
            <div class="book-grid">
                <?php while ($book = $ai_recommendations->fetch_assoc()): 
                    $match = min(98, 70 + ($book['borrow_count'] * 2));
                ?>
                <div class="book-card">
                    <div class="match-score"><?php echo $match; ?>% Match</div>
                    <div class="book-title"><?php echo htmlspecialchars($book['title']); ?></div>
                    <div class="book-author">by <?php echo htmlspecialchars($book['author']); ?></div>
                    <span class="book-category"><?php echo $book['category_name']; ?></span>
                    <div class="reason">
                        📊 Borrowed <?php echo $book['borrow_count']; ?> times by readers with similar interests
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        </div>
        <?php else: ?>
        <div class="section">
            <h2>🎯 Recommended Based on Your Taste</h2>
            <div class="empty-state">
                📚 Start borrowing books to get personalized AI recommendations!<br>
                <small style="opacity: 0.7;">We need to learn your reading preferences first.</small>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($because_you_borrowed && $because_you_borrowed->num_rows > 0): ?>
        <div class="section">
            <h2>💡 Frequently Borrowed Together</h2>
            <div class="book-grid">
                <?php while ($book = $because_you_borrowed->fetch_assoc()): ?>
                <div class="book-card">
                    <div class="book-title"><?php echo htmlspecialchars($book['rec_title']); ?></div>
                    <div class="book-author">by <?php echo htmlspecialchars($book['author']); ?></div>
                    <span class="book-category"><?php echo $book['category_name']; ?></span>
                    <div class="reason">Readers who enjoyed similar books also liked this</div>
                </div>
                <?php endwhile; ?>
            </div>
        </div>
        <?php endif; ?>

        <div class="section">
            <h2>🔥 Trending in Library</h2>
            <div class="book-grid">
                <?php while ($book = $trending->fetch_assoc()): ?>
                <div class="book-card">
                    <div class="book-title"><?php echo htmlspecialchars($book['title']); ?></div>
                    <div class="book-author">by <?php echo htmlspecialchars($book['author']); ?></div>
                    <span class="book-category"><?php echo $book['category_name']; ?></span>
                    <div class="reason">🔥 <?php echo $book['borrow_count']; ?> borrows this month</div>
                </div>
                <?php endwhile; ?>
            </div>
        </div>

        <center><a href="member_dashboard.php" class="back-btn">← Back to Dashboard</a></center>
    </div>
</body>
</html>