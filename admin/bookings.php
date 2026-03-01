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
    $name = $_POST['name'] ?? '';
    $destination = $_POST['destination'] ?? '';
    $price = $_POST['price'] ?? 0;
    $description = $_POST['description'] ?? '';
    $id = $_POST['id'] ?? null;

    if ($id) {
        // Edit booking
        $stmt = $conn->prepare("UPDATE bookings SET name=?, destination=?, price=?, description=? WHERE id=?");
        $stmt->bind_param("ssssi", $name, $destination, $price, $description, $id);
        if ($stmt->execute()) {
            header('Location: bookings.php?success=updated');
            exit();
        } else {
            $error = "Database error: " . $stmt->error;
        }
        $stmt->close();
    } else {
        // Add new booking
        $stmt = $conn->prepare("INSERT INTO bookings (name, destination, price, description) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $name, $destination, $price, $description);
        if ($stmt->execute()) {
            header('Location: bookings.php?success=added');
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
    // First delete related payments
    $conn->query("DELETE FROM payments WHERE booking_id = $id");
    // Then delete the booking
    $conn->query("DELETE FROM bookings WHERE id = $id");
    header('Location: bookings.php?success=deleted');
    exit();
}

// Handle search query
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';
$where_clause = '';
$params = [];
$types = '';

if (!empty($search_query)) {
    $search_terms = '%' . $conn->real_escape_string($search_query) . '%';
    $where_clause = "WHERE name LIKE ? OR email LIKE ? OR package_name LIKE ? OR mobile LIKE ?";
    $params = [$search_terms, $search_terms, $search_terms, $search_terms];
    $types = 'ssss';
}

// Fetch all bookings for listing
$bookings = [];
$sql = "SELECT * FROM bookings $where_clause ORDER BY id DESC";
$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $bookings[] = $row;
    }
}
$stmt->close();

// If editing, fetch the booking
$edit_booking = null;
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $result = $conn->query("SELECT * FROM bookings WHERE id = $id");
    if ($result && $result->num_rows > 0) {
        $edit_booking = $result->fetch_assoc();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Bookings | Anveshana</title>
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
        .bookings-form {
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
        .bookings-form label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: var(--dark);
            letter-spacing: 0.02em;
        }
        .bookings-form input,
        .bookings-form textarea {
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
        .bookings-form input:focus,
        .bookings-form textarea:focus {
            border: 1.5px solid #ff6b6b;
            box-shadow: 0 0 0 2px rgba(255,107,107,0.2), 0 2px 8px rgba(44,62,80,0.08);
        }
        .bookings-form button {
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
        .bookings-form button:hover {
            background: linear-gradient(90deg, #5f27cd, #ff6b6b);
            transform: translateY(-2px) scale(1.04);
        }
        .bookings-table {
            width: 100%;
            background: #fff;
            border-radius: 14px;
            box-shadow: 0 4px 24px rgba(44,62,80,0.10);
            border-collapse: separate;
            border-spacing: 0;
            overflow: hidden;
            margin-bottom: 2rem;
        }
        .bookings-table th, .bookings-table td {
            padding: 16px 14px;
            text-align: left;
            font-size: 1.05rem;
            vertical-align: middle;
        }
        .bookings-table th {
            background: linear-gradient(90deg,rgba(197, 205, 47, 1),rgba(39, 205, 175, 1) 90%);
            color: #fff;
            font-weight: 600;
            border: none;
        }
        .bookings-table tr:not(:last-child) {
            border-bottom: 1px solid #f0f0f0;
        }
        .bookings-table tr {
            transition: background 0.2s;
        }
        .bookings-table tr:hover {
            background: #f8f7ff;
        }
        body.modal-open { 
            overflow: hidden; 
        }
        .booking-modal-overlay {
            position: fixed;
            top: 0; left: 0; width: 100vw; height: 100vh;
            background: rgba(44,62,80,0.25);
            z-index: 1000;
            display: flex;
            align-items: center;
            justify-content: center;
            animation: fadeInOverlay 0.2s;
        }
        @keyframes fadeInOverlay {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        .booking-details-card {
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
            from { opacity: 0; transform: translateY(30px);}
            to { opacity: 1; transform: translateY(0);}
        }
        .booking-details-header {
            background: linear-gradient(90deg, #ff6b6b, #5f27cd 90%);
            color: #fff;
            display: flex;
            align-items: center;
            padding: 1.1rem 1.2rem 0.7rem 1.2rem;
            margin: -1px -1.2rem 1.1rem -1.2rem;
            border-radius: 18px 18px 0 0;
            box-shadow: 0 2px 8px rgba(95,39,205,0.08);
        }
        .booking-details-icon {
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
        .booking-details-title {
            font-size: 1.18rem;
            font-weight: 600;
            color: #fff;
            letter-spacing: 0.01em;
        }
        .booking-details-info {
            margin-top: 0.5rem;
        }
        .booking-details-row {
            display: flex;
            align-items: flex-start;
            margin-bottom: 0.38rem;
            font-size: 1.01rem;
            color: #444;
        }
        .booking-details-label {
            min-width: 110px;
            font-weight: 500;
            color: #5f27cd;
            display: flex;
            align-items: center;
            gap: 0.4em;
        }
        .booking-details-row i {
            color: #ff6b6b;
            font-size: 1em;
            margin-right: 0.3em;
        }
        .booking-details-desc {
            color: #888;
            font-size: 0.98rem;
            margin-bottom: 0.2rem;
            align-items: flex-start;
        }
        .close-modal-btn {
            position: absolute;
            top: 12px; right: 16px;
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
        .payment-modal-overlay {
            position: fixed;
            top: 0; left: 0; width: 100vw; height: 100vh;
            background: rgba(44,62,80,0.25);
            z-index: 1000;
            display: flex;
            align-items: center;
            justify-content: center;
            animation: fadeInOverlay 0.2s;
        }
        .payment-details-card {
            background: #fff;
            border-radius: 18px;
            box-shadow: 0 8px 32px rgba(44,62,80,0.18);
            padding: 2.5rem 2.5rem 2rem 2.5rem;
            max-width: 370px;
            width: 100%;
            text-align: center;
            position: relative;
            overflow: hidden;
            animation: fadeInCard 0.35s;
        }
        .payment-details-card h2 {
            margin-bottom: 0.5rem;
            font-size: 1.5rem;
            font-weight: 600;
            color: #222;
        }
        .payment-details-card .payment-row {
            margin-bottom: 1.1rem;
            color: #666;
            font-size: 1.08rem;
        }
        .payment-details-card .payment-row b {
            color: #5f27cd;
        }
        .payment-details-card .payment-row.date {
            color: #888;
            font-size: 0.98rem;
        }
        /* Toggle Switch Button Styles */
        .toggle-switch-btn {
            background: none;
            border: none;
            cursor: pointer;
            outline: none;
            padding: 0;
        }
        .toggle-switch {
            width: 48px;
            height: 24px;
            border-radius: 24px;
            background: #eee;
            position: relative;
            display: inline-block;
            vertical-align: middle;
            transition: background 0.3s;
        }
        .toggle-switch.success {
            background: linear-gradient(90deg, #48dbfb, #5f27cd);
        }
        .toggle-switch.not_success {
            background: linear-gradient(90deg, #ff6b6b, #575366);
        }
        .toggle-slider {
            position: absolute;
            top: 2px;
            left: 2px;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            background: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            color: #5f27cd;
            box-shadow: 0 2px 6px rgba(44,62,80,0.10);
            transition: left 0.3s, color 0.3s;
        }
        .toggle-switch.success .toggle-slider {
            left: 26px;
            color: #ffb400;
        }
        .toggle-switch.not_success .toggle-slider {
            left: 2px;
            color: #22223b;
        }
        .badge-success {
            background: #d1fae5;
            color: #065f46;
            padding: 0.3em 0.9em;
            border-radius: 12px;
            font-weight: 600;
            font-size: 0.98em;
        }
        .badge-not_success {
            background: #fee2e2;
            color: #991b1b;
            padding: 0.3em 0.9em;
            border-radius: 12px;
            font-weight: 600;
            font-size: 0.98em;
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
                <li><a href="admin.php"><i class="fas fa-tachometer-alt"></i><span>Dashboard</span></a></li>
                <li><a href="users.php"><i class="fas fa-users"></i><span>Users</span></a></li>
                <li><a href="bookings.php" class="active"><i class="fas fa-calendar-check"></i><span>Bookings</span></a></li>
                <li><a href="destination.php"><i class="fas fa-map-marked-alt"></i><span>Destinations</span></a></li>
                <li><a href="packages.php"><i class="fas fa-box"></i><span>Packages</span></a></li>
                <li><a href="travel_diaries_management.php"><i class="fas fa-video"></i><span>Travel Diaries</span></a></li>
                <!-- <li><a href="highlights.php"><i class="fas fa-lightbulb"></i><span>Highlights</span></a></li> -->

                <li><a href="feedback.php"><i class="fas fa-comment-alt"></i><span>Feedback</span></a></li>
                <!-- <li><a href="settings.php"><i class="fas fa-cog"></i><span>Settings</span></a></li> -->
                <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a></li>
            </ul>
        </aside>
        <!-- Main Content -->
        <main class="admin-main">
            <header class="admin-header">
                <div class="page-title">
                    <h1>All Bookings</h1>
                    <p>View, inspect, and manage all bookings made by users</p>
                </div>
            </header>
            <div class="search-container" style="display: flex; align-items: center; justify-content: flex-start; margin-bottom: 1.5rem; margin-top: 1.2rem; gap: 1rem; max-width: 400px;">
                <form method="get" action="bookings.php" style="flex:1;">
                    <input type="text" name="search" id="searchInput" placeholder="Search by name, email, package, mobile..." value="<?= htmlspecialchars($search_query) ?>">
                </form>
            </div>
            <?php if (isset($_GET['success']) && $_GET['success'] === 'deleted'): ?>
                <div class="alert alert-success">Booking deleted successfully!</div>
            <?php endif; ?>
            <div style="overflow-x:auto;">
                <table class="bookings-table">
                    <thead>
                        <tr>
                            <th>S.No.</th>
                            <th>User Name</th>
                            <th>Email</th>
                            <th>Package Name</th>
                            <th>Mobile</th>
                            <th>Journey Date</th>
                            <!-- <th>Payment Status</th> -->
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="bookingsTableBody">
                        <?php $i = 1; foreach ($bookings as $booking): ?>
                        <?php
                        $paymentStatus = 'not_success';
                        $paymentResult = $conn->query("SELECT status FROM payments WHERE booking_id = " . intval($booking['id']) . " LIMIT 1");
                        if ($paymentResult && $paymentResult->num_rows > 0) {
                            $paymentRow = $paymentResult->fetch_assoc();
                            if (strtolower($paymentRow['status']) === 'success') {
                                $paymentStatus = 'success';
                            }
                        }
                        ?>
                        <tr data-id="<?= $booking['id'] ?>" data-payment-status="<?= $paymentStatus ?>">
                            <td><?= $i++ ?></td>
                            <td><?= htmlspecialchars($booking['name'] ?? 'N/A') ?></td>
                            <td><?= htmlspecialchars($booking['email'] ?? 'N/A') ?></td>
                            <td><?= htmlspecialchars($booking['package_name'] ?? 'N/A') ?></td>
                            <td><?= htmlspecialchars($booking['mobile'] ?? 'N/A') ?></td>
                            <td><?= htmlspecialchars($booking['travel_date'] ?? 'N/A') ?></td>
                            <!-- <td>
                                <span class="badge badge-<?= $paymentStatus ?>">
                                    <?= $paymentStatus === 'success' ? 'Success' : 'No Success' ?>
                                </span>
                            </td> -->
                            <td class="action-btns">
                                <a href="bookings.php?id=<?= $booking['id'] ?>" class="action-btns"><i class="fas fa-eye"></i> View</a>
                                <a href="bookings.php?action=delete&id=<?= $booking['id'] ?>" class="delete" onclick="return confirm('Delete this booking?');"><i class="fas fa-trash"></i> Delete</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($bookings)): ?>
                        <tr>
                            <td colspan="7" style="text-align:center;padding:2rem;color:#888;">
                                No bookings found.
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <!-- Booking Details Overlay Modal -->
    <?php if (isset($_GET['id'])): ?>
        <?php
        $id = intval($_GET['id']);
        $result = $conn->query("SELECT * FROM bookings WHERE id = $id");
        $booking = $result && $result->num_rows > 0 ? $result->fetch_assoc() : null;
        // Fetch payment details for this booking
        $payment = null;
        $paymentResult = $conn->query("SELECT amount, transaction_id, status, created_at FROM payments WHERE booking_id = $id LIMIT 1");
        if ($paymentResult && $paymentResult->num_rows > 0) {
            $payment = $paymentResult->fetch_assoc();
        }
        ?>
        <div class="booking-modal-overlay" id="bookingModalOverlay">
            <div class="booking-details-card">
                <button class="close-modal-btn" onclick="closeBookingModal()" title="Close"><i class="fas fa-times"></i></button>
                <div class="booking-details-header">
                    <span class="booking-details-icon"><i class="fas fa-calendar-check"></i></span>
                    <span class="booking-details-title">Booking Details</span>
                </div>
                <?php if ($booking): ?>
                <div class="booking-details-info">
                    <div class="booking-details-row"><span class="booking-details-label"><i class="fas fa-user"></i> User Name :</span> <span><?= htmlspecialchars($booking['name'] ?? 'N/A') ?></span></div>
                    <div class="booking-details-row"><span class="booking-details-label"><i class="fas fa-envelope"></i> Email :</span> <span><?= htmlspecialchars($booking['email'] ?? 'N/A') ?></span></div>
                    <div class="booking-details-row"><span class="booking-details-label"><i class="fas fa-box"></i> Package Name :</span> <span><?= htmlspecialchars($booking['package_name'] ?? 'N/A') ?></span></div>
                    <div class="booking-details-row"><span class="booking-details-label"><i class="fas fa-rupee-sign"></i> Price :</span> <span><?= isset($booking['total_price']) ? '₹' . number_format($booking['total_price'], 2) : (isset($booking['price']) ? '₹' . number_format($booking['price'], 2) : 'N/A') ?></span></div>
                    <?php if ($payment): ?>
                        <div class="booking-details-row"><span class="booking-details-label"><i class="fas fa-info-circle"></i> Status :</span> <span><?= htmlspecialchars($payment['status'] ?? 'N/A') ?></span></div>
                        <div class="booking-details-row"><span class="booking-details-label"><i class="fas fa-calendar"></i> Booked on :</span> <span><?= htmlspecialchars($payment['created_at'] ?? ($booking['created_at'] ?? 'N/A')) ?></span></div>
                        <div class="booking-details-row"><span class="booking-details-label"><i class="fas fa-receipt"></i> Transaction ID :</span> <span><?= htmlspecialchars($payment['transaction_id'] ?? 'N/A') ?></span></div>
                    <?php else: ?>
                        <div class="booking-details-row"><span class="booking-details-label"><i class="fas fa-info-circle"></i> Status :</span> <span>No payment</span></div>
                        <div class="booking-details-row"><span class="booking-details-label"><i class="fas fa-calendar"></i> Date :</span> <span><?= htmlspecialchars($booking['created_at'] ?? 'N/A') ?></span></div>
                        <div class="booking-details-row"><span class="booking-details-label"><i class="fas fa-receipt"></i> Transaction ID :</span> <span>N/A</span></div>
                    <?php endif; ?>
                </div>
                <?php else: ?>
                <div class="booking-details-info">Booking not found.</div>
                <?php endif; ?>
            </div>
        </div>
        <script>
        // Prevent background scroll when modal is open
        document.body.classList.add('modal-open');
        function closeBookingModal() {
            document.body.classList.remove('modal-open');
            window.location.href = 'bookings.php';
        }
        // Close modal on ESC
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') closeBookingModal();
        });
        // Close modal on click outside card
        document.getElementById('bookingModalOverlay').addEventListener('click', function(e) {
            if (e.target === this) closeBookingModal();
        });
        </script>
    <?php endif; ?>

    <!-- Payment Details Overlay Modal -->
    <?php if (isset($_GET['payment_id'])): ?>
        <?php
        $id = intval($_GET['payment_id']);
        $result = $conn->query("SELECT b.total_price, b.created_at AS booking_date, p.amount, p.transaction_id, p.status FROM bookings b LEFT JOIN payments p ON b.id = p.booking_id WHERE b.id = $id");
        $row = $result && $result->num_rows > 0 ? $result->fetch_assoc() : null;
        ?>
        <div class="payment-modal-overlay" id="paymentModalOverlay">
            <div class="payment-details-card">
                <button class="close-modal-btn" onclick="closePaymentModal()" title="Close"><i class="fas fa-times"></i></button>
                <h2>Payment Status</h2>
                <?php if ($row): ?>
                    <div class="payment-row"><b>Price:</b> <?= isset($row['total_price']) ? '₹' . number_format($row['total_price'], 2) : 'N/A' ?></div>
                    <div class="payment-row date"><b>Date:</b> <?= htmlspecialchars($row['booking_date'] ?? 'N/A') ?></div>
                    <?php if (!empty($row['amount'])): ?>
                        <div class="payment-row"><b>Amount:</b> <?= isset($row['amount']) ? '₹' . number_format($row['amount'], 2) : 'N/A' ?></div>
                        <div class="payment-row"><b>Transaction ID:</b> <?= htmlspecialchars($row['transaction_id'] ?? 'N/A') ?></div>
                        <div class="payment-row"><b>Status:</b> <?= htmlspecialchars($row['status'] ?? 'N/A') ?></div>
                    <?php else: ?>
                        <span style="color:#e67e22;">No payment found for this booking.</span>
                    <?php endif; ?>
                <?php else: ?>
                    <div style="color:#e67e22;">No payment found for this booking.</div>
                <?php endif; ?>
            </div>
        </div>
        <script>
        document.body.classList.add('modal-open');
        function closePaymentModal() {
            document.body.classList.remove('modal-open');
            window.location.href = 'bookings.php';
        }
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') closePaymentModal();
        });
        document.getElementById('paymentModalOverlay').addEventListener('click', function(e) {
            if (e.target === this) closePaymentModal();
        });
        </script>
    <?php endif; ?>

    <script>
        // Store bookings data for JavaScript access
        const bookings = <?= json_encode($bookings) ?>;

        // Client-side search function for bookings
        function filterBookings(searchTerm) {
            const tableBody = document.getElementById('bookingsTableBody');
            tableBody.innerHTML = '';
            const trimmedSearch = searchTerm.trim();
            if (trimmedSearch === '') {
                // If search is blank, show all rows (filtered by toggle)
                const allRows = document.querySelectorAll('#bookingsTableBody tr');
                allRows.forEach(row => row.style.display = '');
                return;
            }
            const filteredBookings = bookings.filter(booking => {
                const search = trimmedSearch.toLowerCase();
                return (booking.name && booking.name.toLowerCase().includes(search)) ||
                       (booking.email && booking.email.toLowerCase().includes(search)) ||
                       (booking.package_name && booking.package_name.toLowerCase().includes(search)) ||
                       (booking.mobile && booking.mobile.toLowerCase().includes(search));
            });
            if (filteredBookings.length === 0) {
                tableBody.innerHTML = `
                    <tr>
                        <td colspan="6" style="text-align:center;padding:2rem;color:#888;">
                            No bookings found.
                        </td>
                    </tr>
                `;
                return;
            }
            filteredBookings.forEach((booking, index) => {
                const row = `
                    <tr data-id="${booking.id}" data-payment-status="${booking.payment_status}">
                        <td>${index + 1}</td>
                        <td>${booking.name || 'N/A'}</td>
                        <td>${booking.email || 'N/A'}</td>
                        <td>${booking.package_name || 'N/A'}</td>
                        <td>${booking.mobile || 'N/A'}</td>
                        <td class="action-btns">
                            <a href="bookings.php?id=${booking.id}" class="action-btns"><i class="fas fa-eye"></i> View</a>
                            <a href="bookings.php?action=delete&id=${booking.id}" class="delete" onclick="return confirm('Delete this booking?');"><i class="fas fa-trash"></i> Delete</a>
                        </td>
                    </tr>
                `;
                tableBody.innerHTML += row;
            });
        }

        // Setup client-side search for bookings
        if (document.getElementById('searchInput')) {
            document.getElementById('searchInput').addEventListener('input', function(e) {
                filterBookings(e.target.value);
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