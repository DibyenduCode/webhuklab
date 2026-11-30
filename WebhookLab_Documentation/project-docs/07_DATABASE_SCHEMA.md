# 07 — Database Schema

Use MySQL 8+, InnoDB, utf8mb4, UTC timestamps, foreign keys, and migrations. Names below are logical schema guidance; refine column types and indexes during migration design.

## 1. users
- `id` BIGINT UNSIGNED PK
- `name` VARCHAR(120)
- `email` VARCHAR(190) UNIQUE
- `password_hash` VARCHAR(255)
- `role` ENUM('user','super_admin') default 'user'
- `status` ENUM('active','suspended','pending') default 'active'
- `email_verified_at` DATETIME NULL
- `last_login_at` DATETIME NULL
- `created_at`, `updated_at` DATETIME

## 2. saved_requests
Reusable outbound request definitions.
- `id` BIGINT UNSIGNED PK
- `user_id` FK users
- `name` VARCHAR(160)
- `method` VARCHAR(10)
- `url` TEXT
- `query_params` JSON NULL
- `headers` JSON NULL (secrets redacted or stored encrypted only if explicitly required)
- `body_type` VARCHAR(30)
- `body` LONGTEXT NULL
- `auth_type` VARCHAR(30) default 'none'
- `created_at`, `updated_at`
Indexes: `(user_id, updated_at)`.

## 3. request_history
- `id` BIGINT UNSIGNED PK
- `user_id` FK users
- `saved_request_id` FK saved_requests NULL
- `method` VARCHAR(10)
- `target_host` VARCHAR(255) (avoid persisting full URL if it contains sensitive query values)
- `request_url_redacted` TEXT
- `request_headers_redacted` JSON NULL
- `request_body_redacted` LONGTEXT NULL
- `response_status` SMALLINT NULL
- `response_headers` JSON NULL
- `response_body` LONGTEXT NULL
- `response_content_type` VARCHAR(255) NULL
- `response_size_bytes` BIGINT UNSIGNED default 0
- `response_time_ms` INT UNSIGNED NULL
- `error_code` VARCHAR(60) NULL
- `error_message_safe` VARCHAR(500) NULL
- `created_at` DATETIME
Indexes: `(user_id, created_at)`, `(user_id, response_status, created_at)`, `(user_id, method, created_at)`.

## 4. catcher_endpoints
- `id` BIGINT UNSIGNED PK
- `user_id` FK users
- `name` VARCHAR(160)
- `token_hash` CHAR(64) UNIQUE (store hash of random token, not raw token)
- `allowed_methods` JSON
- `response_status` SMALLINT default 200
- `response_content_type` VARCHAR(100) default 'application/json'
- `response_body` TEXT NULL
- `is_active` BOOLEAN default true
- `created_at`, `updated_at`, `last_received_at` DATETIME NULL
Indexes: `(user_id, created_at)`, unique token hash.

The raw catcher token is shown to the user only at creation/rotation time. Store only a cryptographic hash (e.g. SHA-256 of a high-entropy random token).

## 5. captured_events
- `id` BIGINT UNSIGNED PK
- `catcher_endpoint_id` FK catcher_endpoints
- `method` VARCHAR(10)
- `path_info` VARCHAR(500) NULL
- `query_params` JSON NULL
- `headers_redacted` JSON NULL
- `body` LONGTEXT NULL
- `content_type` VARCHAR(255) NULL
- `body_size_bytes` BIGINT UNSIGNED default 0
- `source_ip_hash` CHAR(64) NULL
- `received_at` DATETIME
Indexes: `(catcher_endpoint_id, received_at)`.

## 6. collections
- `id` BIGINT UNSIGNED PK
- `user_id` FK users
- `name` VARCHAR(160)
- `created_at`, `updated_at`
Index `(user_id, name)`.

## 7. collection_saved_requests
- `collection_id` FK collections
- `saved_request_id` FK saved_requests
- composite PK `(collection_id, saved_request_id)`.

## 8. usage_events
- `id` BIGINT UNSIGNED PK
- `user_id` FK users NULL for system events
- `event_type` VARCHAR(60)
- `direction` ENUM('outbound','inbound','system') NULL
- `http_status` SMALLINT NULL
- `duration_ms` INT UNSIGNED NULL
- `payload_size_bytes` BIGINT UNSIGNED default 0
- `created_at` DATETIME
Indexes: `(created_at)`, `(user_id, created_at)`, `(event_type, created_at)`.

## 9. admin_audit_logs
- `id` BIGINT UNSIGNED PK
- `admin_user_id` FK users
- `action` VARCHAR(100)
- `target_user_id` BIGINT UNSIGNED NULL
- `metadata_safe` JSON NULL
- `created_at` DATETIME
Index `(admin_user_id, created_at)`.

## 10. password_reset_tokens
- `id` BIGINT UNSIGNED PK
- `user_id` FK users
- `token_hash` CHAR(64) UNIQUE
- `expires_at` DATETIME
- `used_at` DATETIME NULL
- `created_at` DATETIME

## Data retention and deletion
- Request history and captured events are permanent by default.
- Users can delete individual records or clear their history.
- Account deletion must delete or anonymize all user-owned records in a documented transaction/job.
- Do not silently auto-expire permanent history.
- Backups may retain deleted data until backup rotation expires; disclose this in the privacy policy.
- Never store plaintext passwords, session IDs, or authorization secrets.
