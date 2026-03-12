-- Create the database if it doesn't exist
CREATE DATABASE IF NOT EXISTS pc_inventory;
USE pc_inventory;

CREATE TABLE IF NOT EXISTS projects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    code VARCHAR(255) NOT NULL UNIQUE,
    location VARCHAR(255) NOT NULL,
    project_manager VARCHAR(255) DEFAULT '',
    status VARCHAR(50) NOT NULL DEFAULT 'Active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS assets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    asset_tag VARCHAR(255) NOT NULL UNIQUE,
    device_type VARCHAR(255) NOT NULL,
    brand VARCHAR(255) NOT NULL,
    model VARCHAR(255) NOT NULL,
    serial_number VARCHAR(255) NOT NULL UNIQUE,
    hostname VARCHAR(255) DEFAULT '',
    assigned_user VARCHAR(255) DEFAULT '',
    purchase_date DATE DEFAULT NULL,
    status VARCHAR(50) NOT NULL DEFAULT 'Available',
    notes TEXT DEFAULT '',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS deployments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    asset_id INT NOT NULL,
    project_id INT NOT NULL,
    site_name VARCHAR(255) NOT NULL,
    deployed_to VARCHAR(255) NOT NULL,
    deployed_date DATE NOT NULL,
    returned_date DATE DEFAULT NULL,
    remarks TEXT DEFAULT '',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (asset_id) REFERENCES assets(id) ON DELETE CASCADE,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE INDEX idx_deployments_asset_active
ON deployments (asset_id, is_active);

CREATE INDEX idx_deployments_project_active
ON deployments (project_id, is_active);