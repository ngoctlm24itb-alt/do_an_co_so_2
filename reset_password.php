<?php
session_start();
include 'connect.php';

if (!isset($_SESSION['reset_email'])) {
    header("Location: login.php"); exit();
}

$email = $_SESSION['reset_email'];
$error = $success = "";

if ($_POST) {
    $otp_input = trim($_POST['otp']);
    $newpass   = $_POST['new_password'] ?? '';
    $confirm   = $_POST['confirm_password'] ?? '';

    if ($newpass !== $confirm) {
        $error = "Mật khẩu xác nhận không khớp!";
    } elseif (strlen($newpass) < 6) {
        $error = "Mật khẩu phải ít nhất 6 ký tự!";
    } else {
        // LẤY OTP TỪ DB (ép kiểu string để chắc chắn so sánh đúng)
        $stmt = $conn->prepare("SELECT otp, otp_expiry FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();

        // DEBUG: Xem OTP trong DB là gì (xóa dòng này sau khi xong)
        // echo "OTP trong DB: '" . $row['otp'] . "' | Nhập: '$otp_input' | Hết hạn: " . $row['otp_expiry'];

        if ($row && 
            trim((string)$row['otp']) === $otp_input && 
            time() <= $row['otp_expiry']) {

            $hash = password_hash($newpass, PASSWORD_DEFAULT);
            $stmt2 = $conn->prepare("UPDATE users SET password = ?, otp = NULL, otp_expiry = NULL WHERE email = ?");
            $stmt2->bind_param("ss", $hash, $email);
            $stmt2->execute();

            unset($_SESSION['reset_email']);
            $success = "Đổi mật khẩu thành công! Đăng nhập ngay nhé ";
        } else {
            $error = "Mã OTP không đúng hoặc đã hết hạn!";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi"><head><meta charset="UTF-8"><title>Đặt lại mật khẩu</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
    body{background:linear-gradient(135deg,#fff3cd 0%,#fff 100%);min-height:100vh;display:flex;align-items:center}
    .card{max-width:420px;margin:auto;border-radius:15px;box-shadow:0 10px 30px rgba(0,0,0,.1)}
    .btn-warning{background:#000;color:#fed700;border:none;font-weight:bold}
    .btn-warning:hover{background:#fed700;color:#000}
</style>
</head>
<body>
<div class="container">
    <div class="card">
        <div class="card-header text-center bg-warning text-dark"><h4>Đặt lại mật khẩu</h4></div>
        <div class="card-body p-4">
            <?php if($success): ?>
                <div class="alert alert-success text-center"><?= $success ?></div>
                <a href="login.php" class="btn btn-success w-100">Đăng nhập ngay</a>
            <?php else: ?>
                <p class="text-center text-muted small mb-4">
                    Mã OTP đã gửi tới: <strong><?= htmlspecialchars($email) ?></strong>
                </p>
                <?php if($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
                <form method="POST">
                    <input type="text" name="otp" class="form-control text-center fs-3 mb-3" 
                           placeholder="Nhập mã OTP 6 số" maxlength="6" required autofocus>
                    <input type="password" name="new_password" class="form-control mb-3" placeholder="Mật khẩu mới" required>
                    <input type="password" name="confirm_password" class="form-control mb-4" placeholder="Xác nhận mật khẩu" required>
                    <button type="submit" class="btn btn-warning w-100 fw-bold">Đổi mật khẩu</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>
</body></html>