<?php
session_start();
require 'config.php';

if (empty($_SESSION['email'])) {
    header("Location: login.php");
    exit;
}

$uploadDir = __DIR__ . '/user_photos';
if (!file_exists($uploadDir)) mkdir($uploadDir, 0777, true);

if (!isset($_GET['id'])) {
    die("No user ID provided.");
}

$user_id = $_GET['id'];

// Fetch user from Supabase
$url = rtrim($supabase_url, '/') . '/rest/v1/users?id=eq.' . urlencode($user_id);
$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "apikey: $supabase_anon_key",
    "Authorization: Bearer $supabase_anon_key",
    "Content-Type: application/json",
]);
$response = curl_exec($ch);
$err = curl_error($ch);
curl_close($ch);

if ($err) die("Error fetching user: $err");

$userData = json_decode($response, true);
if (empty($userData)) die("User not found.");

$user = $userData[0];

// Handle update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $verified = isset($_POST['phone_verified']) ? 'true' : 'false';
    $photo_url = $user['photo_url'] ?? '';

    if (!empty($_FILES['photo']['name'])) {
        $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
        $fileName = uniqid('photo_') . '.' . strtolower($ext);
        $targetFile = $uploadDir . '/' . $fileName;

        if (move_uploaded_file($_FILES['photo']['tmp_name'], $targetFile)) {
            $photo_url = 'user_photos/' . $fileName;
        }
    }

    $updateData = json_encode([
        'photo_url' => $photo_url,
        'phone_verified' => ($verified === 'true')
    ]);

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PATCH');
    curl_setopt($ch, CURLOPT_POSTFIELDS, $updateData);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "apikey: $supabase_anon_key",
        "Authorization: Bearer $supabase_anon_key",
        "Content-Type: application/json",
        "Prefer: return=representation"
    ]);
    $updateRes = curl_exec($ch);
    $updateErr = curl_error($ch);
    curl_close($ch);

    if ($updateErr) {
        echo "<p style='color:red; text-align:center; margin-top:20px;'>❌ Error updating user: $updateErr</p>";
    } else {
        echo "<div style='text-align:center; margin-top:30px;'>
                <h2 style='color:#22c55e;'>✅ User Updated Successfully!</h2>
                <p style='color:#333;'>Verification status or photo updated successfully.</p>
                <a href='admin.php' style='
                    display:inline-block;
                    background:#6a0dad;
                    color:#fff;
                    padding:8px 14px;
                    border-radius:6px;
                    text-decoration:none;
                    margin-top:10px;
                '>← Back to Admin Page</a>
              </div>";
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>🎄 Edit User - K-Verse Party 2025 🎅</title>
<style>
body {
  font-family: 'Segoe UI', sans-serif;
  margin: 0;
  padding: 0;
  color: #fff;
  min-height: 100vh;
  display: flex;
  justify-content: center;
  align-items: center;
  background: radial-gradient(
    circle at 50% 45%,
    rgba(255, 214, 120, 0.45) 0%, 
    rgba(160, 60, 200, 0.95) 35%, 
    rgba(90, 30, 150, 1) 65%, 
    rgba(35, 10, 65, 1) 100%
  );
  background-attachment: fixed;
  text-align: center;
}

/* Snow effect */
.snowflake {
  position: fixed;
  top: 0;
  color: white;
  font-size: 1.5em;
  animation: snow 10s linear infinite;
}
@keyframes snow {
  0% { transform: translateY(0); opacity: 1; }
  100% { transform: translateY(100vh); opacity: 0; }
}
.snowflake:nth-child(odd) { animation-duration: 12s; }
.snowflake:nth-child(even) { animation-duration: 9s; }

/* Card layout */
.container {
  background: rgba(255, 255, 255, 0.95);
  color: #222;
  padding: 30px 35px;
  border-radius: 18px;
  width: 370px;
  box-shadow: 0 8px 30px rgba(0,0,0,0.3);
  animation: fadeIn 0.8s ease;
}

h2 {
  color: #6a0dad;
  font-size: 1.4em;
  margin-bottom: 15px;
}

label {
  display: block;
  text-align: left;
  margin-top: 12px;
  font-weight: bold;
  color: #333;
}

input[type=text], input[type=file] {
  width: 100%;
  padding: 8px 10px;
  border: 1px solid #ccc;
  border-radius: 8px;
  margin-top: 5px;
  font-size: 0.9em;
}

.user-photo-preview {
  width: 90px;
  height: 90px;
  border-radius: 10px;
  object-fit: cover;
  margin-top: 10px;
  border: 2px solid #ccc;
  box-shadow: 0 2px 6px rgba(0,0,0,0.1);
}

/* Buttons */
button {
  margin-top: 20px;
  background: linear-gradient(90deg, #7e22ce, #a855f7);
  border: none;
  padding: 10px 20px;
  border-radius: 8px;
  color: white;
  font-size: 15px;
  cursor: pointer;
  transition: 0.3s;
}
button:hover {
  transform: scale(1.05);
  background: linear-gradient(90deg, #9333ea, #c084fc);
}

a.button {
  display: inline-block;
  text-decoration: none;
  background: #6b7280;
  color: white;
  padding: 8px 12px;
  border-radius: 8px;
  margin-top: 12px;
  transition: 0.3s;
}
a.button:hover {
  background: #4b5563;
}

/* Smooth fade-in */
@keyframes fadeIn {
  from { opacity: 0; transform: scale(0.96); }
  to { opacity: 1; transform: scale(1); }
}

/* Responsive */
@media (max-width: 480px) {
  .container {
    width: 85%;
    padding: 20px;
  }
  input[type=text], input[type=file] {
    font-size: 0.85em;
  }
  button {
    width: 100%;
  }
}
</style>
</head>
<body>

<!-- Snow overlay -->
<div class="snowflake" style="left:10%;">❄</div>
<div class="snowflake" style="left:30%;">❅</div>
<div class="snowflake" style="left:50%;">❆</div>
<div class="snowflake" style="left:70%;">❄</div>
<div class="snowflake" style="left:90%;">❅</div>

<div class="container">
  <h2>🎄 Edit Attendee & Verification 🎅</h2>
  <form method="POST" enctype="multipart/form-data">
    <label>Name:</label>
    <input type="text" name="name" value="<?= htmlspecialchars($user['name']) ?>" disabled>

    <label>Phone:</label>
    <input type="text" name="phone" value="<?= htmlspecialchars($user['phone']) ?>" disabled>

    <label>Department:</label>
    <input type="text" name="department" value="<?= htmlspecialchars($user['department']) ?>" disabled>

    <label>Upload New Photo:</label>
    <input type="file" name="photo" accept="image/*">
    <?php if (!empty($user['photo_url'])): ?>
        <img src="<?= htmlspecialchars($user['photo_url']) ?>" class="user-photo-preview" alt="Current Photo">
    <?php endif; ?>

    <label>
      <input type="checkbox" name="phone_verified" <?= !empty($user['phone_verified']) ? 'checked' : '' ?>> Verified for Attendance
    </label>

    <button type="submit">💾 Save Changes</button>
    <br>
    <a href="admin.php" class="button">← Back</a>
  </form>
</div>

</body>
</html>
