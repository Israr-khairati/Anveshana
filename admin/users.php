<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

// Authentication check (uncomment when ready)
// if (!isset($_SESSION['email']) || $_SESSION['email'] !== 'admin') {
//     header('Location: login.php');
//     exit();
// }

include_once '../config/db.php';

// Verify and create avatar column if it doesn't exist
$check_column = $conn->query("SHOW COLUMNS FROM users LIKE 'avatar'");
if ($check_column->num_rows == 0) {
    $conn->query("ALTER TABLE users ADD COLUMN avatar VARCHAR(255) DEFAULT NULL");
    error_log("Added avatar column to users table");
}

// Check if created_at column exists
$check_created = $conn->query("SHOW COLUMNS FROM users LIKE 'created_at'");
if ($check_created->num_rows == 0) {
    $conn->query("ALTER TABLE users ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP");
    error_log("Added created_at column to users table");
}

// Check if updated_at column exists
$check_updated = $conn->query("SHOW COLUMNS FROM users LIKE 'updated_at'");
if ($check_updated->num_rows == 0) {
    $conn->query("ALTER TABLE users ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP");
    error_log("Added updated_at column to users table");
}

$message = '';
$message_type = '';

// Handle user update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update') {
    $user_id = intval($_POST['user_id']);
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $mobile = trim($_POST['mobile'] ?? '');

    if (empty($name) || empty($email)) {
        $message = "Name and email are required.";
        $message_type = "error";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Invalid email format.";
        $message_type = "error";
    } else {
        // Handle avatar upload
        $avatar_path = null;
        $update_avatar = false;

        if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
            $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];

            if ($_FILES['avatar']['size'] > 2000000) {
                $message = "Avatar file size must be less than 2MB.";
                $message_type = "error";
            } elseif (!in_array($_FILES['avatar']['type'], $allowed_types)) {
                $message = "Only JPEG, PNG, or GIF files are allowed.";
                $message_type = "error";
            } else {
                $ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
                if (!in_array($ext, $allowed_extensions)) {
                    $message = "Invalid file extension.";
                    $message_type = "error";
                } else {
                    $target_dir = 'images/avatars/';
                    if (!is_dir($target_dir)) {
                        mkdir($target_dir, 0755, true);
                    }

                    $new_filename = 'user_' . $user_id . '_' . time() . '.' . $ext;
                    $target_file = $target_dir . $new_filename;

                    if (move_uploaded_file($_FILES['avatar']['tmp_name'], $target_file)) {
                        $avatar_path = $target_file;
                        $update_avatar = true;

                        // Delete old avatar
                        $old_avatar_stmt = $conn->prepare("SELECT avatar FROM users WHERE id = ?");
                        $old_avatar_stmt->bind_param("i", $user_id);
                        $old_avatar_stmt->execute();
                        $old_avatar_stmt->bind_result($old_avatar);
                        if ($old_avatar_stmt->fetch() && $old_avatar && file_exists($old_avatar)) {
                            unlink($old_avatar);
                            error_log("Deleted old avatar: " . $old_avatar);
                        }
                        $old_avatar_stmt->close();
                    } else {
                        $message = "Failed to upload avatar.";
                        $message_type = "error";
                    }
                }
            }
        }

        if (!$message) {
            // Update user
            if ($update_avatar) {
                $stmt = $conn->prepare("UPDATE users SET name = ?, email = ?, mobile = ?, avatar = ?, updated_at = NOW() WHERE id = ?");
                $stmt->bind_param("ssssi", $name, $email, $mobile, $avatar_path, $user_id);
            } else {
                $stmt = $conn->prepare("UPDATE users SET name = ?, email = ?, mobile = ?, updated_at = NOW() WHERE id = ?");
                $stmt->bind_param("sssi", $name, $email, $mobile, $user_id);
            }

            if ($stmt->execute()) {
                $message = "User updated successfully!";
                $message_type = "success";
                error_log("User updated: " . $user_id);
            } else {
                $message = "Failed to update user: " . $stmt->error;
                $message_type = "error";
            }
            $stmt->close();
        }
    }
}

// Handle delete
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $id = intval($_GET['id']);

    // Get avatar path before deletion
    $avatar_stmt = $conn->prepare("SELECT avatar FROM users WHERE id = ?");
    $avatar_stmt->bind_param("i", $id);
    $avatar_stmt->execute();
    $avatar_stmt->bind_result($avatar_path);
    if ($avatar_stmt->fetch() && $avatar_path && file_exists($avatar_path)) {
        unlink($avatar_path); // Delete avatar file
        error_log("Deleted avatar file: " . $avatar_path);
    }
    $avatar_stmt->close();

    // Delete user
    $delete_stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
    $delete_stmt->bind_param("i", $id);
    if ($delete_stmt->execute()) {
        header('Location: users.php?success=deleted');
        exit();
    }
    $delete_stmt->close();
}

// Function to get proper avatar URL
function getAvatarUrl($avatar_path) {
    error_log("getAvatarUrl: Input avatar_path = " . $avatar_path);
    if (empty($avatar_path)) {
        error_log("getAvatarUrl: avatar_path is empty, returning null.");
        return null;
    }

    // Check if file exists relative to current directory
    if (file_exists($avatar_path)) {
        return $avatar_path;
    }

    // Check if file exists凌晨
    $parent_path = '../' . $avatar_path;
    if (file_exists($parent_path)) {
        return $parent_path;
    }

    // Check absolute path from document root
    $doc_root_path = $_SERVER['DOCUMENT_ROOT'] . '/' . ltrim($avatar_path, '/');
    if (file_exists($doc_root_path)) {
        return $avatar_path;
    }

    error_log("getAvatarUrl: No valid path found, returning null.");
    return null;
}

// Add a check for external URLs (like Google avatars)
function isExternalUrl($url) {
    return filter_var($url, FILTER_VALIDATE_URL) && (str_starts_with($url, 'http://') || str_starts_with($url, 'https://'));
}

// Handle search query
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';
$where_clause = '';
$params = [];
$types = '';

if (!empty($search_query)) {
    $search_terms = '%' . $conn->real_escape_string($search_query) . '%';
    $where_clause = "WHERE name LIKE ? OR email LIKE ? OR mobile LIKE ?";
    $params = [$search_terms, $search_terms, $search_terms];
    $types = 'sss';
}

// Fetch all users with proper avatar handling
$users = [];
$sql = "SELECT id, name, email, mobile, avatar, created_at FROM users $where_clause ORDER BY id DESC";
$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
if ($result) {
    while ($row = $result->fetch_assoc()) {
        // Process avatar URL
        if (isExternalUrl($row['avatar'])) {
            $row['avatar_url'] = $row['avatar']; // Use directly if it's an external URL
            error_log("getAvatarUrl: External URL detected: " . $row['avatar_url']);
        } else {
            $row['avatar_url'] = getAvatarUrl($row['avatar']);
        }
        $row['has_avatar'] = !empty($row['avatar_url']);
        $users[] = $row;
    }
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users | Anveshana</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;,500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <style>
        :root {
            --primary: #ff6b6b;
            --secondary: #5f27cd;
            --danger: #ffb400;
            --warning: #48dbfb;
            --dark: #22223b;
            --light: #f8f7ff;
            --gray: #a1a1aa;
            --gray-dark: #575366;
            --success: #d1fae5;
            --error: #fee2e2;
        }

        body {
            background: linear-gradient(120deg, #f8fafc 0%, #e0c3fc 100%);
            min-height: 100vh;
            background-attachment: fixed;
            background-repeat: no-repeat;
            font-family: 'Poppins', sans-serif;
        }

        .admin-container {
            display: flex;
            min-height: 100vh;
        }

        .admin-sidebar {
            background: linear-gradient(135deg, var(--primary), var(--secondary) 80%);
            color: #fff;
            padding: 1.5rem;
            width: 250px;
            box-shadow: 2px 0 18px rgba(95,39,205,0.10);
            min-height: 100vh;
            transition: background 0.3s;
            position: fixed;
            left: 0;
            top: 0;
            z-index: 1000;
        }

        .sidebar-header {
            display: flex;
            align-items: center;
            margin-bottom: 2rem;
        }

        .logo {
            font-size: 1.5rem;
            font-weight: 600;
            color: #fff;
            display: flex;
            align-items: center;
        }

        .logo i {
            margin-right: 0.5rem;
            color: var(--secondary);
        }

        .sidebar-menu {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .sidebar-menu li {
            margin-bottom: 0.25rem;
        }

        .sidebar-menu a {
            text-decoration: none;
            color: #fff;
            display: flex;
            align-items: center;
            transition: color 0.3s;
            padding: 0.5rem 0;
            font-size: 1.08rem;
            font-weight: 500;
        }

        .sidebar-menu a i {
            margin-right: 0.75rem;
            font-size: 1.2rem;
        }

        .sidebar-menu a.active,
        .sidebar-menu a:active {
            color: var(--primary);
            background: #fff;
            border-radius: 8px;
            padding-left: 0.5rem;
        }

        .sidebar-menu a:hover {
            color: var(--primary);
            background: #fff;
            border-radius: 8px;
            padding-left: 0.5rem;
        }

        .active {
            color: var(--primary) !important;
            font-weight: 600;
        }

        .admin-main {
            flex: 1;
            margin-left: 250px;
            padding: 2rem 2.5rem;
        }

        .admin-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }

        .page-title h1 {
            font-size: 1.8rem;
            font-weight: 600;
            color: var(--dark);
        }

        .page-title p {
            color: var(--gray-dark);
            font-size: 0.9rem;
        }

        .alert {
            padding: 1rem;
            border-radius: 6px;
            margin-bottom: 1.5rem;
           指標
            font-weight: 500;
            letter-spacing: 0.01em;
        }

        .alert-success {
            background: var(--success);
            color: #065f46;
        }

        .alert-error {
            background: var(--error);
            color: #991b1b;
        }

        .search-container {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-top: 3.5rem; /* Added to move the search bar down */
        }

        .search-container input {
            width: 100%;
            max-width: 250px; /* Reduced max-width for compactness */
            padding: 0.6rem 1rem; /* Slightly smaller padding */
            border: 1.5px solid #a1a1aa;
            border-radius: 6px;
            font-family: 'Poppins', sans-serif;
            font-size: 0.95rem; /* Slightly smaller font size */
            background: rgba(255,255,255,0.7);
            transition: border 0.2s, box-shadow 0.2s;
            outline: none;
        }

        .search-container input:focus {
            border: 1.5px solid #ff6b6b;
            box-shadow: 0 0 0 2px rgba(255,107,107,0.2), 0 2px 8px rgba(44,62,80,0.08);
        }

        .search-container button {
            padding: 0.6rem 1.2rem; /* Slightly smaller padding */
            background: linear-gradient(90deg, #ff6b6b, #5f27cd);
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-family: 'Poppins', sans-serif;
            font-size: 0.95rem; /* Slightly smaller font size */
            font-weight: 500;
            transition: background 0.3s, transform 0.2s;
        }

        .search-container button:hover {
            background: linear-gradient(90deg, #5f27cd, #ff6b6b);
            transform: translateY(-2px);
        }

        .users-table {
            width: 100%;
            background: #fff;
            border-radius: 14px;
            box-shadow: 0 4px 24px rgba(44,62,80,0.10);
            border-collapse: separate;
            border-spacing: 0;
            overflow: hidden;
            margin-bottom: 2rem;
        }

        .users-table th, .users-table td {
            padding: 16px 14px;
            text-align: left;
            font-size: 1.05rem;
            vertical-align: middle;
        }

        .users-table th {
            background: linear-gradient(90deg, rgba(197, 205, 47, 1), rgba(39, 205, 175, 1) 90%);
            color: #fff;
            font-weight: 600;
            border: none;
        }

        .users-table tr:not(:last-child) {
            border-bottom: 1px solid #f0f0f0;
        }

        .users-table tr {
            transition: background 0.2s;
        }

        .users-table tr:hover {
            background: #f8f7ff;
        }

        .action-btns a {
            margin-right: 10px;
            color: #3498db;
            text-decoration: none;
            font-weight: 500;
        }

        .action-btns a.delete {
            color: #e74c3c;
        }

        .btn-view {
            background: linear-gradient(90deg, #5f27cd, #48dbfb);
            color: #fff;
        }

        .btn-view:hover {
            background: linear-gradient(90deg, #48dbfb, #5f27cd);
        }

        .btn-edit {
            background: linear-gradient(90deg, #ff6b6b, #ffb400);
            color: #fff;
        }

        .btn-edit:hover {
            background: linear-gradient(90deg, #ffb400, #ff6b6b);
        }

        .btn-delete {
            background: #e74c3c;
            color: #fff;
        }

        .btn-delete:hover {
            background: #c0392b;
        }

        body.modal-open {
            overflow: hidden;
        }

        .modal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            background: rgba(44,62,80,0.25);
            z-index: 1000;
            display: none;
            align-items: center;
            justify-content: center;
            animation: fadeInOverlay 0.2s;
        }

        .modal.show {
            display: flex;
        }

        @keyframes fadeInOverlay {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .user-details-card {
            background: #fff;
            border-radius: 18px;
            box-shadow: 0 8px 32px rgba(44,62,80,0.18);
            padding: 0 1.2rem 1.2rem 1.2rem;
            max-width: 350px;
            width: 100%;
            text-align: left;
            position: relative;
            overflow: hidden;
            animation: fadeInCard 0.35s;
        }

        @keyframes fadeInCard {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .user-details-header {
            background: linear-gradient(90deg, #ff6b6b, #5f27cd 90%);
            color: #fff;
            display: flex;
            align-items: center;
            padding: 1.1rem 1.2rem 0.7rem 1.2rem;
            margin: -1px -1.2rem 1.1rem -1.2rem;
            border-radius: 18px 18px 0 0;
            box-shadow: 0 2px 8px rgba(95,39,205,0.08);
        }

        .user-details-icon {
            background: #fff;
            color: #5f27cd;
            border-radius: 50%;
            width: 38px;
            height: 38px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            margin-right: 0.7rem;
            box-shadow: 0 2px 8px rgba(95,39,205,0.10);
        }

        .user-details-title {
            font-size: 1.18rem;
            font-weight: 600;
            color: #fff;
            letter-spacing: 0.01em;
        }

        .user-details-info {
            margin-top: 0.5rem;
        }

        .user-details-row {
            display: flex;
            align-items: flex-start;
            margin-bottom: 0.38rem;
            font-size: 1.01rem;
            color: #444;
        }

        .user-details-label {
            min-width: 110px;
            font-weight: 500;
            color: #5f27cd;
            display: flex;
            align-items: center;
            gap: 0.4em;
        }

        .user-details-row i {
            color: #ff6b6b;
            font-size: 1em;
            margin-right: 0.3em;
        }

        .close-modal-btn {
            position: absolute;
            top: 12px;
            right: 16px;
            background: none;
            border: none;
            color: #5f27cd;
            font-size: 1.5rem;
            cursor: pointer;
            z-index: 10;
            transition: color 0.2s;
        }

        .close-modal-btn:hover {
            color: #ff6b6b;
        }

        .form-group {
            margin-bottom: 1.7rem;
            position: relative;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: var(--dark);
            letter-spacing: 0.02em;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 0.85rem 1.1rem;
            border: 1.5px solid #a1a1aa;
            border-radius: 6px;
            font-family: 'Poppins', sans-serif;
            font-size: 1.05rem;
            background: rgba(255,255,255,0.7);
            transition: border 0.2s, box-shadow 0.2s;
            outline: none;
        }

        .form-group input:focus,
        .form-group select:focus {
            border: 1.5px solid #ff6b6b;
            box-shadow: 0 0 0 2px rgba(255,107,107,0.2), 0 2px 8px rgba(44,62,80,0.08);
        }

        .btn {
            padding: 0.85rem 2.2rem;
            background: linear-gradient(90deg, #ff6b6b, #5f27cd);
            color: white;
            border: none;
            border-radius: 50px;
            cursor: pointer;
            font-family: 'Poppins', sans-serif;
            font-size: 1.08rem;
            font-weight: 600;
            box-shadow: 0 4px 16px rgba(44,62,80,0.10);
            transition: background 0.3s, transform 0.2s;
            margin-top: 0.5rem;
        }

        .btn:hover {
            background: linear-gradient(90deg, #5f27cd, #ff6b6b);
            transform: translateY(-2px) scale(1.04);
        }

        @media (max-width: 768px) {
            .admin-container {
                flex-direction: column;
            }

            .admin-sidebar {
                width: 100%;
                position: relative;
                min-height: auto;
            }

            .admin-main {
                margin-left: 0;
                padding: 1.5rem;
            }

            .admin-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }

            .search-container {
                width: 100%;
                justify-content: flex-start;
            }

            .search-container input {
                max-width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <aside class="admin-sidebar">
            <div class="sidebar-header">
                <div class="logo">
                    <i class="fas fa-compass"></i>
                    <span>Anveshana</span>
                </div>
            </div>
            <ul class="sidebar-menu">
                <li><a href="admin.php"><i class="fas fa-tachometer-alt"></i><span>Dashboard</span></a></li>
                <li><a href="users.php" class="active"><i class="fas fa-users"></i><span>Users</span></a></li>
                <li><a href="bookings.php"><i class="fas fa-calendar-check"></i><span>Bookings</span></a></li>
                <li><a href="destination.php"><i class="fas fa-map-marked-alt"></i><span>Destinations</span></a></li>
                <li><a href="packages.php"><i class="fas fa-box"></i><span>Packages</span></a></li>
                <li><a href="travel_diaries_management.php"><i class="fas fa-video"></i><span>Travel Diaries</span></a></li>
                <!-- <li><a href="highlights.php"><i class="fas fa-lightbulb"></i><span>Highlights</span></a></li> -->
                <li><a href="feedback.php"><i class="fas fa-comment-alt"></i><span>Feedback</span></a></li>
                <!-- <li><a href="settings.php"><i class="fas fa-cog"></i><span>Settings</span></a></li> -->
                <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a></li>
            </ul>
        </aside>

        <main class="admin-main">
            <header class="admin-header">
                <div class="page-title">
                    <h1>Manage Users</h1>
                    <p>View, edit, and manage all users</p>
                </div>
            </header>
            <div class="search-container" style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1.5rem; margin-top: 1.2rem; gap: 1rem;">
                <form method="get" action="users.php" style="flex:1;">
                    <input type="text" name="search" id="searchInput" placeholder="Search by name, email, or mobile..." value="<?= htmlspecialchars($search_query) ?>">
                </form>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-<?= $message_type ?>">
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['success']) && $_GET['success'] === 'deleted'): ?>
                <div class="alert alert-success">User deleted successfully!</div>
            <?php endif; ?>

            <div style="overflow-x:auto;">
                <table class="users-table">
                    <thead>
                        <tr>
                            <th>S.No.</th>
                            <th>Avatar</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Mobile</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="usersTableBody">
                        <?php $i = 1; foreach ($users as $user): ?>
                        <tr data-id="<?= $user['id'] ?>">
                            <td><?= $i++ ?></td>
                            <td>
                                <?php if ($user['has_avatar']): ?>
                                    <img src="<?= htmlspecialchars($user['avatar_url']) ?>" alt="Avatar" 
                                         style="width:40px;height:40px;border-radius:50%;object-fit:cover;box-shadow:0 2px 8px rgba(44,62,80,0.10);"
                                         onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                    <div style="width:40px;height:40px;border-radius:50%;background:#eee;display:none;align-items:center;justify-content:center;color:#aaa;font-size:1.2em;box-shadow:0 2px 8px rgba(44,62,80,0.10);">
                                        <i class="fas fa-user"></i>
                                    </div>
                                <?php else: ?>
                                    <div style="width:40px;height:40px;border-radius:50%;background:#eee;display:flex;align-items:center;justify-content:center;color:#aaa;font-size:1.2em;box-shadow:0 2px 8px rgba(44,62,80,0.10);">
                                        <i class="fas fa-user"></i>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($user['name'] ?? 'N/A') ?></td>
                            <td><?= htmlspecialchars($user['email'] ?? 'N/A') ?></td>
                            <td><?= htmlspecialchars($user['mobile'] ?? 'N/A') ?></td>
                            <td><?= htmlspecialchars(date('M j, Y', strtotime($user['created_at'] ?? 'now'))) ?></td>
                            <td class="action-btns">
                                <a href="#" class="action-btns" onclick="viewUser(<?= $user['id'] ?>)">
                                    <i class="fas fa-eye"></i> View
                                </a>
                                <!-- <a href="#" class="action-btns" onclick="editUser(<?= $user['id'] ?>)">
                                    <i class="fas fa-edit"></i> Edit
                                </a> -->
                                <a href="users.php?action=delete&id=<?= $user['id'] ?>" class="delete" 
                                   onclick="return confirm('Are you sure you want to delete this user?');">
                                    <i class="fas fa-trash"></i> Delete
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($users)): ?>
                        <tr>
                            <td colspan="7" style="text-align:center;padding:2rem;color:#888;">
                                No users found.
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <!-- Edit User Modal -->
    <div id="editModal" class="modal">
        <div class="user-details-card">
            <button class="close-modal-btn" onclick="closeEditModal()" title="Close"><i class="fas fa-times"></i></button>
            <div class="user-details-header">
                <span class="user-details-icon"><i class="fas fa-user-edit"></i></span>
                <span class="user-details-title">Edit User</span>
            </div>
            <form method="post" enctype="multipart/form-data" id="editForm">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="user_id" id="edit_user_id">

                <div class="form-group">
                    <label for="edit_avatar">Avatar (Optional)</label>
                    <input type="file" id="edit_avatar" name="avatar" accept="image/jpeg,image/png,image/gif">
                    <div id="current_avatar" style="margin-top: 0.5rem;"></div>
                </div>

                <div class="form-group">
                    <label for="edit_name">Name *</label>
                    <input type="text" id="edit_name" name="name" required>
                </div>

                <div class="form-group">
                    <label for="edit_email">Email *</label>
                    <input type="email" id="edit_email" name="email" required>
                </div>

                <div class="form-group">
                    <label for="edit_mobile">Mobile</label>
                    <input type="tel" id="edit_mobile" name="mobile">
                </div>

                <div style="display: flex; gap: 1rem; justify-content: flex-end; margin-top: 1rem;">
                    <button type="button" class="btn" style="background: linear-gradient(90deg, #6c757d, #adb5bd);" onclick="closeEditModal()">Cancel</button>
                    <button type="submit" class="btn">Update User</button>
                </div>
            </form>
        </div>
    </div>

    <!-- View User Modal -->
    <div id="viewModal" class="modal">
        <div class="user-details-card">
            <button class="close-modal-btn" onclick="closeViewModal()" title="Close"><i class="fas fa-times"></i></button>
            <div class="user-details-header">
                <span class="user-details-icon"><i class="fas fa-user"></i></span>
                <span class="user-details-title">User Details</span>
            </div>
            <div class="user-details-info" id="viewContent">
                <!-- Content will be loaded here -->
            </div>
        </div>
    </div>

    <script>
        // Store user data for JavaScript access
        const users = <?= json_encode($users) ?>;

        // Client-side search function
        function filterUsers(searchTerm) {
            const tableBody = document.getElementById('usersTableBody');
            tableBody.innerHTML = '';
            
            const filteredUsers = users.filter(user => {
                const search = searchTerm.toLowerCase();
                return (user.name && user.name.toLowerCase().includes(search)) ||
                       (user.email && user.email.toLowerCase().includes(search)) ||
                       (user.mobile && user.mobile.toLowerCase().includes(search));
            });

            if (filteredUsers.length === 0) {
                tableBody.innerHTML = `
                    <tr>
                        <td colspan="7" style="text-align:center;padding:2rem;color:#888;">
                            No users found.
                        </td>
                    </tr>
                `;
                return;
            }

            filteredUsers.forEach((user, index) => {
                const avatarHtml = user.has_avatar 
                    ? `<img src="${user.avatar_url}" alt="Avatar" 
                            style="width:40px;height:40px;border-radius:50%;object-fit:cover;box-shadow:0 2px 8px rgba(44,62,80,0.10);"
                            onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                       <div style="width:40px;height:40px;border-radius:50%;background:#eee;display:none;align-items:center;justify-content:center;color:#aaa;font-size:1.2em;box-shadow:0 2px 8px rgba(44,62,80,0.10);">
                           <i class="fas fa-user"></i>
                       </div>`
                    : `<div style="width:40px;height:40px;border-radius:50%;background:#eee;display:flex;align-items:center;justify-content:center;color:#aaa;font-size:1.2em;box-shadow:0 2px 8px rgba(44,62,80,0.10);">
                           <i class="fas fa-user"></i>
                       </div>`;

                const row = `
                    <tr data-id="${user.id}">
                        <td>${index + 1}</td>
                        <td>${avatarHtml}</td>
                        <td>${user.name || 'N/A'}</td>
                        <td>${user.email || 'N/A'}</td>
                        <td>${user.mobile || 'N/A'}</td>
                        <td>${new Date(user.created_at).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })}</td>
                        <td class="action-btns">
                            <a href="#" class="action-btns" onclick="viewUser(${user.id})">
                                <i class="fas fa-eye"></i> View
                            </a>
                            <a href="#" class="action-btns" onclick="editUser(${user.id})">
                                <i class="fas fa-edit"></i> Edit
                            </a>
                            <a href="users.php?action=delete&id=${user.id}" class="delete" 
                               onclick="return confirm('Are you sure you want to delete this user?');">
                                <i class="fas fa-trash"></i> Delete
                            </a>
                        </td>
                    </tr>
                `;
                tableBody.innerHTML += row;
            });
        }

        // Edit Modal Functions
        function editUser(userId) {
            const user = users.find(u => u.id == userId);
            if (!user) return;

            document.getElementById('edit_user_id').value = user.id;
            document.getElementById('edit_name').value = user.name || '';
            document.getElementById('edit_email').value = user.email || '';
            document.getElementById('edit_mobile').value = user.mobile || '';

            // Show current avatar
            const currentAvatarDiv = document.getElementById('current_avatar');
            if (user.has_avatar) {
                currentAvatarDiv.innerHTML = `
                    <div style="display: flex; align-items: center; gap: 0.5rem; margin-top: 0.5rem;">
                        <img src="${user.avatar_url}" alt="Current Avatar" style="width:50px;height:50px;border-radius:50%;object-fit:cover;">
                        <span style="color: #666; font-size: 0.9rem;">Current avatar</span>
                    </div>
                `;
            } else {
                currentAvatarDiv.innerHTML = '<span style="color: #666; font-size: 0.9rem;">No avatar set</span>';
            }

            document.getElementById('editModal').classList.add('show');
            document.body.classList.add('modal-open');
        }

        function closeEditModal() {
            document.getElementById('editModal').classList.remove('show');
            document.body.classList.remove('modal-open');
            document.getElementById('editForm').reset();
            document.getElementById('current_avatar').innerHTML = '';
        }

        // View Modal Functions
        function viewUser(userId) {
            const user = users.find(u => u.id == userId);
            if (!user) return;

            const avatarHtml = user.has_avatar 
                ? `<img src="${user.avatar_url}" alt="Avatar" style="width:80px;height:80px;border-radius:50%;object-fit:cover;box-shadow:0 4px 16px rgba(44,62,80,0.10);margin-bottom:1rem;">`
                : `<div style="width:80px;height:80px;border-radius:50%;background:#eee;display:flex;align-items:center;justify-content:center;color:#aaa;font-size:2rem;box-shadow:0 4px 16px rgba(44,62,80,0.10);margin-bottom:1rem;"><i class="fas fa-user"></i></div>`;

            document.getElementById('viewContent').innerHTML = `
                <div style="text-align: center; margin-bottom: 1rem;">
                    ${avatarHtml}
                </div>
                <div class="user-details-info">
                    <div class="user-details-row">
                        <span class="user-details-label"><i class="fas fa-user"></i> Name:</span>
                        <span>${user.name || 'N/A'}</span>
                    </div>
                    <div class="user-details-row">
                        <span class="user-details-label"><i class="fas fa-envelope"></i> Email:</span>
                        <span>${user.email || 'N/A'}</span>
                    </div>
                    <div class="user-details-row">
                        <span class="user-details-label"><i class="fas fa-phone"></i> Mobile:</span>
                        <span>${user.mobile || 'N/A'}</span>
                    </div>
                    <div class="user-details-row">
                        <span class="user-details-label"><i class="fas fa-calendar"></i> Created:</span>
                        <span>${new Date(user.created_at).toLocaleDateString()}</span>
                    </div>
                </div>
            `;

            document.getElementById('viewModal').classList.add('show');
            document.body.classList.add('modal-open');
        }

        function closeViewModal() {
            document.getElementById('viewModal').classList.remove('show');
            document.body.classList.remove('modal-open');
        }

        // Close modals on outside click
        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('modal')) {
                e.target.classList.remove('show');
                document.body.classList.remove('modal-open');
            }
        });

        // Close modals on ESC key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                document.querySelectorAll('.modal.show').forEach(modal => {
                    modal.classList.remove('show');
                });
                document.body.classList.remove('modal-open');
            }
        });

        // Auto-hide alerts after 5 seconds
        document.addEventListener('DOMContentLoaded', function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                setTimeout(() => {
                    alert.style.opacity = '0';
                    alert.style.transform = 'translateY(-20px)';
                    setTimeout(() => alert.remove(), 300);
                }, 5000);
            });

            // Setup client-side search
            const searchInput = document.querySelector('input[name="search"]');
            searchInput.addEventListener('input', function(e) {
                filterUsers(e.target.value);
            });
        });

        // File upload preview
        function setupFilePreview(inputId, previewId) {
            const input = document.getElementById(inputId);
            if (!input) return;

            input.addEventListener('change', function(e) {
                const file = e.target.files[0];
                if (file) {
                    // Validate file size (2MB)
                    if (file.size > 2000000) {
                        alert('File size must be less than 2MB');
                        this.value = '';
                        return;
                    }

                    // Validate file type
                    const allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
                    if (!allowedTypes.includes(file.type)) {
                        alert('Only JPEG, PNG, or GIF files are allowed');
                        this.value = '';
                        return;
                    }

                    // Show preview if preview element exists
                    const preview = document.getElementById(previewId);
                    if (preview) {
                        const reader = new FileReader();
                        reader.onload = function(e) {
                            preview.innerHTML = `
                                <div style="display: flex; align-items: center; gap: 0.5rem; margin-top: 0.5rem;">
                                    <img src="${e.target.result}" alt="Preview" style="width:50px;height:50px;border-radius:50%;object-fit:cover;">
                                    <span style="color: #666; font-size: 0.9rem;">Preview</span>
                                </div>
                            `;
                        };
                        reader.readAsDataURL(file);
                    }
                }
            });
        }

        // Setup file preview for edit modal
        setupFilePreview('edit_avatar', 'current_avatar');
    </script>
</body>
</html>
<!-- <?php $conn->close(); ?> -->