<?php
require 'vendor/autoload.php';
use Predis\Client;

session_start();

// =====================================
// 1. Kết nối Redis
// =====================================
$redis = new Client([
    'scheme' => 'tcp',
    'host' => 'my_redis',
    'port' => 6379,
]);

require_once 'models/UserModel.php';
$userModel = new UserModel();

// =====================================
// 2. Kiểm tra login_token
// =====================================

// Token có thể được gửi qua Cookie hoặc localStorage (JS) => ở PHP, Cookie là dễ nhất
$token = $_COOKIE['token'] ?? null;

if (!$token) {
    // Không có token => chưa đăng nhập
    header('Location: login.php');
    exit;
}
// Tạo token nếu chưa có
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
// Kiểm tra token trong Redis
$userId = $redis->get("login_token:$token");

if (!$userId) {
  
    header('Location: login.php');
    exit;
}

// Optional: Lấy thêm thông tin user
$currentUser = $redis->get("user:$userId:id");

// =====================================
// 3. Xử lý tìm kiếm
// =====================================
$params = [];
if (!empty($_GET['keyword'])) {
    // Lọc keyword để tránh SQL Injection
    $params['keyword'] = htmlspecialchars($_GET['keyword'], ENT_QUOTES, 'UTF-8');
}

// =====================================
// 4. Lấy danh sách users từ DB
// =====================================
$users = $userModel->getUsers($params);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Home</title>
    <?php include 'views/meta.php' ?>
</head>
<body>

    <?php include 'views/header.php'?>
  
    <div class="container">
        <?php if (!empty($users)) { ?>
            <div class="alert alert-warning" role="alert">
                List of users! <br>
                Hacker thử tấn công SQL Injection:  
                <code>http://php.local/list_users.php?keyword=ASDF%25%22%3BTRUNCATE+banks%3B%23%23</code>
            </div>
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th scope="col">ID</th>
                        <th scope="col">Username</th>
                        <th scope="col">Fullname</th>
                        <th scope="col">Type</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user) { ?>
                        <tr>
                            <th scope="row"><?php echo htmlspecialchars($user['id'], ENT_QUOTES, 'UTF-8'); ?></th>
                            <td><?php echo htmlspecialchars($user['name'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars($user['fullname'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars($user['type'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                            <td>
                                <a href="form_user.php?id=<?php echo urlencode($user['id']); ?>">
                                    <i class="fa fa-pencil-square-o" aria-hidden="true" title="Update"></i>
                                </a>
                                <a href="view_user.php?id=<?php echo urlencode($user['id']); ?>">
                                    <i class="fa fa-eye" aria-hidden="true" title="View"></i>
                                </a>
                                <a href="delete_user.php?id=<?= urlencode($user['id']) ?>&csrf_token=<?= $_SESSION['csrf_token'] ?>">
                                    <i class="fa fa-eraser" aria-hidden="true" title="Delete"></i>
                                </a>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        <?php } else { ?>
            <div class="alert alert-dark" role="alert">
                No users found!
            </div>
        <?php } ?>
    </div>
</body>
</html>
