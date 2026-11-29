ALTER TABLE users
    ADD COLUMN province_code VARCHAR(10) NULL,
    ADD COLUMN province_name VARCHAR(100) NULL,
    ADD COLUMN municipality_code VARCHAR(10) NULL,
    ADD COLUMN municipality_name VARCHAR(100) NULL,
    ADD COLUMN barangay_code VARCHAR(10) NULL,
    ADD COLUMN barangay_name VARCHAR(100) NULL,
    ADD COLUMN latitude DECIMAL(9, 6) NULL,
    ADD COLUMN longitude DECIMAL(9, 6) NULL,
    ADD COLUMN map_public TINYINT(1) NOT NULL DEFAULT 0;

ALTER TABLE services
    ADD COLUMN province_code VARCHAR(10) NULL,
    ADD COLUMN province_name VARCHAR(100) NULL,
    ADD COLUMN municipality_code VARCHAR(10) NULL,
    ADD COLUMN municipality_name VARCHAR(100) NULL,
    ADD COLUMN barangay_code VARCHAR(10) NULL,
    ADD COLUMN barangay_name VARCHAR(100) NULL,
    ADD COLUMN latitude DECIMAL(9, 6) NULL,
    ADD COLUMN longitude DECIMAL(9, 6) NULL;

CREATE INDEX idx_users_public_location
    ON users (map_public, barangay_code);

CREATE INDEX idx_services_public_location
    ON services (barangay_code, is_active);
