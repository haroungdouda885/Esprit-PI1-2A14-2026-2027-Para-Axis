<?php

/**
 * Ensures new business-logic columns and tables exist even when an older
 * paraxis.sql dump was imported before this update.
 */
class SchemaUpgrade
{
    private static $done = false;

    public static function ensure(PDO $pdo)
    {
        if (self::$done) {
            return;
        }
        self::$done = true;

        try {
            $colCount = (int) $pdo->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE()
                   AND (
                     (TABLE_NAME = 'tickets' AND COLUMN_NAME = 'review_token')
                     OR (TABLE_NAME = 'products' AND COLUMN_NAME = 'low_stock_threshold')
                     OR (TABLE_NAME = 'associations' AND COLUMN_NAME = 'goal_amount')
                     OR (TABLE_NAME = 'articles' AND COLUMN_NAME = 'views')
                     OR (TABLE_NAME = 'article_comments' AND COLUMN_NAME = 'status')
                     OR (TABLE_NAME = 'quizzes' AND COLUMN_NAME = 'time_per_question')
                     OR (TABLE_NAME = 'quiz_questions' AND COLUMN_NAME = 'article_id')
                     OR (TABLE_NAME = 'events' AND COLUMN_NAME = 'duration_minutes')
                     OR (TABLE_NAME = 'event_registrations' AND COLUMN_NAME = 'reminder_sent_at')
                   )"
            )->fetchColumn();

            $tblCount = (int) $pdo->query(
                "SELECT COUNT(*) FROM information_schema.TABLES
                 WHERE TABLE_SCHEMA = DATABASE()
                   AND TABLE_NAME IN ('ticket_reviews', 'quiz_attempts')"
            )->fetchColumn();

            if ($colCount >= 9 && $tblCount >= 2) {
                return;
            }

            // 1. Tickets upgrades
            self::addColumn($pdo, 'tickets', 'issue_type', "VARCHAR(40) NOT NULL DEFAULT 'general' AFTER customer_email");
            self::addColumn($pdo, 'tickets', 'priority', "ENUM('low','normal','high','urgent') NOT NULL DEFAULT 'normal' AFTER issue_type");
            self::addColumn($pdo, 'tickets', 'answered_at', 'DATETIME NULL AFTER status');
            self::addColumn($pdo, 'tickets', 'closed_at', 'DATETIME NULL AFTER answered_at');
            self::addColumn($pdo, 'tickets', 'auto_closed', 'TINYINT(1) NOT NULL DEFAULT 0 AFTER closed_at');
            self::addColumn($pdo, 'tickets', 'review_token', 'VARCHAR(64) NULL AFTER auto_closed');

            $pdo->exec(
                "CREATE TABLE IF NOT EXISTS ticket_reviews (
                  id            INT AUTO_INCREMENT PRIMARY KEY,
                  ticket_id     INT          NOT NULL UNIQUE,
                  user_id       INT          NULL,
                  product_id    INT          NULL,
                  reviewer_name VARCHAR(100) NOT NULL,
                  target_type   ENUM('support', 'product') NOT NULL DEFAULT 'support',
                  rating        TINYINT      NOT NULL,
                  comment       TEXT         NOT NULL,
                  created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
                  FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE,
                  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
                  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
                ) ENGINE=InnoDB"
            );

            // 2. Products upgrades
            self::addColumn($pdo, 'products', 'low_stock_threshold', 'INT NOT NULL DEFAULT 5 AFTER stock');

            // 3. Associations upgrades
            self::addColumn($pdo, 'associations', 'goal_amount', 'DECIMAL(10,2) NOT NULL DEFAULT 1000.00 AFTER logo');

            // 4. Articles & comments upgrades
            self::addColumn($pdo, 'articles', 'views', 'INT NOT NULL DEFAULT 0 AFTER published');
            self::addColumn($pdo, 'article_comments', 'status', "ENUM('approved','flagged','rejected') NOT NULL DEFAULT 'approved' AFTER content");
            self::addColumn($pdo, 'article_comments', 'flagged_reason', 'VARCHAR(255) NULL AFTER status');

            // 5. Quizzes upgrades
            self::addColumn($pdo, 'quizzes', 'max_attempts', 'INT NOT NULL DEFAULT 3 AFTER active');
            self::addColumn($pdo, 'quizzes', 'time_per_question', 'INT NOT NULL DEFAULT 30 AFTER max_attempts');
            self::addColumn($pdo, 'quiz_questions', 'product_id', 'INT NULL AFTER quiz_id');
            self::addColumn($pdo, 'quiz_questions', 'article_id', 'INT NULL AFTER product_id');

            $pdo->exec(
                "CREATE TABLE IF NOT EXISTS quiz_attempts (
                  id              INT AUTO_INCREMENT PRIMARY KEY,
                  quiz_id         INT          NOT NULL,
                  user_id         INT          NULL,
                  player_name     VARCHAR(100) NOT NULL,
                  score           INT          NOT NULL DEFAULT 0,
                  total_questions INT          NOT NULL DEFAULT 0,
                  percentage      DECIMAL(5,2) NOT NULL DEFAULT 0.00,
                  badge_label     VARCHAR(40)  NOT NULL DEFAULT 'Beginner',
                  time_spent      INT          NOT NULL DEFAULT 0,
                  created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
                  FOREIGN KEY (quiz_id) REFERENCES quizzes(id) ON DELETE CASCADE,
                  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
                ) ENGINE=InnoDB"
            );

            // 6. Events & registrations upgrades
            self::addColumn($pdo, 'events', 'duration_minutes', 'INT NOT NULL DEFAULT 90 AFTER event_date');
            self::addColumn($pdo, 'event_registrations', 'reminder_sent_at', 'DATETIME NULL AFTER status');

            $colInfo = $pdo->query(
                "SELECT COLUMN_TYPE FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'event_registrations' AND COLUMN_NAME = 'status'"
            )->fetchColumn();
            if ($colInfo && strpos((string) $colInfo, 'waitlist') === false) {
                $pdo->exec("ALTER TABLE event_registrations MODIFY COLUMN status ENUM('registered','waitlist','cancelled') NOT NULL DEFAULT 'registered'");
            }
        } catch (Throwable $e) {
            error_log('[Paraxis SchemaUpgrade] ' . $e->getMessage());
        }
    }

    private static function addColumn(PDO $pdo, $table, $column, $definition)
    {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
        );
        $stmt->execute([$table, $column]);
        if ((int) $stmt->fetchColumn() === 0) {
            $pdo->exec("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}");
        }
    }
}
