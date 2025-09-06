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
    
    $id = xss($_POST['id']);
    $name = xss($_POST['name']);
    $link_down = xss($_POST['link_down']);
    $row = $NNL->get_row(" SELECT * FROM `tbl_list_code` WHERE `id` = '$id' AND `status`='1' ");

    if (!$row) {
        die(json_encode([
            'status' => 'error',
            'msg' => 'Sản phẩm không tồn tại trong hệ thống'
        ]));
    }
   if ($row['trangthai'] == 0) {
    die(json_encode([
        'status' => 'error',
        'msg' => 'Mã nguồn này hiện chưa thể mua'
    ]));
}
    if (isset($_POST['coupon'])) {
        $code = xss($_POST['coupon']);
        $coupon = $NNL->get_row("SELECT * FROM `discount` WHERE `code` = '$code' ");

        if ($coupon) {
            $d = getdate();
            $today = $d['year'] . "-" . $d['mon'] . "-" . $d['mday'];

            if (strtotime($coupon['expiration_date']) <= strtotime($today)) {
                $discount = 0;
            } else if ($coupon['limit_number'] - $coupon['number_used'] == 0) {
                $discount = 0;
            } else {
                $discount = $coupon['discount'];
            }
        }
    }

    $total = $row['price'];

    if (isset($discount)) {
        $total = $total - $total * $discount / 100;

        if ($coupon['payment_limit'] > $row['price']) {
            $total = $row['price'];
        }

        if ($total <= 0) {
            $total = 0;
        }
    }

    if ($total > $user['money']) {
        die(json_encode([
            'status' => 'error',
            'msg' => 'Bạn không đủ ' . format_cash($total) . 'đ, vui lòng nạp thêm'
        ]));
    }

    // Trừ tiền từ tài khoản người dùng
    $isMoney = $NNL->tru("users", "money", $total, " `username` = '" . $user['username'] . "' ");

    if ($isMoney) {
        // Ghi log dòng tiền cho người dùng
        $NNL->insert("dongtien", [
            'sotientruoc' => $user['money'],
            'sotienthaydoi' => $total,
            'sotiensau' => $user['money'] - $total,
            'thoigian' => gettime(),
            'noidung' => 'Mua CODE (#' . $row['name'] . ')',
            'username' => $user['username']
        ]);

        // Cập nhật số lượt sử dụng mã giảm giá
        if ($coupon) {
            $NNL->update("discount", ['number_used' => $coupon['number_used'] + 1], " `id` = '" . xss($coupon['id']) . "' ");
        }

        // Lấy thông tin người bán (tài khoản cộng tác viên) từ sản phẩm
          $vendorUsername = $row['nguoiban'];
    $vendor = $NNL->get_row("SELECT * FROM `users` WHERE `username` = '" . $vendorUsername . "'");

    if ($vendor) {
        // Kiểm tra nếu người bán không phải là admin và là cấp độ "ctv" thì mới thực hiện cộng tiền
        if ($vendor['level'] != 'admin' && $vendor['level'] == 'ctv') {
            $vendorRevenuePercentage = $NNL->site('phantram'); // Số phần trăm tài khoản cộng tác viên nhận được

            // Tính toán tiền nhận được cho tài khoản cộng tác viên
            $vendorRevenue = $total * ($vendorRevenuePercentage / 100);

            // Cộng tiền vào tài khoản cộng tác viên
            $newVendorBalance = $vendor['money'] + $vendorRevenue;

            // Cập nhật số dư mới cho tài khoản cộng tác viên
            $isVendorMoneyUpdated = $NNL->update("users", ['money' => $newVendorBalance], " `username` = '" . $vendorUsername . "' ");

            if ($isVendorMoneyUpdated) {
                // Ghi lại giao dịch trong lịch sử hoạt động của tài khoản cộng tác viên
                $NNL->insert("dongtien", [
                    'sotientruoc' => $vendor['money'],
                    'sotienthaydoi' => $vendorRevenue,
                    'sotiensau' => $newVendorBalance,
                    'thoigian' => gettime(),
                    'noidung' => 'Nhận ' . $NNL->site('phantram') . '% tiền từ việc bán sản phẩm (#' . $row['name'] . ')',
                    'username' => $vendorUsername
                ]);

                // Gửi thông báo cho cộng tác viên qua Telegram (đoạn code này cần được cải tiến để sử dụng Telegram API)
                $vendorTelegramToken = $vendor['telegram_token'];
                $vendorTelegramChatId = $vendor['telegram_chat_id'];
                $message = '
                -Mã Nguồn ' . $row['name'] . ' vừa có người mua.
                - Số tiền được cộng ' . format_cash($vendorRevenue) . ' VNĐ
                -Số dư ' . format_cash($newVendorBalance) . ' VNĐ .';
                $telegramUrl = 'https://api.telegram.org/bot' . $vendorTelegramToken . '/sendMessage?chat_id=' . $vendorTelegramChatId . '&text=' . urlencode($message);
                file_get_contents($telegramUrl);
            }
        }
    }
        $NNL->insert("tbl_his_code", [
            'nguoiban' => $row['nguoiban'],
            'user_id' => $user['id'],
            'user' => check_string($user['username']),
            'name' => $row['name'],
            'link' => $row['link_down'],
            'price' => $total,
            'status' => 'thanhcong',
            'create_date' => gettime()
        ]);

        die(json_encode([
            'status' => 'success',
            'msg' => 'Thanh toán thành công'
        ]));
    }
}


