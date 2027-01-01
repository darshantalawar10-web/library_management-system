-- Gamification & PWA Tables
-- Execute this in phpMyAdmin

-- Table for badges/achievements
CREATE TABLE IF NOT EXISTS badges (
    badge_id INT PRIMARY KEY AUTO_INCREMENT,
    badge_name VARCHAR(100) NOT NULL,
    badge_icon VARCHAR(50) NOT NULL,
    badge_color VARCHAR(20) NOT NULL,
    description TEXT,
    criteria_type VARCHAR(50) NOT NULL,
    criteria_value INT NOT NULL,
    points INT DEFAULT 0
);

-- Table for user achievements
CREATE TABLE IF NOT EXISTS user_badges (
    id INT PRIMARY KEY AUTO_INCREMENT,
    member_id INT NOT NULL,
    badge_id INT NOT NULL,
    earned_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (member_id) REFERENCES members(member_id) ON DELETE CASCADE,
    FOREIGN KEY (badge_id) REFERENCES badges(badge_id) ON DELETE CASCADE,
    UNIQUE KEY unique_badge (member_id, badge_id)
);

-- Table for points history
CREATE TABLE IF NOT EXISTS points_history (
    history_id INT PRIMARY KEY AUTO_INCREMENT,
    member_id INT NOT NULL,
    points INT NOT NULL,
    action VARCHAR(100) NOT NULL,
    reference_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (member_id) REFERENCES members(member_id) ON DELETE CASCADE
);

-- Table for push subscriptions (PWA)
CREATE TABLE IF NOT EXISTS push_subscriptions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    member_id INT NOT NULL,
    endpoint TEXT NOT NULL,
    p256dh VARCHAR(255) NOT NULL,
    auth_key VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (member_id) REFERENCES members(member_id) ON DELETE CASCADE
);

-- Add gamification columns to members table
ALTER TABLE members ADD COLUMN IF NOT EXISTS total_points INT DEFAULT 0;
ALTER TABLE members ADD COLUMN IF NOT EXISTS current_streak INT DEFAULT 0;
ALTER TABLE members ADD COLUMN IF NOT EXISTS longest_streak INT DEFAULT 0;
ALTER TABLE members ADD COLUMN IF NOT EXISTS books_read INT DEFAULT 0;
ALTER TABLE members ADD COLUMN IF NOT EXISTS last_activity DATE DEFAULT NULL;

-- Insert default badges
INSERT INTO badges (badge_name, badge_icon, badge_color, description, criteria_type, criteria_value, points) VALUES
('Bookworm', '📚', 'bronze', 'Borrow 5 books', 'books_count', 5, 50),
('Avid Reader', '📖', 'silver', 'Borrow 20 books', 'books_count', 20, 150),
('Library Master', '🏆', 'gold', 'Borrow 50 books', 'books_count', 50, 500),
('Speed Reader', '⚡', 'blue', 'Return book within 3 days', 'early_return', 3, 30),
('Perfect Returner', '✅', 'green', 'Return 10 books on time', 'on_time', 10, 100),
('Streak Starter', '🔥', 'orange', '7-day reading streak', 'streak', 7, 70),
('Streak Champion', '🌟', 'red', '30-day reading streak', 'streak', 30, 300),
('Genre Explorer', '🌈', 'purple', 'Read from 5 different categories', 'category', 5, 100);
