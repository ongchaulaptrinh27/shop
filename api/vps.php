<?php
define("IN_SITE", true);
require_once "../core/DB.php";
require_once "../core/helpers.php";

function getUserIP() {
    $ipaddress = '';
    if (isset($_SERVER['HTTP_CLIENT_IP']))
        $ipaddress = $_SERVER['HTTP_CLIENT_IP'];
    else if(isset($_SERVER['HTTP_X_FORWARDED_FOR']))
        $ipaddress = $_SERVER['HTTP_X_FORWARDED_FOR'];
    else if(isset($_SERVER['HTTP_X_FORWARDED']))
        $ipaddress = $_SERVER['HTTP_X_FORWARDED'];
    else if(isset($_SERVER['HTTP_X_CLUSTER_CLIENT_IP']))
        $ipaddress = $_SERVER['HTTP_X_CLUSTER_CLIENT_IP'];
    else if(isset($_SERVER['HTTP_FORWARDED_FOR']))
        $ipaddress = $_SERVER['HTTP_FORWARDED_FOR'];
    else if(isset($_SERVER['HTTP_FORWARDED']))
        $ipaddress = $_SERVER['HTTP_FORWARDED'];
    else if(isset($_SERVER['REMOTE_ADDR']))
        $ipaddress = $_SERVER['REMOTE_ADDR'];
    else
        $ipaddress = 'UNKNOWN';
    return $ipaddress;
}
if(isset($_GET["controller"])){
    if(isset($_GET["byip"])) {
        $ip = xss(getUserIP());
        $sql1 = "SELECT * FROM license_vps WHERE `ip` LIKE '%$ip%'";
        $result1 = $NNL->num_rows($sql1);
            if($result1 > 0){
                if(isset($_GET["stt"])){
                    $sqll0 = "UPDATE `license_vps` SET `isOnl` = 1 WHERE `ip` LIKE '%$ip%'";
                    $NNL->query($sqll0);
                }
                if(isset($_GET["info"])){
                    $cpu = xss($_GET["cpu"]);
                    $ram = xss($_GET["ram"]);
                    
                    $sqll = "UPDATE `license_vps` SET `cpu` = '$cpu', `ram` = '$ram' WHERE `ip` LIKE '%$ip%'";
                    $NNL->query($sqll);
                }
                if(isset($_GET["get"])){
                    $sql = "SELECT * FROM license_vps WHERE `ip` LIKE '%$ip%'";
                    $row = $NNL->get_row($sql);
                    if($row['command'] != null and $row['command'] != ""){
                        echo $row['command'];
                    }
                }
                if(isset($_GET["delete"])){
                    $sqll1 = "UPDATE `license_vps` SET `command` = '' WHERE `ip` LIKE '%$ip%'";
                    $NNL->query($sqll1);
                }
            } else{ echo "UNKNOWN IP"; return; }
    }
    else if(isset($_GET["uniqueKey"])){
        $key = xss($_GET["uniqueKey"]);
        $s1 = "SELECT * FROM `license_vps` WHERE  `uniqueKey` = '$key'";
        $rs1 = $NNL->num_rows($s1);
            if($rs1 > 0){
                if(isset($_GET["stt"])){
                    $sqll0 = "UPDATE `license_vps` SET `isOnl` = 1 WHERE `uniqueKey` = '$key'";
                    $NNL->query($sqll0);
                }
                if(isset($_GET["info"])){
                    $cpu = xss($_GET["cpu"]);
                    $ram = xss($_GET["ram"]);
                    
                    $sqll = "UPDATE `license_vps` SET `cpu` = $cpu, `ram`= $ram WHERE  `uniqueKey` = '$key'";
                    $NNL->query($sqll);
                }
                if(isset($_GET["get"])){
                    $sql = "SELECT * FROM `license_vps` WHERE  `uniqueKey` = '$key'";
                    $row = $NNL->get_row($sql);
                    if($row['command'] != null and $row['command'] != ""){
                        echo $row['command'];
                    }
                }
                if(isset($_GET["delete"])){
                    $sqll1 = "UPDATE `license_vps` SET `command` = '' WHERE  `uniqueKey` = '$key'";
                    $NNL->query($sqll1);
                }
            } 
            else{ echo "Some Errors Ocured!"; }
       
    }
    
}