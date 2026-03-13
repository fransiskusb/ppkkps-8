<?php
$users = $pdo->query("SELECT username, role FROM users ORDER BY role, username")->fetchAll();
?>
<style>
    .dashboard-footer{
margin-top:60px;
padding:20px;
text-align:center;
font-size:13px;
color:#6b7280;
border-top:1px solid #e5e7eb;
box-shadow:0 -2px 8px rgba(0,0,0,0.03);
}
</style>
<div class="card">
    <h2>Laporan User</h2>
    
    <table>
        <thead>
            <tr>
                <th>Username</th>
                <th>Role</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($users as $user): ?>
            <tr>
                <td><?php echo htmlspecialchars($user['username']); ?></td>
                <td><?php echo htmlspecialchars($user['role']); ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<div class="dashboard-footer">
2026 © Powered by <b>KONSULTIES</b>
</div>