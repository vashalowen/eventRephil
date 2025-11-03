<?php
require_once 'config_credential.php';

// Fetch credential table data
list($ok, $rows) = supabase_select_credential(
    ["id", "name", "email", "role", "created_at"],
    "order=created_at.desc"
);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Credential Table Test</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f6f6f6; }
        table { border-collapse: collapse; width: 100%; background: #fff; }
        th, td { border: 1px solid #ccc; padding: 10px; text-align: left; }
        th { background: #007bff; color: white; }
        tr:nth-child(even) { background: #f9f9f9; }
        .error { color: red; }
        .success { color: green; }
    </style>
</head>
<body>
    <h2>🔍 Credential Table Test</h2>
    <?php
    if (!$ok) {
        echo "<p class='error'>❌ Error fetching data: $rows</p>";
    } elseif (empty($rows)) {
        echo "<p>No records found in <b>credential</b> table.</p>";
    } else {
        echo "<p class='success'>✅ Successfully loaded credential data!</p>";
        echo "<table>";
        echo "<tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Created At</th></tr>";
        foreach ($rows as $r) {
            echo "<tr>";
            echo "<td>{$r['id']}</td>";
            echo "<td>{$r['name']}</td>";
            echo "<td>{$r['email']}</td>";
            echo "<td>{$r['role']}</td>";
            echo "<td>{$r['created_at']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    ?>
</body>
</html>
