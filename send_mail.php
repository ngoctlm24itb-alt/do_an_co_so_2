<?php
// send_mail.php - ĐÃ SỬA ĐÚNG 100%, GỬI ĐẾN EMAIL NGƯỜI DÙNG THẬT, KHÔNG CỨNG NỮA!
require 'PHPMailer.php';
require 'SMTP.php';
require 'Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;

function sendOTPEmail($toEmail, $fullname, $otp) {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'tranlemyngoc24@gmail.com';     // email shop
        $mail->Password   = 'oeyo mmoy ifch sqdf';             // App Password của mày
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;
        $mail->CharSet    = 'UTF-8';

        // === QUAN TRỌNG: GỬI ĐẾN EMAIL NGƯỜI DÙNG THẬT ===
        $mail->setFrom('myngoclaptop.shop@gmail.com', 'Mỹ Ngọc Laptop');
        $mail->addAddress($toEmail, $fullname);   // ← ĐÂY LÀ DÒNG QUAN TRỌNG NHẤT

        $mail->isHTML(true);
        $mail->Subject = '[Mỹ Ngọc Laptop] Mã OTP đặt lại mật khẩu';

        $mail->Body = "
        <div style='font-family:Segoe UI,Arial,sans-serif;max-width:480px;margin:20px auto;background:#ffffff;border-radius:16px;overflow:hidden;box-shadow:0 10px 30px rgba(0,0,0,0.1);border:2px solid #fed700'>
            <div style='background:#fed700;padding:20px;text-align:center'>
                <h1 style='margin:0;color:#000;font-weight:800'>MỸ NGỌC LAPTOP</h1>
            </div>
            <div style='padding:30px;text-align:center'>
                <h2>Xin chào <strong>$fullname</strong>!</h2>
                <p>Mã OTP để đặt lại mật khẩu của bạn là:</p>
                <div style='font-size:48px;font-weight:bold;color:#d4af37;letter-spacing:12px;margin:30px 0;padding:20px;background:#fffbe6;border-radius:12px'>$otp</div>
                <p><strong>Hiệu lực trong 5 phút</strong></p>
            </div>
            <div style='background:#111;color:#fed700;text-align:center;padding:20px;font-size:12px'>
                © 2025 Mỹ Ngọc Laptop<br> Cảm ơn quý khách!
            </div>
        </div>
        ";

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Lỗi gửi mail: " . $mail->ErrorInfo);
        return false;
    }
}
?>