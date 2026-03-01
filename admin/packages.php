<?php
session_start();
// Authentication check (uncomment when ready)
// if (!isset($_SESSION['email']) || $_SESSION['email'] !== 'admin') {
//     header('Location: login.php');
//     exit();
// }

include_once '../config/db.php';

// Handle Add/Edit form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $package_name = $_POST['package_name'] ?? '';
    $destination = $_POST['destination'] ?? '';
    $price = $_POST['price'] ?? 0;
    $description = $_POST['description'] ?? '';
    $id = $_POST['id'] ?? null;
    $image_filename = null;

    // Handle image upload if file is provided
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../images/packages/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        $tmp_name = $_FILES['image']['tmp_name'];
        $original_name = basename($_FILES['image']['name']);
        $ext = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'avif'];
        if (in_array($ext, $allowed)) {
            $image_filename = uniqid('pkg_', true) . '.' . $ext;
            $target_path = $upload_dir . $image_filename;
            if (!move_uploaded_file($tmp_name, $target_path)) {
                $error = 'Failed to upload image.';
            }
        } else {
            $error = 'Invalid image file type.';
        }
    }

    if ($id) {
        // Edit package
        if ($image_filename) {
            $stmt = $conn->prepare("UPDATE packages SET package_name=?, destination=?, price=?, description=?, image=? WHERE id=?");
            $stmt->bind_param("sssssi", $package_name, $destination, $price, $description, $image_filename, $id);
        } else {
            $stmt = $conn->prepare("UPDATE packages SET package_name=?, destination=?, price=?, description=? WHERE id=?");
            $stmt->bind_param("ssssi", $package_name, $destination, $price, $description, $id);
        }
        if ($stmt->execute()) {
            header('Location: packages.php?success=updated');
            exit();
        } else {
            $error = "Database error: " . $stmt->error;
        }
        $stmt->close();
    } else {
        // Add new package
        $stmt = $conn->prepare("INSERT INTO packages (package_name, destination, price, description, image) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $package_name, $destination, $price, $description, $image_filename);
        if ($stmt->execute()) {
            header('Location: packages.php?success=added');
            exit();
        } else {
            $error = "Database error: " . $stmt->error;
        }
        $stmt->close();
    }
}

// Handle delete
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $conn->query("DELETE FROM packages WHERE id = $id");
    header('Location: packages.php?success=deleted');
    exit();
}

// Fetch all packages for listing
$packages = [];
$result = $conn->query("SELECT * FROM packages ORDER BY id DESC");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $packages[] = $row;
    }
}



// If editing, fetch the package
$edit_package = null;
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $result = $conn->query("SELECT * FROM packages WHERE id = $id");
    if ($result && $result->num_rows > 0) {
        $edit_package = $result->fetch_assoc();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Packages | Anveshana</title>
    <script src="https://cdn.jsdelivr.net/gh/studio-freight/lenis@1.0.19/bundled/lenis.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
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
        .btn {
            padding: 0.85rem 2.2rem;
            background: linear-gradient(90deg, var(--primary), var(--secondary));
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
            background: linear-gradient(90deg, var(--secondary), var(--primary));
            transform: translateY(-2px) scale(1.04);
        }
        .btn.btn-edit {
            background: linear-gradient(90deg, #5f27cd, #48dbfb);
            color: #fff;
            font-size: 0.97rem;
            padding: 0.35rem 1.1rem;
            border-radius: 30px;
            margin-right: 0.5rem;
            border: none;
            box-shadow: none;
            transition: background 0.2s;
        }
        .btn.btn-edit:hover {
            background: linear-gradient(90deg, #48dbfb, #5f27cd);
        }
        .btn.btn-delete {
            background: #e74c3c;
            color: #fff;
            font-size: 0.97rem;
            padding: 0.35rem 1.1rem;
            border-radius: 30px;
            border: none;
            box-shadow: none;
            transition: background 0.2s;
            font-weight: 500;
            text-decoration: none;
        }
        .btn.btn-delete:hover {
            background: #c0392b;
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
        .search-container {
            display: flex;
            align-items: center;
            gap: 1rem;
            /* margin-top: 3.5rem; */
        }
        .search-container input {
            width: 100%;
            max-width: 250px;
            padding: 0.6rem 1rem;
            border: 1.5px solid #a1a1aa;
            border-radius: 6px;
            font-family: 'Poppins', sans-serif;
            font-size: 0.95rem;
            background: rgba(255,255,255,0.7);
            transition: border 0.2s, box-shadow 0.2s;
            outline: none;
        }
        .search-container input:focus {
            border: 1.5px solid #ff6b6b;
            box-shadow: 0 0 0 2px rgba(255,107,107,0.2), 0 2px 8px rgba(44,62,80,0.08);
        }
        .search-container button {
            padding: 0.6rem 1.2rem;
            background: linear-gradient(90deg, #ff6b6b, #5f27cd);
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-family: 'Poppins', sans-serif;
            font-size: 0.95rem;
            font-weight: 500;
            transition: background 0.3s, transform 0.2s;
        }
        .search-container button:hover {
            background: linear-gradient(90deg, #5f27cd, #ff6b6b);
            transform: translateY(-2px);
        }
        .packages-form {
            background: rgba(255,255,255,0.85);
            border-radius: 18px;
            padding: 2.5rem 2rem;
            box-shadow: 0 8px 32px rgba(44,62,80,0.18);
            max-width: 600px;
            margin: 2.5rem auto;
            backdrop-filter: blur(2px);
            border: 1.5px solid rgba(255,255,255,0.25);
            transition: box-shadow 0.3s, transform 0.3s;
            position: relative;
            overflow: hidden;
        }
        .packages-form label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: var(--dark);
            letter-spacing: 0.02em;
        }
        .packages-form input,
        .packages-form textarea {
            width: 100%;
            padding: 0.85rem 1.1rem;
            border: 1.5px solid #a1a1aa;
            border-radius: 6px;
            font-family: 'Poppins', sans-serif;
            font-size: 1.05rem;
            background: rgba(255,255,255,0.7);
            transition: border 0.2s, box-shadow 0.2s;
            outline: none;
            margin-bottom: 1.2rem;
        }
        .packages-form input:focus,
        .packages-form textarea:focus {
            border: 1.5px solid #ff6b6b;
            box-shadow: 0 0 0 2px rgba(255,107,107,0.2), 0 2px 8px rgba(44,62,80,0.08);
        }
        .packages-form button {
            padding: 0.85rem 2.2rem;
            background: linear-gradient(90deg, #ff6b6b, #5f27cd);
            color: white;
            border: none;
            border-radius: 50px;
            font-size: 1.08rem;
            font-weight: 600;
            cursor: pointer;
            box-shadow: 0 4px 16px rgba(44,62,80,0.10);
            transition: background 0.3s, transform 0.2s;
            margin-top: 0.5rem;
        }
        .packages-form button:hover {
            background: linear-gradient(90deg, #5f27cd, #ff6b6b);
            transform: translateY(-2px) scale(1.04);
        }
        .packages-table {
            width: 100%;
            background: #fff;
            border-radius: 14px;
            box-shadow: 0 4px 24px rgba(44,62,80,0.10);
            border-collapse: separate;
            border-spacing: 0;
            overflow: hidden;
            margin-bottom: 2rem;
        }
        .packages-table th, .packages-table td {
            padding: 16px 14px;
            text-align: left;
            font-size: 1.05rem;
            vertical-align: middle;
        }
        .packages-table th {
            background: linear-gradient(90deg,rgba(197, 205, 47, 1),rgba(39, 205, 175, 1) 90%);
            color: #fff;
            font-weight: 600;
            border: none;
        }
        .packages-table tr:not(:last-child) {
            border-bottom: 1px solid #f0f0f0;
        }
        .packages-table tr {
            transition: background 0.2s;
        }
        .packages-table tr:hover {
            background: #f8f7ff;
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
        <!-- Sidebar Navigation -->
        <aside class="admin-sidebar">
            <div class="sidebar-header">
                <div class="logo">
                    <i class="fas fa-compass"></i>
                    <span>Anveshana</span>
                </div>
            </div>
            <ul class="sidebar-menu">
                <li>
                    <a href="admin.php">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li>
                    <a href="users.php">
                        <i class="fas fa-users"></i>
                        <span>Users</span>
                    </a>
                </li>
                <li>
                    <a href="bookings.php">
                        <i class="fas fa-calendar-check"></i>
                        <span>Bookings</span>
                    </a>
                </li>
                <li>
                    <a href="destination.php">
                        <i class="fas fa-map-marked-alt"></i>
                        <span>Destinations</span>
                    </a>
                </li>
                <li>
                    <a href="packages.php" class="active">
                        <i class="fas fa-box"></i>
                        <span>Packages</span>
                    </a>
                </li>
                <li>
                    <a href="travel_diaries_management.php">
                        <i class="fas fa-video"></i>
                        <span>Travel Diaries</span>
                    </a>
                </li>
                <!-- <li>
                    <a href="highlights.php">
                        <i class="fas fa-lightbulb"></i>
                        <span>Highlights</span>
                    </a>
                </li> -->
                <li>
                    <a href="feedback.php">
                        <i class="fas fa-comment-alt"></i>
                        <span>Feedback</span>
                    </a>
                </li>
                <!-- <li>
                    <a href="#">
                        <i class="fas fa-cog"></i>
                        <span>Settings</span>
                    </a>
                </li> -->
                <li>
                    <a href="../logout.php">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Logout</span>
                    </a>
                </li>
            </ul>
        </aside>
        <!-- Main Content -->
        <main class="admin-main">
            <header class="admin-header">
                <div class="page-title">
                    <?php if (isset($_GET['action']) && $_GET['action'] === 'add'): ?>
                        <h1>Add New Package</h1>
                        <p>Fill the form to add a new package</p>
                    <?php elseif (isset($_GET['action']) && $_GET['action'] === 'edit'): ?>
                        <h1>Edit Package</h1>
                        <p>Update the details of the package</p>
                    <?php else: ?>
                        <h1>Manage Packages</h1>
                        <p>View and manage all packages</p>
                    <?php endif; ?>
                </div>
                <!-- <div class="user-profile">
                    <img src="https://randomuser.me/api/portraits/men/44.jpg" alt="Admin" class="user-avatar">
                    <div class="user-info">
                        <h4>Admin User</h4>
                        <p>Super Administrator</p>
                    </div>
                </div> -->
            </header>

            <?php
            // Show success message from redirect
            if (isset($_GET['success'])) {
                $msg = $_GET['success'];
                $successMsg = '';
                if ($msg === 'added') $successMsg = 'Package added successfully!';
                elseif ($msg === 'updated') $successMsg = 'Package updated successfully!';
                elseif ($msg === 'deleted') $successMsg = 'Package deleted successfully!';
                if ($successMsg) {
                    echo '<div class="alert alert-success">' . $successMsg . '</div>';
                }
            }
            ?>
            <?php if (isset($error)): ?>
                <div class="alert alert-error">
                    <?= $error ?>
                </div>
            <?php endif; ?>

            <?php if ((isset($_GET['action']) && ($_GET['action'] === 'add' || $_GET['action'] === 'edit'))): ?>
                <?php $p = $edit_package ?? null; ?>
                <div class="packages-form">
                    <form action="packages.php<?= isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id']) ? '?action=edit&id=' . intval($_GET['id']) : '' ?>" method="POST" enctype="multipart/form-data">
                        <?php if (isset($_GET['action']) && $_GET['action'] === 'edit'): ?>
                            <input type="hidden" name="id" value="<?= intval($_GET['id']) ?>">
                        <?php endif; ?>
                        <label for="package_name">Package Name</label>
                        <input type="text" id="package_name" name="package_name" required value="<?= htmlspecialchars($p['package_name'] ?? '') ?>">
                        <label for="destination">Destination</label>
                        <input type="text" id="destination" name="destination" required value="<?= htmlspecialchars($p['destination'] ?? '') ?>">
                        <label for="price">Price</label>
                        <input type="number" id="price" name="price" min="0" step="0.01" required value="<?= htmlspecialchars($p['price'] ?? '') ?>">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" required><?= htmlspecialchars($p['description'] ?? '') ?></textarea>
                        <label for="image">Image</label>
                        <input type="file" id="image" name="image" accept="image/*" <?= isset($_GET['action']) && $_GET['action'] === 'add' ? 'required' : '' ?>>
                        <?php if (isset($p['image']) && $p['image']): ?>
                            <div style="margin-bottom:1rem;">
                                <img src="../images/packages/<?= htmlspecialchars($p['image']) ?>" alt="Current Image" style="max-width:120px; border-radius:8px; box-shadow:0 2px 8px #ccc;">
                            </div>
                        <?php endif; ?>
                        <button type="submit" class="btn"><?= isset($_GET['action']) && $_GET['action'] === 'edit' ? 'Update Package' : 'Add Package' ?></button>
                    </form>
                </div>
            <?php else: ?>
                <div class="search-container" style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1.5rem; gap: 1rem;">
                    <form method="get" action="packages.php" style="flex:1;">
                        <input type="text" name="search" id="searchInput" placeholder="Search by package name, destination..." value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
                    </form>
                    <a href="packages.php?action=add" class="btn" style="text-decoration:none; white-space:nowrap;">Add Package</a>
                </div>
                <div style="overflow-x:auto;">
                    <table class="packages-table">
                        <thead>
                            <tr>
                                <th>S.No.</th>
                                <th>Package Name</th>
                                <th>Destination</th>
                                <th>Image</th>
                                <th>Price</th>
                                <th>Description</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($packages)): ?>
                                <tr>
                                    <td colspan="7" style="text-align:center;padding:2rem;color:#888;">
                                        No packages found
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php $i = 1; foreach ($packages as $package): ?>
                                    <tr>
                                        <td><?= $i++ ?></td>
                                        <td><?= htmlspecialchars($package['package_name']) ?></td>
                                        <td><?= htmlspecialchars($package['destination']) ?></td>
                                        <td>
                                            <?php if (!empty($package['image'])): ?>
                                                <img src="../images/packages/<?= htmlspecialchars($package['image']) ?>" alt="Image" style="max-width:70px; border-radius:6px; box-shadow:0 1px 4px #ccc;">
                                            <?php else: ?>
                                                <span style="color:#aaa;">No image</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>₹<?= number_format($package['price'], 2) ?></td>
                                        <td><?= htmlspecialchars($package['description']) ?></td>
                                        <td class="action-btns">
                                            <a href="packages.php?action=edit&id=<?= $package['id'] ?>"><i class="fas fa-edit"></i> Edit</a>
                                            <a href="packages.php?action=delete&id=<?= $package['id'] ?>" class="delete" onclick="return confirm('Are you sure you want to delete this package?');"><i class="fas fa-trash"></i> Delete</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </main>
    </div>
    <script>
    // Store packages data for JavaScript access
    const packages = <?php echo json_encode($packages); ?>;

    // Client-side search function for packages
    function filterPackages(searchTerm) {
        const tableBody = document.querySelector('.packages-table tbody');
        tableBody.innerHTML = '';
        const filteredPackages = packages.filter(pkg => {
            const search = searchTerm.toLowerCase();
            return (pkg.package_name && pkg.package_name.toLowerCase().includes(search)) ||
                   (pkg.destination && pkg.destination.toLowerCase().includes(search));
        });
        if (filteredPackages.length === 0) {
            tableBody.innerHTML = `
                <tr>
                    <td colspan="6" style="text-align:center;padding:2rem;color:#888;">
                        No packages found.
                    </td>
                </tr>
            `;
            return;
        }
        filteredPackages.forEach((pkg, index) => {
            const row = `
                <tr>
                    <td>${index + 1}</td>
                    <td>${pkg.package_name || 'N/A'}</td>
                    <td>${pkg.destination || 'N/A'}</td>
                    <td>${pkg.image ? `<img src='../images/packages/${pkg.image}' alt='Image' style='max-width:70px; border-radius:6px; box-shadow:0 1px 4px #ccc;'>` : '<span style=\'color:#aaa;\'>No image</span>'}</td>
                    <td>₹${Number(pkg.price).toFixed(2)}</td>
                    <td>${pkg.description || ''}</td>
                    <td class="action-btns">
                        <a href="packages.php?action=edit&id=${pkg.id}"><i class="fas fa-edit"></i> Edit</a>
                        <a href="packages.php?action=delete&id=${pkg.id}" class="delete" onclick="return confirm('Are you sure you want to delete this package?');"><i class="fas fa-trash"></i> Delete</a>
                    </td>
                </tr>
            `;
            tableBody.innerHTML += row;
        });
    }
    // Setup client-side search for packages
    if (document.getElementById('searchInput')) {
        document.getElementById('searchInput').addEventListener('input', function(e) {
            filterPackages(e.target.value);
        });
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
