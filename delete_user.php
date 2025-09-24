<?php
session_start();
require_once 'models/UserModel.php';

$userModel = new UserModel();

// Lấy id và csrf_token từ query
$id = $_GET['id'] ?? null;
$csrfToken = $_GET['csrf_token'] ?? null;

// Kiểm tra CSRF token
if (empty($csrfToken) || $csrfToken !== $_SESSION['csrf_token']) {
    die("CSRF validation failed!");
}

// Kiểm tra quyền truy cập
if ($id) {
    $userModel->deleteUserById($id);
    header('Location: list_users.php');
    exit;
} else {
    die("Invalid request");
}
