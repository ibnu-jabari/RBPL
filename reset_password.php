<?php
// ============================================================
// reset_password.php
// Jalankan SEKALI untuk fix password di database
// Lalu HAPUS file ini setelah selesai!
// ============================================================

// Sesuaikan koneksi di bawah ini
define('DB_HOST', 'localhost');
define('DB_NAME', 'rkpl_db');
define('DB_USER', 'root');
define('DB_PASS', '');

try {
    $pdo = new PDO(
        'mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4',
        DB_USER, DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    // Password baru untuk setiap user
    $users = [
        ['username' => 'admin',    'password' => 'admin123'],
        ['username' => 'desainer', 'password' => 'desainer123'],
        ['username' => 'akuntan',  'password' => 'akuntan123'],
    ];

    foreach ($users as $u) {
        $hash = password_hash($u['password'], PASSWORD_BCRYPT);
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE username = ?");
        $stmt->execute([$hash, $u['username']]);
        echo "✅ Password untuk <b>{$u['username']}</b> berhasil diupdate. Hash: <code>" . htmlspecialchars($hash) . "</code><br><br>";
    }

    echo "<hr>";
    echo "<h2>✅ Semua password berhasil direset!</h2>";
    echo "<p>Sekarang login dengan:</p>";
    echo "<table border='1' cellpadding='8' style='border-collapse:collapse'>";
    echo "<tr><th>Username</th><th>Password</th><th>Role</th></tr>";
    echo "<tr><td>admin</td><td>admin123</td><td>Admin</td></tr>";
    echo "<tr><td>desainer</td><td>desainer123</td><td>Desainer</td></tr>";
    echo "<tr><td>akuntan</td><td>akuntan123</td><td>Akuntan</td></tr>";
    echo "</table>";
    echo "<br><p><b>⚠️ Hapus file reset_password.php ini setelah berhasil login!</b></p>";
    echo "<br><a href='login.php' style='padding:10px 20px;background:#e87c14;color:white;text-decoration:none;border-radius:8px'>→ Ke Halaman Login</a>";

} catch (Exception $e) {
    echo "<h2>❌ Koneksi gagal!</h2>";
    echo "<p>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p>Cek DB_HOST, DB_NAME, DB_USER, DB_PASS di bagian atas file ini.</p>";
}
?>
