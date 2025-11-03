<?php
session_start();
require 'config.php';

// Fetch verification stats
$verifiedCount = $unverifiedCount = $totalCount = 0;

// Query Supabase for user list
list($ok, $res) = supabase_query("users?select=id,phone_verified");

if ($ok && is_array($res)) {
    $totalCount = count($res);
    foreach ($res as $u) {
        if (!empty($u['phone_verified']) && $u['phone_verified'] === true) {
            $verifiedCount++;
        } else {
            $unverifiedCount++;
        }
    }
}

// Check admin
if (empty($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
        header("Location: login.php");
    exit;
	
}

// Fetch attendees from Supabase
list($okUsers, $users) = supabase_query("users?select=*&order=created_at.desc");
if (!$okUsers) $users = [];
?>
<!DOCTYPE html>
<html lang="en">
<head>

<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<link rel="stylesheet" href="css/admin.css">
<script src="https://davidshimjs.github.io/qrcodejs/qrcode.min.js"></script>
<script src="script.js" defer></script>

<title>🎄 Admin - Christmas Party Attendees</title>
<!--  <link rel="stylesheet" href="style.css">   -->
 <link rel="stylesheet" href="css/admin.css">
 

</head>
<body>

<header>
  <div class="header-left">
    <img src="logo.png" alt="Rephil Group Logo" class="logo">
  </div>

  <div class="header-center">
    <h1>🎄 Into the K-Verse Year-End Party 2025 Admin Portal 🎅</h1>
    <p>Welcome, <?= htmlspecialchars($_SESSION['name'] ?? $_SESSION['email'] ?? 'Admin') ?>!</p>
  </div>
  <div class="header-right">
    <!-- <a href="add_user.php" class="btn primary">+ Add Attendee</a> -->
	<a href="http://rus.rephil.ph/event2025/signup_user.php" class="btn primary">+ Link Signup</a>
    <a href="index.php" class="btn primary">🎉 Welcome Page</a>
	<!-- <a href="admin_scan.php" class="btn-scan btn primary">📸 SCAN QR</a> -->
	<!-- <a href="http://rus.rephil.ph/event2025/status.php" class="btn info" target='_blank'>🎉 Status Page</a> -->
    <a href="logout.php" class="btn secondary">🚪 Logout</a>
  </div>
</header>

<section class="search">
    <input type="text" id="searchBox" placeholder="🔍 Search by name, phone, or department">
    <select id="perPage">
        <option value="10">10 per page</option>
        <option value="20">20 per page</option>
        <option value="30">30 per page</option>
    </select>
</section>

<section class="table-container">
<div class="stats-container">
  <div class="stat-card verified">
    <h3>✅ Verified</h3>
    <p><?= $verifiedCount ?></p>
  </div>

  <div class="stat-card unverified">
    <h3>⚠️ Unverified</h3>
    <p><?= $unverifiedCount ?></p>
  </div>

  <div class="stat-card total">
    <h3>👥 Total</h3>
    <p><?= $totalCount ?></p>
  </div>
</div>

<table id="userTable">
  <thead>
    <tr>
      <th>ID</th>
      <th>Name</th>
      <th>Phone</th>
      <th>Department</th>
      <th>Photo</th>
      <th>Verified</th>
      <th>QR Code</th>
      <th>Created</th>
      <th>Actions</th>
    </tr>
  </thead>
  <tbody>
    <?php if (empty($users)): ?>
      <tr><td colspan="9" class="no-data">No attendees found.</td></tr>
    <?php else: foreach ($users as $u): ?>
      <tr>
        <td data-label="ID"><?= htmlspecialchars($u['id'] ?? '') ?></td>
        <td data-label="Name"><?= htmlspecialchars($u['name'] ?? '') ?></td>
        <td data-label="Phone"><?= htmlspecialchars($u['phone'] ?? '') ?></td>
        <td data-label="Department"><?= htmlspecialchars($u['department'] ?? '') ?></td>
        <td data-label="Photo">
            <?php if (!empty($u['photo_url'])): ?>
                <img src="<?= htmlspecialchars($u['photo_url']) ?>" alt="Photo" class="user-photo">
            <?php else: ?>—<?php endif; ?>
        </td>
        <td data-label="Verified"><?= !empty($u['phone_verified']) ? '✅' : '❌' ?></td>
        <td data-label="QR Code">
            <?php if (!empty($u['qr_code'])): ?>
                <div class="qr-cell" data-qr="<?= htmlspecialchars($u['qr_code']) ?>">
  
</div>

                <div class="qr-actions">
                    <a href="#" class="btn secondary" onclick="downloadQR('<?= htmlspecialchars($u['qr_code']) ?>'); return false;">⬇️ Download</a>
                    <a href="<?= htmlspecialchars($u['qr_code']) ?>" class="btn info" target="_blank">🔍 Verify</a>
                </div>
            <?php else: ?>—<?php endif; ?>
        </td>
        <td data-label="Created">
<?php
if (!empty($u['created_at'])) {
    try {
        $created = new DateTime($u['created_at'], new DateTimeZone('UTC'));
        $created->setTimezone(new DateTimeZone('Asia/Manila'));
        echo $created->format('F j, Y — g:i A');
    } catch (Exception $e) {
        echo htmlspecialchars($u['created_at']);
    }
}
?>
</td>

        <td data-label="Actions">
            <a href="edit_user.php?id=<?= urlencode($u['id']) ?>" class="btn edit">✏️ Update</a>
            <a href="delete_user.php?id=<?= urlencode($u['id']) ?>" class="btn delete" onclick="return confirm('Are you sure?')">🗑️ Delete</a>
        </td>
      </tr>
    <?php endforeach; endif; ?>
  </tbody>
</table>
<div id="pagination"></div>
</section>


<script>
  // ❄️ Create snowflakes dynamically
  for (let i = 0; i < 30; i++) {
    const snowflake = document.createElement("div");
    snowflake.classList.add("snowflake");
    snowflake.textContent = "❄";
    snowflake.style.left = Math.random() * 100 + "vw";
    snowflake.style.animationDuration = 5 + Math.random() * 10 + "s";
    snowflake.style.fontSize = 10 + Math.random() * 20 + "px";
    snowflake.style.animationDelay = Math.random() * 10 + "s";
    document.body.appendChild(snowflake);
  }
</script>
    <p class="footer-note">© 2025 Rephil Group of Companies | Christmas Party</p>
</body>
</html>
