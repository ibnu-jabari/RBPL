<?php
require 'config.php';
requireRole('Admin');
$pdo = getPDO();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'tambah') {
        $pdo->prepare("INSERT INTO pelanggan (nama,no_telp,alamat,jenis) VALUES (?,?,?,?)")
            ->execute([trim($_POST['nama']??''), trim($_POST['no_telp']??''), trim($_POST['alamat']??''), $_POST['jenis']??'Individu']);
        setFlash('success','Pelanggan berhasil ditambahkan.');
    } elseif ($action === 'edit') {
        $pdo->prepare("UPDATE pelanggan SET nama=?,no_telp=?,alamat=?,jenis=? WHERE id=?")
            ->execute([trim($_POST['nama']??''), trim($_POST['no_telp']??''), trim($_POST['alamat']??''), $_POST['jenis']??'Individu', (int)$_POST['id']]);
        setFlash('success','Pelanggan berhasil diperbarui.');
    } elseif ($action === 'hapus') {
        try {
            $pdo->prepare("DELETE FROM pelanggan WHERE id=?")->execute([(int)$_POST['id']]);
            setFlash('success','Pelanggan berhasil dihapus.');
        } catch (Exception $e) {
            setFlash('danger','Tidak bisa hapus: pelanggan memiliki pesanan aktif.');
        }
    }
    header('Location: pelanggan.php'); exit;
}

$q = trim($_GET['q'] ?? '');
if ($q) {
    $s = $pdo->prepare("SELECT * FROM pelanggan WHERE nama LIKE ? OR no_telp LIKE ? OR alamat LIKE ? ORDER BY nama");
    $s->execute(["%$q%","%$q%","%$q%"]);
} else {
    $s = $pdo->query("SELECT * FROM pelanggan ORDER BY nama");
}
$list = $s->fetchAll();

$editPel   = null;
$hapusId   = null;
$hapusNama = '';
if (!empty($_GET['edit'])) {
    $ep = $pdo->prepare("SELECT * FROM pelanggan WHERE id=?");
    $ep->execute([(int)$_GET['edit']]); $editPel = $ep->fetch();
}
if (!empty($_GET['hapus'])) {
    $hp = $pdo->prepare("SELECT * FROM pelanggan WHERE id=?");
    $hp->execute([(int)$_GET['hapus']]); $hd = $hp->fetch();
    if ($hd) { $hapusId = $hd['id']; $hapusNama = $hd['nama']; }
}

layoutStart('pelanggan');
?>
<div class="card">
  <div class="page-header">
    <span class="page-title">Kelola Pelanggan</span>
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
    <thead><tr><th>No</th><th>Nama</th><th>Nomor Telepon</th><th>Alamat</th><th>Jenis</th><th>AKSI</th></tr></thead>
    <tbody>
    <?php foreach ($list as $i => $p): ?>
    <tr>
      <td><?= $i+1 ?></td>
      <td><?= htmlspecialchars($p['nama']) ?></td>
      <td><?= htmlspecialchars($p['no_telp']??'') ?></td>
      <td><?= htmlspecialchars($p['alamat']??'') ?></td>
      <td><?= htmlspecialchars($p['jenis']) ?></td>
      <td>
        <a href="pelanggan.php?<?= $q?'q='.urlencode($q).'&':'' ?>edit=<?= $p['id'] ?>" class="btn-link-edit">EDIT</a>
        <a href="pelanggan.php?<?= $q?'q='.urlencode($q).'&':'' ?>hapus=<?= $p['id'] ?>" class="btn-link-hapus">HAPUS</a>
      </td>
    </tr>
    <?php endforeach; ?>
    <?php if (empty($list)): ?>
      <tr><td colspan="6" style="text-align:center;color:#aaa;padding:20px">Tidak ada data</td></tr>
    <?php endif; ?>
    </tbody>
  </table>
</div>

<!-- ── Modal Tambah ── -->
<div id="modal-tambah" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:100;align-items:center;justify-content:center">
  <div style="background:#fff;border-radius:16px;padding:28px;width:420px;max-width:95vw;box-shadow:0 8px 40px rgba(0,0,0,.2)">
    <h3 style="font-size:17px;font-weight:700;margin-bottom:18px">Tambah Pelanggan</h3>
    <form method="POST">
      <input type="hidden" name="action" value="tambah">
      <div class="form-group"><label class="form-label">Nama :</label><input type="text" name="nama" required></div>
      <div class="form-group"><label class="form-label">No Hp :</label><input type="text" name="no_telp"></div>
      <div class="form-group"><label class="form-label">Alamat :</label><input type="text" name="alamat"></div>
      <div class="form-group"><label class="form-label">Jenis</label>
        <select name="jenis"><option>Individu</option><option>Perusahaan</option></select></div>
      <div style="text-align:center;margin-top:16px">
        <button type="submit" class="btn btn-secondary" style="width:100%">Simpan</button>
      </div>
    </form>
    <button onclick="document.getElementById('modal-tambah').style.display='none'"
      style="position:absolute;top:12px;right:16px;background:none;border:none;font-size:20px;cursor:pointer;color:#aaa">&times;</button>
  </div>
</div>

<!-- ── Modal Edit ── -->
<?php if ($editPel): ?>
<div style="display:flex;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:100;align-items:center;justify-content:center">
  <div style="background:#fff;border-radius:16px;padding:28px;width:420px;max-width:95vw;box-shadow:0 8px 40px rgba(0,0,0,.2);position:relative">
    <h3 style="font-size:17px;font-weight:700;margin-bottom:18px">Edit</h3>
    <form method="POST">
      <input type="hidden" name="action" value="edit">
      <input type="hidden" name="id" value="<?= $editPel['id'] ?>">
      <div class="form-group"><label class="form-label">Nama :</label>
        <input type="text" name="nama" value="<?= htmlspecialchars($editPel['nama']) ?>" required></div>
      <div class="form-group"><label class="form-label">No Hp :</label>
        <input type="text" name="no_telp" value="<?= htmlspecialchars($editPel['no_telp']??'') ?>"></div>
      <div class="form-group"><label class="form-label">Alamat :</label>
        <input type="text" name="alamat" value="<?= htmlspecialchars($editPel['alamat']??'') ?>"></div>
      <div class="form-group"><label class="form-label">Jenis</label>
        <select name="jenis">
          <option <?= ($editPel['jenis']??'')==='Individu'?'selected':'' ?>>Individu</option>
          <option <?= ($editPel['jenis']??'')==='Perusahaan'?'selected':'' ?>>Perusahaan</option>
        </select></div>
      <div style="text-align:center;margin-top:16px">
        <button type="submit" class="btn btn-secondary" style="width:100%">Simpan</button>
      </div>
    </form>
    <a href="pelanggan.php<?= $q?'?q='.urlencode($q):'' ?>"
      style="position:absolute;top:12px;right:16px;background:none;border:none;font-size:20px;cursor:pointer;color:#aaa;text-decoration:none">&times;</a>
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
      <a href="pelanggan.php<?= $q?'?q='.urlencode($q):'' ?>" class="btn btn-secondary" style="min-width:80px">Tidak</a>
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
