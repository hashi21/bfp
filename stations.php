<?php
// stations.php
require_once 'config.php';
requireLogin();

$conn = getDBConnection();
$message = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add' && (hasRole('admin') || hasRole('officer'))) {
        try {
            $stmt = $conn->prepare("INSERT INTO stations (station_name, address, contact_number, personnel_count) VALUES (?, ?, ?, ?)");
            $stmt->execute([
                $_POST['station_name'],
                $_POST['address'],
                $_POST['contact_number'],
                $_POST['personnel_count']
            ]);
            $message = 'Fire station added successfully!';
        } catch(PDOException $e) {
            $error = 'Failed to add station: ' . $e->getMessage();
        }
    } elseif ($_POST['action'] === 'update' && isset($_POST['station_id']) && (hasRole('admin') || hasRole('officer'))) {
        try {
            $stmt = $conn->prepare("UPDATE stations SET station_name = ?, address = ?, contact_number = ?, personnel_count = ? WHERE id = ?");
            $stmt->execute([
                $_POST['station_name'],
                $_POST['address'],
                $_POST['contact_number'],
                $_POST['personnel_count'],
                $_POST['station_id']
            ]);
            $message = 'Fire station updated successfully!';
        } catch(PDOException $e) {
            $error = 'Failed to update station';
        }
    } elseif ($_POST['action'] === 'delete' && isset($_POST['station_id']) && hasRole('admin')) {
        try {
            $stmt = $conn->prepare("DELETE FROM stations WHERE id = ?");
            $stmt->execute([$_POST['station_id']]);
            $message = 'Fire station deleted successfully!';
        } catch(PDOException $e) {
            $error = 'Failed to delete station. It may have associated equipment.';
        }
    }
}

// Get all stations
$stmt = $conn->query("SELECT s.*, COUNT(e.id) as equipment_count 
                      FROM stations s 
                      LEFT JOIN equipment e ON s.id = e.station_id AND e.status != 'retired'
                      GROUP BY s.id 
                      ORDER BY s.station_name");
$stations = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BFP - Fire Stations</title>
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
        .container { max-width: 1200px; margin: 30px auto; padding: 0 20px; }
        .section { background: white; padding: 25px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); margin-bottom: 20px; }
        .section h2 { margin-bottom: 20px; color: #333; font-size: 20px; }
        .alert { padding: 15px; border-radius: 5px; margin-bottom: 20px; }
        .alert-success { background: #e8f5e9; color: #2e7d32; }
        .alert-error { background: #ffebee; color: #c62828; }
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px; margin-bottom: 15px; }
        .form-group { display: flex; flex-direction: column; }
        .form-group label { margin-bottom: 5px; color: #555; font-weight: 500; }
        .form-group input, .form-group textarea { padding: 10px; border: 1px solid #ddd; border-radius: 5px; font-size: 14px; }
        .form-group textarea { resize: vertical; min-height: 80px; }
        .btn { padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; font-size: 14px; font-weight: 500; transition: background 0.3s; }
        .btn-primary { background: #d32f2f; color: white; }
        .btn-primary:hover { background: #b71c1c; }
        .btn-secondary { background: #2196f3; color: white; }
        .btn-secondary:hover { background: #1976d2; }
        .btn-danger { background: #f44336; color: white; padding: 6px 12px; font-size: 12px; }
        .btn-danger:hover { background: #d32f2f; }
        .btn-small { padding: 6px 12px; font-size: 12px; }
        .stations-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(350px, 1fr)); gap: 20px; }
        .station-card { background: white; border: 1px solid #e0e0e0; border-radius: 10px; padding: 20px; transition: box-shadow 0.3s; }
        .station-card:hover { box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
        .station-card h3 { color: #d32f2f; margin-bottom: 15px; font-size: 18px; }
        .station-info { margin-bottom: 10px; color: #555; }
        .station-info strong { color: #333; }
        .station-stats { display: flex; gap: 15px; margin: 15px 0; padding-top: 15px; border-top: 1px solid #e0e0e0; }
        .stat-item { flex: 1; text-align: center; }
        .stat-item .number { font-size: 24px; font-weight: bold; color: #d32f2f; }
        .stat-item .label { font-size: 12px; color: #666; }
        .action-buttons { display: flex; gap: 10px; margin-top: 15px; }
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; }
        .modal-content { background: white; margin: 50px auto; padding: 30px; border-radius: 10px; max-width: 600px; position: relative; max-height: 80vh; overflow-y: auto; }
        .modal-close { position: absolute; top: 10px; right: 15px; font-size: 28px; cursor: pointer; color: #999; }
        .modal-close:hover { color: #333; }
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
        <a href="stations.php" class="active">Fire Stations</a>
        <a href="equipment.php">Equipment</a>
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
        
        <?php if (hasRole('admin') || hasRole('officer')): ?>
        <div class="section">
            <button class="btn btn-primary" onclick="openAddModal()">➕ Add New Fire Station</button>
        </div>
        <?php endif; ?>
        
        <div class="section">
            <h2>Fire Stations (<?php echo count($stations); ?>)</h2>
            <?php if (empty($stations)): ?>
                <p style="color: #999; text-align: center; padding: 40px;">No fire stations registered yet.</p>
            <?php else: ?>
                <div class="stations-grid">
                    <?php foreach ($stations as $station): ?>
                    <div class="station-card">
                        <h3>🚒 <?php echo sanitize($station['station_name']); ?></h3>
                        <div class="station-info">
                            <strong>📍 Address:</strong><br>
                            <?php echo sanitize($station['address']); ?>
                        </div>
                        <div class="station-info">
                            <strong>📞 Contact:</strong> <?php echo sanitize($station['contact_number']); ?>
                        </div>
                        <div class="station-stats">
                            <div class="stat-item">
                                <div class="number"><?php echo $station['personnel_count']; ?></div>
                                <div class="label">Personnel</div>
                            </div>
                            <div class="stat-item">
                                <div class="number"><?php echo $station['equipment_count']; ?></div>
                                <div class="label">Equipment</div>
                            </div>
                        </div>
                        <?php if (hasRole('admin') || hasRole('officer')): ?>
                        <div class="action-buttons">
                            <button class="btn btn-secondary btn-small" onclick='editStation(<?php echo json_encode($station); ?>)'>Edit</button>
                            <?php if (hasRole('admin')): ?>
                            <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this station? This cannot be undone.');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="station_id" value="<?php echo $station['id']; ?>">
                                <button type="submit" class="btn btn-danger btn-small">Delete</button>
                            </form>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Add/Edit Modal -->
    <div id="stationModal" class="modal">
        <div class="modal-content">
            <span class="modal-close" onclick="closeModal()">&times;</span>
            <h2 style="margin-bottom: 20px;" id="modalTitle">Add Fire Station</h2>
            <form method="POST" id="stationForm">
                <input type="hidden" name="action" id="formAction" value="add">
                <input type="hidden" name="station_id" id="station_id">
                
                <div class="form-group">
                    <label for="station_name">Station Name *</label>
                    <input type="text" id="station_name" name="station_name" required>
                </div>
                
                <div class="form-group">
                    <label for="address">Address *</label>
                    <textarea id="address" name="address" required></textarea>
                </div>
                
                <div class="form-grid">
                    <div class="form-group">
                        <label for="contact_number">Contact Number *</label>
                        <input type="text" id="contact_number" name="contact_number" required>
                    </div>
                    <div class="form-group">
                        <label for="personnel_count">Personnel Count *</label>
                        <input type="number" id="personnel_count" name="personnel_count" min="0" value="0" required>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary" id="submitBtn">Add Station</button>
            </form>
        </div>
    </div>
    
    <script>
        function openAddModal() {
            document.getElementById('modalTitle').textContent = 'Add Fire Station';
            document.getElementById('formAction').value = 'add';
            document.getElementById('submitBtn').textContent = 'Add Station';
            document.getElementById('stationForm').reset();
            document.getElementById('stationModal').style.display = 'block';
        }
        
        function editStation(station) {
            document.getElementById('modalTitle').textContent = 'Edit Fire Station';
            document.getElementById('formAction').value = 'update';
            document.getElementById('submitBtn').textContent = 'Update Station';
            document.getElementById('station_id').value = station.id;
            document.getElementById('station_name').value = station.station_name;
            document.getElementById('address').value = station.address;
            document.getElementById('contact_number').value = station.contact_number;
            document.getElementById('personnel_count').value = station.personnel_count;
            document.getElementById('stationModal').style.display = 'block';
        }
        
        function closeModal() {
            document.getElementById('stationModal').style.display = 'none';
        }
        
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = 'none';
            }
        }
    </script>
</body>
</html>