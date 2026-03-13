<?php
// ==============================
// HANDLE DELETE
// ==============================
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {

    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
    $stmt->execute([$_GET['id']]);

    echo "<script>
        window.location.href='?page=users&message=User berhasil dihapus';
    </script>";
    exit();
}


// ==============================
// HANDLE ADD USER
// ==============================
if (($_POST['action'] ?? '') === 'add') {

    $username = trim($_POST['username']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role     = $_POST['role'];

    $stmt = $pdo->prepare("
        INSERT INTO users (username, password, role)
        VALUES (?, ?, ?)
    ");
    $stmt->execute([$username, $password, $role]);

    echo "<script>
        window.location.href='?page=users&message=User berhasil ditambahkan';
    </script>";
    exit();
}


// ==============================
// HANDLE EDIT USER
// ==============================
if (($_POST['action'] ?? '') === 'edit') {

    $id       = $_POST['id'];
    $username = trim($_POST['username']);
    $role     = $_POST['role'];

    if (!empty($_POST['password'])) {

        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

        $stmt = $pdo->prepare("
            UPDATE users
            SET username = ?, password = ?, role = ?
            WHERE id = ?
        ");
        $stmt->execute([$username, $password, $role, $id]);

    } else {

        $stmt = $pdo->prepare("
            UPDATE users
            SET username = ?, role = ?
            WHERE id = ?
        ");
        $stmt->execute([$username, $role, $id]);
    }

    echo "<script>
        window.location.href='?page=users&message=User berhasil diupdate';
    </script>";
    exit();
}


// ==============================
// GET USERS
// ==============================
$users = $pdo->query("
    SELECT id, username, role
    FROM users
    ORDER BY id
")->fetchAll();
?>

<div class="card">
    <h2>Manajemen User</h2>

    <?php if (isset($_GET['message'])): ?>
        <div style="color: green; margin-bottom:1rem;">
            <?= htmlspecialchars($_GET['message']); ?>
        </div>
    <?php endif; ?>


    <!-- ================= ADD USER ================= -->
    <h3>Tambah User Baru</h3>

    <form method="POST">
        <input type="hidden" name="action" value="add">

        <div class="form-group">
            <label>Username</label>
            <input type="text" name="username" required>
        </div>

        <div class="form-group">
            <label>Password</label>
            <input type="password" name="password" required>
        </div>

        <div class="form-group">
            <label>Role</label>
            <select name="role" required>
                <option value="admin">Admin</option>
                <option value="user">User</option>
                <option value="reception">Reception</option>
                <option value="konselor">Konselor</option>
            </select>
        </div>

        <button type="submit">Tambah User</button>
    </form>


    <!-- ================= LIST USER ================= -->
    <h3>Daftar User</h3>

    <table>
        <thead>
        <tr>
            <th>ID</th>
            <th>Username</th>
            <th>Role</th>
            <th>Aksi</th>
        </tr>
        </thead>

        <tbody>
        <?php foreach ($users as $user): ?>
            <tr>
                <td><?= $user['id']; ?></td>
                <td><?= htmlspecialchars($user['username']); ?></td>
                <td><?= htmlspecialchars(ucfirst($user['role'])); ?></td>
                <td>

<button onclick='editUser(
<?= $user["id"] ?>,
<?= json_encode($user["username"]) ?>,
<?= json_encode($user["role"]) ?>
)'>Edit</button>

<button class="btn-danger"
onclick="confirmDelete(<?= $user['id']; ?>,'<?= htmlspecialchars($user['username']); ?>')">
Hapus
</button>

                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>



<!-- ================= EDIT MODAL ================= -->
<div id="editModal"
style="display:none;position:fixed;top:0;left:0;width:100%;height:100%;
background:rgba(0,0,0,0.5);justify-content:center;align-items:center;">

<div style="background:white;padding:2rem;border-radius:8px;width:400px;">

<h3>Edit User</h3>

<form method="POST">
<input type="hidden" name="action" value="edit">
<input type="hidden" name="id" id="editId">

<div class="form-group">
<label>Username</label>
<input type="text" name="username" id="editUsername" required>
</div>

<div class="form-group">
<label>Password (kosongkan jika tidak diubah)</label>
<input type="password" name="password">
</div>

<div class="form-group">
<label>Role</label>
<select name="role" id="editRole" required>
<option value="admin">Admin</option>
<option value="user">User</option>
<option value="reception">Reception</option>
<option value="konselor">Konselor</option>
</select>
</div>

<div style="display:flex;gap:1rem;">
<button type="submit">Update</button>
<button type="button"
onclick="document.getElementById('editModal').style.display='none'">
Batal
</button>
</div>

</form>
</div>
</div>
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


<script>
function editUser(id, username, role) {

    document.getElementById('editId').value = id;
    document.getElementById('editUsername').value = username;

    const roleSelect = document.getElementById('editRole');
    roleSelect.value = role.trim();

    document.getElementById('editModal').style.display = 'flex';
}
</script>
<div class="dashboard-footer">
2026 © Powered by <b>KONSULTIES</b>
</div>