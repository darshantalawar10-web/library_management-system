<?php
class GamificationEngine {
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    public function awardPoints($member_id, $points, $action, $reference_id = null) {
        $stmt = $this->conn->prepare("INSERT INTO points_history (member_id, points, action, reference_id) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("iisi", $member_id, $points, $action, $reference_id);
        $stmt->execute();
        $this->conn->query("UPDATE members SET total_points = total_points + $points WHERE member_id = $member_id");
    }

    public function checkBadges($member_id) {
        $new_badges = [];
        $stats = $this->conn->query("SELECT * FROM members WHERE member_id = $member_id")->fetch_assoc();
        $books_read = $stats['books_read'];

        $badges = $this->conn->query("SELECT * FROM badges");
        while ($badge = $badges->fetch_assoc()) {
            $earned = false;

            switch($badge['criteria_type']) {
                case 'books_count':
                    if ($books_read >= $badge['criteria_value']) $earned = true;
                    break;
                case 'on_time':
                    $on_time_count = $this->conn->query("SELECT COUNT(*) as count FROM issue_records 
                        WHERE member_id = $member_id AND status = 'returned' 
                        AND return_date <= due_date")->fetch_assoc()['count'];
                    if ($on_time_count >= $badge['criteria_value']) $earned = true;
                    break;
                case 'category':
                    $categories = $this->conn->query("SELECT COUNT(DISTINCT b.category_id) as count 
                        FROM issue_records ir 
                        JOIN books b ON ir.book_id = b.book_id 
                        WHERE ir.member_id = $member_id AND ir.status = 'returned'")->fetch_assoc()['count'];
                    if ($categories >= $badge['criteria_value']) $earned = true;
                    break;
            }

            if ($earned && !$this->hasBadge($member_id, $badge['badge_id'])) {
                $this->awardBadge($member_id, $badge);
                $new_badges[] = $badge;
            }
        }
        return $new_badges;
    }

    private function hasBadge($member_id, $badge_id) {
        $result = $this->conn->query("SELECT * FROM user_badges WHERE member_id = $member_id AND badge_id = $badge_id");
        return $result->num_rows > 0;
    }

    private function awardBadge($member_id, $badge) {
        $stmt = $this->conn->prepare("INSERT INTO user_badges (member_id, badge_id) VALUES (?, ?)");
        $stmt->bind_param("ii", $member_id, $badge['badge_id']);
        $stmt->execute();
        $this->awardPoints($member_id, $badge['points'], "Earned Badge: " . $badge['badge_name']);
    }

    public function updateStreak($member_id) {
        $today = date('Y-m-d');
        $yesterday = date('Y-m-d', strtotime('-1 day'));
        $member = $this->conn->query("SELECT * FROM members WHERE member_id = $member_id")->fetch_assoc();
        $last_activity = $member['last_activity'];

        if ($last_activity == $yesterday) {
            $this->conn->query("UPDATE members SET current_streak = current_streak + 1, last_activity = '$today' WHERE member_id = $member_id");
            $this->conn->query("UPDATE members SET longest_streak = current_streak WHERE current_streak > longest_streak AND member_id = $member_id");
            $streak = $member['current_streak'] + 1;
            $this->awardPoints($member_id, $streak * 10, "Streak Bonus Day $streak");
        } elseif ($last_activity != $today) {
            $this->conn->query("UPDATE members SET current_streak = 1, last_activity = '$today' WHERE member_id = $member_id");
        }
    }
}
?>
