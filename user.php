<?php
require 'config.php';
requireRole('Admin');
$pdo = getPDO();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'tambah') {
        $hash = password_hash($_POST['password']??'password', PASSWORD_BCRYPT);
        try {
            $pdo->prepare("INSERT INTO users (nama,email,username,password,no_hp,alamat,role) VALUES (?,?,?,?,?,?,?)")
                ->execute([trim($_POST['nama']??''), trim($_POST['email']??''), trim($_POST['username']??''), $hash,
                           trim($_POST['no_hp']??''), trim($_POST['alamat']??''), $_POST['role']??'Desainer']);
            setFlash('success','User berhasil ditambahkan.');
        } catch (Exception $e) {
            setFlash('danger','Username atau email sudah digunakan.');
        }
    } elseif ($action === 'edit') {
        $params = [trim($_POST['nama']??''), trim($_POST['email']??''), trim($_POST['no_hp']??''), trim($_POST['alamat']??''), $_POST['role']??'Desainer'];
        if (!empty($_POST['password'])) {
            $params[] = password_hash($_POST['password'], PASSWORD_BCRYPT);
            $params[] = (int)$_POST['id'];
            $pdo->prepare("UPDATE users SET nama=?,email=?,no_hp=?,alamat=?,role=?,password=? WHERE id=?")->execute($params);
        } else {
            $params[] = (int)$_POST['id'];
            $pdo->prepare("UPDATE users SET nama=?,email=?,no_hp=?,alamat=?,role=? WHERE id=?")->execute($params);
        }
        setFlash('success','User berhasil diperbarui.');
    } elseif ($action === 'hapus') {
        $pdo->prepare("DELETE FROM users WHERE id=?")->execute([(int)$_POST['id']]);
        setFlash('success','User berhasil dihapus.');
    }
    header('Location: user.php'); exit;
}

$q = trim($_GET['q'] ?? '');
if ($q) {
    $s = $pdo->prepare("SELECT * FROM users WHERE nama LIKE ? OR email LIKE ? OR username LIKE ? ORDER BY nama");
    $s->execute(["%$q%","%$q%","%$q%"]);
} else {
    $s = $pdo->query("SELECT * FROM users ORDER BY nama");
}
$list = $s->fetchAll();

$editUser  = null;
$hapusId   = null;
$hapusNama = '';
if (!empty($_GET['edit'])) {
    $eu = $pdo->prepare("SELECT * FROM users WHERE id=?");
    $eu->execute([(int)$_GET['edit']]); $editUser = $eu->fetch();
}
if (!empty($_GET['hapus'])) {
    $hu = $pdo->prepare("SELECT * FROM users WHERE id=?");
    $hu->execute([(int)$_GET['hapus']]); $hd = $hu->fetch();
    if ($hd) { $hapusId = $hd['id']; $hapusNama = $hd['nama']; }
}

layoutStart('user');
?>
<div class="card">
  <div class="page-header">
    <span class="page-title">Kelola  User</span>
    <div class="page-header-right">
      <form method="GET" style="display:contents">
        <div class="search-bar"><span>&#128269;</span>
          <input type="text" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Cari dengan kata kunci..">
        </div>
        <button type="submit" class="btn btn-secondary">Cari</button>
      </form>
      <button class="btn-icon" onclick="document.getElementById('modal-tambah').style.display='flex'" title="Tambah">+</button>
    </div>
  </div>
  <?php showFlash(); ?>
  <table>
    <thead><tr><th>No</th><th>Nama</th><th>Username</th><th>No HP</th><th>Alamat</th><th>Role</th><th>AKSI</th></tr></thead>
    <tbody>
    <?php foreach ($list as $i => $u): ?>
    <tr>
      <td><?= $i+1 ?></td>
      <td><?= htmlspecialchars($u['nama']) ?></td>
      <td><?= htmlspecialchars($u['username']) ?></td>
      <td><?= htmlspecialchars($u['no_hp']??'') ?></td>
      <td><?= htmlspecialchars($u['alamat']??'') ?></td>
      <td><?= htmlspecialchars($u['role']) ?></td>
      <td>
        <a href="user.php?<?= $q?'q='.urlencode($q).'&':'' ?>edit=<?= $u['id'] ?>" class="btn-link-edit">EDIT</a>
        <a href="user.php?<?= $q?'q='.urlencode($q).'&':'' ?>hapus=<?= $u['id'] ?>" class="btn-link-hapus">HAPUS</a>
      </td>
    </tr>
    <?php endforeach; ?>
    <?php if (empty($list)): ?>
      <tr><td colspan="7" style="text-align:center;color:#aaa;padding:20px">Tidak ada data</td></tr>
    <?php endif; ?>
    </tbody>
  </table>
</div>

<!-- ── Modal Tambah ── -->
<div id="modal-tambah" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:100;align-items:center;justify-content:center">
  <div style="background:#fff;border-radius:16px;padding:28px;width:420px;max-width:95vw;box-shadow:0 8px 40px rgba(0,0,0,.2);position:relative;max-height:90vh;overflow-y:auto">
    <h3 style="font-size:17px;font-weight:700;margin-bottom:18px">Tambah User</h3>
    <form method="POST">
      <input type="hidden" name="action" value="tambah">
      <div class="form-group"><label class="form-label">Nama :</label><input type="text" name="nama" required></div>
      <div class="form-group"><label class="form-label">Username :</label><input type="text" name="username" required></div>
      <div class="form-group"><label class="form-label">Password :</label><input type="password" name="password" required></div>
      <div class="form-group"><label class="form-label">No Hp :</label><input type="text" name="no_hp"></div>
      <div class="form-group"><label class="form-label">Alamat :</label><input type="text" name="alamat"></div>
      <div class="form-group"><label class="form-label">Role :</label>
        <select name="role">
          <option>Admin</option><option selected>Desainer</option><option>Akuntan</option>
        </select></div>
      <div style="text-align:center;margin-top:16px">
        <button type="submit" class="btn btn-secondary" style="width:100%">Simpan</button>
      </div>
    </form>
    <button onclick="document.getElementById('modal-tambah').style.display='none'"
      style="position:absolute;top:12px;right:16px;background:none;border:none;font-size:20px;cursor:pointer;color:#aaa">&times;</button>
  </div>
</div>

<!-- ── Modal Edit ── -->
<?php if ($editUser): ?>
<div style="display:flex;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:100;align-items:center;justify-content:center">
  <div style="background:#fff;border-radius:16px;padding:28px;width:420px;max-width:95vw;box-shadow:0 8px 40px rgba(0,0,0,.2);position:relative;max-height:90vh;overflow-y:auto">
    <h3 style="font-size:17px;font-weight:700;margin-bottom:18px">Edit User</h3>
    <form method="POST">
      <input type="hidden" name="action" value="edit">
      <input type="hidden" name="id" value="<?= $editUser['id'] ?>">
      <div class="form-group"><label class="form-label">Nama :</label>
        <input type="text" name="nama" value="<?= htmlspecialchars($editUser['nama']) ?>" required></div>
      <div class="form-group"><label class="form-label">Username :</label>
        <input type="text" value="<?= htmlspecialchars($editUser['username']) ?>" readonly style="opacity:.6"></div>
      <div class="form-group"><label class="form-label">Password : <small style="color:#aaa;font-weight:400">(kosongkan jika tidak diubah)</small></label>
        <input type="password" name="password" value="<?= htmlspecialchars($editUser['password']) ?>"></div>
      <div class="form-group"><label class="form-label">No Hp :</label>
        <input type="text" name="no_hp" value="<?= htmlspecialchars($editUser['no_hp']??'') ?>"></div>
      <div class="form-group"><label class="form-label">Alamat :</label>
        <input type="text" name="alamat" value="<?= htmlspecialchars($editUser['alamat']??'') ?>"></div>
      <div class="form-group"><label class="form-label">Role :</label>
        <select name="role">
          <option <?= $editUser['role']==='Admin'?'selected':'' ?>>Admin</option>
          <option <?= $editUser['role']==='Desainer'?'selected':'' ?>>Desainer</option>
          <option <?= $editUser['role']==='Akuntan'?'selected':'' ?>>Akuntan</option>
        </select></div>
      <div style="text-align:center;margin-top:16px">
        <button type="submit" class="btn btn-secondary" style="width:100%">Simpan</button>
      </div>
    </form>
    <a href="user.php<?= $q?'?q='.urlencode($q):'' ?>"
      style="position:absolute;top:12px;right:16px;font-size:20px;color:#aaa;text-decoration:none">&times;</a>
  </div>
</div>
<?php endif; ?>

<!-- ── Dialog Konfirmasi Hapus ── -->
<?php if ($hapusId): ?>
<div style="display:flex;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:100;align-items:center;justify-content:center">
  <div style="background:#fff;border-radius:16px;padding:36px 32px;width:360px;max-width:95vw;text-align:center;box-shadow:0 8px 40px rgba(0,0,0,.2)">
    <div style="font-size:22px;font-weight:700;margin-bottom:12px">HAPUS ?</div>
    <div style="font-size:14px;color:#555;margin-bottom:28px">
      Apakah anda yakin ingin Menghapus<br><b><?= htmlspecialchars($hapusNama) ?></b>?
    </div>
    <div style="display:flex;gap:16px;justify-content:center">
      <a href="user.php<?= $q?'?q='.urlencode($q):'' ?>" class="btn btn-secondary" style="min-width:80px">Tidak</a>
      <form method="POST" style="display:inline">
        <input type="hidden" name="action" value="hapus">
        <input type="hidden" name="id" value="<?= $hapusId ?>">
        <button type="submit" class="btn btn-danger" style="min-width:80px">Ya</button>
      </form>
    </div>
  </div>
</div>
<?php endif; ?>

<?php layoutEnd(); ?>
