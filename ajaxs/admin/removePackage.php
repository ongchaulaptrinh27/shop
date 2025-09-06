<?php
define("IN_SITE", true);
require_once "../../core/DB.php";
require_once "../../core/helpers.php";
require_once "../../core/is_user.php";
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (empty($_SESSION['login'])) {
        die(json_encode([
            'status' => 'error',
            'msg' => 'Vui lòng đăng nhập để thực hiện',
        ]));
    }
    if (!$user = $NNL->get_row("SELECT * FROM `users` WHERE `token` = '" . xss($_SESSION['login']) . "' AND `banned`='0'")) {
        die(json_encode(['status' => 'error', 'msg' => 'Vui lòng đăng nhập để thực hiện']));
    }
    if ($user['level'] != 'admin') {
        exit(json_encode(array('status' => 'error', 'msg' => "Bạn không thể thực hiện chức năng này")));
    }
    if (!isset($_POST['id']) || empty($_POST['id'])) {
        exit(json_encode(array('status' => 'error', 'msg' => "Vui lòng chọn để xóa")));
    }
    $id = xss($_POST['id']);
    if (!$check_hosting = $NNL->get_row("SELECT * FROM `tbl_hosting` WHERE `id` = '$id'")) {
        die(json_encode(['status' => 'error', 'msg' => 'Gói hosting không tồn tại']));
    }
    if ($check_history = $NNL->get_row("SELECT * FROM `tbl_history_hosting` WHERE `hosting_id` = '" . $check_hosting['id'] . "'")) {
        die(json_encode(['status' => 'error', 'msg' => 'Gói hosting hiện tại đang có ' . format_cash($NNL->get_row("SELECT COUNT(`id`) as `total` FROM `tbl_history_hosting` WHERE `hosting_id` = '" . $check_hosting['id'] . "'")['total']) . " đang sử dụng không thể xóa"]));
    }
    $check = $NNL->get_row("SELECT * FROM tbl_account_whmcs whm, tbl_hosting h WHERE h.id ='$id' AND whm.cate_id = h.cate_id");
    if (!$check) {
        die(json_encode(['status' => 'error', 'msg' => 'Gói hosting không tồn tại']));
    }
    $isDelete =apiWHM($check['user'], $check['pass'], $check['link_whmcs'] . ":2087/json-api/killpkg?api.version=1&pkgname=" . $check['user'].'_'.$check['code']);
    if (isset($isDelete['metadata'])) {
        if ($isDelete['metadata']['version'] == 1) {
            $isRemove = $NNL->remove("tbl_hosting", " `id` = '$id' ");
            if ($isRemove) {
                insert_log($user['id'],'Thực hiện xóa gói hosting '.$check_hosting['name']. ' ra khỏi hệ thống');
                die(json_encode(['status' => 'success', 'msg' => 'Xóa gói hosting thành công']));
            } else {
                die(json_encode(['status' => 'error', 'msg' => 'Xóa gói thất bại']));
            }
        } else {
            exit(json_encode(array('status' => 'error', 'msg' => $isDelete['metadata']['reason'])));
        }
    } else {
        $data = json_encode([
            'status' => 'error',
            'msg' => 'Không nhận được dữ liệu từ API',
        ]);
        die($data);
    }
    // $NNL->remove("license_vps", " `id` = '$id' ");
    // nnl_success_time("Xóa đơn hàng thành công", BASE_URL('admin/history-vps'), 1000);
}
