-- CampusToday marketing demo enquiries
-- Run once against the production database (asimos) before enabling the form.

CREATE TABLE IF NOT EXISTS marketing_demo_enquiries (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    reference_code VARCHAR(20) NOT NULL,
    school_name VARCHAR(180) NOT NULL,
    contact_name VARCHAR(120) NOT NULL,
    designation VARCHAR(100) NOT NULL,
    phone VARCHAR(30) NOT NULL,
    email VARCHAR(190) NOT NULL,
    school_type VARCHAR(100) NOT NULL,
    student_strength VARCHAR(60) NOT NULL,
    requirements TEXT NULL,
    ip_hash CHAR(64) NULL,
    status ENUM('new', 'contacted', 'demo_scheduled', 'closed', 'spam') NOT NULL DEFAULT 'new',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_demo_enquiry_reference (reference_code),
    KEY idx_demo_enquiry_created_at (created_at),
    KEY idx_demo_enquiry_status_created (status, created_at),
    KEY idx_demo_enquiry_ip_created (ip_hash, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
