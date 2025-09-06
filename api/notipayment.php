<?php
define("IN_SITE", true);
require_once "../core/DB.php";
require_once "../core/helpers.php";
require_once('../core/class/class.smtp.php');
require_once('../core/class/PHPMailerAutoload.php');
require_once('../core/class/class.phpmailer.php');

foreach ($NNL->get_list(" SELECT * FROM `tbl_history_hosting` WHERE `status` = '2' AND `status_noti` = '1' LIMIT 1") as $data)
{
    /*GỬI LỜI NHẮC NHỞ KHI GẦN HẾT HẠN*/
    if(notiExpkHost($data['exp_date'], $NNL->site('reminder_day')) == true)
    {
        $NNL->update("tbl_history_hosting", array(
            'update_date'  => gettime(),
            'status_noti' => 2
        ), " `id` = '".$data['id']."' ");
        $guitoi = $data['email'];
        $subject = 'Dịch vụ hosting '.$data['domain'].' của bạn sắp hết hạn';
        $bcc = 'Sắp hết hạn dịch vụ';
        $hoten = 'SERVER';
        $noi_dung = '<p>Xin chào quý khách hàng <b>'.$data['user'].'</b>,</p>
        <p>Dịch vụ hosting <b>'.$data['domain'].'</b> của bạn <b>gần hết hạn</b>.</p>
        <p>Hãy gia hạn thật sớm để không làm gián đoạn dịch vụ.</p>
        <p>P/s: Hosting của bạn sẽ bị tạm khóa từ ngày '.format_date($data['exp_date']).' nếu bạn không gia hạn. Và bạn có 3 ngày <b>tính từ lúc bị khóa</b> để gia hạn hoặc <b>gia hạn ngay bây giờ</b>, <b>nếu không dịch vụ sẽ bị khóa vĩnh viễn.</b></p>
        <p>Cảm ơn quý khách đã sử dụng dịch vụ của chúng tôi. Cảm ơn!</p>
        <p>Website của chúng tôi: <b><a href="'.BASE_URL('').'" target="_blank">'.$_SERVER['SERVER_NAME'].'<a></b></p>';
        $kq = Locdz_Email($guitoi, $hoten, $subject, $noi_dung, $bcc);
    }
}