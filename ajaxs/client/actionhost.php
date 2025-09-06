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
    if (isset($_POST['id']) && isset($_POST['action'])) {
        $id = xss($_POST['id']);
        $action = xss($_POST['action']);
        $check_history = $NNL->get_row("SELECT * FROM `tbl_history_hosting` WHERE `id` = '$id' AND `user_id` = '" . $getUser['id'] . "' AND `status` = 2 OR `status` = 4");
        if (!$check_history) {
            exit(json_encode(array('status' => 'error', 'msg' => 'Đơn hàng của bạn không tồn tại hoặc đã bị hủy')));
        }
        $check_server = $NNL->get_row("SELECT * FROM tbl_account_whmcs whm, tbl_hosting h WHERE h.id ='" . $check_history['hosting_id'] . "' AND whm.cate_id = h.cate_id");
        if (!$check_server) {
            exit(json_encode(array('status' => 'error', 'msg' => 'Máy chủ không tồn tại, vui lòng liên hệ admin để xử lý')));
        }
  if ($action == 1) {
            $month = xss($_POST['month']);
            if (!$month) {
                exit(json_encode(array('status' => 'error', 'msg' => 'Vui lòng chọn số tháng gia hạn')));
            }
            if ($month < 1) {
                exit(json_encode(array('status' => 'error', 'msg' => 'Vui lòng gia hạn trên 1 tháng')));
            }
              // Check if giahan is allowed
    if ($check_history['giahan'] == 0) {
        exit(json_encode(array('status' => 'error', 'msg' => 'Chức năng gia hạn không thực hiện được trên gói này')));
    }
            $price = $check_history['price'];
            $time = time();
            if ($check_history['exp_date'] < $time) {
                $timeto = $time + 2592000 * $month;
                $total = $price * $month;
                // exit(json_encode(array('status' => '1', 'msg' => 'hết hạn!')));
            } else {
                $timeto = $check_history['exp_date'] + 2592000 * $month;
                $total = $price * $month;
                // exit(json_encode(array('status' => '2', 'msg' => 'còn hạn!')));
            }
            if ($total > $user['money']) {
                exit(json_encode(array('status' => 'error', 'msg' => "Bạn không đủ tiền để gia hạn. Bạn cần nạp thêm " . format_cash($total - $user['money']) . "đ")));
            }
            if ($check_history['status'] == 2) //đang hoạt động
            {
                $isMoney = $NNL->tru("users", "money", $total, " `username` = '" . $user['username'] . "' ");
                if ($isMoney) {
                    $isTime = $NNL->update("tbl_history_hosting", [
                        'total' => $check_history['total'] + $total,
                        'exp_date' => $timeto,
                        'status_noti' => '0',
                    ], " `id` = '$id' ");
                    insert_log($user['id'], "Gia hạn hosting " . $check_history['domain'] . " thêm $month tháng");
                    /* GHI LOG DÒNG TIỀN */
                    $NNL->insert("dongtien", array(
                        'sotientruoc' => $user['money'],
                        'sotienthaydoi' => $total,
                        'sotiensau' => $user['money'] - $total,
                        'thoigian' => gettime(),
                        'noidung' => "Gia hạn hosting " . $check_history['domain'] . " thêm $month tháng",
                        'user_id' => $user['id'],
                    ));
                    exit(json_encode(array('status' => 'success', 'msg' => "Bạn đã gia hạn thành công thêm $month tháng nữa")));
                }
            }
             //đang tạm khóa
            if ($check_history['status'] == 4) {
                $unsub = apiWHM($check_server['user'], $check_server['pass'], $check_server['link_whmcs'] . ':2087/json-api/unsuspendacct?api.version=1&user=' . $check_history['user']);
                if (isset($unsub['metadata']['result'])) {
                    if ($unsub['metadata']['result'] == 1) {
                        $isMoney = $NNL->tru("users", "money", $total, " `username` = '" . $user['username'] . "' ");
                        if ($isMoney) {
                            $isTime = $NNL->update("tbl_history_hosting", [
                                'total' => $check_history['total'] + $total,
                                'status' => '2',
                                'status_noti' => '0',
                                'exp_date' => $timeto,
                            ], " `id` = '$id' ");
                            if ($isTime) {
                                insert_log($user['id'], "Gia hạn hosting " . $check_history['domain'] . " thêm $month tháng");

                                $NNL->insert("dongtien", array(
                                    'sotientruoc' => $user['money'],
                                    'sotienthaydoi' => $total,
                                    'sotiensau' => $user['money'] - $total,
                                    'thoigian' => gettime(),
                                    'noidung' => "Gia hạn hosting " . $check_history['domain'] . " thêm $month tháng",
                                    'user_id' => $user['id'],
                                ));
                                exit(json_encode(array('status' => 'success', 'msg' => "Bạn đã gia hạn thành công thêm $month tháng nữa")));
                            }
                        }
                    } else {
                        exit(json_encode(array('status' => 'error', 'msg' => 'Không thể xử lý. Vui lòng liên hệ ADMIN')));
                    }
                } else {
                    exit(json_encode(array('status' => 'error', 'msg' => 'Không thể xử lý. Vui lòng liên hệ ADMIN')));
                }
            } else {
                exit(json_encode(array('status' => 'error', 'msg' => 'Không thể gia hạn')));
            }
        }
        //đặt lại mật khẩu
        if ($action == 2) {
            $password = 'Mk' . rand(1, 9) . rand(22, 88) . time();
            $data = apiWHM($check_server['user'], $check_server['pass'], $check_server['link_whmcs'] . ':2087/json-api/passwd?api.version=1&user=' . $check_history['user'] . '&password=' . $password . '&enabledigest=0&db_pass_update=1');
            if (isset($data['metadata']['result'])) {
                if ($data['metadata']['result'] == 1) {
                    $NNL->update("tbl_history_hosting", array(
                        'pass' => $password,
                    ), " `id` = '$id' ");
                    exit(json_encode(array('status' => 'success', 'msg' => "Hệ thống đã đổi mật khẩu hosting lại thành: $password")));
                } else {
                    exit(json_encode(array('status' => 'error', 'msg' => 'Đã xảy ra lỗi trong quá trình đặt lại mật khẩu. Hãy thử lại hoặc <b>liên hệ với ADMIN</b>')));
                }
            } else {
                exit(json_encode(array('status' => 'error', 'msg' => 'Không thể đặt lại. Vui lòng liên hệ ADMIN')));
            }
        }
        if ($action == 3) {
            $data = apiWHM($check_server['user'], $check_server['pass'], $check_server['link_whmcs'] . ':2087/json-api/removeacct?api.version=1&username=' . $check_history['user']);
            if (isset($data['metadata']['result'])) {
                if ($data['metadata']['result'] == 1) {
                    insert_log($user['id'], 'Thực hiện xóa hosting có tên miền ' . $check_history['domain']);
                    $isRemove = $NNL->remove("tbl_history_hosting", " `id` = '$id' ");
                    exit(json_encode(array('status' => 'success', 'msg' => "Hệ thống đã xóa hosting thành công. Cảm ơn bạn đã sử dụng dịch vụ", 'redirect' => 'index.php?action=services')));
                } else {
                    exit(json_encode(array('status' => 'error', 'msg' => $data['metadata']['reason'])));
                }
            } else {
                exit(json_encode(array('status' => 'error', 'msg' => 'Không thể xóa hosting. Vui lòng liên hệ ADMIN')));
            }
        }
        if ($action == 4) {
            $checked = xss($_POST['checked']);
            if ($checked == 'true') {
                $NNL->update("tbl_history_hosting", array(
                    'autogiahan' => '1',
                ), " `id` = '$id' ");
            } else if ($checked == 'false') {
                $NNL->update("tbl_history_hosting", array(
                    'autogiahan' => '0',
                ), " `id` = '$id' ");
            }
        }
        if ($action == 5) {
            $data = apiWHM($check_server['user'], $check_server['pass'], $check_server['link_whmcs'] . ':2087/json-api/removeacct?api.version=1&username=' . $check_history['user']);
            if (isset($data['metadata']['result'])) {
                if ($data['metadata']['result'] == 1) {
                    $reseller = '';
                    $taikhoan = $check_history['user'];
                    $matkhau = $check_history['pass'];
                    $domain = $check_history['domain'];
                    $email = $check_history['email'];
                    if ($check_server['user'] == 'root') {
                        $goiChuan = $check_server['code'];
                    } else {
                        $goiChuan = $check_server['user'] . '_' . $check_server['code'];
                    }
                    // $goiChuan = $check_server['user'] . '_' . $check_server['code'];
                    $query = $check_server['link_whmcs'] . ':2087/json-api/createacct?api.version=1&username=' . $taikhoan . '&domain=' . $domain . '&plan=' . $goiChuan . '&featurelist=default&password=' . $matkhau . '&ip=n&cgi=1&hasshell=1&contactemail=' . $email . '&cpmod=jupiter' . $reseller . '&language=vi';
                    $datajson = apiWHM($check_server['user'], $check_server['pass'], $query);
                    if (isset($datajson['metadata']['result'])) {
                        if ($datajson['metadata']['result'] == 1) {

                            $update = $NNL->update("tbl_history_hosting", array(
                                'status' => '2',
                            ), " `id` = '$id' ");
                            if ($update) {
                                exit(json_encode(array('status' => 'success', 'msg' => 'Đã reset dịch vụ của bạn thành công')));
                            } else {
                                exit(json_encode(array('status' => 'error', 'msg' => 'Không reset. Vui lòng liên hệ ADMIN')));
                            }
                        }
                    }

                } else {
                    exit(json_encode(array('status' => 'error', 'msg' => $data['metadata']['reason'])));
                }
            } else {
                exit(json_encode(array('status' => 'error', 'msg' => 'Không thể đặt lại. Vui lòng liên hệ ADMIN')));
            }
        }
        //trao đổi host
        if ($action == 6) {
            if (!isset($_POST['user']) && empty($_POST['user'])) {
                exit(json_encode(array('status' => 'error', 'msg' => 'Nhập tài khoản người dùng')));
            }
            $user = xss($_POST['user']);
            $check_user = $NNL->get_row("SELECT * FROM `users` WHERE `username` = '$user' AND `banned` = 0");
            if (!$check_user) {
                exit(json_encode(array('status' => 'error', 'msg' => 'Người dùng không tồn tại')));
            }
            $check_history = $NNL->get_row("SELECT * FROM `tbl_history_hosting` WHERE `id` = '$id' AND `user_id` = '" . $getUser['id'] . "' AND `status` = 2 OR `status` = 4");
            if (!$check_history) {
                exit(json_encode(array('status' => 'error', 'msg' => 'Hosting bạn đang dùng không hợp lệ')));
            }
            if ($check_user['username'] == $getUser['username']) {
                exit(json_encode(array('status' => 'error', 'msg' => 'Không thể chuyển quyền cho bản thân')));
            }
            $money = $NNL->site('price_trade'); //tiền phí chuyển đổi
            if ($money > $getUser['money']) {
                exit(json_encode(array('status' => 'error', 'msg' => 'Số dư của bạn không đủ, vui lòng nạp thêm để thực hiện')));
            }
            $isMoney = $NNL->tru("users", "money", $money, " `username` = '" . $getUser['username'] . "' ");
            if ($isMoney) {
                insert_log($getUser['id'], "Đã chuyển quyền quản trị cho tài khoản " . $check_user['username']);
                $NNL->insert("dongtien", array(
                    'sotientruoc' => $getUser['money'],
                    'sotienthaydoi' => $money,
                    'sotiensau' => $getUser['money'] - $money,
                    'thoigian' => gettime(),
                    'noidung' => "Đã chuyển quyền quản trị cho tài khoản " . $check_user['username'],
                    'username' => $getUser['username'],
                ));
                $NNL->update("tbl_history_hosting", array(
                    'user_id' => $check_user['id'],
                ), " `id` = '$id' ");
                exit(json_encode(array('status' => 'success', 'msg' => "Đã chuyển quyền quản trị cho tài khoản: " . $check_user['username'] . " thành công", 'redirect' => '/client/history-hosting')));
            } else {
                exit(json_encode(array('status' => 'error', 'msg' => 'Đã xảy ra lỗi')));
            }
        }
        //nang cap goi
        if ($action == 7) {
            if (!isset($_POST['package']) && empty($_POST['package'])) {
                exit(json_encode(array('status' => 'error', 'msg' => 'Vui lòng chọn gói nâng cấp')));
            }
            $package = xss($_POST['package']);
            $check_package = $NNL->get_row("SELECT * FROM `tbl_hosting` WHERE `code` = '$package'");
            if (!$check_package) {
                exit(json_encode(array('status' => 'error', 'msg' => 'Gói không hợp lệ')));
            }
            $money = $check_package['price'] - $check_history['price']; //tính theo giá tiền gói mới trừ giá tiền gói cũ là ra phí nâng cấp
            if ($money > $getUser['money']) {
                exit(json_encode(array('status' => 'error', 'msg' => 'Số dư của bạn không đủ ' . $money . ', vui lòng nạp thêm để thực hiện')));
            }
            if ($check_server['user'] == 'root') {
                $package = $check_server['code'];
            } else {
                $package = $check_server['user'] . '_' . $check_server['code'];
            }

            $isMoney = $NNL->tru("users", "money", $money, " `username` = '" . $getUser['username'] . "' ");
            if ($isMoney) {
                $data = apiWHM($check_server['user'], $check_server['pass'], $check_server['link_whmcs'] . ':2087/json-api/changepackage?api.version=1&user=' . $check_history['user'] . '&pkg=' . $package);
                if (isset($data['metadata']['result'])) {
                    if ($data['metadata']['result'] == 1) {
                        insert_log($user['id'], 'Thực hiện nâng cấp hosting từ gói ' . $check_server['name'] . ' lên gói ' . $check_package['name']);
                        $NNL->insert("dongtien", array(
                            'sotientruoc' => $getUser['money'],
                            'sotienthaydoi' => $money,
                            'sotiensau' => $getUser['money'] - $money,
                            'thoigian' => gettime(),
                            'noidung' => 'Thực hiện nâng cấp hosting từ gói ' . $check_server['name'] . ' lên gói ' . $check_package['name'],
                            'username' => $getUser['username'],
                        ));
                        $NNL->update("tbl_history_hosting", array(
                            'hosting_id' => $check_package['id'],
                        ), " `id` = '$id' ");
                        exit(json_encode(array('status' => 'success', 'msg' => "Hệ thống nâng cấp gói thành công. Cảm ơn bạn đã sử dụng dịch vụ")));
                    } else {
                        exit(json_encode(array('status' => 'error', 'msg' => $data['metadata']['reason'])));
                    }
                } else {
                    exit(json_encode(array('status' => 'error', 'msg' => 'Không thể nâng cấp hosting. Vui lòng liên hệ ADMIN')));
                }
            }

        }

    }
}
