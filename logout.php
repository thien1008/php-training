<?php
require 'vendor/autoload.php';
use Predis\Client;

// ===========================
// 1. Kết nối Redis
// ===========================
$redis = new Client([
    'scheme' => 'tcp',
    'host'   => 'my_redis', // Tên container Redis
    'port'   => 6379,
]);

session_start();

// ===========================
// 2. Debug: Kiểm tra session
// ===========================
// Tìm tất cả key có prefix "user:"
$keys = $redis->keys('user:*');
$key1 = $redis->keys('cfrs:*');
if (!empty($keys)) {
    $redis->del($keys);
}
if (!empty($key1)) {
    $redis->del($key1);
}
// Xóa toàn bộ CSRF token
$cursor = 0;
do {
    list($cursor, $keys) = $redis->scan($cursor, ['MATCH' => 'csrf:*', 'COUNT' => 100]);
    if (!empty($keys)) {
        $redis->del($keys);
    }
} while ($cursor != 0);
// ===========================
// 3. Xóa session trên PHP
// ===========================
$_SESSION = [];
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}
session_destroy();

// ===========================
// 4. Xóa LocalStorage client và redirect
// ===========================
echo "<script>
    localStorage.removeItem('token');
    window.location.href = 'login.php';
</script>";
exit;
?>