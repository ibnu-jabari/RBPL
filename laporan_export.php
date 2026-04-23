<?php
require 'config.php';
requireRole('Akuntan');

$format = $_GET['format'] ?? 'pdf';
$dari   = $_GET['dari']   ?? date('Y-m-01');
$sampai = $_GET['sampai'] ?? date('Y-m-d');
$pdo    = getPDO();

$rows = $pdo->prepare(
    "SELECT r.tanggal, p.nama_produk, pl.nama AS nama_pelanggan, r.jenis, r.nominal, r.status
     FROM riwayat_pembayaran r
     JOIN pesanan p ON p.id=r.pesanan_id
     JOIN pelanggan pl ON pl.id=p.pelanggan_id
     WHERE r.tanggal BETWEEN ? AND ?
     ORDER BY r.tanggal DESC"
);
$rows->execute([$dari, $sampai]);
$rows = $rows->fetchAll();

$totalDP    = array_sum(array_column(array_filter($rows, fn($r)=>$r['jenis']==='Dp'),       'nominal'));
$totalLunas = array_sum(array_column(array_filter($rows, fn($r)=>$r['jenis']==='Pelunasan'),'nominal'));
$totalNilai = $totalDP + $totalLunas;

if ($format === 'excel') {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="Laporan_Keuangan_'.$dari.'_'.$sampai.'.xls"');
    echo "<table border='1'>";
    echo "<tr><th colspan='6'>LAPORAN KEUANGAN RKPL</th></tr>";
    echo "<tr><td>Periode</td><td colspan='5'>$dari s/d $sampai</td></tr>";
    echo "<tr><th>Tanggal</th><th>Pesanan</th><th>Pelanggan</th><th>Jenis</th><th>Nominal</th><th>Status</th></tr>";
    foreach ($rows as $r) {
        echo "<tr>";
        echo "<td>".htmlspecialchars($r['tanggal'])."</td>";
        echo "<td>".htmlspecialchars($r['nama_produk'])."</td>";
        echo "<td>".htmlspecialchars($r['nama_pelanggan'])."</td>";
        echo "<td>".htmlspecialchars($r['jenis'])."</td>";
        echo "<td>".number_format($r['nominal'],0,',','.')."</td>";
        echo "<td>".htmlspecialchars($r['status'])."</td>";
        echo "</tr>";
    }
    echo "<tr><th colspan='4'>Total DP</th><th>".number_format($totalDP,0,',','.')."</th><th></th></tr>";
    echo "<tr><th colspan='4'>Total Pelunasan</th><th>".number_format($totalLunas,0,',','.')."</th><th></th></tr>";
    echo "<tr><th colspan='4'>Total Nilai</th><th>".number_format($totalNilai,0,',','.')."</th><th></th></tr>";
    echo "</table>";
    exit;
}

// Default: Print-friendly HTML (bisa di-print as PDF)
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html><html lang="id"><head>
<meta charset="UTF-8">
<title>Laporan Keuangan <?= $dari ?> s/d <?= $sampai ?></title>
<style>
  body { font-family: Arial, sans-serif; font-size: 12px; color: #222; margin: 20px; }
  h2 { text-align:center; font-size:16px; margin-bottom:4px; }
  p.sub { text-align:center; color:#666; margin-bottom:16px; }
  table { width:100%; border-collapse:collapse; margin-bottom:16px; }
  th { background:#e87c14; color:#fff; padding:7px 10px; text-align:left; }
  td { padding:6px 10px; border-bottom:1px solid #eee; }
  tr:nth-child(even) td { background:#fafafa; }
  .summary { display:flex; gap:20px; margin-bottom:20px; }
  .sum-box { flex:1; border:1px solid #ddd; border-radius:8px; padding:12px; text-align:center; }
  .sum-box .val { font-size:18px; font-weight:bold; color:#e87c14; margin-top:4px; }
  .sum-box .lbl { font-size:11px; color:#888; }
  .actions { text-align:right; margin-bottom:16px; }
  @media print { .actions { display:none; } }
  button { padding:8px 20px; background:#555; color:#fff; border:none; border-radius:6px; cursor:pointer; font-size:12px; margin-left:8px; }
</style>
</head><body>
<h2>LAPORAN KEUANGAN RKPL</h2>
<p class="sub">UMKM Exterior &amp; Interior Bapak R &mdash; Periode: <?= htmlspecialchars($dari) ?> s/d <?= htmlspecialchars($sampai) ?></p>

<div class="actions">
  <button onclick="window.print()">&#128438; Print / Save PDF</button>
  <button onclick="window.close()">Tutup</button>
</div>

<div class="summary">
  <div class="sum-box"><div class="lbl">Total Pesanan Dibayar</div><div class="val"><?= count($rows) ?></div></div>
  <div class="sum-box"><div class="lbl">Total DP Masuk</div><div class="val">Rp <?= number_format($totalDP,0,',','.') ?></div></div>
  <div class="sum-box"><div class="lbl">Total Pelunasan</div><div class="val">Rp <?= number_format($totalLunas,0,',','.') ?></div></div>
  <div class="sum-box"><div class="lbl">Total Nilai Transaksi</div><div class="val">Rp <?= number_format($totalNilai,0,',','.') ?></div></div>
</div>

<div style="font-weight:700;margin-bottom:8px">Detail Transaksi :</div>
<table>
  <thead><tr><th>Tanggal</th><th>Pesanan</th><th>Pelanggan</th><th>Jenis</th><th>Nominal</th><th>Status</th></tr></thead>
  <tbody>
  <?php if (empty($rows)): ?>
    <tr><td colspan="6" style="text-align:center;padding:20px;color:#aaa">Tidak ada transaksi</td></tr>
  <?php endif; ?>
  <?php foreach ($rows as $r): ?>
  <tr>
    <td><?= htmlspecialchars($r['tanggal']) ?></td>
    <td><?= htmlspecialchars($r['nama_produk']) ?></td>
    <td><?= htmlspecialchars($r['nama_pelanggan']) ?></td>
    <td><?= htmlspecialchars($r['jenis']) ?></td>
    <td>Rp <?= number_format($r['nominal'],0,',','.') ?></td>
    <td><?= htmlspecialchars($r['status']) ?></td>
  </tr>
  <?php endforeach; ?>
  </tbody>
  <tfoot>
    <tr><td colspan="4" style="font-weight:700;text-align:right">Total DP :</td>
        <td style="font-weight:700">Rp <?= number_format($totalDP,0,',','.') ?></td><td></td></tr>
    <tr><td colspan="4" style="font-weight:700;text-align:right">Total Pelunasan :</td>
        <td style="font-weight:700">Rp <?= number_format($totalLunas,0,',','.') ?></td><td></td></tr>
    <tr style="background:#fff3e0"><td colspan="4" style="font-weight:700;text-align:right">Total Nilai :</td>
        <td style="font-weight:700;color:#e87c14">Rp <?= number_format($totalNilai,0,',','.') ?></td><td></td></tr>
  </tfoot>
</table>
</body></html>
