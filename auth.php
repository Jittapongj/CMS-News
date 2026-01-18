<?php
// auth.php - ระบบจัดการ Session และการตรวจสอบสิทธิ์
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ฟังก์ชันตรวจสอบการ login
function isLoggedIn()
{
    return isset($_SESSION['user_id']) && isset($_SESSION['username']);
}

// ฟังก์ชันตรวจสอบ role ของผู้ใช้
function getUserRole()
{
    return $_SESSION['role'] ?? null;
}

// ฟังก์ชันตรวจสอบว่าเป็น admin หรือไม่
function isAdmin()
{
    return isLoggedIn() && getUserRole() === 'admin';
}

// ฟังก์ชันตรวจสอบว่าเป็น member หรือไม่
function isMember()
{
    return isLoggedIn() && getUserRole() === 'member';
}

// ฟังก์ชันบังคับให้ login
function requireLogin($redirectTo = 'login.php')
{
    if (!isLoggedIn()) {
        header("Location: $redirectTo");
        exit();
    }
}

// ฟังก์ชันบังคับให้เป็น admin
function requireAdmin($redirectTo = 'news.php')
{
    if (!isLoggedIn()) {
        header("Location: login.php");
        exit();
    }

    if (!isAdmin()) {
        header("Location: $redirectTo");
        exit();
    }
}

// ฟังก์ชันบังคับให้เป็น member หรือ admin
function requireMemberOrAdmin($redirectTo = 'login.php')
{
    if (!isLoggedIn()) {
        header("Location: $redirectTo");
        exit();
    }
}

// ฟังก์ชัน logout
function logout()
{
    session_destroy();
    header("Location: login.php");
    exit();
}

// ฟังก์ชันดึงข้อมูลผู้ใช้ปัจจุบัน
function getCurrentUser()
{
    if (!isLoggedIn()) {
        return null;
    }

    return [
        'id' => $_SESSION['user_id'],
        'username' => $_SESSION['username'],
        'role' => $_SESSION['role']
    ];
}

// ฟังก์ชันสร้าง session หลังจาก login สำเร็จ
function createUserSession($user)
{
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['login_time'] = time();
}

// ฟังก์ชันตรวจสอบ CSRF token (เพิ่มความปลอดภัย)
function generateCSRFToken()
{
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validateCSRFToken($token)
{
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}
