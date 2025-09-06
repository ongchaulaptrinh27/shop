<?php

define("IN_SITE", true);
require_once("../core/DB.php");
require_once("../core/helpers.php");


/* START CHỐNG SPAM */

$token_mbbank = $NNL->site('api_mbbank');
$stk_mbbank = $NNL->site('stk_mbbank');
$pass_mbbank = $NNL->site('pass_mbbank');


// Kiểm tra trạng thái của API
if ($NNL->site('status_mbbank') == '1') {
    $result = curl_get("https://api.web2m.com/historyapimbv3/$pass_mbbank/$stk_mbbank/$token_mbbank");
    $result = json_decode($result, true);

    // Kiểm tra trạng thái phản hồi của API
    if (isset($result['status']) && $result['status'] == 'true') {
        // Xử lý các giao dịch
        foreach ($result['transactions'] as $data) {
            $tid = explode('\\', $data['transactionID'])[0];
            $description = check_string($data['description']);
            $amount = check_string($data['amount']);
            $user_id = parse_order_id($description, $NNL->site('noidung_naptien'));

            // Xử lý AUTO
            if ($getUser = $NNL->get_row("SELECT * FROM `users` WHERE `id` = '$user_id' ")) {
                if ($NNL->num_rows("SELECT * FROM `bank_auto` WHERE `tranId` = '$tid'") == 0) {
                    $create = $NNL->insert("bank_auto", array(
                        'username' => $getUser['username'],
                        'tranId' => $tid,
                        'name' => 'MBBANK',
                        'comment' => $description,
                        'amount' => $amount
                    ));

                    if ($create) {
                        $real_amount = $amount + $amount * $NNL->site('ck_bank') / 100;
                        $isCheckMoney = $NNL->cong("users", "money", $real_amount, " `username` = '" . $getUser['username'] . "' ");

                        if ($isCheckMoney) {
                            $NNL->cong("users", "total_money", $real_amount, " `username` = '" . $getUser['username'] . "' ");
                            $NNL->insert("dongtien", array(
                                'sotientruoc' => $getUser['money'],
                                'sotienthaydoi' => $real_amount,
                                'sotiensau' => $getUser['money'] + $real_amount,
                                'thoigian' => gettime(),
                                'noidung' => 'Nạp tiền tự động qua Mbbank (#' . $tid . ' - ' . $description . ' - ' . $amount . ')',
                                'username' => $getUser['username']
                               ));
                 $vendorTelegramToken = '6750603756:AAHAOUZ4iLWVPbJxuFgmPul73fAhvao6MA4';
                $vendorTelegramChatId = '6981556020';
                $message = '
                - ' . $getUser['username'] . ' vừa nạp tiền vào tài khoản qua MBBANK.
- Số tiền : ' . format_cash($amount) . ' VNĐ
- Số dư : ' . format_cash($getUser['money'] + $real_amount) . ' VNĐ
- thời gian : ' . gettime() . '';
                $telegramUrl = 'https://api.telegram.org/bot' . $vendorTelegramToken . '/sendMessage?chat_id=' . $vendorTelegramChatId . '&text=' . urlencode($message);
                file_get_contents($telegramUrl);
            }
                            echo '[<b style="color:green">-</b>] Xử lý thành công 1 hoá đơn.' . PHP_EOL;
                        }
                    }
                }
            }
        }
    } else {
        echo 'Lỗi khi gọi API: ' . $result['message'];
    }

?>