
<?php

require_once __DIR__ . '/../src/bootstrap.php';

$page = $_GET['page'] ?? 'dashboard';
$assetId = isset($_GET['asset_id']) ? (int) $_GET['asset_id'] : 0;
$projectId = isset($_GET['project_id']) ? (int) $_GET['project_id'] : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_token($_POST['csrf_token'] ?? null);

    $formAction = $_POST['form_action'] ?? '';

    try {
        switch ($formAction) {
            case 'save_project':
                $id = (int) posted('id', '0');
                $name = posted('name');
                $code = strtoupper(posted('code'));
                $location = posted('location');
                $projectManager = posted('project_manager');
                $status = posted('status', 'Active');

                if ($name === '' || $code === '' || $location === '') {
                    throw new RuntimeException('Project name, code, and location are required.');
                }

                $existingProject = $database->fetchOne(
                    'SELECT id FROM projects WHERE code = :code AND id != :id',
                    ['code' => $code, 'id' => $id]
                );

                if ($existingProject !== null) {
                    throw new RuntimeException('Project code already exists.');
                }

                if ($id > 0) {
                    $database->execute(
                        'UPDATE projects SET name = :name, code = :code, location = :location, project_manager = :project_manager, status = :status WHERE id = :id',
                        [
                            'id' => $id,
                            'name' => $name,
                            'code' => $code,
                            'location' => $location,
                            'project_manager' => $projectManager,
                            'status' => $status,
                        ]
                    );
                    set_flash('success', 'Project updated successfully.');
                } else {
                    $database->execute(
                        'INSERT INTO projects (name, code, location, project_manager, status) VALUES (:name, :code, :location, :project_manager, :status)',
                        [
                            'name' => $name,
                            'code' => $code,
                            'location' => $location,
                            'project_manager' => $projectManager,
                            'status' => $status,
                        ]
                    );
                    set_flash('success', 'Project added successfully.');
                }

                redirect('?page=projects');

            case 'save_asset':
                $id = (int) posted('id', '0');
                $assetTag = strtoupper(posted('asset_tag'));
                $deviceType = posted('device_type');
                $brand = posted('brand');
                $model = posted('model');
                $serialNumber = strtoupper(posted('serial_number'));
                $hostname = posted('hostname');
                $assignedUser = posted('assigned_user');
                $purchaseDate = posted('purchase_date');
                $status = posted('status', 'Available');
                $notes = posted('notes');

                if ($assetTag === '' || $deviceType === '' || $brand === '' || $model === '' || $serialNumber === '') {
                    throw new RuntimeException('Asset tag, device type, brand, model, and serial number are required.');
                }

                $existingAsset = $database->fetchOne(
                    'SELECT id FROM assets WHERE (asset_tag = :asset_tag OR serial_number = :serial_number) AND id != :id',
                    ['asset_tag' => $assetTag, 'serial_number' => $serialNumber, 'id' => $id]
                );

                if ($existingAsset !== null) {
                    throw new RuntimeException('Asset tag or serial number already exists.');
                }

                if ($id > 0) {
                    $database->execute(
                        'UPDATE assets SET asset_tag = :asset_tag, device_type = :device_type, brand = :brand, model = :model, serial_number = :serial_number, hostname = :hostname, assigned_user = :assigned_user, purchase_date = :purchase_date, status = :status, notes = :notes, updated_at = CURRENT_TIMESTAMP WHERE id = :id',
                        [
                            'id' => $id,
                            'asset_tag' => $assetTag,
                            'device_type' => $deviceType,
                            'brand' => $brand,
                            'model' => $model,
                            'serial_number' => $serialNumber,
                            'hostname' => $hostname,
                            'assigned_user' => $assignedUser,
                            'purchase_date' => $purchaseDate,
                            'status' => $status,
                            'notes' => $notes,
                        ]
                    );
                    set_flash('success', 'Asset updated successfully.');
                } else {
                    $database->execute(
                        'INSERT INTO assets (asset_tag, device_type, brand, model, serial_number, hostname, assigned_user, purchase_date, status, notes) VALUES (:asset_tag, :device_type, :brand, :model, :serial_number, :hostname, :assigned_user, :purchase_date, :status, :notes)',
                        [
                            'asset_tag' => $assetTag,
                            'device_type' => $deviceType,
                            'brand' => $brand,
                            'model' => $model,
                            'serial_number' => $serialNumber,
                            'hostname' => $hostname,
                            'assigned_user' => $assignedUser,
                            'purchase_date' => $purchaseDate,
                            'status' => $status,
                            'notes' => $notes,
                        ]
                    );
                    set_flash('success', 'Asset added successfully.');
                }

                redirect('?page=assets');

            case 'deploy_asset':
                $selectedAssetId = (int) posted('asset_id', '0');
                $selectedProjectId = (int) posted('project_id', '0');
                $siteName = posted('site_name');
                $deployedTo = posted('deployed_to');
                $deployedDate = posted('deployed_date', current_date());
                $remarks = posted('remarks');

                if ($selectedAssetId <= 0 || $selectedProjectId <= 0 || $siteName === '' || $deployedTo === '') {
                    throw new RuntimeException('Asset, project, site, and deployed-to fields are required.');
                }

                $activeDeployment = $database->fetchOne(
                    'SELECT id FROM deployments WHERE asset_id = :asset_id AND is_active = 1',
                    ['asset_id' => $selectedAssetId]
                );

                if ($activeDeployment !== null) {
                    throw new RuntimeException('This asset is already deployed. Return it first before assigning a new location.');
                }

                $database->execute(
                    'INSERT INTO deployments (asset_id, project_id, site_name, deployed_to, deployed_date, remarks, is_active) VALUES (:asset_id, :project_id, :site_name, :deployed_to, :deployed_date, :remarks, 1)',
                    [
                        'asset_id' => $selectedAssetId,
                        'project_id' => $selectedProjectId,
                        'site_name' => $siteName,
                        'deployed_to' => $deployedTo,
                        'deployed_date' => $deployedDate,
                        'remarks' => $remarks,
                    ]
                );

                $database->execute(
                    'UPDATE assets SET status = :status, updated_at = CURRENT_TIMESTAMP WHERE id = :id',
                    ['status' => 'Deployed', 'id' => $selectedAssetId]
                );

                set_flash('success', 'Asset deployed successfully.');
                redirect('?page=deployments');

            case 'edit_deployment':
                $deploymentId = (int) posted('deployment_id', '0');
                $editProjectId = (int) posted('project_id', '0');
                $siteName = posted('site_name');
                $deployedTo = posted('deployed_to');
                $deployedDate = posted('deployed_date', current_date());
                $remarks = posted('remarks');

                if ($deploymentId <= 0 || $editProjectId <= 0 || $siteName === '' || $deployedTo === '') {
                    throw new RuntimeException('Project, site, and deployed-to fields are required.');
                }

                $existing = $database->fetchOne(
                    'SELECT id FROM deployments WHERE id = :id AND is_active = 1',
                    ['id' => $deploymentId]
                );

                if ($existing === null) {
                    throw new RuntimeException('Active deployment not found.');
                }

                $database->execute(
                    'UPDATE deployments SET project_id = :project_id, site_name = :site_name, deployed_to = :deployed_to, deployed_date = :deployed_date, remarks = :remarks WHERE id = :id',
                    [
                        'id'          => $deploymentId,
                        'project_id'  => $editProjectId,
                        'site_name'   => $siteName,
                        'deployed_to' => $deployedTo,
                        'deployed_date' => $deployedDate,
                        'remarks'     => $remarks,
                    ]
                );

                set_flash('success', 'Deployment updated successfully.');
                redirect('?page=deployments');

            case 'return_asset':
                $deploymentId = (int) posted('deployment_id', '0');
                $returnedDate = posted('returned_date', current_date());

                if ($deploymentId <= 0) {
                    throw new RuntimeException('Invalid deployment record.');
                }

                $deployment = $database->fetchOne(
                    'SELECT id, asset_id FROM deployments WHERE id = :id AND is_active = 1',
                    ['id' => $deploymentId]
                );

                if ($deployment === null) {
                    throw new RuntimeException('Active deployment record not found.');
                }

                $database->execute(
                    'UPDATE deployments SET returned_date = :returned_date, is_active = 0 WHERE id = :id',
                    ['returned_date' => $returnedDate, 'id' => $deploymentId]
                );

                $database->execute(
                    'UPDATE assets SET status = :status, updated_at = CURRENT_TIMESTAMP WHERE id = :id',
                    ['status' => 'Available', 'id' => $deployment['asset_id']]
                );

                set_flash('success', 'Asset marked as returned and available.');
                redirect('?page=deployments');
        }
    } catch (Throwable $exception) {
        set_flash('error', $exception->getMessage());
        redirect('?page=' . urlencode((string) ($_GET['page'] ?? $page)));
    }
}

$flash = get_flash();

$dashboardStats = [
    'total_assets' => (int) $database->fetchValue('SELECT COUNT(*) FROM assets'),
    'deployed_assets' => (int) $database->fetchValue('SELECT COUNT(*) FROM deployments WHERE is_active = 1'),
    'available_assets' => (int) $database->fetchValue("SELECT COUNT(*) FROM assets WHERE status = 'Available'"),
    'total_projects' => (int) $database->fetchValue('SELECT COUNT(*) FROM projects'),
];

$projects = $database->fetchAll('SELECT * FROM projects ORDER BY status = "Active" DESC, name ASC');
$deployableAssets = $database->fetchAll(
    'SELECT a.*
     FROM assets a
     LEFT JOIN deployments d ON d.asset_id = a.id AND d.is_active = 1
     WHERE d.id IS NULL AND a.status = "Available"
     ORDER BY a.asset_tag ASC'
);

$projectForm = $projectId > 0
    ? $database->fetchOne('SELECT * FROM projects WHERE id = :id', ['id' => $projectId])
    : null;

$assetForm = $assetId > 0
    ? $database->fetchOne('SELECT * FROM assets WHERE id = :id', ['id' => $assetId])
    : null;

$deploymentEditId = isset($_GET['deployment_id']) ? (int) $_GET['deployment_id'] : 0;
$deploymentForm = $deploymentEditId > 0
    ? $database->fetchOne('SELECT * FROM deployments WHERE id = :id AND is_active = 1', ['id' => $deploymentEditId])
    : null;

$search = trim((string) ($_GET['search'] ?? ''));
$assetParams = [];
$assetWhere = '';
if ($search !== '') {
    $assetWhere = 'WHERE a.asset_tag LIKE :search OR a.serial_number LIKE :search OR a.assigned_user LIKE :search OR a.hostname LIKE :search OR a.brand LIKE :search OR a.model LIKE :search';
    $assetParams['search'] = '%' . $search . '%';
}

$assets = $database->fetchAll(
    'SELECT a.*, d.id AS deployment_id, d.site_name, d.deployed_to, p.name AS project_name
     FROM assets a
     LEFT JOIN deployments d ON d.asset_id = a.id AND d.is_active = 1
     LEFT JOIN projects p ON p.id = d.project_id
     ' . $assetWhere . '
     ORDER BY a.updated_at DESC, a.asset_tag ASC',
    $assetParams
);

$activeDeployments = $database->fetchAll(
    'SELECT d.*, a.asset_tag, a.device_type, a.brand, a.model, p.name AS project_name, p.code AS project_code
     FROM deployments d
     INNER JOIN assets a ON a.id = d.asset_id
     INNER JOIN projects p ON p.id = d.project_id
     WHERE d.is_active = 1
     ORDER BY d.deployed_date DESC, a.asset_tag ASC'
);

$deploymentHistory = $database->fetchAll(
    'SELECT d.*, a.asset_tag, a.device_type, p.name AS project_name, p.code AS project_code
     FROM deployments d
     INNER JOIN assets a ON a.id = d.asset_id
     INNER JOIN projects p ON p.id = d.project_id
     ORDER BY d.is_active DESC, d.deployed_date DESC, d.id DESC'
);

function nav_link(string $target, string $label, string $current): string
{
    $class = $target === $current ? 'active' : '';

    return '<a class="' . $class . '" href="?page=' . $target . '">' . escape($label) . '</a>';
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MDC ITSight</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
<header class="page-header">
    <div class="page-header-inner">
        <h1>MDC ITSight</h1>
        <p>PC Inventory and Deployment Monitor</p>
    </div>
</header>
<div class="shell">
    <section class="hero">
        <h1>IT Inventory Dashboard</h1>
        <p>Track PCs and laptops by project, jobsite, and assigned personnel so the support team always knows where each unit is deployed.</p>
    </section>

    <nav class="nav">
        <?= nav_link('dashboard', 'Dashboard', $page) ?>
        <?= nav_link('assets', 'Assets', $page) ?>
        <?= nav_link('projects', 'Projects', $page) ?>
        <?= nav_link('deployments', 'Deployments', $page) ?>
    </nav>

    <?php if ($flash !== null): ?>
        <div class="flash <?= escape($flash['type']) ?>"><?= escape($flash['message']) ?></div>
    <?php endif; ?>

    <?php if ($page === 'dashboard'): ?>
        <section class="grid stats">
            <article class="card">
                <div class="stat-label">Total devices</div>
                <div class="stat-value"><?= $dashboardStats['total_assets'] ?></div>
            </article>
            <article class="card">
                <div class="stat-label">Currently deployed</div>
                <div class="stat-value"><?= $dashboardStats['deployed_assets'] ?></div>
            </article>
            <article class="card">
                <div class="stat-label">Available in stock</div>
                <div class="stat-value"><?= $dashboardStats['available_assets'] ?></div>
            </article>
            <article class="card">
                <div class="stat-label">Active projects</div>
                <div class="stat-value"><?= $dashboardStats['total_projects'] ?></div>
            </article>
        </section>

        <section class="grid two-column" style="margin-top: 20px;">
            <article class="card">
                <div class="toolbar">
                    <h2>Active deployments</h2>
                    <a class="button secondary" href="?page=deployments">Manage deployments</a>
                </div>
                <table>
                    <thead>
                    <tr>
                        <th>Asset</th>
                        <th>Project</th>
                        <th>Site</th>
                        <th>Assigned to</th>
                        <th>Deployed</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if ($activeDeployments === []): ?>
                        <tr><td colspan="6" class="muted">No active deployments yet.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($activeDeployments as $deployment): ?>
                        <tr>
                            <td>
                                <strong><?= escape($deployment['asset_tag']) ?></strong><br>
                                <span class="muted"><?= escape($deployment['brand'] . ' ' . $deployment['model']) ?></span>
                            </td>
                            <td><?= escape($deployment['project_code'] . ' - ' . $deployment['project_name']) ?></td>
                            <td><?= escape($deployment['site_name']) ?></td>
                            <td><?= escape($deployment['deployed_to']) ?></td>
                            <td><?= escape($deployment['deployed_date']) ?></td>
                            <td>
                                <a class="button secondary" href="?page=deployments&amp;deployment_id=<?= (int) $deployment['id'] ?>">Edit</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </article>

            <aside class="card">
                <h2>Deployment rules</h2>
                <p class="muted">Use one asset tag per device and keep each deployment record active until the unit is returned or moved.</p>
                <div class="actions">
                    <a class="button" href="?page=assets">Add asset</a>
                    <a class="button secondary" href="?page=projects">Add project</a>
                </div>
            </aside>
        </section>
    <?php elseif ($page === 'assets'): ?>
        <section class="grid two-column">
            <article class="card">
                <div class="toolbar">
                    <h2>Asset inventory</h2>
                    <form method="get" class="actions">
                        <input type="hidden" name="page" value="assets">
                        <input type="text" name="search" value="<?= escape($search) ?>" placeholder="Search asset tag, serial, user, brand...">
                        <button type="submit">Search</button>
                    </form>
                </div>
                <table>
                    <thead>
                    <tr>
                        <th>Asset tag</th>
                        <th>Type</th>
                        <th>User / Host</th>
                        <th>Current deployment</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if ($assets === []): ?>
                        <tr><td colspan="6" class="muted">No assets found.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($assets as $asset): ?>
                        <tr>
                            <td>
                                <strong><?= escape($asset['asset_tag']) ?></strong><br>
                                <span class="muted"><?= escape($asset['brand'] . ' ' . $asset['model']) ?></span><br>
                                <span class="muted">SN: <?= escape($asset['serial_number']) ?></span>
                            </td>
                            <td><?= escape($asset['device_type']) ?></td>
                            <td>
                                <?= escape($asset['assigned_user'] ?: 'Unassigned') ?><br>
                                <span class="muted"><?= escape($asset['hostname'] ?: 'No hostname') ?></span>
                            </td>
                            <td>
                                <?php if (!empty($asset['project_name'])): ?>
                                    <?= escape($asset['project_name']) ?><br>
                                    <span class="muted"><?= escape($asset['site_name'] . ' / ' . $asset['deployed_to']) ?></span>
                                    <?php if (!empty($asset['deployment_id'])): ?>
                                        <br><a class="button secondary" href="?page=deployments&amp;deployment_id=<?= (int) $asset['deployment_id'] ?>">Edit deployment</a>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="muted">Warehouse / stock room</span>
                                <?php endif; ?>
                            </td>
                            <td><span class="pill <?= status_class($asset['status']) ?>"><?= escape($asset['status']) ?></span></td>
                            <td><a class="button secondary" href="?page=assets&amp;asset_id=<?= (int) $asset['id'] ?>">Edit</a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </article>

            <aside class="card">
                <h2><?= $assetForm !== null ? 'Edit asset' : 'Add asset' ?></h2>
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= escape(csrf_token()) ?>">
                    <input type="hidden" name="form_action" value="save_asset">
                    <input type="hidden" name="id" value="<?= (int) ($assetForm['id'] ?? 0) ?>">

                    <div class="form-grid">
                        <label>Asset tag
                            <input type="text" name="asset_tag" value="<?= escape($assetForm['asset_tag'] ?? '') ?>" placeholder="MDC-PC-001" required>
                        </label>
                        <label>Device type
                            <select name="device_type" required>
                                <?php foreach (['Desktop PC', 'Laptop', 'Mini PC', 'Workstation'] as $type): ?>
                                    <option value="<?= escape($type) ?>" <?= ($assetForm['device_type'] ?? '') === $type ? 'selected' : '' ?>><?= escape($type) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                    </div>

                    <div class="form-grid">
                        <label>Brand
                            <input type="text" name="brand" value="<?= escape($assetForm['brand'] ?? '') ?>" required>
                        </label>
                        <label>Model
                            <input type="text" name="model" value="<?= escape($assetForm['model'] ?? '') ?>" required>
                        </label>
                    </div>

                    <div class="form-grid">
                        <label>Serial number
                            <input type="text" name="serial_number" value="<?= escape($assetForm['serial_number'] ?? '') ?>" required>
                        </label>
                        <label>Hostname
                            <input type="text" name="hostname" value="<?= escape($assetForm['hostname'] ?? '') ?>">
                        </label>
                    </div>

                    <div class="form-grid">
                        <label>Assigned user
                            <input type="text" name="assigned_user" value="<?= escape($assetForm['assigned_user'] ?? '') ?>" placeholder="Foreman / Engineer / Staff">
                        </label>
                        <label>Purchase date
                            <input type="date" name="purchase_date" value="<?= escape($assetForm['purchase_date'] ?? '') ?>">
                        </label>
                    </div>

                    <div class="form-grid">
                        <label>Status
                            <select name="status">
                                <?php foreach (['Available', 'Deployed', 'Under Repair', 'Retired'] as $status): ?>
                                    <option value="<?= escape($status) ?>" <?= ($assetForm['status'] ?? 'Available') === $status ? 'selected' : '' ?>><?= escape($status) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                    </div>

                    <label>Notes
                        <textarea name="notes" placeholder="Accessories, issue history, department, or other remarks"><?= escape($assetForm['notes'] ?? '') ?></textarea>
                    </label>

                    <div class="actions">
                        <button type="submit"><?= $assetForm !== null ? 'Update asset' : 'Save asset' ?></button>
                        <?php if ($assetForm !== null): ?>
                            <a class="button secondary" href="?page=assets">Cancel</a>
                        <?php endif; ?>
                    </div>
                </form>
            </aside>
        </section>
    <?php elseif ($page === 'projects'): ?>
        <section class="grid two-column">
            <article class="card">
                <h2>Projects and sites</h2>
                <table>
                    <thead>
                    <tr>
                        <th>Code</th>
                        <th>Project</th>
                        <th>Location</th>
                        <th>Manager</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if ($projects === []): ?>
                        <tr><td colspan="6" class="muted">No projects yet.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($projects as $project): ?>
                        <tr>
                            <td><strong><?= escape($project['code']) ?></strong></td>
                            <td><?= escape($project['name']) ?></td>
                            <td><?= escape($project['location']) ?></td>
                            <td><?= escape($project['project_manager'] ?: 'Not set') ?></td>
                            <td><span class="pill <?= status_class($project['status']) ?>"><?= escape($project['status']) ?></span></td>
                            <td><a class="button secondary" href="?page=projects&amp;project_id=<?= (int) $project['id'] ?>">Edit</a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </article>

            <aside class="card">
                <h2><?= $projectForm !== null ? 'Edit project' : 'Add project' ?></h2>
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= escape(csrf_token()) ?>">
                    <input type="hidden" name="form_action" value="save_project">
                    <input type="hidden" name="id" value="<?= (int) ($projectForm['id'] ?? 0) ?>">

                    <div class="form-grid">
                        <label>Project code
                            <input type="text" name="code" value="<?= escape($projectForm['code'] ?? '') ?>" placeholder="MDC-PRJ-001" required>
                        </label>
                        <label>Status
                            <select name="status">
                                <?php foreach (['Active', 'Completed', 'On Hold', 'Inactive'] as $status): ?>
                                    <option value="<?= escape($status) ?>" <?= ($projectForm['status'] ?? 'Active') === $status ? 'selected' : '' ?>><?= escape($status) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                    </div>

                    <label>Project name
                        <input type="text" name="name" value="<?= escape($projectForm['name'] ?? '') ?>" placeholder="MDC Building Expansion" required>
                    </label>

                    <label>Location / site address
                        <input type="text" name="location" value="<?= escape($projectForm['location'] ?? '') ?>" placeholder="Cebu City" required>
                    </label>

                    <label>Project manager / point person
                        <input type="text" name="project_manager" value="<?= escape($projectForm['project_manager'] ?? '') ?>">
                    </label>

                    <div class="actions">
                        <button type="submit"><?= $projectForm !== null ? 'Update project' : 'Save project' ?></button>
                        <?php if ($projectForm !== null): ?>
                            <a class="button secondary" href="?page=projects">Cancel</a>
                        <?php endif; ?>
                    </div>
                </form>
            </aside>
        </section>
    <?php else: ?>
        <section class="grid two-column">
            <article class="card">
                <h2><?= $deploymentForm !== null ? 'Edit deployment' : 'Deploy a device' ?></h2>
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= escape(csrf_token()) ?>">
                    <input type="hidden" name="form_action" value="<?= $deploymentForm !== null ? 'edit_deployment' : 'deploy_asset' ?>">
                    <input type="hidden" name="deployment_id" value="<?= (int) ($deploymentForm['id'] ?? 0) ?>">

                    <?php if ($deploymentForm === null): ?>
                    <div class="form-grid">
                        <label>Asset
                            <select name="asset_id" required>
                                <option value="">Select asset</option>
                                <?php foreach ($deployableAssets as $asset): ?>
                                    <option value="<?= (int) $asset['id'] ?>">
                                        <?= escape($asset['asset_tag'] . ' - ' . $asset['brand'] . ' ' . $asset['model']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                    </div>
                    <?php endif; ?>

                    <div class="form-grid">
                        <label>Project
                            <select name="project_id" required>
                                <option value="">Select project</option>
                                <?php foreach ($projects as $project): ?>
                                    <option value="<?= (int) $project['id'] ?>" <?= ($deploymentForm['project_id'] ?? 0) == $project['id'] ? 'selected' : '' ?>>
                                        <?= escape($project['code'] . ' - ' . $project['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                    </div>

                    <div class="form-grid">
                        <label>Site / office name
                            <input type="text" name="site_name" value="<?= escape($deploymentForm['site_name'] ?? '') ?>" placeholder="Project site office" required>
                        </label>
                        <label>Deployed to
                            <input type="text" name="deployed_to" value="<?= escape($deploymentForm['deployed_to'] ?? '') ?>" placeholder="Engineer / Admin / Shared workstation" required>
                        </label>
                    </div>

                    <div class="form-grid">
                        <label>Deployment date
                            <input type="date" name="deployed_date" value="<?= escape($deploymentForm['deployed_date'] ?? current_date()) ?>" required>
                        </label>
                    </div>

                    <label>Remarks
                        <textarea name="remarks" placeholder="Include accessories, handover notes, or reason for deployment"><?= escape($deploymentForm['remarks'] ?? '') ?></textarea>
                    </label>

                    <div class="actions">
                        <button type="submit" <?= $deploymentForm === null && ($deployableAssets === [] || $projects === []) ? 'disabled' : '' ?>>
                            <?= $deploymentForm !== null ? 'Update deployment' : 'Deploy asset' ?>
                        </button>
                        <?php if ($deploymentForm !== null): ?>
                            <a class="button secondary" href="?page=deployments">Cancel</a>
                        <?php endif; ?>
                    </div>
                </form>
                <?php if ($deploymentForm === null && $deployableAssets === []): ?>
                    <p class="muted">No available assets to deploy. Add a device or return one from an active deployment.</p>
                <?php endif; ?>
                <?php if ($deploymentForm === null && $projects === []): ?>
                    <p class="muted">Create a project first before assigning a device to a site.</p>
                <?php endif; ?>
            </article>

            <aside class="card">
                <h2>Deployment history</h2>
                <table>
                    <thead>
                    <tr>
                        <th>Asset</th>
                        <th>Project / site</th>
                        <th>Dates</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if ($deploymentHistory === []): ?>
                        <tr><td colspan="5" class="muted">No deployment history yet.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($deploymentHistory as $deployment): ?>
                        <tr>
                            <td>
                                <strong><?= escape($deployment['asset_tag']) ?></strong><br>
                                <span class="muted"><?= escape($deployment['device_type']) ?></span>
                            </td>
                            <td>
                                <?= escape($deployment['project_code'] . ' - ' . $deployment['project_name']) ?><br>
                                <span class="muted"><?= escape($deployment['site_name'] . ' / ' . $deployment['deployed_to']) ?></span>
                            </td>
                            <td>
                                <?= escape($deployment['deployed_date']) ?><br>
                                <span class="muted">Returned: <?= escape($deployment['returned_date'] ?: 'Not yet') ?></span>
                            </td>
                            <td>
                                <span class="pill <?= $deployment['is_active'] ? 'active' : 'inactive' ?>">
                                    <?= $deployment['is_active'] ? 'Active' : 'Returned' ?>
                                </span>
                            </td>
                            <td>
                                <?php if ((int) $deployment['is_active'] === 1): ?>
                                    <div class="actions">
                                        <a class="button secondary" href="?page=deployments&amp;deployment_id=<?= (int) $deployment['id'] ?>">Edit</a>
                                        <form method="post" class="inline-form">
                                            <input type="hidden" name="csrf_token" value="<?= escape(csrf_token()) ?>">
                                            <input type="hidden" name="form_action" value="return_asset">
                                            <input type="hidden" name="deployment_id" value="<?= (int) $deployment['id'] ?>">
                                            <input type="hidden" name="returned_date" value="<?= escape(current_date()) ?>">
                                            <button type="submit" class="warning">Mark returned</button>
                                        </form>
                                    </div>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </aside>
        </section>
    <?php endif; ?>
</div>
</body>
</html>