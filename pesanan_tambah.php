<?php
require 'config.php';
requireRole('Admin');

// Tambah pelanggan baru dari modal
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='tambah_pelanggan') {
    $pdo = getPDO();
    $pdo->prepare("INSERT INTO pelanggan (nama,no_telp,alamat,jenis) VALUES (?,?,?,?)")
        ->execute([trim($_POST['nama_pel']??''), trim($_POST['no_telp']??''), trim($_POST['alamat']??''), $_POST['jenis']??'Individu']);
    setFlash('success', 'Pelanggan berhasil ditambahkan.');
    header('Location: pesanan_tambah.php'); exit;
}

// Simpan pesanan
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='simpan') {
    $pid = (int)($_POST['pelanggan_id']??0);
    $np  = trim($_POST['nama_produk']??'');
    $tgl = $_POST['tgl_pesanan']??'';
    $dl  = $_POST['deadline']??'';
    $sts = $_POST['status']??'Dicatat';
    $dsk = trim($_POST['deskripsi']??'');

    if ($np && $pid && $tgl) {
        $pdo = getPDO();
        $pdo->prepare("INSERT INTO pesanan (nama_produk,pelanggan_id,tgl_pesanan,deadline,status,deskripsi) VALUES (?,?,?,?,?,?)")
            ->execute([$np,$pid,$tgl,$dl?:null,$sts,$dsk]);
        $newId = $pdo->lastInsertId();
        // Buat record pembayaran kosong
        $pdo->prepare("INSERT INTO pembayaran (pesanan_id,total_harga) VALUES (?,0)")->execute([$newId]);
        setFlash('success','Pesanan berhasil ditambahkan.');
        header('Location: pesanan.php'); exit;
    }
    setFlash('danger','Lengkapi semua field yang wajib diisi.');
}

$pelanggan = getPDO()->query("SELECT * FROM pelanggan ORDER BY nama")->fetchAll();
$flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']);

layoutStart('pesanan');
?>
<div class="card">
  <div class="back-row">
    <a href="pesanan.php" class="back-btn">&#8249;</a>
    <span class="page-title">Tambah Data Pesanan</span>
  </div>
  <?php showFlash(); ?>
  <form method="POST">
    <input type="hidden" name="action" value="simpan">
    <div class="grid-2">
      <div>
        <div class="form-group">
          <label class="form-label">Pelanggan :</label>
          <select name="pelanggan_id" required>
            <option value="">-- Pilih Pelanggan --</option>
            <?php foreach ($pelanggan as $pl): ?>
            <option value="<?= $pl['id'] ?>"><?= htmlspecialchars($pl['nama']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Nama Pesanan :</label>
          <input type="text" name="nama_produk" required>
        </div>
        <div class="form-group">
          <label class="form-label">Tanggal Pesanan :</label>
          <input type="date" name="tgl_pesanan" value="<?= date('Y-m-d') ?>" required>
        </div>
        <div class="form-group">
          <label class="form-label">Deadline :</label>
          <input type="date" name="deadline">
        </div>
      </div>
      <div>
        <div class="form-group">
          <label class="form-label">Status Pesanan :</label>
          <select name="status">
            <?php foreach ($STATUS_PESANAN as $s): ?><option><?= $s ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="form-group" style="margin-bottom:8px">
          <button type="button" class="btn btn-secondary" onclick="document.getElementById('modal-pel').style.display='flex'">
            [ + Tambah Pelanggan ]
          </button>
        </div>
        <div class="form-group">
          <label class="form-label">Deskripsi Pesanan :</label>
          <textarea name="deskripsi" rows="8"></textarea>
        </div>
      </div>
    </div>
    <div style="margin-top:8px">
      <button type="submit" class="btn btn-secondary">Simpan</button>
      <a href="pesanan.php" class="btn btn-secondary" style="margin-left:8px">Batal</a>
    </div>
  </form>
</div>

<!-- Modal Tambah Pelanggan -->
<div id="modal-pel" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:100;align-items:center;justify-content:center">
  <div style="background:white;border-radius:16px;padding:28px;width:440px;max-width:95vw;box-shadow:0 8px 40px rgba(0,0,0,.18)">
    <h3 style="font-family:'DM Serif Display',serif;font-size:20px;margin-bottom:20px">Tambah Pelanggan Baru</h3>
    <form method="POST">
      <input type="hidden" name="action" value="tambah_pelanggan">
      <div class="form-group"><label class="form-label">Nama</label><input type="text" name="nama_pel" required></div>
      <div class="form-group"><label class="form-label">No. Telepon</label><input type="text" name="no_telp"></div>
      <div class="form-group"><label class="form-label">Alamat</label><input type="text" name="alamat"></div>
      <div class="form-group"><label class="form-label">Jenis</label>
        <select name="jenis"><option>Individu</option><option>Perusahaan</option></select></div>
      <div style="display:flex;gap:10px;justify-content:flex-end">
        <button type="button" class="btn btn-secondary" onclick="document.getElementById('modal-pel').style.display='none'">Batal</button>
        <button type="submit" class="btn btn-primary">Simpan</button>
      </div>
    </form>
  </div>
</div>
<?php layoutEnd(); ?>
