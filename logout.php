<?php
/**
 * Halaman Logout
 * Menghapus Session & Cookie Remember Me lalu mengarahkan ke halaman Login.
 */

require_once __DIR__ . '/includes/Helpers.php';

logoutUserSession();
setFlash('info', 'Anda telah berhasil logout dari sistem.');
redirect('login.php');
