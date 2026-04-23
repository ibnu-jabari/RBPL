<?php
require 'config.php';
requireRole('Admin');

if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='hapus') {
    getPDO()->prepare("DELETE FROM pesanan WHERE id=?")->execute([(int)$_POST['id']]);
    setFlash('success','Pesanan berhasil dihapus.');
    header('Location: pesanan.php'); exit;
}

$list = getPDO()->query(
    "SELECT p.*, pl.nama AS nama_pelanggan FROM pesanan p
     JOIN pelanggan pl ON pl.id=p.pelanggan_id ORDER BY p.id DESC"
)->fetchAll();

layoutStart('pesanan');
?>
<div class="card">
  <div class="page-header">
    <span class="page-title">Kelola Pesanan</span>
    <a href="pesanan_tambah.php" class="btn-icon" title="Tambah">+</a>
  </div>
  <?php showFlash(); ?>
  <table>
    <thead><tr><th>NO</th><th>Nama Produk</th><th>Pemesan</th><th>Tgl Pesanan</th><th>Deadline</th><th>Status</th><th>Aksi</th></tr></thead>
    <tbody>
    <?php if (empty($list)): ?>
      <tr><td colspan="7" style="text-align:center;color:#aaa;padding:20px">Belum ada pesanan</td></tr>
    <?php endif; ?>
    <?php foreach ($list as $i => $p): ?>
    <tr class="table-link" onclick="location.href='pesanan_detail.php?id=<?= $p['id'] ?>&tab=info'" style="cursor:pointer">
      <td><?= $i+1 ?></td>
      <td><?= htmlspecialchars($p['nama_produk']) ?></td>
      <td><?= htmlspecialchars($p['nama_pelanggan']) ?></td>
      <td><?= htmlspecialchars($p['tgl_pesanan']) ?></td>
      <td><?= htmlspecialchars($p['deadline'] ?? '-') ?></td>
      <td><?= badge($p['status']) ?></td>
      <td onclick="event.stopPropagation()">
        <a href="pesanan_detail.php?id=<?= $p['id'] ?>&tab=info" class="btn-link-edit">DETAIL</a>
        <form method="POST" style="display:inline" onsubmit="return confirm('Hapus pesanan ini?')">
          <input type="hidden" name="action" value="hapus">
          <input type="hidden" name="id" value="<?= $p['id'] ?>">
          <button class="btn-link-hapus">HAPUS</button>
        </form>
      </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php layoutEnd(); ?>
