<?php
// incidents.php
require_once 'config.php';
requireLogin();

$conn = getDBConnection();
$message = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add') {
        try {
            $incident_number = 'INC-' . date('Ymd') . '-' . rand(1000, 9999);
            $stmt = $conn->prepare("INSERT INTO incidents (incident_number, location, incident_type, severity, date_occurred, description, status, reported_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $incident_number,
                $_POST['location'],
                $_POST['incident_type'],
                $_POST['severity'],
                $_POST['date_occurred'],
                $_POST['description'],
                'reported',
                $_SESSION['user_id']
            ]);
            $message = 'Incident reported successfully!';
        } catch(PDOException $e) {
            $error = 'Failed to add incident: ' . $e->getMessage();
        }
    } elseif ($_POST['action'] === 'update_status' && isset($_POST['incident_id'])) {
        try {
            $stmt = $conn->prepare("UPDATE incidents SET status = ? WHERE id = ?");
            $stmt->execute([$_POST['status'], $_POST['incident_id']]);
            $message = 'Incident status updated!';
        } catch(PDOException $e) {
            $error = 'Failed to update status';
        }
    } elseif ($_POST['action'] === 'delete' && isset($_POST['incident_id']) && hasRole('admin')) {
        try {
            $stmt = $conn->prepare("DELETE FROM incidents WHERE id = ?");
            $stmt->execute([$_POST['incident_id']]);
            $message = 'Incident deleted successfully!';
        } catch(PDOException $e) {
            $error = 'Failed to delete incident';
        }
    }
}

// Get all incidents
$stmt = $conn->query("SELECT i.*, u.full_name FROM incidents i 
                      LEFT JOIN users u ON i.reported_by = u.id 
                      ORDER BY i.date_occurred DESC");
$incidents = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BFP - Incidents Management</title>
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
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px; margin-bottom: 15px; }
        .form-group { display: flex; flex-direction: column; }
        .form-group label { margin-bottom: 5px; color: #555; font-weight: 500; }
        .form-group input, .form-group select, .form-group textarea { padding: 10px; border: 1px solid #ddd; border-radius: 5px; font-size: 14px; }
        .form-group textarea { resize: vertical; min-height: 80px; }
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
        .status-reported { background: #ffebee; color: #c62828; }
        .status-responding { background: #fff3e0; color: #e65100; }
        .status-resolved { background: #e8f5e9; color: #2e7d32; }
        .status-closed { background: #e0e0e0; color: #424242; }
        .severity-minor { color: #4caf50; }
        .severity-moderate { color: #ff9800; }
        .severity-major { color: #ff5722; }
        .severity-critical { color: #d32f2f; }
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; }
        .modal-content { background: white; margin: 50px auto; padding: 30px; border-radius: 10px; max-width: 600px; position: relative; }
        .modal-close { position: absolute; top: 10px; right: 15px; font-size: 28px; cursor: pointer; color: #999; }
        .modal-close:hover { color: #333; }
        .action-buttons { display: flex; gap: 10px; }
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
        <a href="incidents.php" class="active">Incidents</a>
        <a href="stations.php">Fire Stations</a>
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
        
        <div class="section">
            <h2>Report New Incident</h2>
            <form method="POST" action="">
                <input type="hidden" name="action" value="add">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="location">Location *</label>
                        <input type="text" id="location" name="location" required>
                    </div>
                    <div class="form-group">
                        <label for="incident_type">Incident Type *</label>
                        <select id="incident_type" name="incident_type" required>
                            <option value="">Select Type</option>
                            <option value="Building Fire">Building Fire</option>
                            <option value="Vehicle Fire">Vehicle Fire</option>
                            <option value="Forest Fire">Forest Fire</option>
                            <option value="Electrical Fire">Electrical Fire</option>
                            <option value="Gas Leak">Gas Leak</option>
                            <option value="Rescue Operation">Rescue Operation</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="severity">Severity *</label>
                        <select id="severity" name="severity" required>
                            <option value="">Select Severity</option>
                            <option value="minor">Minor</option>
                            <option value="moderate">Moderate</option>
                            <option value="major">Major</option>
                            <option value="critical">Critical</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="date_occurred">Date & Time Occurred *</label>
                        <input type="datetime-local" id="date_occurred" name="date_occurred" required>
                    </div>
                </div>
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" placeholder="Provide details about the incident..."></textarea>
                </div>
                <button type="submit" class="btn btn-primary">Report Incident</button>
            </form>
        </div>
        
        <div class="section">
            <h2>All Incidents (<?php echo count($incidents); ?>)</h2>
            <table>
                <thead>
                    <tr>
                        <th>Incident #</th>
                        <th>Location</th>
                        <th>Type</th>
                        <th>Severity</th>
                        <th>Status</th>
                        <th>Date Occurred</th>
                        <th>Reported By</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($incidents)): ?>
                        <tr><td colspan="8" style="text-align: center; color: #999;">No incidents recorded</td></tr>
                    <?php else: ?>
                        <?php foreach ($incidents as $incident): ?>
                        <tr>
                            <td><strong><?php echo sanitize($incident['incident_number']); ?></strong></td>
                            <td><?php echo sanitize($incident['location']); ?></td>
                            <td><?php echo sanitize($incident['incident_type']); ?></td>
                            <td><strong class="severity-<?php echo $incident['severity']; ?>">
                                <?php echo strtoupper($incident['severity']); ?>
                            </strong></td>
                            <td>
                                <span class="status-badge status-<?php echo $incident['status']; ?>">
                                    <?php echo ucfirst($incident['status']); ?>
                                </span>
                            </td>
                            <td><?php echo date('M d, Y H:i', strtotime($incident['date_occurred'])); ?></td>
                            <td><?php echo sanitize($incident['full_name'] ?? 'N/A'); ?></td>
                            <td>
                                <div class="action-buttons">
                                    <button class="btn btn-secondary btn-small" onclick="viewIncident(<?php echo htmlspecialchars(json_encode($incident)); ?>)">View</button>
                                    <?php if (hasRole('admin') || hasRole('officer')): ?>
                                        <button class="btn btn-primary btn-small" onclick="updateStatus(<?php echo $incident['id']; ?>, '<?php echo $incident['status']; ?>')">Update</button>
                                    <?php endif; ?>
                                    <?php if (hasRole('admin')): ?>
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this incident?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="incident_id" value="<?php echo $incident['id']; ?>">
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
    
    <!-- View Modal -->
    <div id="viewModal" class="modal">
        <div class="modal-content">
            <span class="modal-close" onclick="closeModal('viewModal')">&times;</span>
            <h2 style="margin-bottom: 20px;">Incident Details</h2>
            <div id="incidentDetails"></div>
        </div>
    </div>
    
    <!-- Update Status Modal -->
    <div id="updateModal" class="modal">
        <div class="modal-content">
            <span class="modal-close" onclick="closeModal('updateModal')">&times;</span>
            <h2 style="margin-bottom: 20px;">Update Incident Status</h2>
            <form method="POST">
                <input type="hidden" name="action" value="update_status">
                <input type="hidden" name="incident_id" id="update_incident_id">
                <div class="form-group">
                    <label for="update_status">New Status</label>
                    <select id="update_status" name="status" required>
                        <option value="reported">Reported</option>
                        <option value="responding">Responding</option>
                        <option value="resolved">Resolved</option>
                        <option value="closed">Closed</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">Update Status</button>
            </form>
        </div>
    </div>
    
    <script>
        function viewIncident(incident) {
            const details = `
                <p><strong>Incident Number:</strong> ${incident.incident_number}</p>
                <p><strong>Location:</strong> ${incident.location}</p>
                <p><strong>Type:</strong> ${incident.incident_type}</p>
                <p><strong>Severity:</strong> <span class="severity-${incident.severity}">${incident.severity.toUpperCase()}</span></p>
                <p><strong>Status:</strong> <span class="status-badge status-${incident.status}">${incident.status}</span></p>
                <p><strong>Date Occurred:</strong> ${new Date(incident.date_occurred).toLocaleString()}</p>
                <p><strong>Reported By:</strong> ${incident.full_name || 'N/A'}</p>
                <p><strong>Description:</strong><br>${incident.description || 'No description provided'}</p>
            `;
            document.getElementById('incidentDetails').innerHTML = details;
            document.getElementById('viewModal').style.display = 'block';
        }
        
        function updateStatus(id, currentStatus) {
            document.getElementById('update_incident_id').value = id;
            document.getElementById('update_status').value = currentStatus;
            document.getElementById('updateModal').style.display = 'block';
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }
        
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = 'none';
            }
        }
    </script>
</body>
</html>