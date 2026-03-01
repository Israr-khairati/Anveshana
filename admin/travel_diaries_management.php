<?php
session_start();

// Database connection
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'anveshana';

$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
if ($conn->connect_error) {
    die('Database connection failed: ' . $conn->connect_error);
}

// Get session messages (set them below when doing actions)
$success_message = $_SESSION['success_message'] ?? '';
$error_message = $_SESSION['error_message'] ?? '';
unset($_SESSION['success_message'], $_SESSION['error_message']);

// --- APPROVE ---

if (isset($_GET['approve_id'])) {
    $approve_id = intval($_GET['approve_id']);
    $approve_sql = "UPDATE reels SET status = 'active' WHERE id = ?";
    $approve_stmt = $conn->prepare($approve_sql);
    $approve_stmt->bind_param("i", $approve_id);
    if ($approve_stmt->execute()) {
        $_SESSION['success_message'] = "Travel diary approved successfully!";
    } else {
        $_SESSION['error_message'] = "Error approving reel.";
    }
    header('Location: travel_diaries_management.php');
    exit();
}

// --- DELETE ---

if (isset($_GET['delete_id'])) {
    $reel_id = intval($_GET['delete_id']);
    // Get video path before deleting for file removal
    $sql = "SELECT video_path FROM reels WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $reel_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result && $result->num_rows > 0) {
        $reel = $result->fetch_assoc();
        // Delete DB row
        $delete_sql = "DELETE FROM reels WHERE id = ?";
        $delete_stmt = $conn->prepare($delete_sql);
        $delete_stmt->bind_param("i", $reel_id);
        if ($delete_stmt->execute()) {
            // Delete file (ignore errors)
            if (file_exists('../' . $reel['video_path'])) {
                unlink('../' . $reel['video_path']);
            }
            $_SESSION['success_message'] = "Travel diary deleted successfully!";
        } else {
            $_SESSION['error_message'] = "Error deleting reel from database.";
        }
    } else {
        $_SESSION['error_message'] = "Reel not found.";
    }
    header('Location: travel_diaries_management.php');
    exit();
}

// --- UPLOAD FORM ---

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = $_POST['title'] ?? '';
    $description = $_POST['description'] ?? '';
    $location = $_POST['location'] ?? '';
    $destination = $_POST['destination'] ?? '';
    $target_dir = '../uploads/reels/';
    $video_path = '';

    if (!is_dir($target_dir)) {
        if (!mkdir($target_dir, 0777, true)) {
            $_SESSION['error_message'] = "Failed to create uploads directory.";
            header('Location: travel_diaries_management.php');
            exit();
        }
    }

    if (isset($_FILES['video']) && $_FILES['video']['error'] == 0) {
        $video_name = time() . '_' . basename($_FILES['video']['name']);
        $video_path = 'uploads/reels/' . $video_name;
        if (move_uploaded_file($_FILES['video']['tmp_name'], '../' . $video_path)) {
            $file_size = $_FILES['video']['size'];
            $video_format = pathinfo($_FILES['video']['name'], PATHINFO_EXTENSION);
            $sql = "INSERT INTO reels (title, description, video_path, location, file_size, video_format, status, upload_date, views_count, likes_count) VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW(), 0, 0)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sssssis", $title, $description, $video_path, $location, $file_size, $video_format);
            if ($stmt->execute()) {
                $success_message = "Reel uploaded successfully!";
            } else {
                $error_message = "Error uploading reel to database.";
            }
        } else {
            $error_message = "Error uploading video file.";
        }
    } else {
        $error_message = "Please select a video file.";
    }
}

// --- FETCH TRAVEL DIARIES ---

$reels_query = "SELECT * FROM reels ORDER BY upload_date DESC";
$reels_result = $conn->query($reels_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Travek Diary Management - Anveshana Admin</title>
    <script src="https://cdn.jsdelivr.net/gh/studio-freight/lenis@1.0.19/bundled/lenis.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #ff6b6b;
            --primary-dark: #f744ee;
            --secondary: #5f27cd;
            --dark: #22223b;
            --light: #f8f7ff;
            --gray: #a1a1aa;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: var(--light); color: var(--dark);}
        .admin-container { display: flex; min-height: 100vh;}
        .admin-sidebar {
            background: linear-gradient(135deg, var(--primary), var(--secondary) 80%);
            color: #fff; padding: 1.5rem; width: 250px; min-height: 100vh;
            box-shadow: 2px 0 18px rgba(95,39,205,0.10); transition: background 0.3s;
            position: fixed; left: 0; top: 0; z-index: 1000;
        }
        .sidebar-header { display: flex; align-items: center; margin-bottom: 2rem; }
        .logo { font-size: 1.5rem; font-weight: 600; color: #fff; display: flex; align-items: center; text-decoration: none;}
        .logo i { margin-right: 0.5rem; color: var(--secondary);}
        .sidebar-menu { list-style: none; padding: 0; margin: 0;}
        .sidebar-menu li { margin-bottom: 0.25rem;}
        .sidebar-menu a { text-decoration: none; color: #fff; display: flex; align-items: center; transition: all 0.3s ease; padding: 0.5rem 0; font-size: 1.08rem; font-weight: 500; border-radius: 8px; margin-bottom: 0.25rem;}
        .sidebar-menu a i { margin-right: 0.75rem; font-size: 1.2rem; transition: all 0.3s ease;}
        .sidebar-menu a.active, .sidebar-menu a:active, .sidebar-menu a:hover, .active {
            color: var(--primary) !important; background: #fff !important; border-radius: 8px; padding-left: 0.5rem; transform: translateX(5px);
            box-shadow: 0 2px 10px rgba(0,0,0,0.1); font-weight: 600;
        }
        .main-content { margin-left: 250px; flex: 1; padding: 20px;}
        .container { max-width: 1200px; margin: 0 auto; padding: 20px;}
        .header { background: linear-gradient(135deg, var(--primary), var(--secondary)); color: white; padding: 30px; text-align: center; border-radius: 10px; margin-bottom: 30px;}
        .upload-form { background: white; padding: 30px; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); margin-bottom: 30px;}
        .form-group { margin-bottom: 20px;}
        .form-group label { display: block; margin-bottom: 5px; font-weight: 600; color: var(--dark);}
        .form-group input, .form-group textarea { width: 100%; padding: 12px; border: 2px solid #e1e1e1; border-radius: 8px; font-size: 16px; transition: border-color 0.3s ease;}
        .form-group input:focus, .form-group textarea:focus { outline: none; border-color: var(--secondary);}
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .btn { background: linear-gradient(135deg, var(--primary), var(--secondary)); color: white; padding: 12px 30px; border: none; border-radius: 8px; font-size: 16px; font-weight: 600; cursor: pointer; transition: transform 0.3s ease;}
        .btn:hover { transform: translateY(-2px);}
        .btn-danger { background-color: #dc3545; color: white;}
        .btn-info { background-color: #17a2b8; color: white;}
        .btn-success { background-color: #28a745; color: white;}
        .action-btn { padding: 5px 10px; margin: 0 2px; border: none; border-radius: 4px; cursor: pointer; font-size: 12px;}
        .message { padding: 15px; border-radius: 8px; margin-bottom: 20px; text-align: center; font-weight: 600;}
        .success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb;}
        .error { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb;}
        .reels-table { background: white; border-radius: 10px; overflow: hidden; box-shadow: 0 5px 15px rgba(0,0,0,0.1);}
        table { width: 100%; border-collapse: collapse;}
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #e1e1e1;}
        th { background-color: var(--secondary); color: white; font-weight: 600;}
        tr:hover { background-color: #f8f9ff;}
        .status-badge { padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; text-transform: uppercase;}
        .status-active { background-color: #d4edda; color: #155724;}
        .status-pending { background-color: #fff3cd; color: #856404;}
        @media (max-width: 768px) {
            .form-row { grid-template-columns: 1fr; }
            .container { padding: 10px; }
            .main-content { margin-left: 0; }
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <!-- Sidebar Navigation -->
        <aside class="admin-sidebar">
            <div class="sidebar-header">
                <a href="admin.php" class="logo">
                    <i class="fas fa-compass"></i>
                    <span>Anveshana</span>
                </a>
            </div>           
            <ul class="sidebar-menu">
                <li><a href="admin.php"><i class="fas fa-tachometer-alt"></i><span>Dashboard</span></a></li>
                <li><a href="users.php"><i class="fas fa-users"></i><span>Users</span></a></li>
                <li><a href="bookings.php"><i class="fas fa-calendar-check"></i><span>Bookings</span></a></li>
                <li><a href="destination.php"><i class="fas fa-map-marked-alt"></i><span>Destinations</span></a></li>
                <li><a href="packages.php"><i class="fas fa-box"></i><span>Packages</span></a></li>
                <li><a href="travel_diaries_management.php" class="active"><i class="fas fa-video"></i><span>Travel Diaries</span></a></li>
                <!-- <li><a href="highlights.php"><i class="fas fa-lightbulb"></i><span>Highlights</span></a></li> -->
                <li><a href="feedback.php"><i class="fas fa-comment-alt"></i><span>Feedback</span></a></li>
                <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a></li>
            </ul>
        </aside>
        <!-- Main Content -->
        <div class="main-content">
            <div class="container">
                <div class="header">
                    <h1><i class="fas fa-video"></i> Reels Management</h1>
                    <p>Upload and manage travel reels for Anveshana</p>
                </div>
                <!-- Show Messages -->
                <?php if ($success_message): ?>
                    <div class="message success"><?php echo htmlspecialchars($success_message); ?></div>
                <?php endif; ?>
                <?php if ($error_message): ?>
                    <div class="message error"><?php echo htmlspecialchars($error_message); ?></div>
                <?php endif; ?>
                <!-- Existing Travel Diaries Table -->
                <div class="reels-table">
                    <h2 style="padding: 20px; margin: 0; background-color: var(--light);">Existing Reels</h2>
                    <table>
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Location</th>
                                <th>Views</th>
                                <th>Likes</th>
                                <th>Status</th>
                                <th>Upload Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($reels_result && $reels_result->num_rows > 0): ?>
                                <?php while ($reel = $reels_result->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($reel['title']); ?></td>
                                        <td><?php echo htmlspecialchars($reel['location']); ?></td>
                                        <td><?php echo number_format($reel['views_count']); ?></td>
                                        <td><?php echo number_format($reel['likes_count']); ?></td>
                                        <td>
                                            <span class="status-badge status-<?php echo $reel['status']; ?>">
                                                <?php echo ucfirst($reel['status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('M d, Y', strtotime($reel['upload_date'])); ?></td>
                                        <td>
                                            <button class="action-btn btn-info" onclick="viewReel('<?php echo $reel['video_path']; ?>')">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <button class="action-btn btn-danger" onclick="deleteReel(<?php echo $reel['id']; ?>)">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                            <?php if ($reel['status'] !== 'active'): ?>
                                            <button class="action-btn btn-success" onclick="approveReel(<?php echo $reel['id']; ?>)">
                                                <i class="fas fa-check"></i> Approve
                                            </button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" style="text-align: center; padding: 40px;">
                                        No reels uploaded yet
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <script>
        function viewReel(videoPath) {
            window.open('../' + videoPath, '_blank');
        }
        function deleteReel(reelId) {
            if (confirm('Are you sure you want to delete this reel?')) {
                window.location.href = 'travel_diaries_management.php?delete_id=' + reelId;
            }
        }
        function approveReel(reelId) {
            if (confirm('Approve this reel?')) {
                window.location.href = 'travel_diaries_management.php?approve_id=' + reelId;
            }
        }
    </script>
<script>
    const lenis = new Lenis({
        lerp: 0.1,
        smooth: true,
        direction: 'vertical'
    });
    
    function raf(time) {
        lenis.raf(time);
        requestAnimationFrame(raf);
    }
    
    requestAnimationFrame(raf);
</script>
</body>
</html>
<?php $conn->close(); ?>
