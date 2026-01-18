<?php
include 'auth.php';

// ถ้า login แล้วให้ redirect ไป news.php
if (isLoggedIn()) {
    header("Location: news.php");
    exit();
}

$csrf_token = generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เข้าสู่ระบบ - ระบบจัดการข่าว</title>
    <link rel="stylesheet" href="assets/scss/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body>
    <a href="news.php" class="back-to-news">
        <i class="fas fa-arrow-left"></i> กลับไปหน้าข่าว
    </a>

    <div class="container">
        <div class="auth-container">
            <div class="auth-header">
                <h1><i class="fas fa-newspaper"></i> ระบบจัดการข่าว</h1>
                <p id="header-text">กรุณาเข้าสู่ระบบเพื่อดำเนินการต่อ</p>
            </div>

            <!-- Tab Navigation -->
            <div class="auth-tabs">
                <button class="tab-btn active" data-tab="login">
                    <i class="fas fa-sign-in-alt"></i> เข้าสู่ระบบ
                </button>
                <button class="tab-btn" data-tab="register">
                    <i class="fas fa-user-plus"></i> สมัครสมาชิก
                </button>
            </div>

            <!-- Login Form -->
            <div class="auth-form active" id="login-form">
                <div id="login-alert-container"></div>

                <form id="loginForm">
                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">

                    <div class="form-group">
                        <label for="login_username">ชื่อผู้ใช้</label>
                        <input type="text" id="login_username" name="username" required autocomplete="username">
                        <!-- <i class="fas fa-user"></i> -->
                    </div>

                    <div class="form-group">
                        <label for="login_password">รหัสผ่าน</label>
                        <input type="password" id="login_password" name="password" required autocomplete="current-password">
                        <!-- <i class="fas fa-lock"></i> -->
                    </div>

                    <button type="submit" class="auth-btn" id="loginBtn">
                        <span class="spinner"></span>
                        <span class="btn-text">เข้าสู่ระบบ</span>
                    </button>
                </form>

                <!-- <div class="demo-accounts">
                <h4><i class="fas fa-info-circle"></i> บัญชีทดสอบ:</h4>
                <p><strong>Admin:</strong> admin / password
                    <button class="demo-btn" onclick="fillDemo('admin', 'password', 'login')">ใช้</button>
                </p>
                <p><strong>Member:</strong> member / password
                    <button class="demo-btn" onclick="fillDemo('member', 'password', 'login')">ใช้</button>
                </p>
            </div> -->
            </div>

            <!-- Register Form -->
            <div class="auth-form" id="register-form">
                <div id="register-alert-container"></div>

                <form id="registerForm">
                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">

                    <div class="form-group">
                        <label for="reg_username">ชื่อผู้ใช้ *</label>
                        <input type="text" id="reg_username" name="username" required autocomplete="username"
                            minlength="3" maxlength="50" pattern="[a-zA-Z0-9_]+">
                        <!-- <i class="fas fa-user"></i> -->
                    </div>

                    <div class="form-group">
                        <label for="reg_password">รหัสผ่าน *</label>
                        <input type="password" id="reg_password" name="password" required autocomplete="new-password"
                            minlength="6">
                        <!-- <i class="fas fa-lock"></i> -->
                        <!-- <div class="password-strength">
                        <div class="password-strength-bar" id="password-strength-bar"></div>
                    </div> -->
                        <div class="password-requirements" id="password-requirements">
                            <div class="requirement invalid" id="req-length">
                                <!-- <i class="fas fa-times"></i>  -->
                                อย่างน้อย 6 ตัวอักษร
                            </div>
                            <div class="requirement invalid" id="req-letter">
                                <!-- <i class="fas fa-times"></i>  -->
                                มีตัวอักษร
                            </div>
                            <div class="requirement invalid" id="req-number">
                                <!-- <i class="fas fa-times"></i>  -->
                                มีตัวเลข
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="reg_confirm_password">ยืนยันรหัสผ่าน *</label>
                        <input type="password" id="reg_confirm_password" name="confirm_password" required
                            autocomplete="new-password">
                        <!-- <i class="fas fa-lock"></i> -->
                    </div>

                    <button type="submit" class="auth-btn register-btn" id="registerBtn">
                        <span class="spinner"></span>
                        <span class="btn-text">สมัครสมาชิก</span>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        $(document).ready(function() {
            // ===== Tab Switching =====
            $('.tab-btn').on('click', function() {
                const targetTab = $(this).data('tab');

                // Switch active tab
                $('.tab-btn').removeClass('active');
                $(this).addClass('active');

                // Switch active form
                $('.auth-form').removeClass('active');
                $(`#${targetTab}-form`).addClass('active');

                // Update header text
                if (targetTab === 'login') {
                    $('#header-text').text('กรุณาเข้าสู่ระบบเพื่อดำเนินการต่อ');
                } else {
                    $('#header-text').text('สร้างบัญชีใหม่เพื่อเข้าใช้งานระบบ');
                }

                // Clear alerts
                $('#login-alert-container, #register-alert-container').html('');
            });

            // ===== Alert Functions =====
            function showAlert(message, type = 'danger', container = '#login-alert-container') {
                const alertHtml = `
                    <div class="alert alert-${type}">
                        <i class="fas fa-${type === 'danger' ? 'exclamation-triangle' : 'check-circle'}"></i>
                        ${message}
                    </div>
                `;
                $(container).html(alertHtml);

                // ซ่อนข้อความหลัง 5 วินาที
                setTimeout(() => {
                    $(container).fadeOut(300, () => {
                        $(container).html('').show();
                    });
                }, 5000);
            }

            // ===== Password Strength Checker =====
            $('#reg_password').on('input', function() {
                const password = $(this).val();
                checkPasswordStrength(password);
            });

            function checkPasswordStrength(password) {
                const requirements = {
                    length: password.length >= 6,
                    letter: /[a-zA-Z]/.test(password),
                    number: /[0-9]/.test(password)
                };

                // Update requirement indicators
                Object.keys(requirements).forEach(req => {
                    const element = $(`#req-${req}`);
                    if (requirements[req]) {
                        element.removeClass('invalid').addClass('valid');
                        element.find('i').removeClass('fa-times').addClass('fa-check');
                    } else {
                        element.removeClass('valid').addClass('invalid');
                        element.find('i').removeClass('fa-check').addClass('fa-times');
                    }
                });

                // Calculate strength
                // const validCount = Object.values(requirements).filter(Boolean).length;
                // const strengthBar = $('#password-strength-bar');

                // strengthBar.removeClass('strength-weak strength-medium strength-strong');

                // if (validCount === 1) {
                //     strengthBar.addClass('strength-weak');
                // } else if (validCount === 2) {
                //     strengthBar.addClass('strength-medium');
                // } else if (validCount === 3) {
                //     strengthBar.addClass('strength-strong');
                // }
            }

            // ===== Password Confirmation =====
            $('#reg_confirm_password').on('blur', function() {
                const password = $('#reg_password').val();
                const confirmPassword = $(this).val();

                if (confirmPassword && password !== confirmPassword) {
                    showAlert('รหัสผ่านไม่ตรงกัน', 'danger', '#register-alert-container');
                }
            });

            // ===== Login Form =====
            $('#loginForm').on('submit', function(e) {
                e.preventDefault();

                const $btn = $('#loginBtn');
                const $spinner = $btn.find('.spinner');
                const $btnText = $btn.find('.btn-text');

                // แสดง loading
                $btn.prop('disabled', true).addClass('btn-loading');
                $spinner.show();
                $btnText.text('กำลังตรวจสอบ...');

                $.ajax({
                    url: 'api/login.php',
                    type: 'POST',
                    data: $(this).serialize(),
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            showAlert('เข้าสู่ระบบสำเร็จ!', 'success');

                            // รอ 1 วินาทีแล้ว redirect
                            setTimeout(() => {
                                window.location.href = response.redirect;
                            }, 1000);
                        } else {
                            showAlert(response.message || 'เกิดข้อผิดพลาดในการเข้าสู่ระบบ');
                        }
                    },
                    error: function(xhr, status, error) {
                        let errorMsg = 'เกิดข้อผิดพลาดในการเชื่อมต่อ';

                        if (xhr.responseText) {
                            try {
                                const errorData = JSON.parse(xhr.responseText);
                                errorMsg = errorData.message || errorMsg;
                            } catch (e) {
                                errorMsg = xhr.responseText;
                            }
                        }

                        showAlert(errorMsg);
                    },
                    complete: function() {
                        // ปิด loading
                        $btn.prop('disabled', false).removeClass('btn-loading');
                        $spinner.hide();
                        $btnText.text('เข้าสู่ระบบ');
                    }
                });
            });

            // ===== Register Form =====
            $('#registerForm').on('submit', function(e) {
                e.preventDefault();

                // Validate passwords match
                const password = $('#reg_password').val();
                const confirmPassword = $('#reg_confirm_password').val();

                if (password !== confirmPassword) {
                    showAlert('รหัสผ่านไม่ตรงกัน', 'danger', '#register-alert-container');
                    return;
                }

                const $btn = $('#registerBtn');
                const $spinner = $btn.find('.spinner');
                const $btnText = $btn.find('.btn-text');

                // แสดง loading
                $btn.prop('disabled', true).addClass('btn-loading');
                $spinner.show();
                $btnText.text('กำลังสมัครสมาชิก...');

                $.ajax({
                    url: 'api/register.php',
                    type: 'POST',
                    data: $(this).serialize(),
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            showAlert('สมัครสมาชิกสำเร็จ! กรุณาเข้าสู่ระบบ', 'success', '#register-alert-container');

                            // ล้างฟอร์ม
                            $('#registerForm')[0].reset();
                            $('#password-strength-bar').removeClass('strength-weak strength-medium strength-strong');
                            $('.requirement').removeClass('valid').addClass('invalid');
                            $('.requirement i').removeClass('fa-check').addClass('fa-times');

                            // เปลี่ยนไปแท็บ login หลัง 2 วินาที
                            setTimeout(() => {
                                $('[data-tab="login"]').trigger('click');
                            }, 2000);
                        } else {
                            showAlert(response.message || 'เกิดข้อผิดพลาดในการสมัครสมาชิก', 'danger', '#register-alert-container');
                        }
                    },
                    error: function(xhr, status, error) {
                        let errorMsg = 'เกิดข้อผิดพลาดในการเชื่อมต่อ';

                        if (xhr.responseText) {
                            try {
                                const errorData = JSON.parse(xhr.responseText);
                                errorMsg = errorData.message || errorMsg;
                            } catch (e) {
                                errorMsg = xhr.responseText;
                            }
                        }

                        showAlert(errorMsg, 'danger', '#register-alert-container');
                    },
                    complete: function() {
                        // ปิด loading
                        $btn.prop('disabled', false).removeClass('btn-loading');
                        $spinner.hide();
                        $btnText.text('สมัครสมาชิก');
                    }
                });
            });

            // ===== Enter Key Support =====
            $('#login_password').on('keypress', function(e) {
                if (e.which === 13) {
                    $('#loginForm').submit();
                }
            });

            $('#reg_confirm_password').on('keypress', function(e) {
                if (e.which === 13) {
                    $('#registerForm').submit();
                }
            });

            // Focus ที่ username เมื่อโหลดหน้า
            $('#login_username').focus();
        });

        // ฟังก์ชันกรอกข้อมูลทดสอบ
        function fillDemo(username, password, formType) {
            if (formType === 'login') {
                $('#login_username').val(username);
                $('#login_password').val(password);
                $('#login_username').focus();
            }
        }
    </script>
</body>

</html>