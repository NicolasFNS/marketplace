USE marketplace;

CREATE TABLE IF NOT EXISTS login_rate_limits (
    bucket_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    window_started_at BIGINT UNSIGNED NOT NULL,
    attempts INT UNSIGNED NOT NULL,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (bucket_hash),
    KEY idx_login_rate_limits_updated_at (updated_at)
) ENGINE=InnoDB;
