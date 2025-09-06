<?php
define("IN_SITE", true);
ini_set('max_execution_time', '3600');
require_once("../core/DB.php");
require_once("../core/helpers.php");
require_once("../core/class/SMS.php");

$rows = $NNL->get_list("SELECT * FROM `history_spam_sms` WHERE `status` = 'tientrinh'");
if (empty($rows)) {
    echo "error.null\n";
}

foreach ($rows as $row) {
    $getserver = $NNL->get_row("SELECT * FROM `server_spam_sms` WHERE `id` = '".$row['id_server']."' AND `status` = '1'");
    $timeDifference = time() - $row['time'];

    if ($timeDifference >= $getserver['time']) {
        $NNL->update("history_spam_sms", ['status' => 'hoantat'], "`id` = '" . $row['id'] . "'");
        echo "done." . $row['magd'] . "\n";
    } elseif ($timeDifference <= $getserver['time']) {
        SEND_SMS($row['phone']);
        $NNL->update("history_spam_sms", ['status' => 'tientrinh'], "`id` = '" . $row['id'] . "'");
        echo "sent." . $row['magd'] . "\n";
    }
}