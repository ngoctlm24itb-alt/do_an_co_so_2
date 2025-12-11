<?php
session_start();
include 'connect.php';
include 'send_mail.php';
include 'generate_otp.php';

if ($_SERVER["REQUEST_METHOD"] == "POST" && !empty($_POST['email'])) {
    $email = trim($_POST['email']);

    // Tìm theo email
    $stmt = $conn->prepare("SELECT full_name FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user   = $result->fetch_assoc();
        $otp    = generateOTP();
        $expiry = time() + 300; // 5 phút

        // Lưu OTP vào DB
        $stmt2 = $conn->prepare("UPDATE users SET otp = ?, otp_expiry = ? WHERE email = ?");
        $stmt2->bind_param("sis", $otp, $expiry, $email);
        $stmt2->execute();

        // Gửi mail
        if (sendOTPEmail($email, $user['full_name'], $otp)) {
            $_SESSION['reset_email'] = $email;
            // THÊM exit(); ĐỂ DỪNG HOÀN TOÀN
            header("Location: reset_password.php");
            exit();
        } else {
            $_SESSION['forgot_error'] = "Gửi OTP thất bại! Vui lòng thử lại.";
            header("Location: login.php");
            exit();
        }
    } else {
        $_SESSION['forgot_error'] = "Email này chưa được đăng ký!";
        header("Location: login.php");
        exit();
    }
}

// Nếu ai đó vào file này trực tiếp thì đẩy về login
header("Location: login.php");
exit();
?>