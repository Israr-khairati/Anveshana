<?php
session_start();
// Authentication check (uncomment when ready)
// if (!isset($_SESSION['email']) || $_SESSION['email'] !== 'admin') {
//     header('Location: ../login.php');
//     exit();
// }

include_once '../config/db.php';
$success = $error = '';

// Example: Update admin email/password (expand as needed)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    if (!$email) {
        $error = 'Email is required.';
    } else {
        $update_sql = "UPDATE admin SET email = '" . $conn->real_escape_string($email) . "'";
        if ($password) {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $update_sql .= ", password = '" . $conn->real_escape_string($hashed) . "'";
        }
        $update_sql .= " WHERE id = 1";
        if ($conn->query($update_sql)) {
            $success = 'Settings updated successfully!';
        } else {
            $error = 'Failed to update settings.';
        }
    }
}

// Fetch current admin info
$admin_email = '';
$res = $conn->query("SELECT email FROM admin WHERE id = 1");
if ($res && $row = $res->fetch_assoc()) {
    $admin_email = $row['email'];
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Settings | Admin - Anveshana</title>
    <script src="https://cdn.jsdelivr.net/gh/studio-freight/lenis@1.0.19/bundled/lenis.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <style>
        /* Embedded settings styles (see admin.php for details) */
        .settings-container {
            max-width: 600px;
            margin: 0 auto;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 4px 24px rgba(95,39,205,0.08);
            padding: 2rem 2.5rem;
            margin-top: 2rem;
        }
        .settings-title {
            font-size: 2rem;
            font-weight: 600;
            color: var(--secondary);
            margin-bottom: 1.5rem;
        }
        .settings-form label {
            font-weight: 500;
            color: #575366;
            margin-bottom: 0.5rem;
            display: block;
        }
        .settings-form input[type="text"],
        .settings-form input[type="email"],
        .settings-form input[type="password"] {
            width: 100%;
            padding: 0.7rem 1rem;
            border: 1px solid #e0e0e0;
            border-radius: 6px;
            margin-bottom: 1.2rem;
            font-size: 1rem;
            background: #f8f7ff;
            transition: border 0.2s;
        }
        .settings-form input:focus {
            border: 1.5px solid var(--secondary);
            outline: none;
        }
        .settings-form button {
            background: var(--secondary);
            color: #fff;
            border: none;
            padding: 0.7rem 2rem;
            border-radius: 6px;
            font-size: 1.1rem;
            font-weight: 500;
            cursor: pointer;
            transition: background 0.2s;
        }
        .settings-form button:hover {
            background: var(--primary);
        }
        .settings-success {
            background: #d1fae5;
            color: #065f46;
            padding: 0.7rem 1rem;
            border-radius: 6px;
            margin-bottom: 1rem;
            font-weight: 500;
        }
        .settings-error {
            background: #fee2e2;
            color: #b91c1c;
            padding: 0.7rem 1rem;
            border-radius: 6px;
            margin-bottom: 1rem;
            font-weight: 500;
        }
    </style>
</head>
<body style="background: linear-gradient(120deg, #f8fafc 0%, #e0c3fc 100%); min-height: 100vh; font-family: 'Poppins', sans-serif;">
    <div class="settings-container">
        <div class="settings-title"><i class="fas fa-cog"></i> Admin Settings</div>
        <?php if ($success): ?>
            <div class="settings-success"><?php echo $success; ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="settings-error"><?php echo $error; ?></div>
        <?php endif; ?>
        <form class="settings-form" method="post" autocomplete="off">
            <label for="email">Admin Email</label>
            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($admin_email); ?>" required>

            <label for="password">New Password <span style="color:#a1a1aa;font-weight:400;">(leave blank to keep unchanged)</span></label>
            <input type="password" id="password" name="password" placeholder="Enter new password">

            <button type="submit"><i class="fas fa-save"></i> Save Changes</button>
        </form>
    </div>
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
