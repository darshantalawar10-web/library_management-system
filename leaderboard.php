<?php
error_reporting(E_ERROR | E_WARNING | E_PARSE); // Add this line
ini_set('display_errors', 0); // Add this line too
// ... rest of config.php
session_start();
require_once 'config.php';

// Get current user's stats
$current_user_id = $_SESSION['user_id'] ?? 0;
$current_member_id = 0;
$current_user_stats = null;

if ($current_user_id) {
    $user_res = $conn->query("SELECT member_id FROM users WHERE user_id = $current_user_id");
    if ($user_res && $user_res->num_rows > 0) {
        $current_member_id = $user_res->fetch_assoc()['member_id'];
        $current_user_stats = $conn->query("SELECT * FROM members WHERE member_id = $current_member_id")->fetch_assoc();
    }
}

// Get all stats for current user ranking
$all_readers = $conn->query("SELECT m.*, COUNT(ir.issue_id) as books_read 
    FROM members m 
    LEFT JOIN issue_records ir ON m.member_id = ir.member_id 
    GROUP BY m.member_id 
    ORDER BY books_read DESC");

$current_rank = 0;
$total_readers = 0;
$rank_list = [];
while ($row = $all_readers->fetch_assoc()) {
    $total_readers++;
    $rank_list[] = $row;
    if ($row['member_id'] == $current_member_id) {
        $current_rank = $total_readers;
    }
}

// Top 10 for display
$top_readers = array_slice($rank_list, 0, 10);

// Get badge leaders
$badge_leaders = $conn->query("
    SELECT m.*, COUNT(ub.badge_id) as badge_count
    FROM members m
    LEFT JOIN user_badges ub ON m.member_id = ub.member_id
    GROUP BY m.member_id
    ORDER BY badge_count DESC
    LIMIT 10
");

// Get point leaders
$point_leaders = $conn->query("
    SELECT *
    FROM members
    ORDER BY total_points DESC
    LIMIT 10
");

// Calculate percentile
$percentile = $total_readers > 0 ? round((($total_readers - $current_rank) / $total_readers) * 100) : 0;
?>

<!DOCTYPE html>
<html>
<head>
    <title>Library Champions - Leaderboard</title>
    <link rel="manifest" href="manifest.json">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 50%, #f093fb 100%);
            min-height: 100vh;
            color: white;
            overflow-x: hidden;
        }

        /* Animated background particles */
        .bg-animation {
            position: fixed;
            top: 0; left: 0; width: 100%; height: 100%;
            pointer-events: none;
            overflow: hidden;
            z-index: 0;
        }
        .particle {
            position: absolute;
            width: 10px; height: 10px;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
            animation: float 20s infinite;
        }
        @keyframes float {
            0%, 100% { transform: translateY(100vh) rotate(0deg); opacity: 0; }
            10% { opacity: 1; }
            90% { opacity: 1; }
            100% { transform: translateY(-100vh) rotate(720deg); opacity: 0; }
        }

        .container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 20px;
            position: relative;
            z-index: 1;
        }

        /* Header */
        .header {
            text-align: center;
            padding: 40px 0;
            animation: fadeInDown 0.8s ease;
        }
        @keyframes fadeInDown {
            from { opacity: 0; transform: translateY(-30px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .header h1 {
            font-size: 3em;
            font-weight: 800;
            text-shadow: 0 4px 20px rgba(0,0,0,0.3);
            margin-bottom: 10px;
            background: linear-gradient(45deg, #fff, #ffd700);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .header p {
            font-size: 1.1em;
            opacity: 0.9;
        }

        /* User Stats Card */
        .user-stats-card {
            background: rgba(255,255,255,0.15);
            backdrop-filter: blur(20px);
            border-radius: 24px;
            padding: 30px;
            margin-bottom: 30px;
            border: 1px solid rgba(255,255,255,0.2);
            box-shadow: 0 20px 40px rgba(0,0,0,0.2);
            animation: fadeInUp 0.8s ease 0.2s both;
        }
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .user-header {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 25px;
        }
        .user-avatar {
            width: 80px; height: 80px;
            border-radius: 50%;
            background: linear-gradient(135deg, #f093fb, #f5576c);
            display: flex; align-items: center; justify-content: center;
            font-size: 2em; font-weight: 700;
            box-shadow: 0 10px 30px rgba(245,87,108,0.4);
            border: 4px solid rgba(255,255,255,0.3);
        }
        .user-info h2 {
            font-size: 1.8em;
            margin-bottom: 5px;
        }
        .rank-badge {
            display: inline-block;
            background: linear-gradient(45deg, #ffd700, #ffed4e);
            color: #333;
            padding: 5px 15px;
            border-radius: 20px;
            font-weight: 700;
            font-size: 0.9em;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-top: 20px;
        }
        .stat-box {
            background: rgba(255,255,255,0.1);
            border-radius: 16px;
            padding: 20px;
            text-align: center;
            transition: transform 0.3s, box-shadow 0.3s;
            border: 1px solid rgba(255,255,255,0.1);
        }
        .stat-box:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        .stat-icon {
            font-size: 2em;
            margin-bottom: 10px;
        }
        .stat-value {
            font-size: 2em;
            font-weight: 800;
            margin-bottom: 5px;
        }
        .stat-label {
            font-size: 0.85em;
            opacity: 0.8;
        }

        /* Progress Bar */
        .progress-section {
            margin-top: 20px;
        }
        .progress-label {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            font-size: 0.9em;
        }
        .progress-bar {
            height: 12px;
            background: rgba(0,0,0,0.2);
            border-radius: 10px;
            overflow: hidden;
        }
        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #4facfe 0%, #00f2fe 100%);
            border-radius: 10px;
            transition: width 1s ease;
            box-shadow: 0 0 20px rgba(79,172,254,0.5);
        }

        /* Tabs */
        .tabs {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin: 30px 0;
            animation: fadeInUp 0.8s ease 0.4s both;
        }
        .tab {
            padding: 15px 30px;
            background: rgba(255,255,255,0.1);
            border: 2px solid rgba(255,255,255,0.2);
            color: white;
            border-radius: 50px;
            cursor: pointer;
            transition: all 0.3s;
            font-weight: 600;
            font-size: 1em;
            backdrop-filter: blur(10px);
        }
        .tab:hover {
            background: rgba(255,255,255,0.2);
            transform: translateY(-2px);
        }
        .tab.active {
            background: white;
            color: #764ba2;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }

        /* Podium */
        .podium-container {
            display: flex;
            justify-content: center;
            align-items: flex-end;
            gap: 20px;
            margin: 40px 0;
            height: 300px;
            animation: fadeInUp 0.8s ease 0.6s both;
        }
        .podium-place {
            display: flex;
            flex-direction: column;
            align-items: center;
            transition: transform 0.3s;
        }
        .podium-place:hover {
            transform: scale(1.05);
        }
        .podium-avatar {
            width: 100px; height: 100px;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 2.5em; font-weight: 700;
            margin-bottom: 15px;
            border: 5px solid;
            box-shadow: 0 10px 40px rgba(0,0,0,0.3);
            position: relative;
        }
        .podium-avatar::after {
            content: attr(data-rank);
            position: absolute;
            bottom: -5px;
            right: -5px;
            width: 35px; height: 35px;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 0.5em;
            font-weight: 800;
            border: 3px solid white;
        }
        .first .podium-avatar {
            background: linear-gradient(135deg, #ffd700, #ffed4e);
            border-color: #ffd700;
            box-shadow: 0 0 40px rgba(255,215,0,0.6);
            animation: glow 2s ease-in-out infinite alternate;
        }
        @keyframes glow {
            from { box-shadow: 0 0 40px rgba(255,215,0,0.6); }
            to { box-shadow: 0 0 60px rgba(255,215,0,0.8); }
        }
        .first .podium-avatar::after {
            background: #ffd700;
            color: #333;
            content: "👑";
            font-size: 0.4em;
        }
        .second .podium-avatar {
            background: linear-gradient(135deg, #c0c0c0, #e8e8e8);
            border-color: #c0c0c0;
        }
        .second .podium-avatar::after {
            background: #c0c0c0;
            color: #333;
        }
        .third .podium-avatar {
            background: linear-gradient(135deg, #cd7f32, #e6a15c);
            border-color: #cd7f32;
        }
        .third .podium-avatar::after {
            background: #cd7f32;
            color: white;
        }
        .podium-name {
            font-weight: 700;
            font-size: 1.1em;
            margin-bottom: 5px;
            text-shadow: 0 2px 10px rgba(0,0,0,0.3);
        }
        .podium-stats {
            font-size: 0.9em;
            opacity: 0.9;
            margin-bottom: 15px;
        }
        .podium-bar {
            width: 140px;
            border-radius: 15px 15px 0 0;
            display: flex;
            align-items: flex-end;
            justify-content: center;
            padding-bottom: 15px;
            font-weight: 800;
            font-size: 1.5em;
            text-shadow: 0 2px 10px rgba(0,0,0,0.3);
            transition: all 0.3s;
        }
        .first .podium-bar {
            height: 180px;
            background: linear-gradient(to top, #ffd700, #ffed4e);
            color: #333;
        }
        .second .podium-bar {
            height: 130px;
            background: linear-gradient(to top, #c0c0c0, #e8e8e8);
            color: #333;
        }
        .third .podium-bar {
            height: 100px;
            background: linear-gradient(to top, #cd7f32, #e6a15c);
            color: white;
        }

        /* Leaderboard List */
        .leaderboard-card {
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(20px);
            border-radius: 24px;
            padding: 30px;
            border: 1px solid rgba(255,255,255,0.2);
            animation: fadeInUp 0.8s ease 0.8s both;
        }
        .leader-item {
            display: flex;
            align-items: center;
            padding: 18px;
            margin-bottom: 12px;
            background: rgba(255,255,255,0.1);
            border-radius: 16px;
            transition: all 0.3s;
            border: 1px solid rgba(255,255,255,0.1);
        }
        .leader-item:hover {
            transform: translateX(10px);
            background: rgba(255,255,255,0.15);
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        .leader-rank {
            font-size: 1.8em;
            font-weight: 800;
            width: 60px;
            text-align: center;
            text-shadow: 0 2px 10px rgba(0,0,0,0.3);
        }
        .rank-1 { color: #ffd700; }
        .rank-2 { color: #c0c0c0; }
        .rank-3 { color: #cd7f32; }
        .leader-avatar {
            width: 50px; height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea, #764ba2);
            display: flex; align-items: center; justify-content: center;
            font-size: 1.3em; font-weight: 700;
            margin-right: 20px;
            border: 3px solid rgba(255,255,255,0.3);
        }
        .leader-info {
            flex: 1;
        }
        .leader-name {
            font-size: 1.2em;
            font-weight: 700;
            margin-bottom: 4px;
        }
        .leader-meta {
            font-size: 0.85em;
            opacity: 0.8;
        }
        .leader-score {
            text-align: right;
        }
        .score-value {
            font-size: 1.6em;
            font-weight: 800;
            background: linear-gradient(45deg, #fa709a, #fee140);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .score-label {
            font-size: 0.8em;
            opacity: 0.8;
        }

        /* Badges display */
        .badges-display {
            display: flex;
            gap: 5px;
            margin-top: 5px;
        }
        .badge-icon {
            font-size: 1.4em;
        }

        /* Back button */
        .back-btn {
            display: inline-block;
            margin-top: 30px;
            padding: 15px 40px;
            background: white;
            color: #764ba2;
            text-decoration: none;
            border-radius: 50px;
            font-weight: 700;
            font-size: 1.1em;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            transition: all 0.3s;
        }
        .back-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.3);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
            .podium-container { transform: scale(0.8); }
            .header h1 { font-size: 2em; }
        }
    </style>
</head>
<body>
    <div class="bg-animation">
        <?php for($i=0; $i<20; $i++): ?>
        <div class="particle" style="left: <?= rand(0,100) ?>%; animation-delay: <?= rand(0,20) ?>s;"></div>
        <?php endfor; ?>
    </div>

    <div class="container">
        <div class="header">
            <h1>🏆 Library Champions</h1>
            <p>Compete, earn badges, become a reading legend</p>
        </div>

        <?php if ($current_user_stats): ?>
        <div class="user-stats-card">
            <div class="user-header">
                <div class="user-avatar"><?= strtoupper(substr($current_user_stats['first_name'] ?? $current_user_stats['name'] ?? 'U', 0, 1)) ?></div>
                <div class="user-info">
                    <h2>Your Stats</h2>
                    <span class="rank-badge">🏅 Rank #<?= $current_rank ?> of <?= $total_readers ?> (Top <?= $percentile ?>%)</span>
                </div>
            </div>
            <div class="stats-grid">
                <div class="stat-box">
                    <div class="stat-icon">📚</div>
                    <div class="stat-value"><?= $current_user_stats['books_read'] ?? 0 ?></div>
                    <div class="stat-label">Books Read</div>
                </div>
                <div class="stat-box">
                    <div class="stat-icon">💎</div>
                    <div class="stat-value"><?= $current_user_stats['total_points'] ?? 0 ?></div>
                    <div class="stat-label">Total Points</div>
                </div>
                <div class="stat-box">
                    <div class="stat-icon">🔥</div>
                    <div class="stat-value"><?= $current_user_stats['current_streak'] ?? 0 ?>d</div>
                    <div class="stat-label">Current Streak</div>
                </div>
                <div class="stat-box">
                    <div class="stat-icon">🏆</div>
                    <div class="stat-value"><?= $conn->query("SELECT COUNT(*) FROM user_badges WHERE member_id = $current_member_id")->fetch_row()[0] ?? 0 ?></div>
                    <div class="stat-label">Badges Earned</div>
                </div>
            </div>
            <div class="progress-section">
                <div class="progress-label">
                    <span>Progress to next rank</span>
                    <span><?= $current_rank > 1 ? 'Top '.round((($current_rank-1)/$total_readers)*100).'%' : 'You are Number 1!' ?></span>
                </div>
                <div class="progress-bar">
                    <div class="progress-fill" style="width: <?= max(5, 100 - (($current_rank/$total_readers)*100)) ?>%"></div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <div class="tabs">
            <button class="tab active" onclick="showTab('books')">📚 Books Read</button>
            <button class="tab" onclick="showTab('points')">💎 Points</button>
            <button class="tab" onclick="showTab('badges')">🎖️ Badges</button>
        </div>

        <!-- Podium -->
        <div class="podium-container" id="podium">
            <?php 
            $positions = [
                1 => ['class' => 'second', 'medal' => '🥈'],
                2 => ['class' => 'first', 'medal' => '🥇'],
                3 => ['class' => 'third', 'medal' => '🥉']
            ];
            $display_order = [1, 0, 2]; // 2nd, 1st, 3rd
            foreach ($display_order as $idx):
                if (isset($top_readers[$idx])):
                    $user = $top_readers[$idx];
                    $pos = $positions[$idx+1];
            ?>
            <div class="podium-place <?= $pos['class'] ?>">
                <div class="podium-avatar" data-rank="<?= $idx+1 ?>">
                    <?= strtoupper(substr($user['first_name'] ?? $user['name'] ?? 'U', 0, 1)) ?>
                </div>
                <div class="podium-name"><?= ($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? $user['name'] ?? 'User') ?></div>
                <div class="podium-stats"><?= $user['books_read'] ?> books • <?= $user['current_streak'] ?? 0 ?>d streak</div>
                <div class="podium-bar"><?= $pos['medal'] ?></div>
            </div>
            <?php endif; endforeach; ?>
        </div>

        <!-- Leaderboard List -->
        <div class="leaderboard-card" id="books-tab">
            <?php 
            $rank = 1;
            foreach ($top_readers as $user): 
            ?>
            <div class="leader-item">
                <div class="leader-rank rank-<?= $rank ?>"><?= $rank ?></div>
                <div class="leader-avatar"><?= strtoupper(substr($user['first_name'] ?? $user['name'] ?? 'U', 0, 1)) ?></div>
                <div class="leader-info">
                    <div class="leader-name"><?= ($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? $user['name'] ?? 'User') ?></div>
                    <div class="leader-meta"><?= $user['current_streak'] ?? 0 ?> day streak 🔥</div>
                </div>
                <div class="leader-score">
                    <div class="score-value"><?= $user['books_read'] ?></div>
                    <div class="score-label">books</div>
                </div>
            </div>
            <?php $rank++; endforeach; ?>
        </div>

        <div class="leaderboard-card" id="points-tab" style="display:none">
            <?php 
            $rank = 1;
            while ($user = $point_leaders->fetch_assoc()): 
            ?>
            <div class="leader-item">
                <div class="leader-rank rank-<?= $rank ?>"><?= $rank ?></div>
                <div class="leader-avatar"><?= strtoupper(substr($user['first_name'] ?? $user['name'] ?? 'U', 0, 1)) ?></div>
                <div class="leader-info">
                    <div class="leader-name"><?= ($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? $user['name'] ?? 'User') ?></div>
                    <div class="leader-meta"><?= $user['current_streak'] ?? 0 ?> day streak 🔥</div>
                </div>
                <div class="leader-score">
                    <div class="score-value"><?= number_format($user['total_points'] ?? 0) ?></div>
                    <div class="score-label">points</div>
                </div>
            </div>
            <?php $rank++; endwhile; ?>
        </div>

        <div class="leaderboard-card" id="badges-tab" style="display:none">
            <?php 
            $rank = 1;
            while ($user = $badge_leaders->fetch_assoc()): 
                $badges = $conn->query("SELECT b.badge_icon FROM user_badges ub JOIN badges b ON ub.badge_id = b.badge_id WHERE ub.member_id = {$user['member_id']} LIMIT 5");
            ?>
            <div class="leader-item">
                <div class="leader-rank rank-<?= $rank ?>"><?= $rank ?></div>
                <div class="leader-avatar"><?= strtoupper(substr($user['first_name'] ?? $user['name'] ?? 'U', 0, 1)) ?></div>
                <div class="leader-info">
                    <div class="leader-name"><?= ($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? $user['name'] ?? 'User') ?></div>
                    <div class="badges-display">
                        <?php while ($badge = $badges->fetch_assoc()): ?>
                            <span class="badge-icon"><?= $badge['badge_icon'] ?></span>
                        <?php endwhile; ?>
                    </div>
                </div>
                <div class="leader-score">
                    <div class="score-value"><?= $user['badge_count'] ?></div>
                    <div class="score-label">badges</div>
                </div>
            </div>
            <?php $rank++; endwhile; ?>
        </div>

        <center><a href="member_dashboard.php" class="back-btn">← Back to Dashboard</a></center>
    </div>

    <script>
        function showTab(tab) {
            document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
            event.target.classList.add('active');
            document.getElementById('books-tab').style.display = 'none';
            document.getElementById('points-tab').style.display = 'none';
            document.getElementById('badges-tab').style.display = 'none';
            document.getElementById(tab + '-tab').style.display = 'block';
        }
    </script>
</body>
</html>