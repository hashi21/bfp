<?php
// equipment.php
require_once 'config.php';
requireLogin();

$conn = getDBConnection();
$message = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add' && (hasRole('admin') || hasRole('officer'))) {
        try {
            $stmt = $conn->prepare("INSERT INTO equipment (equipment_name, equipment_type, station_id, status, purchase_date, last_maintenance) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $_POST['equipment_name'],
                $_POST['equipment_type'],
                $_POST['station_id'] ?: null,
                $_POST['status'],
                $_POST['purchase_date'],
                $_POST['last_maintenance'] ?: null
            ]);
            $message = 'Equipment added successfully!';
        } catch(PDOException $e) {
            $error = 'Failed to add equipment: ' . $e->getMessage();
        }
    } elseif ($_POST['action'] === 'update' && isset($_POST['equipment_id']) && (hasRole('admin') || hasRole('officer'))) {
        try {
            $stmt = $conn->prepare("UPDATE equipment SET equipment_name = ?, equipment_type = ?, station_id = ?, status = ?, purchase_date = ?, last_maintenance = ? WHERE id = ?");
            $stmt->execute([
                $_POST['equipment_name'],
                $_POST['equipment_type'],
                $_POST['station_id'] ?: null,
                $_POST['status'],
                $_POST['purchase_date'],
                $_POST['last_maintenance'] ?: null,
                $_POST['equipment_id']
            ]);
            $message = 'Equipment updated successfully!';
        } catch(PDOException $e) {
            $error = 'Failed to update equipment';
        }
    } elseif ($_POST['action'] === 'delete' && isset($_POST['equipment_id']) && hasRole('admin')) {
        try {
            $stmt = $conn->prepare("DELETE FROM equipment WHERE id = ?");
            $stmt->execute([$_POST['equipment_id']]);
            $message = 'Equipment deleted successfully!';
        } catch(PDOException $e) {
            $error = 'Failed to delete equipment';
        }
    }
}

// Get all equipment
$stmt = $conn->query("SELECT e.*, s.station_name 
                      FROM equipment e 
                      LEFT JOIN stations s ON e.station_id = s.id 
                      ORDER BY e.created_at DESC");
$equipment = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all stations for dropdown
$stmt = $conn->query("SELECT id, station_name FROM stations ORDER BY station_name");
$stations = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Equipment statistics
$stats = [
    'available' => 0,
    'in_use' => 0,
    'maintenance' => 0,
    'retired' => 0
];
foreach ($equipment as $item) {
    $stats[$item['status']]++;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BFP - Equipment Management</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f5f5; }
        .header { background: #d32f2f; color: white; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .header h1 { font-size: 24px; }
        .user-info { display: flex; align-items: center; gap: 20px; }
        .logout-btn { background: rgba(255,255,255,0.2); color: white; padding: 8px 15px; border: none; border-radius: 5px; cursor: pointer; text-decoration: none; display: inline-block; }
        .logout-btn:hover { background: rgba(255,255,255,0.3); }
        .nav-menu { background: white; padding: 15px 30px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); margin-bottom: 20px; }
        .nav-menu a { color: #333; text-decoration: none; padding: 10px 15px; margin-right: 10px; border-radius: 5px; transition: background 0.3s; }
        .nav-menu a:hover { background: #f5f5f5; }
        .nav-menu a.active { background: #d32f2f; color: white; }
        .container { max-width: 1400px; margin: 30px auto; padding: 0 20px; }
        .section { background: white; padding: 25px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); margin-bottom: 20px; }
        .section h2 { margin-bottom: 20px; color: #333; font-size: 20px; }
        .alert { padding: 15px; border-radius: 5px; margin-bottom: 20px; }
        .alert-success { background: #e8f5e9; color: #2e7d32; }
        .alert-error { background: #ffebee; color: #c62828; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 20px; }
        .stat-card { background: white; padding: 20px; border-radius: 8px; border-left: 4px solid #ddd; }
        .stat-card.green { border-left-color: #4caf50; }
        .stat-card.blue { border-left-color: #2196f3; }
        .stat-card.orange { border-left-color: #ff9800; }
        .stat-card.gray { border-left-color: #9e9e9e; }
        .stat-card h3 { font-size: 14px; color: #666; margin-bottom: 8px; }
        .stat-card .number { font-size: 32px; font-weight: bold; color: #333; }
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px; margin-bottom: 15px; }
        .form-group { display: flex; flex-direction: column; }
        .form-group label { margin-bottom: 5px; color: #555; font-weight: 500; }
        .form-group input, .form-group select { padding: 10px; border: 1px solid #ddd; border-radius: 5px; font-size: 14px; }
        .btn { padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; font-size: 14px; font-weight: 500; transition: background 0.3s; }
        .btn-primary { background: #d32f2f; color: white; }
        .btn-primary:hover { background: #b71c1c; }
        .btn-secondary { background: #2196f3; color: white; }
        .btn-secondary:hover { background: #1976d2; }
        .btn-danger { background: #f44336; color: white; padding: 6px 12px; font-size: 12px; }
        .btn-danger:hover { background: #d32f2f; }
        .btn-small { padding: 6px 12px; font-size: 12px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #f9f9f9; font-weight: 600; color: #555; }
        .status-badge { display: inline-block; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 500; }
        .status-available { background: #e8f5e9; color: #2e7d32; }
        .status-in_use { background: #e3f2fd; color: #1565c0; }
        .status-maintenance { background: #fff3e0; color: #e65100; }
        .status-retired { background: #e0e0e0; color: #424242; }
        .action-buttons { display: flex; gap: 10px; }
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; }
        .modal-content { background: white; margin: 50px auto; padding: 30px; border-radius: 10px; max-width: 700px; position: relative; max-height: 80vh; overflow-y: auto; }
        .modal-close { position: absolute; top: 10px; right: 15px; font-size: 28px; cursor: pointer; color: #999; }
        .modal-close:hover { color: #333; }
        .filter-bar { display: flex; gap: 10px; margin-bottom: 20px; flex-wrap: wrap; }
        .filter-bar select { padding: 8px; border: 1px solid #ddd; border-radius: 5px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>🔥 BFP Management System</h1>
        <div class="user-info">
            <span><?php echo sanitize($_SESSION['full_name']); ?></span>
            <a href="logout.php" class="logout-btn">Logout</a>
        </div>
    </div>
    
    <div class="nav-menu">
        <a href="dashboard.php">Dashboard</a>
        <a href="incidents.php">Incidents</a>
        <a href="stations.php">Fire Stations</a>
        <a href="equipment.php" class="active">Equipment</a>
        <?php if (hasRole('admin')): ?>
            <a href="users.php">Users</a>
        <?php endif; ?>
    </div>
    
    <div class="container">
        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo sanitize($message); ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo sanitize($error); ?></div>
        <?php endif; ?>
        
        <div class="section">
            <div class="stats-grid">
                <div class="stat-card green">
                    <h3>Available</h3>
                    <div class="number"><?php echo $stats['available']; ?></div>
                </div>
                <div class="stat-card blue">
                    <h3>In Use</h3>
                    <div class="number"><?php echo $stats['in_use']; ?></div>
                </div>
                <div class="stat-card orange">
                    <h3>Maintenance</h3>
                    <div class="number"><?php echo $stats['maintenance']; ?></div>
                </div>
                <div class="stat-card gray">
                    <h3>Retired</h3>
                    <div class="number"><?php echo $stats['retired']; ?></div>
                </div>
            </div>
        </div>
        
        <?php if (hasRole('admin') || hasRole('officer')): ?>
        <div class="section">
            <button class="btn btn-primary" onclick="openAddModal()">âž• Add New Equipment</button>
        </div>
        <?php endif; ?>
        
        <div class="section">
            <h2>Equipment Inventory (<?php echo count($equipment); ?>)</h2>
            
            <div class="filter-bar">
                <select id="statusFilter" onchange="filterTable()">
                    <option value="">All Status</option>
                    <option value="available">Available</option>
                    <option value="in_use">In Use</option>
                    <option value="maintenance">Maintenance</option>
                    <option value="retired">Retired</option>
                </select>
                <select id="typeFilter" onchange="filterTable()">
                    <option value="">All Types</option>
                    <option value="Fire Truck">Fire Truck</option>
                    <option value="Water Hose">Water Hose</option>
                    <option value="Ladder">Ladder</option>
                    <option value="Fire Extinguisher">Fire Extinguisher</option>
                    <option value="Protective Gear">Protective Gear</option>
                    <option value="Breathing Apparatus">Breathing Apparatus</option>
                    <option value="Rescue Tools">Rescue Tools</option>
                </select>
            </div>
            
            <table id="equipmentTable">
                <thead>
                    <tr>
                        <th>Equipment Name</th>
                        <th>Type</th>
                        <th>Station</th>
                        <th>Status</th>
                        <th>Purchase Date</th>
                        <th>Last Maintenance</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($equipment)): ?>
                        <tr><td colspan="7" style="text-align: center; color: #999;">No equipment registered</td></tr>
                    <?php else: ?>
                        <?php foreach ($equipment as $item): ?>
                        <tr data-status="<?php echo $item['status']; ?>" data-type="<?php echo sanitize($item['equipment_type']); ?>">
                            <td><strong><?php echo sanitize($item['equipment_name']); ?></strong></td>
                            <td><?php echo sanitize($item['equipment_type']); ?></td>
                            <td><?php echo sanitize($item['station_name'] ?? 'Unassigned'); ?></td>
                            <td><span class="status-badge status-<?php echo $item['status']; ?>">
                                <?php echo ucfirst(str_replace('_', ' ', $item['status'])); ?>
                            </span></td>
                            <td><?php echo date('M d, Y', strtotime($item['purchase_date'])); ?></td>
                            <td><?php echo $item['last_maintenance'] ? date('M d, Y', strtotime($item['last_maintenance'])) : 'N/A'; ?></td>
                            <td>
                                <div class="action-buttons">
                                    <?php if (hasRole('admin') || hasRole('officer')): ?>
                                        <button class="btn btn-secondary btn-small" onclick='editEquipment(<?php echo json_encode($item); ?>)'>Edit</button>
                                    <?php endif; ?>
                                    <?php if (hasRole('admin')): ?>
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this equipment?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="equipment_id" value="<?php echo $item['id']; ?>">
                                            <button type="submit" class="btn btn-danger btn-small">Delete</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Add/Edit Modal -->
    <div id="equipmentModal" class="modal">
        <div class="modal-content">
            <span class="modal-close" onclick="closeModal()">&times;</span>
            <h2 style="margin-bottom: 20px;" id="modalTitle">Add Equipment</h2>
            <form method="POST" id="equipmentForm">
                <input type="hidden" name="action" id="formAction" value="add">
                <input type="hidden" name="equipment_id" id="equipment_id">
                
                <div class="form-grid">
                    <div class="form-group">
                        <label for="equipment_name">Equipment Name *</label>
                        <input type="text" id="equipment_name" name="equipment_name" required>
                    </div>
                    <div class="form-group">
                        <label for="equipment_type">Equipment Type *</label>
                        <select id="equipment_type" name="equipment_type" required>
                            <option value="">Select Type</option>
                            <option value="Fire Truck">Fire Truck</option>
                            <option value="Water Hose">Water Hose</option>
                            <option value="Ladder">Ladder</option>
                            <option value="Fire Extinguisher">Fire Extinguisher</option>
                            <option value="Protective Gear">Protective Gear</option>
                            <option value="Breathing Apparatus">Breathing Apparatus</option>
                            <option value="Rescue Tools">Rescue Tools</option>
                            <option value="Communication Device">Communication Device</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-grid">
                    <div class="form-group">
                        <label for="station_id">Assigned Station</label>
                        <select id="station_id" name="station_id">
                            <option value="">Unassigned</option>
                            <?php foreach ($stations as $station): ?>
                                <option value="<?php echo $station['id']; ?>">
                                    <?php echo sanitize($station['station_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="status">Status *</label>
                        <select id="status" name="status" required>
                            <option value="available">Available</option>
                            <option value="in_use">In Use</option>
                            <option value="maintenance">Maintenance</option>
                            <option value="retired">Retired</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-grid">
                    <div class="form-group">
                        <label for="purchase_date">Purchase Date *</label>
                        <input type="date" id="purchase_date" name="purchase_date" required>
                    </div>
                    <div class="form-group">
                        <label for="last_maintenance">Last Maintenance</label>
                        <input type="date" id="last_maintenance" name="last_maintenance">
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary" id="submitBtn">Add Equipment</button>
            </form>
        </div>
    </div>
    
    <script>
        function openAddModal() {
            document.getElementById('modalTitle').textContent = 'Add Equipment';
            document.getElementById('formAction').value = 'add';
            document.getElementById('submitBtn').textContent = 'Add Equipment';
            document.getElementById('equipment_id').value = '';
            document.getElementById('equipmentForm').reset();
            document.getElementById('equipmentModal').style.display = 'block';
        }
        
        function editEquipment(equipment) {
            document.getElementById('modalTitle').textContent = 'Edit Equipment';
            document.getElementById('formAction').value = 'update';
            document.getElementById('submitBtn').textContent = 'Update Equipment';
            document.getElementById('equipment_id').value = equipment.id;
            document.getElementById('equipment_name').value = equipment.equipment_name;
            document.getElementById('equipment_type').value = equipment.equipment_type;
            document.getElementById('station_id').value = equipment.station_id || '';
            document.getElementById('status').value = equipment.status;
            document.getElementById('purchase_date').value = equipment.purchase_date;
            document.getElementById('last_maintenance').value = equipment.last_maintenance || '';
            document.getElementById('equipmentModal').style.display = 'block';
        }
        
        function closeModal() {
            document.getElementById('equipmentModal').style.display = 'none';
        }
        
        function filterTable() {
            const statusFilter = document.getElementById('statusFilter').value;
            const typeFilter = document.getElementById('typeFilter').value;
            const rows = document.querySelectorAll('#equipmentTable tbody tr');
            
            rows.forEach(row => {
                const status = row.getAttribute('data-status');
                const type = row.getAttribute('data-type');
                const showStatus = !statusFilter || status === statusFilter;
                const showType = !typeFilter || type === typeFilter;
                
                row.style.display = (showStatus && showType) ? '' : 'none';
            });
        }
        
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = 'none';
            }
        }
    </script>
</body>
</html>