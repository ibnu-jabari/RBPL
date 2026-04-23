<?php
require 'config.php';
requireLogin();

$id  = (int)($_GET['id'] ?? 0);
$tab = $_GET['tab'] ?? 'info';
$pdo = getPDO();

$order = $pdo->prepare("SELECT p.*, pl.nama AS nama_pelanggan FROM pesanan p JOIN pelanggan pl ON pl.id=p.pelanggan_id WHERE p.id=?");
$order->execute([$id]); $order = $order->fetch();
if (!$order) { header('Location: pesanan.php'); exit; }

if (!is_dir(__DIR__.'/uploads')) mkdir(__DIR__.'/uploads', 0777, true);

// ── POST ──────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'simpan_info') {
        $pdo->prepare("UPDATE pesanan SET nama_produk=?,deadline=?,status=?,deskripsi=? WHERE id=?")
            ->execute([trim($_POST['nama_produk']??$order['nama_produk']), $_POST['deadline']??null,
                       $_POST['status']??$order['status'], trim($_POST['deskripsi']??''), $id]);
        setFlash('success','Pesanan berhasil disimpan.');
        header("Location: pesanan_detail.php?id=$id&tab=info"); exit;
    }

    if ($action === 'tambah_draft') {
        $ref = uploadFile('referensi', 'ref');
        $pdo->prepare("INSERT INTO drafts (pesanan_id,tanggal,status,catatan,referensi,hasil) VALUES (?,?,?,?,?,'')")
            ->execute([$id, date('Y-m-d'), 'Draft Awal', trim($_POST['catatan']??''), $ref]);
        setFlash('success','Draft berhasil ditambahkan.');
        header("Location: pesanan_detail.php?id=$id&tab=desain"); exit;
    }

    if ($action === 'simpan_draft') {
        $did = (int)$_POST['draft_id'];
        $hasil = uploadFile('hasil', 'hasil');
        if ($hasil)
            $pdo->prepare("UPDATE drafts SET status=?,catatan=?,hasil=? WHERE id=? AND pesanan_id=?")
                ->execute([$_POST['status_draft']??'Draft Awal', trim($_POST['catatan']??''), $hasil, $did, $id]);
        else
            $pdo->prepare("UPDATE drafts SET status=?,catatan=? WHERE id=? AND pesanan_id=?")
                ->execute([$_POST['status_draft']??'Draft Awal', trim($_POST['catatan']??''), $did, $id]);
        setFlash('success','Draft berhasil disimpan.');
        header("Location: pesanan_detail.php?id=$id&tab=desain"); exit;
    }

    if ($action === 'simpan_total') {
        $total  = (int)$_POST['total'];
        $bukti  = uploadFile('bukti_sepakat', 'sepakat');
        $spb    = $_POST['status_pembayaran'] ?? 'Belum Dibayar';
        $exists = $pdo->prepare("SELECT id FROM pembayaran WHERE pesanan_id=?");
        $exists->execute([$id]);
        if ($exists->fetch()) {
            if ($bukti)
                $pdo->prepare("UPDATE pembayaran SET total_harga=?,bukti_sepakat=?,status_pembayaran=? WHERE pesanan_id=?")
                    ->execute([$total,$bukti,$spb,$id]);
            else
                $pdo->prepare("UPDATE pembayaran SET total_harga=?,status_pembayaran=? WHERE pesanan_id=?")
                    ->execute([$total,$spb,$id]);
        } else {
            $pdo->prepare("INSERT INTO pembayaran (pesanan_id,total_harga,bukti_sepakat,status_pembayaran) VALUES (?,?,?,?)")
                ->execute([$id,$total,$bukti,$spb]);
        }
        setFlash('success','Harga berhasil disimpan.');
        header("Location: pesanan_detail.php?id=$id&tab=pembayaran"); exit;
    }

    if ($action === 'input_pembayaran') {
        $bukti = uploadFile('bukti','bukti');
        $pdo->prepare("INSERT INTO riwayat_pembayaran (pesanan_id,tanggal,jenis,nominal,status,bukti) VALUES (?,?,?,?,?,?)")
            ->execute([$id, date('Y-m-d'), $_POST['jenis']??'Dp', (int)$_POST['nominal'], 'Belum Lunas', $bukti]);
        setFlash('success','Pembayaran berhasil dicatat.');
        header("Location: pesanan_detail.php?id=$id&tab=pembayaran"); exit;
    }
}

// Load data
$drafts = $pdo->prepare("SELECT * FROM drafts WHERE pesanan_id=? ORDER BY id ASC");
$drafts->execute([$id]); $drafts = $drafts->fetchAll();

$bayarInfo = $pdo->prepare("SELECT * FROM pembayaran WHERE pesanan_id=?");
$bayarInfo->execute([$id]);
$bayarInfo = $bayarInfo->fetch() ?: ['total_harga'=>0,'bukti_sepakat'=>'','status_pembayaran'=>'Belum Dibayar'];

$riwayat = $pdo->prepare("SELECT * FROM riwayat_pembayaran WHERE pesanan_id=? ORDER BY id DESC");
$riwayat->execute([$id]); $riwayat = $riwayat->fetchAll();

$viewDraft = $_GET['view_draft'] ?? '';
$draftId   = (int)($_GET['draft_id'] ?? 0);

layoutStart('pesanan');
?>
<div class="card">
  <div class="back-row">
    <a href="pesanan.php" class="back-btn">&#8249;</a>
    <span class="page-title">Detail Pesan #<?= $id ?></span>
  </div>
  <?php showFlash(); ?>

  <!-- ════ TAB: INFO ════ -->
  <?php if ($tab === 'info'): ?>
  <form method="POST">
    <input type="hidden" name="action" value="simpan_info">
    <div class="grid-2" style="margin-bottom:16px">
      <div>
        <div class="form-group"><label class="form-label">Nama Pesanan :</label>
          <input type="text" name="nama_produk" value="<?= htmlspecialchars($order['nama_produk']) ?>"></div>
        <div class="form-group"><label class="form-label">Pelanggan :</label>
          <input type="text" value="<?= htmlspecialchars($order['nama_pelanggan']) ?>" readonly></div>
        <div class="form-group"><label class="form-label">Tanggal :</label>
          <input type="text" value="<?= htmlspecialchars($order['tgl_pesanan']) ?>" readonly></div>
      </div>
      <div>
        <div class="form-group"><label class="form-label">Deadline :</label>
          <input type="date" name="deadline" value="<?= htmlspecialchars($order['deadline']??'') ?>"></div>
        <div class="form-group"><label class="form-label">Status :</label>
          <select name="status">
            <?php foreach ($STATUS_PESANAN as $s): ?>
            <option <?= $order['status']===$s?'selected':'' ?>><?= $s ?></option>
            <?php endforeach; ?>
          </select></div>
      </div>
    </div>
    <div class="form-group">
      <label class="form-label">Deskripsi Pesanan :</label>
      <textarea name="deskripsi" rows="7"><?= htmlspecialchars($order['deskripsi']??'') ?></textarea>
    </div>
    <div style="text-align:right"><button type="submit" class="btn btn-dark">Edit Deskripsi</button></div>
  </form>

  <!-- ════ TAB: DESAIN ════ -->
  <?php elseif ($tab === 'desain'): ?>

    <?php if ($viewDraft === 'tambah'): ?>
    <div style="font-weight:700;font-size:16px;margin-bottom:20px">Tambah Draft</div>
    <form method="POST" enctype="multipart/form-data">
      <input type="hidden" name="action" value="tambah_draft">
      <div class="form-group"><label class="form-label">Referensi Desain:</label>
        <label class="upload-area"><span>&#8679;</span>
          <input type="file" name="referensi" accept="image/*,.pdf,.zip">
          <small>Upload Gambar/File</small></label></div>
      <div class="form-group"><label class="form-label">Catatan Untuk Desainer :</label>
        <textarea name="catatan" placeholder="- Gunakan warna kayu lebih gelap&#10;- Handle tanpa ornamen"></textarea></div>
      <div style="text-align:center;margin-top:16px">
        <button type="submit" class="btn btn-dark">Simpan Draft</button>
        <a href="pesanan_detail.php?id=<?= $id ?>&tab=desain" class="btn btn-secondary" style="margin-left:8px">Batal</a>
      </div>
    </form>

    <?php elseif ($viewDraft === 'detail' && $draftId): ?>
    <?php
    $dr = $pdo->prepare("SELECT * FROM drafts WHERE id=? AND pesanan_id=?");
    $dr->execute([$draftId,$id]); $dr = $dr->fetch();
    if (!$dr) { header("Location: pesanan_detail.php?id=$id&tab=desain"); exit; }
    ?>
    <form method="POST" enctype="multipart/form-data">
      <input type="hidden" name="action" value="simpan_draft">
      <input type="hidden" name="draft_id" value="<?= $draftId ?>">
      <div class="page-header">
        <div style="font-weight:700;font-size:16px">Detail Draft #<?= $draftId ?></div>
        <div style="display:flex;align-items:center;gap:10px">
          <label class="form-label" style="margin:0">Status Draft :</label>
          <select name="status_draft" style="width:auto;min-width:160px">
            <?php foreach ($STATUS_DRAFT as $s): ?>
            <option <?= $dr['status']===$s?'selected':'' ?>><?= $s ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="form-group"><label class="form-label">Catatan Admin</label>
        <textarea name="catatan" rows="3"><?= htmlspecialchars($dr['catatan']??'') ?></textarea></div>
      <div class="grid-2" style="margin-top:16px">
        <div><label class="form-label">Referensi :</label>
          <div class="file-preview">
            <?php if ($dr['referensi']): ?>
              <span>&#128444; <?= htmlspecialchars($dr['referensi']) ?></span>
              <a href="uploads/<?= htmlspecialchars($dr['referensi']) ?>" target="_blank">Download</a>
            <?php else: echo '<span>Tidak ada file referensi</span>'; endif; ?>
          </div></div>
        <div><label class="form-label">Hasil Desain:</label>
          <div class="file-preview" style="margin-bottom:10px">
            <?php if ($dr['hasil']): ?>
              <span>&#128444; <?= htmlspecialchars($dr['hasil']) ?></span>
              <a href="uploads/<?= htmlspecialchars($dr['hasil']) ?>" target="_blank">Download</a>
            <?php else: echo '<span>Belum ada hasil desain</span>'; endif; ?>
          </div>
          <input type="file" name="hasil" accept="image/*,.pdf,.zip"
            style="background:var(--input-bg);padding:6px;border-radius:var(--radius);width:100%"></div>
      </div>
      <div style="text-align:center;margin-top:20px">
        <button type="submit" class="btn btn-dark">Simpan Draft</button>
        <a href="pesanan_detail.php?id=<?= $id ?>&tab=desain" class="btn btn-secondary" style="margin-left:8px">Kembali</a>
      </div>
    </form>

    <?php else: ?>
    <div class="page-header">
      <div>
        <div style="font-weight:700;font-size:16px">Desain (Draft Desain)</div>
        <div style="font-weight:600;margin-top:8px;font-size:13px">Daftar Draft</div>
      </div>
      <a href="pesanan_detail.php?id=<?= $id ?>&tab=desain&view_draft=tambah" class="btn-icon">+</a>
    </div>
    <table>
      <thead><tr><th>Draft</th><th>Tanggal</th><th>Status</th><th>Keterangan</th><th>Aksi</th></tr></thead>
      <tbody>
      <?php if (empty($drafts)): ?>
        <tr><td colspan="5" style="text-align:center;color:#aaa;padding:20px">Belum ada draft</td></tr>
      <?php endif; ?>
      <?php foreach ($drafts as $i => $d): ?>
      <tr>
        <td>Draft #<?= $i+1 ?></td>
        <td><?= htmlspecialchars($d['tanggal']) ?></td>
        <td><?= badge($d['status']) ?></td>
        <td><?= htmlspecialchars($d['catatan']??'') ?></td>
        <td><a href="pesanan_detail.php?id=<?= $id ?>&tab=desain&view_draft=detail&draft_id=<?= $d['id'] ?>" class="btn-link-edit">Lihat Detail</a></td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <div style="margin-top:12px;font-size:12px;color:#555;line-height:2;font-weight:600">
      <?php foreach ($STATUS_DRAFT as $s): ?><div><?= $s ?></div><?php endforeach; ?>
    </div>
    <?php endif; ?>

  <!-- ════ TAB: PEMBAYARAN ════ -->
  <?php elseif ($tab === 'pembayaran'): ?>

    <?php if (($_GET['view_bayar']??'')==='input'): ?>
    <!-- Form Input Pembayaran -->
    <div style="font-weight:700;font-size:16px;margin-bottom:4px">Pembayaran</div>
    <div style="font-weight:600;font-size:14px;margin-bottom:20px">Input Pembayaran</div>
    <form method="POST" enctype="multipart/form-data">
      <input type="hidden" name="action" value="input_pembayaran">
      <div class="grid-2">
        <div>
          <div class="form-group"><label class="form-label">Jenis Pembayaran :</label>
            <div class="radio-group">
              <label class="radio-item"><input type="radio" name="jenis" value="Dp" checked> <b>Dp</b></label>
              <label class="radio-item"><input type="radio" name="jenis" value="Pelunasan"> <b>Pelunasan</b></label>
            </div></div>
          <div class="form-group"><label class="form-label">Nominal :</label>
            <input type="number" name="nominal" min="0" step="1000" placeholder="0"></div>
        </div>
        <div><label class="form-label">Upload Bukti Pembayaran:</label>
          <label class="upload-area" style="height:160px;cursor:pointer">
            <span style="font-size:40px">&#8679;</span>
            <input type="file" name="bukti" accept="image/*,.pdf">
            <small>Klik untuk upload</small></label></div>
      </div>
      <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:16px">
        <a href="pesanan_detail.php?id=<?= $id ?>&tab=pembayaran" class="btn btn-secondary">Batal</a>
        <button type="submit" class="btn btn-dark">Simpan</button>
      </div>
    </form>

    <?php else: ?>
    <!-- Tab Pembayaran Utama -->
    <div style="font-weight:700;font-size:16px;margin-bottom:16px">Pembayaran</div>
    <form method="POST" enctype="multipart/form-data">
      <input type="hidden" name="action" value="simpan_total">
      <div style="display:flex;align-items:flex-start;gap:16px;flex-wrap:wrap;margin-bottom:6px">
        <div style="flex:1;min-width:200px">
          <label class="form-label">Total harga Disepakati :</label>
          <input type="number" name="total" value="<?= $bayarInfo['total_harga'] ?>">
          <p class="input-note">*Bisa diedit sebelum pembayaran</p>
        </div>
        <div>
          <label class="form-label">Bukti sepakat</label>
          <label class="upload-area" style="height:60px;width:120px;cursor:pointer">
            <span style="font-size:28px">&#8679;</span>
            <input type="file" name="bukti_sepakat" accept="image/*,.pdf">
          </label>
          <?php if ($bayarInfo['bukti_sepakat']): ?>
            <a href="uploads/<?= htmlspecialchars($bayarInfo['bukti_sepakat']) ?>" target="_blank"
               style="display:block;font-size:11px;color:var(--info);margin-top:4px">Lihat bukti</a>
          <?php endif; ?>
        </div>
        <div style="align-self:flex-end">
          <button type="submit" class="btn btn-dark">Simpan harga</button>
        </div>
      </div>
    </form>

    <!-- Status Pembayaran dropdown -->
    <form method="POST" style="margin:12px 0 20px">
      <input type="hidden" name="action" value="simpan_total">
      <input type="hidden" name="total" value="<?= $bayarInfo['total_harga'] ?>">
      <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
        <label class="form-label" style="margin:0;white-space:nowrap">Status Pembayaran :</label>
        <select name="status_pembayaran" style="min-width:160px" onchange="this.form.submit()">
          <?php foreach (['Belum Dibayar','DP','Lunas'] as $sp): ?>
          <option <?= ($bayarInfo['status_pembayaran']??'Belum Dibayar')===$sp?'selected':'' ?>><?= $sp ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </form>

    <div style="font-weight:700;margin-bottom:12px">Riwayat Pembayaran :</div>
    <table>
      <thead><tr><th>Tanggal</th><th>Jenis</th><th>Nominal</th><th>Status</th><th>Bukti</th></tr></thead>
      <tbody>
      <?php if (empty($riwayat)): ?>
        <tr><td colspan="5" style="text-align:center;color:#aaa;padding:16px">Belum ada riwayat</td></tr>
      <?php endif; ?>
      <?php foreach ($riwayat as $r): ?>
      <tr>
        <td><?= htmlspecialchars($r['tanggal']) ?></td>
        <td><?= badge($r['jenis']) ?></td>
        <td><?= rupiah((int)$r['nominal']) ?></td>
        <td><?= badge($r['status']) ?></td>
        <td><?php if ($r['bukti']): ?><a href="uploads/<?= htmlspecialchars($r['bukti']) ?>" target="_blank" style="font-size:12px;color:var(--info)">Lihat</a><?php else: echo '-'; endif; ?></td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <div style="text-align:right;margin-top:12px">
      <a href="pesanan_detail.php?id=<?= $id ?>&tab=pembayaran&view_bayar=input" class="btn-icon" title="Input Pembayaran">+</a>
    </div>
    <?php endif; ?>
  <?php endif; ?>

  <!-- Tab Bar -->
  <div class="tabs">
    <?php foreach ([['info','Informasi'],['desain','Desain'],['pembayaran','Pembayaran']] as [$k,$l]): ?>
    <a href="pesanan_detail.php?id=<?= $id ?>&tab=<?= $k ?>" class="tab <?= $tab===$k?'active':'inactive' ?>"><?= $l ?></a>
    <?php endforeach; ?>
  </div>
</div>
<?php layoutEnd(); ?>
