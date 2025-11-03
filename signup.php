<?php
session_start();
require 'config.php'; // Make sure $supabase_url and $supabase_service_key are defined

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $position = trim($_POST['position'] ?? '');
    $role = trim($_POST['role'] ?? 'User');

    if (!$name || !$email || !$password || !$position || !$role) {
        $error = 'All fields are required.';
    } else {
        // ✅ Step 0: Check if email already exists in Supabase (Auth)
        $checkUrl = rtrim($supabase_url, '/') . '/rest/v1/credential?email=eq.' . urlencode($email);
        
        $ch = curl_init($checkUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "apikey: $supabase_service_key",
            "Authorization: Bearer $supabase_service_key",
            "Content-Type: application/json",
            "Prefer: count=exact"
        ]);
        $checkResponse = curl_exec($ch);
        $checkErr = curl_error($ch);
        curl_close($ch);

        if ($checkErr) {
            $error = "Database check failed: $checkErr";
        } else {
            $checkData = json_decode($checkResponse, true);
            if (!empty($checkData)) {
                // 🚫 Email already exists
                $error = 'This email is already registered. Please log in.';
            } else {
                // ✅ Step 1: Register user in Supabase Auth
                $payload = json_encode([
                    'email' => $email,
                    'password' => $password
                ]);

                $ch = curl_init(rtrim($supabase_url, '/') . '/auth/v1/signup');
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
                curl_setopt($ch, CURLOPT_HTTPHEADER, [
                    "apikey: $supabase_anon_key",
                    "Content-Type: application/json"
                ]);

                $response = curl_exec($ch);
                $err = curl_error($ch);
                curl_close($ch);

                if ($err) {
                    $error = "cURL Error: $err";
                } else {
                    $resData = json_decode($response, true);

                    if (isset($resData['error'])) {
                        $error = $resData['error_description'] ?? $resData['error'];
                    } elseif (isset($resData['user']['id'])) {
                        $userId = $resData['user']['id'];

                        // ✅ Step 2: Insert into credential table
                        $profile = [
                            'id' => $userId,
                            'name' => $name,
                            'email' => $email,
                            'position' => $position,
                            'role' => $role
                        ];

                        list($ok, $res) = supabase_query('credential', 'POST', $profile, $supabase_service_key);

                        if (!$ok) {
                            $error = "Failed to save in credential table: " . json_encode($res);
                        } else {
                            header('Location: login.php?registered=1');
                            exit;
                        }
                    } else {
                        $error = "Registration failed: Unknown error.";
                    }
                }
            }
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>🎄 Register - Christmas Party 2025</title>
<link rel="stylesheet" href="css/register.css">
</head>
<body>

<div class="container">
  <h2>🎄 Register</h2>
  <p class="subtitle">Join our 2025 Christmas Party!</p>

  <?php if($error): ?><p class="error"><?= htmlspecialchars($error) ?></p><?php endif; ?>
  <?php if($success): ?><p class="success"><?= htmlspecialchars($success) ?></p><?php endif; ?>

  <form method="POST">
    <div class="input-group">
      <input type="text" name="name" placeholder="Full Name" required>
    </div>

    <div class="input-group">
      <input type="email" name="email" placeholder="Email" required>
    </div>

    <div class="input-group">
      <input type="password" name="password" placeholder="Password" required>
    </div>

    <div class="input-group">
      <input type="text" name="position" placeholder="Position (e.g. IT Staff, HR, Manager)" required>
    </div>


    <div class="input-group">
      <input type="text" name="role" placeholder="Position (e.g. IT Staff, HR, Manager)" value="User" hidden>
    </div>

<!-- 
    <div class="input-group">
      <select name="role" required>
        <option value="" disabled selected>Select Role</option>
        <option value="User">User</option>
        <option value="Admin">Admin</option>
      </select>
    </div>
-->
    <button type="submit">✨ Sign Up</button>
  </form>

  <p class="footer">Already have an account? <a href="login.php">Login here</a></p>
</div>

<script src="js/register.js"></script>
</body>
</html>
