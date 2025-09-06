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
    $taikhoan = xss($_POST['taikhoan']);
    $matkhau = xss($_POST['matkhau']);
    $thoigian = intval($_POST['thoigian']);
    $loaiMien = xss($_POST['loaiMien']);  // Thêm trường `loaiMien` từ form

    // Kiểm tra nếu có thông tin bị thiếu hoặc không chọn thời gian và loại miền
    if (empty($taikhoan) || empty($matkhau) || empty($loaiMien) || $thoigian <= 0) {
        die(json_encode([
            'status' => 'error',
            'msg' => 'Vui lòng điền đầy đủ thông tin, chọn thời gian và loại miền'
        ]));
    }

   if ($loaiMien === "rieng") {
    $tenmien = xss($_POST['tenmien']);
    
    // Định dạng và kiểm tra trường `tenmien` khi tên miền riêng được chọn
    $tenmien = trim($tenmien); // Loại bỏ khoảng trắng không cần thiết

    // Sử dụng biểu thức chính quy để kiểm tra định dạng
    if (!preg_match("/\..+/", $tenmien)) {
        die(json_encode([
            'status' => 'error',
            'msg' => 'Vui lòng điền tên miền riêng với định dạng phù hợp (ví dụ: domain.com).'
        ]));
    }
} elseif ($loaiMien === "con") {
    $tenmiencon = xss($_POST['tenmiencon']);
    
    // Định dạng và kiểm tra trường `tenmiencon` khi tên miền con được chọn
    $tenmiencon = trim($tenmiencon); // Loại bỏ khoảng trắng không cần thiết

    // Sử dụng biểu thức chính quy để kiểm tra định dạng
    if (!preg_match("/\..+/", $tenmiencon)) {
        die(json_encode([
            'status' => 'error',
            'msg' => 'Vui lòng điền tên miền con với định dạng phù hợp (ví dụ: subdomain.domain.com).'
        ]));
    }

    // Kiểm tra xem tên miền con đã tồn tại trong dữ liệu hay chưa
    $existingDomain = $NNL->get_row("SELECT * FROM `tbl_his_web` WHERE `tenmiencon` = '" . xss($tenmiencon) . "'");

    if ($existingDomain) {
        die(json_encode([
            'status' => 'error',
            'msg' => 'Tên miền con đã tồn tại. Vui lòng chọn tên miền khác.'
        ]));
    }
}

    $row = $NNL->get_row("SELECT * FROM `tbl_list_taoweb` WHERE `id` = '$id' AND `status`='1'");

    if (!$row) {
        die(json_encode([
            'status' => 'error',
            'msg' => 'Sản phẩm không tồn tại trong hệ thống'
        ]));
    }

    if (isset($_POST['coupon'])) {
        $code = xss($_POST['coupon']);
        $coupon = $NNL->get_row("SELECT * FROM `discount` WHERE `code` = '$code'");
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

    // Tính toán tổng giá dựa trên số tháng thanh toán
    $total = $row['price'] * $thoigian;

    if (isset($discount)) {
        $total = $total - $total * $discount / 100;
        if ($coupon['payment_limit'] > $row['price']) {
            $total = $row['price'];
        }
        if ($total <= 0) {
            $total = 0;
        }
    }

    // Kiểm tra và trừ 10.000 VNĐ nếu mua tên miền con
    if ($loaiMien === "con") {
        $total = $total + 10000;
    }

    if ($total > $getUser['money']) {
        die(json_encode([
            'status' => 'error',
            'msg' => 'Bạn không đủ ' . format_cash($total) . 'đ, vui lòng nạp thêm'
        ]));
    }

    $isMoney = $NNL->tru("users", "money", $total, " `username` = '" . $getUser['username'] . "' ");

    if ($isMoney) {
        /* GHI LOG DÒNG TIỀN */
        $NNL->insert("dongtien", array(
            'sotientruoc' => $getUser['money'],
            'sotienthaydoi' => $total,
            'sotiensau' => $getUser['money'] - $total,
            'thoigian' => gettime(),
            'noidung' => 'Tạo web (#' . $row['name'] . ')',
            'username' => $getUser['username']
        ));

        /* UPDATE COUPON */
        if ($coupon) {
            $NNL->update("discount", array(
                'number_used' => $coupon['number_used'] + 1
            ), " `id` = '" . xss($coupon['id']) . "' ");
        }

        /* THÊM TOOL */
        $NNL->insert("tbl_his_web", array(
            'user_id' => $getUser['id'],
            'username' => check_string($getUser['username']),
            'name' => $row['name'],
            'taikhoan' => $taikhoan,
            'matkhau' => $matkhau,
            'tenmien' => $tenmien,
            'tenmiencon' => $tenmiencon,
            'iphost' => 'đang cập nhập',
            'status' => 'tamdung',
            'thoigian' => time() + ($thoigian * 2592000), // Thời gian theo số tháng
            'price' => $row['price'],
            'tongtien' => $total,
            'create_date' => gettime()
        ));
 if($NNL->site('id_chat') != '' && $NNL->site('token_tele') != ''){
            $data = '
           CÓ ĐƠN HÀNG TẠO WEB MỚI:
-Người tạo: ' . check_string($user['username']) . '     
-Tên Web: ' . $row['name'] . '
-Tên Miền: ' . $tenmien . '' . $tenmiencon . '
-Số Tháng Thuê: ' . $thoigian . ' Tháng     
-Tổng Tiền: ' . format_cash($total) . ' VNĐ       
            ';            
         BotTele($NNL->site('id_chat'),$NNL->site('token_tele'),$data);
        }
        die(json_encode([
            'status' => 'success',
            'msg' => 'Thanh toán thành công'
        ]));
    }

}
