<?php
require 'vendor/autoload.php';
use Predis\Client;

// ===========================
// 1. Kết nối Redis
// ===========================
$redis = new Client([
    'scheme' => 'tcp',
    'host'   => 'my_redis',  // Tên container Redis trong docker-compose
    'port'   => 6379,
]);

require_once 'models/UserModel.php';
$userModel = new UserModel();

// ===========================
// 2. Sinh CSRF token nếu chưa có
// ===========================
session_start();
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Lưu CSRF token vào Redis với TTL = 300 giây (5 phút)
$csrfToken = $_SESSION['csrf_token'];
$redis->setex("csrf:$csrfToken", 300, "valid");

// ===========================
// 3. Xử lý khi submit form
// ===========================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit'])) {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $submittedCsrfToken = $_POST['csrf_token'] ?? '';

    // 3.1 Kiểm tra CSRF token
    $storedToken = $redis->get("csrf:$submittedCsrfToken");

    if (!$storedToken || $submittedCsrfToken !== $_SESSION['csrf_token']) {
        // Token không hợp lệ hoặc đã hết hạn
        $redis->set("auth:message", "CSRF token invalid or expired. Please refresh the page and try again.");
    } else {
        // Token hợp lệ => Xóa token để chống replay attack
        $redis->del("csrf:$submittedCsrfToken");

        // 3.2 Kiểm tra username/password
        $user = $userModel->auth($username, $password);

        if ($user) {
            $userId = $user[0]['id'];
            $loginToken = bin2hex(random_bytes(32));

            // Lưu session đăng nhập vào Redis
            $redis->set("user:$userId:id", $userId);
            $redis->set("user:$userId:message", 'Login successful');
            $redis->set("user:$userId:token", $loginToken);
            $redis->set("login_token:$loginToken", $userId);
            // Lưu token vào LocalStorage phía client
            echo "<script>
    localStorage.setItem('token', '$loginToken');
    document.cookie = 'token=$loginToken; path=/; Secure; SameSite=Strict';
    window.location.href = 'list_users.php';
</script>";

            exit;
        } else {
            $redis->set("auth:message", 'Login failed: Invalid username or password');
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Login</title>
    <?php include 'views/meta.php' ?>
</head>
<body>
    <?php include 'views/header.php' ?>

    <div class="container">
        <div id="loginbox" style="margin-top:50px;" 
             class="mainbox col-md-6 col-md-offset-3 col-sm-8 col-sm-offset-2">
            <div class="panel panel-info">
                <div class="panel-heading">
                    <div class="panel-title">Login</div>
                    <div style="float:right; font-size:80%; position:relative; top:-10px">
                        <a href="#">Forgot password?</a>
                    </div>
                </div>

                <div style="padding-top:30px" class="panel-body">

                    <!-- Hiển thị thông báo từ Redis -->
                    <?php
                    $message = $redis->get("auth:message");
                    if ($message) {
                        echo "<div class='alert alert-danger'>$message</div>";
                        $redis->del("auth:message"); // Xóa sau khi hiển thị
                    }
                    ?>

                    <!-- Form đăng nhập -->
                    <form method="post" class="form-horizontal" role="form">
                        <!-- CSRF token hidden field -->
                        <input type="hidden" name="csrf_token" 
                               value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">

                        <div class="margin-bottom-25 input-group">
                            <span class="input-group-addon">
                                <i class="glyphicon glyphicon-user"></i>
                            </span>
                            <input id="login-username" 
                                   type="text" 
                                   class="form-control" 
                                   name="username" 
                                   placeholder="Username or Email" 
                                   required>
                        </div>

                        <div class="margin-bottom-25 input-group">
                            <span class="input-group-addon">
                                <i class="glyphicon glyphicon-lock"></i>
                            </span>
                            <input id="login-password" 
                                   type="password" 
                                   class="form-control" 
                                   name="password" 
                                   placeholder="Password" 
                                   required>
                        </div>

                        <div class="margin-bottom-25">
                            <input type="checkbox" name="remember" id="remember">
                            <label for="remember">Remember Me</label>
                        </div>

                        <div class="margin-bottom-25 input-group">
                            <div class="col-sm-12 controls">
                                <button type="submit" name="submit" value="submit" 
                                        class="btn btn-primary">
                                    Submit
                                </button>
                                <a id="btn-fblogin" href="#" class="btn btn-primary">Login with Facebook</a>
                            </div>
                        </div>

                        <div class="form-group">
                            <div class="col-md-12 control">
                                Don't have an account?
                                <a href="form_user.php">Sign Up Here</a>
                            </div>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</body>
</html>
