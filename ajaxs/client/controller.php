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
    if (isset($_POST['getcpu'])) {
        if (isset($_POST['ipvps'])) {
            $ip = xss($_POST['ipvps']);
            $nums = $NNL->num_rows("SELECT * FROM license_vps WHERE `ip` = '$ip' AND `user`='".$user['username']."'");
            if ($nums > 0) {
                $rows = $NNL->get_row("SELECT * FROM license_vps WHERE `ip` = '$ip' AND `user`='".$user['username']."'");
                echo "CPU: " . $rows['cpu'] . "% | RAM: " . $rows['ram'] . "%";
                die();
            } else {
                echo "An Error Ocured !";
            }

        }
    } else if (isset($_POST['addkey'])) {
        if (isset($_POST['ipvps'])) {
            $ip = xss($_POST['ipvps']);
            $key = xss($_POST['keyvps']);
            $nums = $NNL->num_rows("SELECT * FROM license_vps WHERE `ip` = '$ip' AND `user`='".$user['username']."'");
            if ($nums > 0) {
                $rows = $NNL->get_row("SELECT * FROM license_vps WHERE `ip` = '$ip' AND `user`='".$user['username']."'");
                $NNL->update('license_vps', ['`unique_key`' => $key], "`ip` = '$ip'");
                insert_log($user['id'],"Cập nhật uniquekey ".$key);
                echo "SUCCESS";
            } else {
                echo "An Error Ocured !";
            }

        }
    } else if (isset($_POST['restart'])) {
        if (isset($_POST['ipvps'])) {
            $ip = xss($_POST['ipvps']);
            $nums = $NNL->num_rows("SELECT * FROM license_vps WHERE `ip` = '$ip' AND `user`='".$user['username']."'");
            if ($nums > 0) {
                $rows = $NNL->get_row("SELECT * FROM license_vps WHERE `ip` = '$ip' AND `user`='".$user['username']."'");
                if ($rows['is_online'] == 0) {
                    echo "Phần Mềm Chưa Được Bật Lên :(";
                    die();
                }
                $NNL->update('license_vps', ['`command`' => 'restart'], "`ip` = '$ip'");
                insert_log($user['id'],"Tạo lệnh restart vps ".$ip);
                echo "SUCCESS";
            } else {
                echo "An Error Ocured !";
            }

        }
    } else if (isset($_POST['changepass'])) {
        if (isset($_POST['ipvps'])) {
            $ip = xss($_POST['ipvps']);
            $newpass = xss($_POST['newpass']);
            $nums = $NNL->num_rows("SELECT * FROM license_vps WHERE `ip` = '$ip'");
            if ($nums > 0) {
                $rows = $NNL->get_row("SELECT * FROM license_vps WHERE `ip` = '$ip'");
                if ($rows['is_online'] == 0) {
                    echo "Phần Mềm Chưa Được Bật Lên :(";
                    die();
                }
                $NNL->update('license_vps', ['`command`' => "changepass:" . $newpass, '`mk`' => $newpass], "`ip` = '$ip'");
                insert_log($user['id'],"Tạo lệnh đổi mật khẩu vps ".$ip);
                echo "SUCCESS";
            } else {
                echo "An Error Ocured !";
            }

        }
    }
}
