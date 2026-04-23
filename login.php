<?php
require 'config.php';
if (!empty($_SESSION['user'])) { header('Location: index.php'); exit; }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = trim($_POST['username'] ?? '');
    $p = trim($_POST['password'] ?? '');
    try {
        $stmt = getPDO()->prepare("SELECT * FROM users WHERE username = ? LIMIT 1");
        $stmt->execute([$u]);
        $user = $stmt->fetch();
        if ($user && password_verify($p, $user['password'])) {
            $_SESSION['user'] = ['id'=>$user['id'],'nama'=>$user['nama'],'role'=>$user['role'],'username'=>$user['username']];
            header('Location: index.php'); exit;
        }
        $error = 'Username atau password salah.';
    } catch (Exception $e) {
        $error = 'Koneksi database gagal. Pastikan database sudah diimport.';
    }
}
?>
<!DOCTYPE html><html lang="id"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Login – RKPL System</title><link rel="stylesheet" href="style.css">
</head><body>
<div class="login-wrap">
  <div class="login-card">
    <div class="login-avatar"></div>
    <h2>RKPL System</h2>
    <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <form method="POST">
      <div class="form-group"><label class="form-label">Username</label>
        <input type="text" name="username" placeholder="admin / desainer / akuntan" required></div>
      <div class="form-group"><label class="form-label">Password</label>
        <input type="password" name="password" placeholder="Masukkan password" required></div>
      <button type="submit" class="btn btn-secondary" style="width:100%;margin-top:8px">Login</button>
    </form>
    <p style="margin-top:16px;font-size:12px;color:#888">
      Demo: <b>admin</b>/password &nbsp;|&nbsp; <b>desainer</b>/password &nbsp;|&nbsp; <b>akuntan</b>/password
    </p>
  </div>
</div></body></html>
