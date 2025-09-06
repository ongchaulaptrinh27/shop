<?php
define("IN_SITE", true);
require_once("../../core/DB.php");
require_once("../../core/helpers.php");
require_once("../../core/is_user.php");


if (empty($_SESSION['login'])) {
    die(json_encode([
        'status' => 'error',
        'msg' => 'Vui lòng đăng nhập để thực hiện'
    ]));
}
if (!$user = $NNL->get_row("SELECT * FROM `users` WHERE `token` = '" . xss($_SESSION['login']) . "' AND `banned`='0'")) {
    die(json_encode(['status' => 'error', 'msg' => 'Vui lòng đăng nhập để thực hiện']));
}

if (empty($_POST['update_date']) || !isset($_POST['update_date'])) {
    die(json_encode([
        'status' => 'error',
        'msg' => 'Vui lòng chọn thời gian'
    ]));
}
if ($_POST['opera'] == 0) {
    die(json_encode([
        'status' => 'error',
        'msg' => 'Vui lòng chọn hệ điều hành'
    ]));
}

if ($_POST['country'] == 0) {
    die(json_encode([
        'status' => 'error',
        'msg' => 'Vui lòng chọn quốc gia'
    ]));
}

$id = xss($_POST['id']);
$mk = xss($_POST['mk']);
$opera = xss($_POST['opera']);
$country = xss($_POST['country']);
$note = xss($_POST['note']);
$update_date = intval($_POST['update_date']);

if (empty($mk)) {
    die(json_encode([
        'status' => 'error',
        'msg' => 'Vui lòng điền mật khẩu'
    ]));
}
$row = $NNL->get_row("SELECT * FROM `category_vps` WHERE `id` = '$id' AND `display`='SHOW'");
if (!$row) {
    die(json_encode([
        'status' => 'error',
        'msg' => 'Sản phẩm không tồn tại trong hệ thống'
    ]));
}
$check_opera = $NNL->get_row("SELECT * FROM `operating_system` WHERE `id` = '$opera' AND `status`='1'");
if (!$check_opera) {
    die(json_encode([
        'status' => 'error',
        'msg' => 'Hệ điều hành không hợp lệ'
    ]));
}
$check_country = $NNL->get_row("SELECT * FROM `country` WHERE `id` = '$country' AND `status`='1'");
if (!$check_country) {
    die(json_encode([
        'status' => 'error',
        'msg' => 'Quốc gia không hợp lệ'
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

// Tính toán giá dựa trên số tháng và giá của sản phẩm
$total = $row['gia'] * $update_date;

if (isset($discount)) {
    // Áp dụng giảm giá nếu có
    $total = $total - $total * $discount / 100;
    if ($coupon['payment_limit'] > $total) {
        $total = $coupon['payment_limit'];
    }
    if ($total <= 0) {
        $total = 0;
    }
}

if ($total > $getUser['money']) {
    die(json_encode([
        'status' => 'error',
        'msg' => 'Bạn không đủ ' . format_cash($total) . 'đ, vui lòng nạp thêm'
    ]));
}

$isMoney = $NNL->tru("users", "money", $total, " `username` = '" . $getUser['username'] . "' ");

if ($isMoney) {
    
        $NNL->insert("dongtien", array(
            'sotientruoc'   => $getUser['money'],
            'sotienthaydoi' => $total,
            'sotiensau'     => $getUser['money'] - $total,
            'thoigian'      => gettime(),
            'noidung'       => 'Mua VPS (#' . $row['namevps'] . ') ' . $update_date . ' Tháng' ,
            'username'      => $getUser['username']
        ));

        /* UPDATE ĐÃ BÁN */
        $NNL->update("category_vps", array(
            'daban'     => $row['daban'] + 1
        ), " `id` = '" . xss($_POST['id']) . "' ");
        /* UPDATE COUPON */
        if ($coupon) {
            $NNL->update("discount", array(
                'number_used'     => $coupon['number_used'] + 1
            ), " `id` = '" . xss($coupon['id']) . "' ");
        }


        /* THÊM TOOL */
    $NNL->insert("license_vps", array(
        'nguoiban' => 'NULL',
        'user_id' => $user['id'],
        'user' => check_string($getUser['username']),
        'vps_id' => $_POST['id'],
        'gia' => $row['gia'],
        'ip' => "Đang xử lý",
        'tk' => "Administrator",
        'mk' => $mk,
        'opera' => $check_opera['name'],
        'country' => $check_country['name'],
        'note' => $note,
        'tongtien' => $total,
        'status' => "xuly",
        'create_date' => gettime(),
        'update_date' => time() + ($update_date * 2592000),
    ));

    if ($NNL->site('id_chat') != '' && $NNL->site('token_tele') != '') {
        $data = '
            ' . $row['nguoiban'] . ': Đã nhận được đơn hàng mới! 🎉
            ┏━━━━━━━━━━━━━━━━━━━━┓
            ┃ 📦 Sản phẩm: #VPS ' . $row['namevps'] . '          
            ┃ 💻 Hệ điều hành: ' . $check_opera['name'] . '       
            ┃ 🌍 Quốc gia: ' . $check_country['name'] . '             
            ┃ ⚙️ CPU: ' . $row['cpu'] . ' CORE                                     
            ┃ 💾 RAM: ' . $row['ram'] . ' GB                                             
            ┃ 🌐 Vị trí: ' . $row['vitri'] . '     
            ┃ 🌐 Thời Gian: ' .$update_date . '  tháng
            ┃ 💰 Tổng tiền: 💲' . format_cash($total) . ' VNĐ                             
            ┗━━━━━━━━━━━━━━━━━━━━┛
        ';
        BotTele($NNL->site('id_chat'), $NNL->site('token_tele'), $data);
    }

    die(json_encode([
        'status' => 'success',
        'msg' => 'Thanh toán thành công'
    ]));
}
