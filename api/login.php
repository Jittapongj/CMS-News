<?php
include '../config.php';
include '../auth.php';

header('Content-Type: application/json; charset=utf-8');

// ตรวจสอบ HTTP Method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed'
    ]);
    exit();
}

try {
    // รับข้อมูลจากฟอร์ม
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $csrf_token = $_POST['csrf_token'] ?? '';

    // ตรวจสอบ CSRF token
    if (!validateCSRFToken($csrf_token)) {
        throw new Exception('Invalid CSRF token');
    }

    // ตรวจสอบข้อมูลพื้นฐาน
    if (empty($username) || empty($password)) {
        throw new Exception('กรุณากรอกชื่อผู้ใช้และรหัสผ่าน');
    }

    // ตรวจสอบความยาวข้อมูล
    if (strlen($username) > 50) {
        throw new Exception('ชื่อผู้ใช้ยาวเกินไป');
    }

    if (strlen($password) > 255) {
        throw new Exception('รหัสผ่านยาวเกินไป');
    }

    // ค้นหาผู้ใช้ในฐานข้อมูล
    $stmt = $pdo->prepare("SELECT id, username, password, role, status FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    // ตรวจสอบว่าพบผู้ใช้หรือไม่
    if (!$user) {
        // Log การพยายาม login ที่ไม่สำเร็จ
        error_log("Login attempt failed - User not found: " . $username);
        throw new Exception('ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง');
    }

    // ตรวจสอบสถานะของผู้ใช้
    if ($user['status'] !== 'active') {
        error_log("Login attempt failed - User inactive: " . $username);
        throw new Exception('บัญชีผู้ใช้ถูกระงับการใช้งาน');
    }

    // ตรวจสอบรหัสผ่าน
    if (!password_verify($password, $user['password'])) {
        // Log การพยายาม login ที่ไม่สำเร็จ
        error_log("Login attempt failed - Wrong password: " . $username);
        throw new Exception('ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง');
    }

    // สร้าง session
    createUserSession($user);

    // กำหนดหน้าที่จะ redirect (ตอนนี้ทุกคนไป news.php)
    $redirectPage = 'news.php';

    // Log การ login สำเร็จ
    error_log("Login successful: " . $username . " (Role: " . $user['role'] . ")");

    // บันทึกการ login ลงฐานข้อมูล (optional)
    try {
        $logStmt = $pdo->prepare("INSERT INTO user_login_logs (user_id, username, ip_address, user_agent, login_time) VALUES (?, ?, ?, ?, NOW())");
        $logStmt->execute([
            $user['id'],
            $username,
            $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
        ]);
    } catch (Exception $e) {
        // ไม่ต้องหยุดการทำงานถ้า log ไม่สำเร็จ
        error_log("Failed to log login: " . $e->getMessage());
    }

    // ส่งผลลัพธ์สำเร็จ
    echo json_encode([
        'success' => true,
        'message' => 'เข้าสู่ระบบสำเร็จ',
        'redirect' => $redirectPage,
        'user' => [
            'id' => $user['id'],
            'username' => $user['username'],
            'role' => $user['role']
        ]
    ]);
} catch (Exception $e) {
    // ส่งข้อผิดพลาด
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
