<?php
// generate_otp.php
function generateOTP() {
    return sprintf("%06d", mt_rand(100000, 999999));
}
?>