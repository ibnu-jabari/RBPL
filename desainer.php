<?php
require 'config.php';
requireRole('Desainer');
$pdo = getPDO();

$list = $pdo->query(
    "SELECT p.*, pl.nama AS nama_pelanggan FROM pesanan p
     JOIN pelanggan pl ON pl.id=p.pelanggan_id ORDER BY p.deadline ASC"
)->fetchAll();

$statusMap = ['Revisi Desain'=>'Revisi','Dicatat'=>'Baru','Selesai'=>'Diterima'];

layoutStart('desainer');
?>
<div class="card">
  <div class="page-header"><span class="page-title">Dashboard Desainer</span></div>
  <?php showFlash(); ?>
  <table>
    <thead><tr><th>ID</th><th>Nama Pesanan</th><th>Deadline</th><th>Status</th></tr></thead>
    <tbody>
    <?php foreach ($list as $o): ?>
    <tr class="table-link" onclick="location.href='desainer_detail.php?id=<?= $o['id'] ?>'" style="cursor:pointer">
      <td><?= $o['id'] ?></td>
      <td><?= htmlspecialchars($o['nama_produk']) ?></td>
      <td><?= htmlspecialchars($o['deadline']??'-') ?></td>
      <td><?= badge($statusMap[$o['status']] ?? $o['status']) ?></td>
    </tr>
    <?php endforeach; ?>
    <?php if (empty($list)): ?>
      <tr><td colspan="4" style="text-align:center;color:#aaa;padding:20px">Tidak ada pesanan</td></tr>
    <?php endif; ?>
    </tbody>
  </table>
</div>
<?php layoutEnd(); ?>
