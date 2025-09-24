<?php
require 'vendor/autoload.php';
use Predis\Client;

// ===========================
// 1. Kết nối Redis
// ===========================
$redis = new Client([
    'scheme' => 'tcp',
    'host'   => 'my_redis',  // Tên container Redis trong Docker
    'port'   => 6379,
]);

// ===========================
// 2. Session & Model
// ===========================
session_start();
require_once 'models/UserModel.php';
$userModel = new UserModel();

$user = NULL; 
$_id = NULL;

// ===========================
// 3. Lấy user nếu có id
// ===========================
if (!empty($_GET['id'])) {
    $_id = $_GET['id'];
    $user = $userModel->findUserById($_id); // Update existing user
}

// ===========================
// 4. Tạo CSRF token mới nếu chưa có
// ===========================
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Lưu token vào Redis với TTL = 300 giây (5 phút)
$csrfToken = $_SESSION['csrf_token'];
$redis->setex("csrf:$csrfToken", 300, "valid");

// ===========================
// 5. Xử lý submit form
// ===========================
if (!empty($_POST['submit'])) {
    $submittedCsrfToken = $_POST['csrf_token'] ?? '';

    // 5.1 Kiểm tra CSRF token
    $storedToken = $redis->get("csrf:$submittedCsrfToken");
    if (!$storedToken || $submittedCsrfToken !== $_SESSION['csrf_token']) {
        die("<h2>CSRF token invalid or expired. Please reload the form and try again.</h2>");
    }

    // Xóa token trong Redis ngay sau khi sử dụng (chỉ dùng 1 lần)
    $redis->del("csrf:$submittedCsrfToken");
    unset($_SESSION['csrf_token']);

    // 5.2 Xử lý thêm/sửa user
    if (!empty($_id)) {
        $userModel->updateUser($_POST);
    } else {
        $userModel->insertUser($_POST);
    }

    // 5.3 Chuyển hướng về list_users
    header('location: list_users.php');
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>User form</title>
    <?php include 'views/meta.php' ?>
</head>
<body>
    <?php include 'views/header.php'?>
    <div class="container">

        <?php if ($user || !isset($_id)) { ?>
            <div class="alert alert-warning" role="alert">
                User form
            </div>
            <form method="POST">
                <!-- Thêm CSRF token vào form -->
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">

                <input type="hidden" name="id" value="<?php echo htmlspecialchars($_id ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                
                <div class="form-group">
                    <label for="name">Name</label>
                    <input 
                        class="form-control" 
                        name="name" 
                        placeholder="Name" 
                        value='<?php echo !empty($user[0]['name']) ? htmlspecialchars($user[0]['name'], ENT_QUOTES, 'UTF-8') : '' ?>'>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" name="password" class="form-control" placeholder="Password">
                </div>

                <button type="submit" name="submit" value="submit" class="btn btn-primary">Submit</button>
            </form>
        <?php } else { ?>
            <div class="alert alert-success" role="alert">
                User not found!
            </div>
        <?php } ?>
    </div>
</body>
</html>
