<?php
require 'config.php';

// Fetch Auth users
$url = rtrim($supabase_url, '/') . '/auth/v1/admin/users';
$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "apikey: $supabase_service_key",
    "Authorization: Bearer $supabase_service_key",
    "Content-Type: application/json"
]);
$response = curl_exec($ch);
curl_close($ch);
$data = json_decode($response, true);
$authUsers = $data['users'] ?? [];

// Fetch roles from 'credential' table
list($ok, $credentials) = supabase_query("credential?select=id,email,role,name");
$credentialMap = [];
if ($ok && !empty($credentials)) {
    foreach ($credentials as $c) {
        $credentialMap[$c['id']] = [
            'role' => $c['role'],
            'name' => $c['name'],
            'email' => $c['email']
        ];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Supabase Auth Users with Role</title>
<style>
table { border-collapse: collapse; width: 90%; margin: 20px auto; }
th, td { border:1px solid #ccc; padding:8px; text-align:left; }
th { background:#f0f0f0; }
.btn { padding:4px 8px; border-radius:4px; text-decoration:none; color:#fff; }
.edit { background:#2563eb; }
</style>
</head>
<body>

<h2 style="text-align:center;">Supabase Auth Users</h2>

<?php if(!empty($authUsers)): ?>
<table>
    <thead>
        <tr>
            <th>ID</th>
            <th>Email</th>
            <th>Name</th>
            <th>Role</th>
            <th>Created</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach($authUsers as $u): 
            $cred = $credentialMap[$u['id']] ?? ['role'=>'user','name'=>''];
        ?>
        <tr>
            <td><?= htmlspecialchars($u['id']) ?></td>
            <td><?= htmlspecialchars($u['email']) ?></td>
            <td><?= htmlspecialchars($cred['name']) ?></td>
            <td><?= htmlspecialchars($cred['role']) ?></td>
            <td><?= htmlspecialchars($u['created_at']) ?></td>
            <td>
                <a href="edit_role.php?id=<?= urlencode($u['id']) ?>" class="btn edit">Edit Role</a>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php else: ?>
<p style="text-align:center;">No users found.</p>
<?php endif; ?>

</body>
</html>
