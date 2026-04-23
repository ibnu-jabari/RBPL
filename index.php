<?php
require 'config.php';
if (empty($_SESSION['user'])) {
    header('Location: login.php');
} elseif ($_SESSION['user']['role'] === 'Admin') {
    header('Location: pesanan.php');
} elseif ($_SESSION['user']['role'] === 'Akuntan') {
    header('Location: akuntan.php');
} else {
    header('Location: desainer.php');
}
exit;
