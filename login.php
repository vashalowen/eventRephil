<?php
session_start();
require 'config.php';
require 'config_credential.php'; // Handles credential table

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($email) || empty($password)) {
        $errors[] = "Email and password are required.";
    } else {
        // Step 1: Login via Supabase Auth
        $ch = curl_init(rtrim($supabase_url, '/') . "/auth/v1/token?grant_type=password");
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode([
                'email' => $email,
                'password' => $password
            ]),
            CURLOPT_HTTPHEADER => [
                "apikey: $supabase_anon_key",
                "Content-Type: application/json"
            ]
        ]);

        $res = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);

        if ($err) {
            $errors[] = "cURL Error: $err";
        } else {
            $resData = json_decode($res, true);

            if (isset($resData['user']['email'])) {
                $email = $resData['user']['email'];

                // Step 2: Fetch additional data from credential table
                list($ok, $cred) = supabase_select_credential(
                    ["name", "role", "email", "position"],
                    "email=eq." . urlencode($email)
                );

                if (!$ok || empty($cred)) {
                    $errors[] = "Your account exists in Auth but not in Credential table.";
                } else {
                    // Step 3: Set session variables
                    $_SESSION['email'] = $email;
                    $_SESSION['name'] = $cred[0]['name'] ?? 'Unknown';
                    $_SESSION['role'] = $cred[0]['role'] ?? 'User';
                    $_SESSION['position'] = $cred[0]['position'] ?? '';
                    $_SESSION['is_admin'] = (strtolower($_SESSION['role']) === 'admin');

                    // Step 4: Redirect based on role
                    if ($_SESSION['is_admin']) {
                        header("Location: admin.php");
                    } else {
                        header("Location: index.php");
                    }
                    exit;
                }
            } else {
                $errors[] = "Login failed: Invalid credentials.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>🎄 Rephil Login | Into the K-Verse Year-End Party 2025</title>
<link rel="stylesheet" href="css/login.css">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body>
<div class="login-container">

  <!-- LEFT SIDE: Logo and Greeting -->
  <div class="login-left">
    <img src="logo.png" alt="Rephil Group Logo" class="logo">
    <h1>🎄 Into the K-Verse Year-End Party 2025 🎄</h1>
    <p>Welcome! Please sign in to join the celebration.</p>
  </div>

  <!-- RIGHT SIDE: Login Form -->
  <div class="login-right">
    <h2>🎅 Login to Rephil Access</h2>

    <?php if ($errors): ?>
        <?php foreach ($errors as $e): ?>
            <p class="error">❌ <?= htmlspecialchars($e) ?></p>
        <?php endforeach; ?>
    <?php endif; ?>

    <?php if (isset($_GET['registered'])): ?>
        <p class="success">✅ Registered successfully! Please login.</p>
    <?php endif; ?>

    <form method="POST">
      <label>Email</label>
      <input type="email" name="email" placeholder="you@rephil.com.ph" required>

      <label>Password</label>
      <input type="password" name="password" placeholder="••••••••••" required>

      <button type="submit">🎁 Login</button>
    </form>

    <p class="footer-note">© 2025 Rephil Group of Companies | Christmas Party</p>
  </div>

</div>

<!-- Falling snow -->
<div class="snowflake">❄</div>
<div class="snowflake">✻</div>
<div class="snowflake">❅</div>
<div class="snowflake">❆</div>
<div class="snowflake">❄</div>

</body>
</html>
