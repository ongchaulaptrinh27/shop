<?php
define("IN_SITE", true);
require_once "../core/DB.php";
require_once "../core/helpers.php";
require_once('../core/class/class.smtp.php');
require_once('../core/class/PHPMailerAutoload.php');
require_once('../core/class/class.phpmailer.php');

$hostingsToDelete = $NNL->get_list("SELECT * FROM `tbl_history_hosting` WHERE `status` = '3'");

foreach ($hostingsToDelete as $hosting) {
    $hostingID = $hosting['hosting_id'];

    // Truy vấn thông tin WHMCS hosting
    $check = $NNL->get_row("SELECT * FROM tbl_account_whmcs whm, tbl_hosting h WHERE h.id = '$hostingID' AND whm.cate_id = h.cate_id");

    if ($check) {
        // Sử dụng WHM API để xóa hosting
        $whmUser = $check['user'];
        $whmPass = $check['pass'];
        $whmLink = $check['link_whmcs'] . ':2087';

        $apiUrl = "$whmLink/json-api/removeacct";
        $apiVersion = 1;
        $username = $hosting['user'];
        $reason = urlencode('Đã xóa dịch vụ');

        // Xây dựng URL cho WHM API
        $apiUrl .= "?api.version=$apiVersion&user=$username&reason=$reason";

        // Khởi tạo yêu cầu cURL
        $ch = curl_init($apiUrl);

        // Cấu hình yêu cầu cURL với thông tin đăng nhập WHM
        curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
        curl_setopt($ch, CURLOPT_USERPWD, "$whmUser:$whmPass");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        // Gửi yêu cầu và nhận kết quả
        $response = curl_exec($ch);

        // Kiểm tra lỗi
        if (curl_errno($ch)) {
            echo 'Lỗi cURL: ' . curl_error($ch);
        } else {
            $data = json_decode($response, true);

            if (isset($data['metadata']['result']) && $data['metadata']['result'] == 1) {
                // Nếu xóa thành công, cập nhật trạng thái của hosting trong CSDL
                $NNL->update("tbl_history_hosting", array(
                    'status' => '3', // Có thể cần cập nhật thành '4' nếu bạn muốn đánh dấu hosting là đã xóa
                ), " `id` = '" . $hosting['id'] . "' ");
            } else {
                // Xử lý lỗi nếu xóa không thành công
            }
        }

        // Đóng kết nối cURL
        curl_close($ch);
    }
}
