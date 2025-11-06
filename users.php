<?php
// users.php
require_once 'config.php';
requireLogin();

// Only admin can access this page
if (!hasRole('admin')) {
    header('Location: dashboard.php');
    exit();
}

$conn = getDBConnection();
$message = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add') {
        try {
            // Check if username or email already exists
            $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$_POST['username'], $_POST['email']]);
            if ($stmt->fetch()) {
                $error = 'Username or email already exists';
            } else {
                $hashedPassword = password_hash($_POST['password'], PASSWORD_DEFAULT);
                $stmt = $conn->prepare("INSERT INTO users (username, password, full_name, email, role) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([
                    $_POST['username'],
                    $hashedPassword,
                    $_POST['full_name'],
                    $_POST['email'],
                    $_POST['role']
                ]);
                $message = 'User added successfully!';
            }
        } catch(PDOException $e) {
            $error = 'Failed to add user: ' . $e->getMessage();
        }
    } elseif ($_POST['action'] === 'update' && isset($_POST['user_id'])) {
        try {
            if (!empty($_POST['password'])) {
                $hashedPassword = password_hash($_POST['password'], PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE users SET username = ?, password = ?, full_name = ?, email = ?, role = ? WHERE id = ?");
                $stmt->execute([
                    $_POST['username'],
                    $hashedPassword,
                    $_POST['full_name'],
                    $_POST['email'],
                    $_POST['role'],
                    $_POST['user_id']
                ]);
            } else {
                $stmt = $conn->prepare("UPDATE users SET username = ?, full_name = ?, email = ?, role = ? WHERE id = ?");
                $stmt->execute([
                    $_POST['username'],
                    $_POST['full_name'],
                    $_POST['email'],
                    $_POST['role'],
                    $_POST['user_id']
                ]);
            }
            $message = 'User updated successfully!';
        } catch(PDOException $e) {
            $error = 'Failed to update user';
        }
    } elseif ($_POST['action'] === 'delete' && isset($_POST['user_id'])) {
        // Prevent deleting own account
        if ($_POST['user_id'] == $_SESSION['user_id']) {
            $error = 'You cannot delete your own account';
        } else {
            try {
                $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
                $stmt->execute([$_POST['user_id']]);
                $message = 'User deleted successfully!';
            } catch(PDOException $e) {
                $error = 'Failed to delete user. They may have associated records.';
            }
        }
    }
}

// Get all users
$stmt = $conn->query("SELECT id, username, full_name, email, role, created_at FROM users ORDER BY created_at DESC");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Count by role
$roleCounts = ['admin' => 0, 'officer' => 0, 'staff' => 0];
foreach ($users as $user) {
    $roleCounts[$user['role']]++;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BFP - User Management</title>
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
        .stat-card.red { border-left-color: #d32f2f; }
        .stat-card.blue { border-left-color: #2196f3; }
        .stat-card.green { border-left-color: #4caf50; }
        .stat-card h3 { font-size: 14px; color: #666; margin-bottom: 8px; text-transform: uppercase; }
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
        .role-badge { display: inline-block; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 500; }
        .role-admin { background: #ffebee; color: #c62828; }
        .role-officer { background: #e3f2fd; color: #1565c0; }
        .role-staff { background: #e8f5e9; color: #2e7d32; }
        .action-buttons { display: flex; gap: 10px; }
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; }
        .modal-content { background: white; margin: 50px auto; padding: 30px; border-radius: 10px; max-width: 600px; position: relative; max-height: 80vh; overflow-y: auto; }
        .modal-close { position: absolute; top: 10px; right: 15px; font-size: 28px; cursor: pointer; color: #999; }
        .modal-close:hover { color: #333; }
        .info-note { background: #e3f2fd; padding: 10px; border-radius: 5px; font-size: 13px; color: #1565c0; margin-bottom: 15px; }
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
        <a href="equipment.php">Equipment</a>
        <a href="users.php" class="active">Users</a>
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
                <div class="stat-card red">
                    <h3>Administrators</h3>
                    <div class="number"><?php echo $roleCounts['admin']; ?></div>
                </div>
                <div class="stat-card blue">
                    <h3>Officers</h3>
                    <div class="number"><?php echo $roleCounts['officer']; ?></div>
                </div>
                <div class="stat-card green">
                    <h3>Staff</h3>
                    <div class="number"><?php echo $roleCounts['staff']; ?></div>
                </div>
            </div>
        </div>
        
        <div class="section">
            <button class="btn btn-primary" onclick="openAddModal()">➕ Add New User</button>
        </div>
        
        <div class="section">
            <h2>All Users (<?php echo count($users); ?>)</h2>
            <table>
                <thead>
                    <tr>
                        <th>Username</th>
                        <th>Full Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Created Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                    <tr>
                        <td><strong><?php echo sanitize($user['username']); ?></strong></td>
                        <td><?php echo sanitize($user['full_name']); ?></td>
                        <td><?php echo sanitize($user['email']); ?></td>
                        <td><span class="role-badge role-<?php echo $user['role']; ?>">
                            <?php echo ucfirst($user['role']); ?>
                        </span></td>
                        <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                        <td>
                            <div class="action-buttons">
                                <button class="btn btn-secondary btn-small" onclick='editUser(<?php echo json_encode($user); ?>)'>Edit</button>
                                <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this user? This cannot be undone.');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                    <button type="submit" class="btn btn-danger btn-small">Delete</button>
                                </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Add/Edit Modal -->
    <div id="userModal" class="modal">
        <div class="modal-content">
            <span class="modal-close" onclick="closeModal()">&times;</span>
            <h2 style="margin-bottom: 20px;" id="modalTitle">Add User</h2>
            <form method="POST" id="userForm">
                <input type="hidden" name="action" id="formAction" value="add">
                <input type="hidden" name="user_id" id="user_id">
                
                <div class="form-grid">
                    <div class="form-group">
                        <label for="username">Username *</label>
                        <input type="text" id="username" name="username" required>
                    </div>
                    <div class="form-group">
                        <label for="full_name">Full Name *</label>
                        <input type="text" id="full_name" name="full_name" required>
                    </div>
                </div>
                
                <div class="form-grid">
                    <div class="form-group">
                        <label for="email">Email *</label>
                        <input type="email" id="email" name="email" required>
                    </div>
                    <div class="form-group">
                        <label for="role">Role *</label>
                        <select id="role" name="role" required>
                            <option value="staff">Staff</option>
                            <option value="officer">Officer</option>
                            <option value="admin">Administrator</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="password" id="passwordLabel">Password *</label>
                    <input type="password" id="password" name="password" minlength="6">
                    <div class="info-note" id="passwordNote" style="display: none; margin-top: 5px;">
                        Leave blank to keep current password
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary" id="submitBtn">Add User</button>
            </form>
        </div>
    </div>
    
    <script>
        function openAddModal() {
            document.getElementById('modalTitle').textContent = 'Add User';
            document.getElementById('formAction').value = 'add';
            document.getElementById('submitBtn').textContent = 'Add User';
            document.getElementById('password').required = true;
            document.getElementById('passwordLabel').textContent = 'Password *';
            document.getElementById('passwordNote').style.display = 'none';
            document.getElementById('userForm').reset();
            document.getElementById('userModal').style.display = 'block';
        }
        
        function editUser(user) {
            document.getElementById('modalTitle').textContent = 'Edit User';
            document.getElementById('formAction').value = 'update';
            document.getElementById('submitBtn').textContent = 'Update User';
            document.getElementById('user_id').value = user.id;
            document.getElementById('username').value = user.username;
            document.getElementById('full_name').value = user.full_name;
            document.getElementById('email').value = user.email;
            document.getElementById('role').value = user.role;
            document.getElementById('password').value = '';
            document.getElementById('password').required = false;
            document.getElementById('passwordLabel').textContent = 'Password';
            document.getElementById('passwordNote').style.display = 'block';
            document.getElementById('userModal').style.display = 'block';
        }
        
        function closeModal() {
            document.getElementById('userModal').style.display = 'none';
        }
        
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = 'none';
            }
        }
    </script>
</body>
</html>