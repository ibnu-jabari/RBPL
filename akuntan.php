<?php
require 'config.php';
requireRole('Akuntan');
$pdo  = getPDO();
$view = $_GET['view'] ?? 'dashboard';  // dashboard | detail | laporan

// ── HANDLE POST ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // Validasi pembayaran (simpan status)
    if ($action === 'validasi') {
        $rid    = (int)$_POST['riwayat_id'];
        $status = $_POST['status_bayar'] ?? 'Lunas';
        $catatan = trim($_POST['catatan'] ?? '');
        $pdo->prepare("UPDATE riwayat_pembayaran SET status=?,catatan=? WHERE id=?")
            ->execute([$status, $catatan, $rid]);
        setFlash('success','Status pembayaran berhasil diperbarui.');
        header('Location: akuntan.php'); exit;
    }

    // Generate laporan
    if ($action === 'generate_laporan') {
        $dari  = $_POST['dari']  ?? date('Y-m-01');
        $sampai = $_POST['sampai'] ?? date('Y-m-d');
        header("Location: akuntan.php?view=laporan&dari=".urlencode($dari)."&sampai=".urlencode($sampai));
        exit;
    }
}

// ── LOAD DATA ────────────────────────────────────────────────
// Daftar pembayaran menunggu validasi
$pending = $pdo->query(
    "SELECT r.*, p.nama_produk, pl.nama AS nama_pelanggan, py.total_harga, py.status_pembayaran
     FROM riwayat_pembayaran r
     JOIN pesanan p ON p.id=r.pesanan_id
     JOIN pelanggan pl ON pl.id=p.pelanggan_id
     LEFT JOIN pembayaran py ON py.pesanan_id=r.pesanan_id
     ORDER BY (r.status='Belum Lunas') DESC, r.tanggal DESC"
)->fetchAll();

// Detail pembayaran pesanan tertentu
$detailPesananId = (int)($_GET['pesanan_id'] ?? 0);
$detailPesanan   = null;
$detailRiwayat   = [];
if ($detailPesananId) {
    $dp = $pdo->prepare("SELECT p.*, pl.nama AS nama_pelanggan, py.total_harga, py.bukti_sepakat, py.status_pembayaran FROM pesanan p JOIN pelanggan pl ON pl.id=p.pelanggan_id LEFT JOIN pembayaran py ON py.pesanan_id=p.id WHERE p.id=?");
    $dp->execute([$detailPesananId]); $detailPesanan = $dp->fetch();
    $dr = $pdo->prepare("SELECT * FROM riwayat_pembayaran WHERE pesanan_id=? ORDER BY tanggal DESC");
    $dr->execute([$detailPesananId]); $detailRiwayat = $dr->fetchAll();
}

// Validasi modal
$validasiId   = (int)($_GET['validasi'] ?? 0);
$validasiData = null;
if ($validasiId) {
    $vd = $pdo->prepare("SELECT r.*, p.nama_produk, pl.nama AS nama_pelanggan FROM riwayat_pembayaran r JOIN pesanan p ON p.id=r.pesanan_id JOIN pelanggan pl ON pl.id=p.pelanggan_id WHERE r.id=?");
    $vd->execute([$validasiId]); $validasiData = $vd->fetch();
}

// Data laporan
$dari   = $_GET['dari']   ?? date('Y-m-01');
$sampai = $_GET['sampai'] ?? date('Y-m-d');
$laporanData = null;
if ($view === 'laporan') {
    // Filter
    $filterStatus = $_GET['f_status'] ?? '';
    $filterJenis  = $_GET['f_jenis']  ?? '';
    $filterPel    = (int)($_GET['f_pelanggan'] ?? 0);

    $where = "WHERE r.tanggal BETWEEN ? AND ?";
    $params = [$dari, $sampai];
    if ($filterStatus) { $where .= " AND r.status=?"; $params[] = $filterStatus; }
    if ($filterJenis)  { $where .= " AND r.jenis=?";  $params[] = $filterJenis; }
    if ($filterPel)    { $where .= " AND p.pelanggan_id=?"; $params[] = $filterPel; }

    $rows = $pdo->prepare(
        "SELECT r.*, p.nama_produk, pl.nama AS nama_pelanggan, py.total_harga
         FROM riwayat_pembayaran r
         JOIN pesanan p ON p.id=r.pesanan_id
         JOIN pelanggan pl ON pl.id=p.pelanggan_id
         LEFT JOIN pembayaran py ON py.pesanan_id=r.pesanan_id
         $where ORDER BY r.tanggal DESC"
    );
    $rows->execute($params); $rows = $rows->fetchAll();

    $totalDP    = array_sum(array_column(array_filter($rows, fn($r)=>$r['jenis']==='Dp'), 'nominal'));
    $totalLunas = array_sum(array_column(array_filter($rows, fn($r)=>$r['jenis']==='Pelunasan'), 'nominal'));
    $totalNilai = $totalDP + $totalLunas;
    $laporanData = compact('rows','totalDP','totalLunas','totalNilai','dari','sampai');

    $allPelanggan = $pdo->query("SELECT * FROM pelanggan ORDER BY nama")->fetchAll();
}

layoutStart('akuntan');
?>

<div class="card">
  <?php showFlash(); ?>

  <?php if ($view === 'laporan' && $laporanData): ?>
  <!-- ════ GENERATE LAPORAN KEUANGAN ════ -->
  <div class="back-row">
    <a href="akuntan.php" class="back-btn">&#8249;</a>
    <span class="page-title">Generate Laporan Keuangan</span>
  </div>

  <!-- Filter -->
  <form method="GET" style="margin-bottom:20px">
    <input type="hidden" name="view" value="laporan">
    <div style="background:var(--input-bg);border-radius:var(--radius);padding:16px;display:flex;flex-wrap:wrap;gap:14px;align-items:flex-end">
      <div>
        <label class="form-label">Filter Laporan</label>
        <div style="font-size:12px;color:#888;margin-bottom:4px">Periode Laporan</div>
        <div style="display:flex;align-items:center;gap:8px">
          <input type="date" name="dari" value="<?= htmlspecialchars($dari) ?>" style="width:auto">
          <span style="font-size:12px">s/d</span>
          <input type="date" name="sampai" value="<?= htmlspecialchars($sampai) ?>" style="width:auto">
        </div>
      </div>
      <div>
        <label class="form-label">Status Pembayaran</label>
        <select name="f_status" style="width:auto">
          <option value="">Semua ▼</option>
          <option value="Lunas" <?= ($_GET['f_status']??'')==='Lunas'?'selected':'' ?>>Lunas</option>
          <option value="Belum Lunas" <?= ($_GET['f_status']??'')==='Belum Lunas'?'selected':'' ?>>Belum Lunas</option>
          <option value="Ditolak" <?= ($_GET['f_status']??'')==='Ditolak'?'selected':'' ?>>Ditolak</option>
        </select>
      </div>
      <div>
        <label class="form-label">Jenis</label>
        <select name="f_jenis" style="width:auto">
          <option value="">Semua ▼</option>
          <option value="Dp" <?= ($_GET['f_jenis']??'')==='Dp'?'selected':'' ?>>DP</option>
          <option value="Pelunasan" <?= ($_GET['f_jenis']??'')==='Pelunasan'?'selected':'' ?>>Pelunasan</option>
        </select>
      </div>
      <div>
        <label class="form-label">Pelanggan</label>
        <select name="f_pelanggan" style="width:auto">
          <option value="">Semua ▼</option>
          <?php foreach ($allPelanggan as $pl): ?>
          <option value="<?= $pl['id'] ?>" <?= (($_GET['f_pelanggan']??'')==$pl['id'])?'selected':'' ?>>
            <?= htmlspecialchars($pl['nama']) ?>
          </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <button type="submit" class="btn btn-primary">Generate Laporan</button>
      </div>
    </div>
  </form>

  <!-- Ringkasan -->
  <div class="grid-3" style="margin-bottom:20px">
    <div style="background:var(--input-bg);border-radius:var(--radius);padding:16px;text-align:center">
      <div style="font-size:12px;color:#888;margin-bottom:4px">Total Pesanan Dibayar</div>
      <div style="font-size:22px;font-weight:700;color:var(--accent)"><?= count($laporanData['rows']) ?></div>
    </div>
    <div style="background:var(--input-bg);border-radius:var(--radius);padding:16px;text-align:center">
      <div style="font-size:12px;color:#888;margin-bottom:4px">Total DP Masuk</div>
      <div style="font-size:18px;font-weight:700;color:var(--info)"><?= rupiah($laporanData['totalDP']) ?></div>
    </div>
    <div style="background:var(--input-bg);border-radius:var(--radius);padding:16px;text-align:center">
      <div style="font-size:12px;color:#888;margin-bottom:4px">Total Nilai Transaksi</div>
      <div style="font-size:18px;font-weight:700;color:var(--success)"><?= rupiah($laporanData['totalNilai']) ?></div>
    </div>
  </div>

  <!-- Tabel transaksi -->
  <div style="font-weight:700;margin-bottom:10px">Detail Transaksi :</div>
  <table>
    <thead><tr><th>Tanggal</th><th>Pesanan</th><th>Pelanggan</th><th>Jenis</th><th>Nominal</th></tr></thead>
    <tbody>
    <?php if (empty($laporanData['rows'])): ?>
      <tr><td colspan="5" style="text-align:center;color:#aaa;padding:16px">Tidak ada transaksi</td></tr>
    <?php endif; ?>
    <?php foreach ($laporanData['rows'] as $r): ?>
    <tr>
      <td><?= htmlspecialchars($r['tanggal']) ?></td>
      <td><?= htmlspecialchars($r['nama_produk']) ?></td>
      <td><?= htmlspecialchars($r['nama_pelanggan']) ?></td>
      <td><?= badge($r['jenis']) ?></td>
      <td><?= rupiah((int)$r['nominal']) ?></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table>

  <!-- Export buttons -->
  <div style="margin-top:20px;display:flex;gap:10px;justify-content:flex-end">
    <a href="laporan_export.php?format=pdf&dari=<?= urlencode($dari) ?>&sampai=<?= urlencode($sampai) ?>"
       class="btn btn-dark">[ DOWNLOAD PDF ]</a>
    <a href="laporan_export.php?format=excel&dari=<?= urlencode($dari) ?>&sampai=<?= urlencode($sampai) ?>"
       class="btn btn-secondary">[ DOWNLOAD EXCEL ]</a>
    <button onclick="window.print()" class="btn btn-secondary">[ PRINT ]</button>
  </div>

  <?php elseif ($detailPesanan): ?>
  <!-- ════ DETAIL PEMBAYARAN PESANAN ════ -->
  <div class="back-row">
    <a href="akuntan.php" class="back-btn">&#8249;</a>
    <span class="page-title">Detail Pembayaran Pesanan</span>
  </div>

  <div class="grid-2" style="margin-bottom:20px">
    <div>
      <div class="form-group"><label class="form-label">ID Pesanan :</label>
        <input type="text" value="P<?= str_pad($detailPesanan['id'],3,'0',STR_PAD_LEFT) ?>" readonly></div>
      <div class="form-group"><label class="form-label">Nama Pelanggan :</label>
        <input type="text" value="<?= htmlspecialchars($detailPesanan['nama_pelanggan']) ?>" readonly></div>
      <div class="form-group"><label class="form-label">Nama Pesanan :</label>
        <input type="text" value="<?= htmlspecialchars($detailPesanan['nama_produk']) ?>" readonly></div>
      <div class="form-group"><label class="form-label">Tanggal Pesan :</label>
        <input type="text" value="<?= htmlspecialchars($detailPesanan['tgl_pesanan']) ?>" readonly></div>
    </div>
    <div>
      <div class="form-group"><label class="form-label">Total Harga :</label>
        <input type="text" value="<?= rupiah((int)($detailPesanan['total_harga']??0)) ?>" readonly></div>
      <div class="form-group"><label class="form-label">Total DP :</label>
        <?php $sumDP = array_sum(array_column(array_filter($detailRiwayat,fn($r)=>$r['jenis']==='Dp'&&$r['status']==='Lunas'),'nominal')); ?>
        <input type="text" value="<?= rupiah($sumDP) ?>" readonly></div>
      <div class="form-group"><label class="form-label">Nominal SP :</label>
        <?php $sumLunas = array_sum(array_column(array_filter($detailRiwayat,fn($r)=>$r['jenis']==='Pelunasan'&&$r['status']==='Lunas'),'nominal')); ?>
        <input type="text" value="<?= rupiah($sumLunas) ?>" readonly></div>
      <div class="form-group"><label class="form-label">Bukti Pembayaran :</label>
        <?php if ($detailPesanan['bukti_sepakat']): ?>
          <a href="uploads/<?= htmlspecialchars($detailPesanan['bukti_sepakat']) ?>" target="_blank" class="btn btn-secondary">Lihat / Download Bukti</a>
        <?php else: ?>
          <span style="color:#aaa;font-size:13px">Belum ada bukti</span>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div style="font-weight:700;margin-bottom:12px">Riwayat Pembayaran :</div>
  <table>
    <thead><tr><th>Tanggal</th><th>Jenis</th><th>Nominal</th><th>Status</th><th>Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($detailRiwayat as $r): ?>
    <tr>
      <td><?= htmlspecialchars($r['tanggal']) ?></td>
      <td><?= badge($r['jenis']) ?></td>
      <td><?= rupiah((int)$r['nominal']) ?></td>
      <td><?= badge($r['status']) ?></td>
      <td>
        <?php if ($r['bukti']): ?>
          <a href="uploads/<?= htmlspecialchars($r['bukti']) ?>" target="_blank" class="btn-link-edit" style="margin-right:6px">Bukti</a>
        <?php endif; ?>
        <a href="akuntan.php?pesanan_id=<?= $detailPesananId ?>&validasi=<?= $r['id'] ?>" class="btn-link-edit">Validasi</a>
      </td>
    </tr>
    <?php endforeach; ?>
    <?php if (empty($detailRiwayat)): ?>
      <tr><td colspan="5" style="text-align:center;color:#aaa;padding:16px">Belum ada riwayat</td></tr>
    <?php endif; ?>
    </tbody>
  </table>

  <div style="margin-top:16px;display:flex;gap:10px;justify-content:flex-end">
    <a href="akuntan.php?pesanan_id=<?= $detailPesananId ?>&validasi_all=1" class="btn btn-dark">Tandai Valid</a>
    <a href="akuntan.php?pesanan_id=<?= $detailPesananId ?>&validasi_all=0" class="btn btn-danger">Tandai Tidak Valid</a>
  </div>

  <?php else: ?>
  <!-- ════ DASHBOARD VALIDASI PEMBAYARAN ════ -->
  <div class="page-header">
    <span class="page-title">Validasi Pembayaran</span>
    <a href="akuntan.php?view=laporan&dari=<?= date('Y-m-01') ?>&sampai=<?= date('Y-m-d') ?>" class="btn btn-secondary">
      Laporan Keuangan
    </a>
  </div>

  <div style="font-weight:700;margin-bottom:10px;font-size:13px">Daftar Pembayaran Menunggu Validasi :</div>
  <table>
    <thead><tr><th>No</th><th>Pesanan</th><th>Pelanggan</th><th>Nominal</th><th>Status</th><th>Aksi</th></tr></thead>
    <tbody>
    <?php if (empty($pending)): ?>
      <tr><td colspan="6" style="text-align:center;color:#aaa;padding:20px">Belum ada data pembayaran</td></tr>
    <?php endif; ?>
    <?php foreach ($pending as $i => $r): ?>
    <tr>
      <td><?= $i+1 ?></td>
      <td><?= htmlspecialchars($r['nama_produk']) ?></td>
      <td><?= htmlspecialchars($r['nama_pelanggan']) ?></td>
      <td><?= rupiah((int)$r['nominal']) ?> <small style="color:#aaa">(<?= htmlspecialchars($r['jenis']) ?>)</small></td>
      <td><?= badge($r['status']) ?></td>
      <td>
        <a href="akuntan.php?pesanan_id=<?= $r['pesanan_id'] ?>" class="btn-link-edit">Detail</a>
        <a href="akuntan.php?validasi=<?= $r['id'] ?>" class="btn-link-edit">Validasi</a>
      </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table>

  <p style="margin-top:14px;font-size:12px;color:#aaa">*Klik satu per satu untuk melihat detail pembayaran pesanan</p>
  <?php endif; ?>
</div>

<!-- ════ MODAL VALIDASI ════ -->
<?php if ($validasiData): ?>
<div style="display:flex;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:200;align-items:center;justify-content:center">
  <div style="background:#fff;border-radius:16px;padding:28px;width:500px;max-width:95vw;box-shadow:0 8px 40px rgba(0,0,0,.2);position:relative">
    <h3 style="font-size:17px;font-weight:700;margin-bottom:4px">Validasi Pembayaran</h3>
    <p style="font-size:13px;color:#888;margin-bottom:20px">
      <?= htmlspecialchars($validasiData['nama_produk']) ?> — <?= htmlspecialchars($validasiData['nama_pelanggan']) ?>
      &mdash; <?= rupiah((int)$validasiData['nominal']) ?> (<?= htmlspecialchars($validasiData['jenis']) ?>)
    </p>

    <?php if ($validasiData['bukti']): ?>
    <div class="form-group">
      <label class="form-label">Bukti Pembayaran :</label>
      <a href="uploads/<?= htmlspecialchars($validasiData['bukti']) ?>" target="_blank" class="btn btn-secondary" style="display:inline-block;margin-bottom:4px">
        [ Lihat / Download Bukti Pembayaran ]
      </a>
    </div>
    <?php endif; ?>

    <form method="POST">
      <input type="hidden" name="action" value="validasi">
      <input type="hidden" name="riwayat_id" value="<?= $validasiData['id'] ?>">

      <div style="display:flex;gap:16px;margin-bottom:16px;flex-wrap:wrap">
        <!-- Valid -->
        <button type="submit" name="status_bayar" value="Lunas"
          class="btn btn-primary" style="flex:1;min-width:120px;background:#27ae60">
          ✓ VALID
        </button>
        <!-- Tidak Valid -->
        <button type="submit" name="status_bayar" value="Ditolak"
          class="btn btn-danger" style="flex:1;min-width:120px">
          ✗ TIDAK VALID
        </button>
        <!-- DP Valid -->
        <button type="submit" name="status_bayar" value="Belum Lunas"
          class="btn btn-secondary" style="flex:1;min-width:120px">
          DP Valid
        </button>
      </div>

      <div class="form-group">
        <label class="form-label">Catatan Akuntan :</label>
        <textarea name="catatan" rows="3" placeholder="Tambahkan catatan validasi..."><?= htmlspecialchars($validasiData['catatan']??'') ?></textarea>
      </div>
    </form>

    <a href="akuntan.php<?= $detailPesananId?"?pesanan_id=$detailPesananId":'' ?>"
      style="position:absolute;top:12px;right:16px;font-size:22px;color:#aaa;text-decoration:none;">&times;</a>
  </div>
</div>
<?php endif; ?>

<?php layoutEnd(); ?>
