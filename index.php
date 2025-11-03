<?php
session_start();
require_once 'config.php';
require_once 'config_credential.php';

// Redirect if not logged in
if (empty($_SESSION['email'])) {
    header("Location: login.php");
    exit;
}

$email = $_SESSION['email'];
$name = $_SESSION['name'] ?? null;
$role = $_SESSION['role'] ?? null;
$position = $_SESSION['position'] ?? null;

// Fetch from credential table (login data)
if (empty($name) || empty($role) || empty($position)) {
    list($ok, $rows) = supabase_select_credential(
        ["name", "role", "email", "position"],
        "email=eq." . urlencode($email)
    );

    if ($ok && !empty($rows)) {
        $_SESSION['name'] = $rows[0]['name'] ?? 'Unknown';
        $_SESSION['role'] = $rows[0]['role'] ?? 'User';
        $_SESSION['position'] = $rows[0]['position'] ?? 'Not Set';

        $name = $_SESSION['name'];
        $role = $_SESSION['role'];
        $position = $_SESSION['position'];
    } else {
        $name = 'Guest';
        $role = 'User';
        $position = 'Not Set';
    }
}

$isAdmin = (strtolower($role) === 'admin');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>🎄 Christmas Party 2025</title>
<link rel="stylesheet" href="css/index.css">
</head>
<body>

<div class="snow"></div>

<header>
    <div class="header-left">
        <img src="logo.png" alt="Logo" class="logo">
    </div>
    <div class="header-center">
        <h1>🎄 Christmas Party 2025 🎅</h1>
        <p>Rephil Group of Companies</p>
    </div>
    <div class="header-right">
        <?php if ($isAdmin): ?>
            <a href="admin.php" class="btn primary">👨‍💼 View Listing</a>
            <a href="signup.php" class="btn secondary">➕ New Account</a>
        <?php endif; ?>
        <a href="logout.php" class="btn secondary">🚪 Logout</a>
    </div>
</header>

<main>
    <div class="card">
        <h2>Welcome, <?= htmlspecialchars($name) ?>!</h2>
        <p><strong>Email:</strong> <?= htmlspecialchars($email) ?></p>
        <p><strong>Position:</strong> <?= htmlspecialchars($position) ?></p>
        <hr>
        <p class="greeting">🎉 We’re excited to celebrate this Christmas Party with you!</p>
        <div class="actions">
            <?php if ($isAdmin): ?>
                <a href="admin.php" class="btn primary" target="_blank">Go to Admin Page</a>
            <?php endif; ?>
			 <a href="status.php" class="btn primary" target="_blank">Check Status</a>
        </div>
    </div>
</main>

<footer>
    <p>© 2025 Rephil Group of Companies | Christmas Party</p>
</footer>

</body>
</html>
