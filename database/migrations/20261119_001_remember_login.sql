CREATE TABLE IF NOT EXISTS auth_remember_tokens (
    selector CHAR(32) PRIMARY KEY,
    user_id INT NOT NULL,
    token_hash CHAR(64) NOT NULL,
    password_fingerprint CHAR(64) NOT NULL,
    expires_at DATETIME NOT NULL,
    INDEX idx_remember_expiry (expires_at),
    INDEX idx_remember_user (user_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
