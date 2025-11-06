<?php
// dashboard.php
require_once 'config.php';
requireLogin();

$conn = getDBConnection();

// Get statistics
$stats = [
    'total_incidents' => 0,
    'active_incidents' => 0,
    'total_stations' => 0,
    'total_equipment' => 0
];

try {
    $stmt = $conn->query("SELECT COUNT(*) as count FROM incidents");
    $stats['total_incidents'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    $stmt = $conn->query("SELECT COUNT(*) as count FROM incidents WHERE status IN ('reported', 'responding')");
    $stats['active_incidents'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    $stmt = $conn->query("SELECT COUNT(*) as count FROM stations");
    $stats['total_stations'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    $stmt = $conn->query("SELECT COUNT(*) as count FROM equipment WHERE status = 'available'");
    $stats['total_equipment'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Get recent incidents
    $stmt = $conn->query("SELECT i.*, u.full_name FROM incidents i 
                          LEFT JOIN users u ON i.reported_by = u.id 
                          ORDER BY i.created_at DESC LIMIT 5");
    $recent_incidents = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $error = "Database error occurred";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BFP Dashboard</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f5f5;
        }
        .header {
            background: #d32f2f;
            color: white;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .header h1 {
            font-size: 24px;
        }
        .user-info {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        .logout-btn {
            background: rgba(255,255,255,0.2);
            color: white;
            padding: 8px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        .logout-btn:hover {
            background: rgba(255,255,255,0.3);
        }
        .container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .stat-card h3 {
            color: #666;
            font-size: 14px;
            margin-bottom: 10px;
            text-transform: uppercase;
        }
        .stat-card .number {
            font-size: 36px;
            font-weight: bold;
            color: #333;
        }
        .stat-card.red { border-left: 4px solid #d32f2f; }
        .stat-card.orange { border-left: 4px solid #ff9800; }
        .stat-card.blue { border-left: 4px solid #2196f3; }
        .stat-card.green { border-left: 4px solid #4caf50; }
        .section {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .section h2 {
            margin-bottom: 20px;
            color: #333;
            font-size: 20px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        th {
            background: #f9f9f9;
            font-weight: 600;
            color: #555;
        }
        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }
        .status-reported { background: #ffebee; color: #c62828; }
        .status-responding { background: #fff3e0; color: #e65100; }
        .status-resolved { background: #e8f5e9; color: #2e7d32; }
        .status-closed { background: #e0e0e0; color: #424242; }
        .nav-menu {
            background: white;
            padding: 15px 30px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
            margin-bottom: 20px;
        }
        .nav-menu a {
            color: #333;
            text-decoration: none;
            padding: 10px 15px;
            margin-right: 10px;
            border-radius: 5px;
            transition: background 0.3s;
        }
        .nav-menu a:hover {
            background: #f5f5f5;
        }
        .nav-menu a.active {
            background: #d32f2f;
            color: white;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>🔥 BFP Management System</h1>
        <div class="user-info">
            <span><?php echo sanitize($_SESSION['full_name']); ?> (<?php echo sanitize($_SESSION['role']); ?>)</span>
            <a href="logout.php" class="logout-btn">Logout</a>
        </div>
    </div>
    
    <div class="nav-menu">
        <a href="dashboard.php" class="active">Dashboard</a>
        <a href="incidents.php">Incidents</a>
        <a href="stations.php">Fire Stations</a>
        <a href="equipment.php">Equipment</a>
        <?php if (hasRole('admin')): ?>
            <a href="users.php">Users</a>
        <?php endif; ?>
    </div>
    
    <div class="container">
        <div class="stats-grid">
            <div class="stat-card red">
                <h3>Total Incidents</h3>
                <div class="number"><?php echo $stats['total_incidents']; ?></div>
            </div>
            <div class="stat-card orange">
                <h3>Active Incidents</h3>
                <div class="number"><?php echo $stats['active_incidents']; ?></div>
            </div>
            <div class="stat-card blue">
                <h3>Fire Stations</h3>
                <div class="number"><?php echo $stats['total_stations']; ?></div>
            </div>
            <div class="stat-card green">
                <h3>Available Equipment</h3>
                <div class="number"><?php echo $stats['total_equipment']; ?></div>
            </div>
        </div>
        
        <div class="section">
            <h2>Recent Incidents</h2>
            <?php if (empty($recent_incidents)): ?>
                <p style="color: #999;">No incidents recorded yet.</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Incident #</th>
                            <th>Location</th>
                            <th>Type</th>
                            <th>Severity</th>
                            <th>Status</th>
                            <th>Reported By</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_incidents as $incident): ?>
                        <tr>
                            <td><?php echo sanitize($incident['incident_number']); ?></td>
                            <td><?php echo sanitize($incident['location']); ?></td>
                            <td><?php echo sanitize($incident['incident_type']); ?></td>
                            <td><strong><?php echo strtoupper($incident['severity']); ?></strong></td>
                            <td><span class="status-badge status-<?php echo $incident['status']; ?>">
                                <?php echo ucfirst($incident['status']); ?>
                            </span></td>
                            <td><?php echo sanitize($incident['full_name'] ?? 'N/A'); ?></td>
                            <td><?php echo date('M d, Y', strtotime($incident['date_occurred'])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>