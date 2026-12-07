-- In-app budget notifications and threshold-crossing state.
CREATE TABLE IF NOT EXISTS notifications (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id INT NOT NULL,
 title VARCHAR(120) NOT NULL,
 message VARCHAR(500) NOT NULL,
 type ENUM('warning','critical','exceeded') NOT NULL,
 is_read TINYINT(1) NOT NULL DEFAULT 0,
 budget_year SMALLINT UNSIGNED NOT NULL,
 budget_month TINYINT UNSIGNED NOT NULL,
 cycle INT UNSIGNED NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_budget_notification_cycle (user_id, budget_year, budget_month, type, cycle),
 KEY ix_notifications_unread (user_id, is_read, created_at),
 CONSTRAINT fk_notification_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
 CONSTRAINT chk_notification_month CHECK (budget_month BETWEEN 1 AND 12)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS budget_notification_states (
 user_id INT NOT NULL,
 budget_year SMALLINT UNSIGNED NOT NULL,
 budget_month TINYINT UNSIGNED NOT NULL,
 current_level ENUM('none','normal','warning','critical','exceeded') NOT NULL DEFAULT 'none',
 warning_cycle INT UNSIGNED NOT NULL DEFAULT 0,
 critical_cycle INT UNSIGNED NOT NULL DEFAULT 0,
 exceeded_cycle INT UNSIGNED NOT NULL DEFAULT 0,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 PRIMARY KEY (user_id, budget_year, budget_month),
 CONSTRAINT fk_budget_notification_state_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
 CONSTRAINT chk_budget_notification_state_month CHECK (budget_month BETWEEN 1 AND 12)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
