<?php
define("IN_SITE", true);
require_once "../core/DB.php";
require_once "../core/helpers.php";
require_once '../core/class/class.smtp.php';
require_once '../core/class/PHPMailerAutoload.php';
require_once '../core/class/class.phpmailer.php';

foreach ($NNL->get_list(" SELECT * FROM `tbl_history_hosting` WHERE `status` = '2' AND `autogiahan` = '1' LIMIT 1") as $data) {
    if (checkHetHan($data['exp_date']) == true) {
        $month = 1;
        $time = time();
        if ($data['exp_date'] < $time) {
            $timeto = $time + 2592000 * $month;
            $total = $data['price'] * $month;
        } else {
            $timeto = $data['exp_date'] + 2592000 * $month;
            $total = $data['price'] * $month;
        }
        if ($user = $NNL->get_row("SELECT * FROM `users` WHERE `id` = '" . $data['user_id'] . "' AND `banned`='0'")) {
            if ($total < $user['money']) {
                $isMoney = $NNL->tru("users", "money", $total, " `username` = '" . $user['username'] . "' ");
                if ($isMoney) {
                    $isTime = $NNL->update("tbl_history_hosting", [
                        'total' => $data['total']+$total,
                        'exp_date' => $timeto,
                        'status_noti' => '0',
                    ], " `id` = '".$data['id']."' ");
                    insert_log($user['id'], "Hệ thống tự gia hạn hosting " . $data['domain'] . " thêm $month tháng");
                    /* GHI LOG DÒNG TIỀN */
                    $NNL->insert("dongtien", array(
                        'sotientruoc' => $user['money'],
                        'sotienthaydoi' => $total,
                        'sotiensau' => $user['money'] - $total,
                        'thoigian' => gettime(),
                        'noidung' => "Hệ thống tự gia hạn hosting " . $data['domain'] . " thêm $month tháng",
                        'username' => getRowRealtime('users',$data['user_id'],'username'),
                    ));
                    exit(json_encode(array('status' => 'success', 'msg' => "Hệ thống tự gia hạn thành công thêm $month tháng nữa")));
                }
            }
        }

    }
     if ($data['exp_date'] < time()+259200) {
    //     //hết hạn
         $check = $NNL->get_row("SELECT * FROM tbl_account_whmcs whm, tbl_hosting h WHERE h.id ='" . $data['hosting_id'] . "' AND whm.cate_id = h.cate_id");
       if ($check) {
            $banned = apiWHM($check['user'], $check['pass'], $check['link_whmcs'] . ':2087/json-api/suspendacct?api.version=1&user=' . $data['user'] . '&reason=' . urlencode('Hết hạn dịch vụ')); // khóa hosting
           if (isset($banned['metadata']['result'])) {
               if ($banned['metadata']['result'] == 1) {
                   $NNL->update("tbl_history_hosting", array(
                         'status'    => '4'
                     ), " `id` = '" . $data['id'] . "' ");
                     $guitoi = $data['email'];
                     $subject = 'Dịch vụ hosting ' . $data['domain'] . ' của bạn đã hết hạn';
                     $bcc = 'Hết hạn dịch vụ';
                     $hoten = 'SERVER';
                     $noi_dung = '<p>Kính chào quý khách hàng <b>' . $data['user'] . '</b>,</p>
                 <p>Dịch vụ hosting <b>' . $data['domain'] . '</b> của bạn đã bị khóa bởi hệ thống vì đã hết hạn dịch vụ.</p>
                 <p>Bạn có thể gia dịch vụ <a href="' . BASE_URL('client/cpanel/' . $data['id']) . '" target="_blank">tại đây</a> để có thể sử dụng.</p>
                 <p>P/s: <b>Hosting bạn sẽ bị xóa vĩnh viễn nếu như bạn không gia hạn sau 3 ngày</b></p>
                 <p>Cảm ơn quý khách đã sử dụng dịch vụ của chúng tôi. Cảm ơn!</p>
                 <p>Website của chúng tôi: <b><a href="' . BASE_URL('') . '" target="_blank">' . $_SERVER['SERVER_NAME'] . '<a></b></p>';
                  $kq = Locdz_Email($guitoi, $hoten, $subject, $noi_dung, $bcc);
               }
            }
         }
     }
}
