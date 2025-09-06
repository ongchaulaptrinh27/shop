<?php
define("IN_SITE", true);
require_once("../../core/DB.php");
require_once("../../core/helpers.php");
require_once("../../core/is_user.php");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Đăng nhập
    if (empty($_SESSION['login'])) {
        die(json_encode([
            'status' => 'error',
            'msg' => 'Vui lòng đăng nhập để thực hiện'
        ]));
    }

    if (!$user = $NNL->get_row("SELECT * FROM `users` WHERE `token` = '" . xss($_SESSION['login']) . "' AND `banned`='0'")) {
        die(json_encode(['status' => 'error', 'msg' => 'Vui lòng đăng nhập để thực hiện']));
    }
    $chat = xss($_POST['chat']);

    if (empty($chat)) {
        die(json_encode([
            'status' => 'error',
            'msg' => 'Nội dung chat không được trống'
        ]));
    }
    $isAdmin = false;
    // Kiểm tra xem người dùng có level là admin hay không
    if ($user['level'] == 'admin') {
        $isAdmin = true;
    }

$adminBadge = '';
$username = check_string($user['username']);
if ($isAdmin) {
    $username = '<span class="red-text">' . $username . '</span>';
}

// Lưu tin nhắn vào tệp văn bản (file.txt) trong đúng định dạng
$file = 'file.txt';
$newMessage = '<p style="margin: 0 0 10px 10px;"><strong style="font-size: 15px;">' . $username . ': </strong>' . $adminBadge . '<strong><span style="color: black; font-size: 15px;">' . $chat . '</span></strong><span style="font-size: 12px;"> lúc ' . gettime() . '</span></p>';

// Thêm tin nhắn mới vào đầu tệp
file_put_contents($file, $newMessage . file_get_contents($file));

    // Trả về dữ liệu chat và thời gian trong phản hồi JSON
    $response = [
        'status' => 'success',
        'username' => check_string($user['username']),
        'chat' => $chat,
        'time' => gettime(),
        'isAdmin' => $isAdmin, // Gửi thông tin về quyền admin
        'msg' => 'Gửi tin nhắn thành công'
    ];

    // Gửi phản hồi JSON về trình duyệt
    echo json_encode($response);
} else {
    // Xử lý lỗi hoặc yêu cầu không hợp lệ nếu cần
}



