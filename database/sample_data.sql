PRAGMA foreign_keys = ON;

INSERT INTO projects (name, code, location, project_manager, status)
VALUES
    ('MDC Site Office - Cebu Tower', 'MDC-PRJ-001', 'Cebu City', 'Engr. Ramon Cruz', 'Active'),
    ('MDC Warehouse Expansion', 'MDC-PRJ-002', 'Mandaue City', 'Engr. Lea Santos', 'Active'),
    ('MDC Head Office', 'MDC-HQ-001', 'Cebu Business Park', 'IT Department', 'Active');

INSERT INTO assets (asset_tag, device_type, brand, model, serial_number, hostname, assigned_user, purchase_date, status, notes)
VALUES
    ('MDC-PC-001', 'Desktop PC', 'Dell', 'OptiPlex 7090', 'SN-DL-7090-001', 'MDC-CEBU-PC01', 'Site Admin', '2025-08-15', 'Deployed', 'With keyboard, mouse, and UPS'),
    ('MDC-LT-002', 'Laptop', 'Lenovo', 'ThinkPad E14', 'SN-LV-E14-002', 'MDC-ENG-LT02', 'Project Engineer', '2025-10-10', 'Deployed', 'With charger and laptop bag'),
    ('MDC-PC-003', 'Desktop PC', 'HP', 'ProDesk 400', 'SN-HP-400-003', 'MDC-WHS-PC03', 'Warehouse Clerk', '2025-09-05', 'Available', 'Spare unit in warehouse stock'),
    ('MDC-LT-004', 'Laptop', 'Acer', 'TravelMate P2', 'SN-AC-P2-004', 'MDC-IT-LT04', 'IT Support', '2026-01-18', 'Available', 'Reserved for field deployment');

INSERT INTO deployments (asset_id, project_id, site_name, deployed_to, deployed_date, returned_date, remarks, is_active)
VALUES
    (1, 1, 'Cebu Tower Site Office', 'Site Admin', '2026-02-05', NULL, 'Main receiving and reporting workstation', 1),
    (2, 2, 'Warehouse Project Field Office', 'Project Engineer', '2026-02-17', NULL, 'Used for field reports and drawings', 1);