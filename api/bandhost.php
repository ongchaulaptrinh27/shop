<?php
define("IN_SITE", true);
require_once "../core/DB.php";
require_once "../core/helpers.php";
require_once('../core/class/class.smtp.php');
require_once('../core/class/PHPMailerAutoload.php');
require_once('../core/class/class.phpmailer.php');

$historyRecords = $NNL->get_list("SELECT * FROM `tbl_history_hosting` WHERE `status` IN ('2', '4')");
$currentTime = time();

foreach ($historyRecords as $data) {
    $lockTime = $data['lock_time'];

    if ($lockTime) {
        // Kiểm tra thời gian tạm khóa
        $timeDifference = $currentTime - $lockTime;

        if ($timeDifference >= 60) {
            $NNL->update("tbl_history_hosting", array(
                'status' => '3'
            ), " `id` = '" . $data['id'] . "' ");
        }
    } elseif (blockHost($data['exp_date'], $NNL->site('lock_day'))) {
        // Hết hạn
        $check = $NNL->get_row("SELECT * FROM tbl_account_whmcs whm, tbl_hosting h WHERE h.id ='" . $data['hosting_id'] . "' AND whm.cate_id = h.cate_id");
        if ($check) {
            $banned = apiWHM($check['user'], $check['pass'], $check['link_whmcs'] . ':2087/json-api/suspendacct?api.version=1&user=' . $data['user'] . '&reason=' . urlencode('Hết hạn dịch vụ')); 
            if (isset($banned['metadata']['result']) && $banned['metadata']['result'] == 1) {
                // Ghi nhận thời gian tạm khóa
                $lockTime = time();
                $NNL->update("tbl_history_hosting", array(
                    'status' => '4',
                    'lock_time' => $lockTime,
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