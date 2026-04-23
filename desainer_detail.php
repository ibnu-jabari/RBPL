<?php
require 'config.php';
requireRole('Desainer');

$id  = (int)($_GET['id'] ?? 0);
$pdo = getPDO();

$order = $pdo->prepare("SELECT p.*, pl.nama AS nama_pelanggan FROM pesanan p JOIN pelanggan pl ON pl.id=p.pelanggan_id WHERE p.id=?");
$order->execute([$id]); $order = $order->fetch();
if (!$order) { header('Location: desainer.php'); exit; }

if (!is_dir(__DIR__.'/uploads')) mkdir(__DIR__.'/uploads', 0777, true);

// ── POST ──────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'tambah_draft') {
        $ref = uploadFile('referensi', 'ref');
        $pdo->prepare("INSERT INTO drafts (pesanan_id,tanggal,status,catatan,referensi,hasil) VALUES (?,?,?,?,?,'')")
            ->execute([$id, date('Y-m-d'), 'Draft Awal', trim($_POST['catatan']??''), $ref]);
        setFlash('success','Draft berhasil ditambahkan.');
        header("Location: desainer_detail.php?id=$id"); exit;
    }

    if ($action === 'simpan_draft') {
        $did   = (int)$_POST['draft_id'];
        $hasil = uploadFile('hasil', 'hasil');
        if ($hasil) {
            $pdo->prepare("UPDATE drafts SET status=?,hasil=? WHERE id=? AND pesanan_id=?")
                ->execute([$_POST['status_draft']??'Draft Awal', $hasil, $did, $id]);
        } else {
            $pdo->prepare("UPDATE drafts SET status=? WHERE id=? AND pesanan_id=?")
                ->execute([$_POST['status_draft']??'Draft Awal', $did, $id]);
        }
        setFlash('success','Draft berhasil disimpan.');
        header("Location: desainer_detail.php?id=$id"); exit;
    }
}

$drafts = $pdo->prepare("SELECT * FROM drafts WHERE pesanan_id=? ORDER BY id ASC");
$drafts->execute([$id]); $drafts = $drafts->fetchAll();

$viewDraft = $_GET['view_draft'] ?? '';
$draftId   = (int)($_GET['draft_id'] ?? 0);

// ── Sidebar desainer ──────────────────────────────────────────
echo '<!DOCTYPE html><html lang="id"><head>';
echo '<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
echo '<title>RKPL – Desainer</title><link rel="stylesheet" href="style.css">';
echo '</head><body><div class="app">';
echo '<div class="header">Dashboard Desainer</div>';
echo '<div class="body"><div class="sidebar">';
echo '<a href="desainer.php">Dashboard</a>';
echo '<div class="spacer"></div><a href="logout.php" class="logout">Log out</a>';
echo '</div><div class="main">';
?>

<div class="card">
  <?php showFlash(); ?>

  <?php if ($viewDraft === 'tambah'): ?>
  <!-- ═══ TAMBAH DRAFT ═══ -->
  <div class="back-row">
    <a href="desainer_detail.php?id=<?= $id ?>" class="back-btn">&#8249;</a>
    <span class="page-title">Tambah Draft</span>
  </div>
  <div style="font-size:13px;color:#666;margin-bottom:16px">
    <?= htmlspecialchars($order['nama_produk']) ?> &mdash; Deadline: <?= htmlspecialchars($order['deadline']??'-') ?>
  </div>
  <form method="POST" enctype="multipart/form-data">
    <input type="hidden" name="action" value="tambah_draft">
    <div class="form-group"><label class="form-label">Referensi Desain:</label>
      <label class="upload-area"><span>&#8679;</span>
        <input type="file" name="referensi" accept="image/*,.pdf,.zip">
        <small>*Upload Gambar/File</small></label></div>
    <div class="form-group"><label class="form-label">Catatan Untuk Desainer :</label>
      <textarea name="catatan" placeholder="Tulis catatan..."></textarea></div>
    <div style="text-align:center;margin-top:20px">
      <button type="submit" class="btn btn-dark">Simpan Draft</button>
      <a href="desainer_detail.php?id=<?= $id ?>" class="btn btn-secondary" style="margin-left:8px">Batal</a>
    </div>
  </form>

  <?php elseif ($viewDraft === 'detail' && $draftId): ?>
  <!-- ═══ DETAIL DRAFT (Lihat Detail Draft) ═══ -->
  <?php
  $dr = $pdo->prepare("SELECT * FROM drafts WHERE id=? AND pesanan_id=?");
  $dr->execute([$draftId,$id]); $dr = $dr->fetch();
  if (!$dr) { header("Location: desainer_detail.php?id=$id"); exit; }
  $draftNo = 0;
  foreach ($drafts as $idx => $dd) { if ($dd['id']==$draftId) { $draftNo=$idx+1; break; } }
  ?>
  <div class="back-row">
    <a href="desainer_detail.php?id=<?= $id ?>" class="back-btn">&#8249;</a>
    <span class="page-title">Detail Draft #<?= $draftNo ?></span>
  </div>
  <div style="font-size:13px;color:#666;margin-bottom:16px">
    <?= htmlspecialchars($order['nama_produk']) ?> &mdash; Deadline: <?= htmlspecialchars($order['deadline']??'-') ?>
    &mdash; Status Desain: <?= htmlspecialchars($order['status']) ?>
  </div>

  <?php if ($dr['catatan']): ?>
  <div style="background:var(--input-bg);border-radius:var(--radius);padding:14px;margin-bottom:16px">
    <div style="font-weight:700;font-size:13px;margin-bottom:8px">Catatan Admin:</div>
    <div style="font-size:13px"><?= nl2br(htmlspecialchars($dr['catatan'])) ?></div>
  </div>
  <?php endif; ?>

  <div class="grid-2" style="margin-bottom:20px">
    <div>
      <div style="font-weight:700;font-size:13px;margin-bottom:8px">Draft awal :</div>
      <div class="file-preview">
        <?php if ($dr['referensi']): ?>
          <span>&#128444; <?= htmlspecialchars($dr['referensi']) ?></span>
          <a href="uploads/<?= htmlspecialchars($dr['referensi']) ?>" target="_blank" class="btn btn-secondary btn-sm">Download</a>
        <?php else: ?><span>Deskripsi / Detail pesanan/ gambar referensi</span>
        <?php endif; ?>
      </div>
    </div>
    <div>
      <div style="font-weight:700;font-size:13px;margin-bottom:8px">Hasil Desain:</div>
      <div class="file-preview">
        <?php if ($dr['hasil']): ?>
          <span>&#128444; <?= htmlspecialchars($dr['hasil']) ?></span>
          <a href="uploads/<?= htmlspecialchars($dr['hasil']) ?>" target="_blank" class="btn btn-secondary btn-sm">Download</a>
        <?php else: ?><span>Belum ada hasil desain</span>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <form method="POST" enctype="multipart/form-data">
    <input type="hidden" name="action" value="simpan_draft">
    <input type="hidden" name="draft_id" value="<?= $draftId ?>">
    <div class="grid-2">
      <div><label class="form-label">Status Draft :</label>
        <select name="status_draft">
          <?php foreach ($STATUS_DRAFT as $s): ?>
          <option <?= $dr['status']===$s?'selected':'' ?>><?= $s ?></option>
          <?php endforeach; ?>
        </select></div>
      <div><label class="form-label">Upload Hasil Desain:</label>
        <input type="file" name="hasil" accept="image/*,.pdf,.zip" style="background:var(--input-bg);padding:8px;border-radius:var(--radius);width:100%"></div>
    </div>
    <div style="text-align:center;margin-top:20px">
      <button type="submit" class="btn btn-dark">Simpan Draft</button>
    </div>
  </form>

  <?php else: ?>
  <!-- ═══ DRAFT REVISI (list) — sesuai mockup Draft_Revisi.png ═══ -->
  <div style="display:flex;align-items:flex-start;justify-content:space-between;margin-bottom:4px">
    <div>
      <div style="font-size:14px;font-weight:500">
        <a href="desainer.php" style="color:var(--muted);text-decoration:none;margin-right:6px">&#8249;</a>
        Detail Pesanan : <?= htmlspecialchars($order['nama_produk']) ?><br>
        Deadline : <?= htmlspecialchars($order['deadline']??'-') ?><br>
        Status Desain : <?= htmlspecialchars($order['status']) ?>
      </div>
    </div>
  </div>
  <hr style="margin:16px 0">

  <?php if (count($drafts) === 0): ?>
  <!-- Draft Awal: belum ada draft -->
  <div style="font-weight:700;margin-bottom:12px">Draft awal :</div>
  <div class="file-preview" style="min-height:160px">
    <span style="color:#aaa">Deskripsi / Detail pesanan/ gambar referensi</span>
  </div>
  <div style="text-align:right;margin-top:24px">
    <a href="desainer_detail.php?id=<?= $id ?>&view_draft=tambah" class="btn btn-dark">[+ Tambah Draft]</a>
  </div>

  <?php elseif (count($drafts) === 1 && $drafts[0]['status'] === 'Draft Awal'): ?>
  <!-- Draft Awal: sudah ada 1 draft awal -->
  <div style="font-weight:700;margin-bottom:12px">Draft awal :</div>
  <div class="file-preview" style="min-height:160px">
    <?php if ($drafts[0]['referensi']): ?>
      <span>&#128444; <?= htmlspecialchars($drafts[0]['referensi']) ?></span>
      <a href="uploads/<?= htmlspecialchars($drafts[0]['referensi']) ?>" target="_blank">Download Referensi</a>
    <?php else: ?>
      <span style="color:#aaa">Deskripsi / Detail pesanan/ gambar referensi</span>
    <?php endif; ?>
    <?php if ($drafts[0]['catatan']): ?>
      <div style="margin-top:10px;font-size:12px;text-align:left"><?= nl2br(htmlspecialchars($drafts[0]['catatan'])) ?></div>
    <?php endif; ?>
  </div>
  <div style="text-align:right;margin-top:24px">
    <a href="desainer_detail.php?id=<?= $id ?>&view_draft=detail&draft_id=<?= $drafts[0]['id'] ?>" class="btn btn-dark">[+ Tambah Draft]</a>
  </div>

  <?php else: ?>
  <!-- Draft Iterasi / Revisi: sudah ada beberapa draft -->
  <table style="margin-bottom:16px">
    <thead>
      <tr>
        <th style="background:transparent;color:var(--text);font-weight:700;border-bottom:2px solid #ccc">Draft</th>
        <th style="background:transparent;color:var(--text);font-weight:700;border-bottom:2px solid #ccc">Tanggal</th>
        <th style="background:transparent;color:var(--text);font-weight:700;border-bottom:2px solid #ccc">Status</th>
        <th style="background:transparent;color:var(--text);font-weight:700;border-bottom:2px solid #ccc">aksi</th>
      </tr>
    </thead>
    <tbody>
    <?php foreach ($drafts as $i => $d): ?>
    <tr>
      <td style="font-weight:700;padding:14px 12px"><?= str_pad($i+1,2,'0',STR_PAD_LEFT) ?></td>
      <td style="font-weight:700;padding:14px 12px"><?= date('d/m', strtotime($d['tanggal'])) ?></td>
      <td style="font-weight:700;padding:14px 12px"><?= htmlspecialchars($d['status']) ?></td>
      <td style="font-weight:700;padding:14px 12px">
        <a href="desainer_detail.php?id=<?= $id ?>&view_draft=detail&draft_id=<?= $d['id'] ?>" class="btn-link-edit">Lihat Detail</a>
      </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <div style="display:flex;align-items:center;justify-content:flex-end;gap:16px;margin-top:8px">
    <span style="font-size:13px;color:#666">aktif selama status != diterima</span>
    <span style="font-size:18px;color:#aaa">&rarr;</span>
    <?php if ($order['status'] !== 'Selesai'): ?>
    <a href="desainer_detail.php?id=<?= $id ?>&view_draft=tambah" class="btn btn-dark">[+ Tambah Draft]</a>
    <?php endif; ?>
  </div>
  <?php endif; ?>
  <?php endif; ?>
</div>

<?php echo '</div></div></div></body></html>'; ?>
