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
    $confirm_password = $_POST['confirm_password'] ?? '';
    $csrf_token = $_POST['csrf_token'] ?? '';

    // ตรวจสอบ CSRF token
    if (!validateCSRFToken($csrf_token)) {
        throw new Exception('Invalid CSRF token');
    }

    // ตรวจสอบข้อมูลพื้นฐาน
    if (empty($username)) {
        throw new Exception('กรุณากรอกชื่อผู้ใช้');
    }

    if (empty($password)) {
        throw new Exception('กรุณากรอกรหัสผ่าน');
    }

    if ($password !== $confirm_password) {
        throw new Exception('รหัสผ่านไม่ตรงกัน');
    }

    // ตรวจสอบรูปแบบข้อมูล
    if (strlen($username) < 3 || strlen($username) > 50) {
        throw new Exception('ชื่อผู้ใช้ต้องมี 3-50 ตัวอักษร');
    }

    if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        throw new Exception('ชื่อผู้ใช้ได้เฉพาะตัวอักษร ตัวเลข และ _ เท่านั้น');
    }

    if (strlen($password) < 6) {
        throw new Exception('รหัสผ่านต้องมีอย่างน้อย 6 ตัวอักษร');
    }

    // ตรวจสอบความแข็งแรงของรหัสผ่าน
    if (!preg_match('/[a-zA-Z]/', $password)) {
        throw new Exception('รหัสผ่านต้องมีตัวอักษร');
    }

    if (!preg_match('/[0-9]/', $password)) {
        throw new Exception('รหัสผ่านต้องมีตัวเลข');
    }

    // ตรวจสอบว่าชื่อผู้ใช้ซ้ำหรือไม่
    $checkUsernameStmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $checkUsernameStmt->execute([$username]);
    if ($checkUsernameStmt->fetch()) {
        throw new Exception('ชื่อผู้ใช้นี้มีคนใช้แล้ว');
    }

    // เข้ารหัสรหัสผ่าน
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    // บันทึกผู้ใช้ใหม่ (ใช้โครงสร้างตาราง users ที่มีอยู่)
    $insertStmt = $pdo->prepare("
        INSERT INTO users (username, password, role, status, created_at) 
        VALUES (?, ?, 'member', 'active', NOW())
    ");

    $result = $insertStmt->execute([
        $username,
        $hashedPassword
    ]);

    if (!$result) {
        throw new Exception('ไม่สามารถสร้างบัญชีผู้ใช้ได้');
    }

    $userId = $pdo->lastInsertId();

    // Log การสมัครสมาชิก
    error_log("New user registered: ID={$userId}, Username={$username}");

    // ส่งผลลัพธ์สำเร็จ
    echo json_encode([
        'success' => true,
        'message' => 'สมัครสมาชิกสำเร็จ กรุณาเข้าสู่ระบบ',
        'user' => [
            'id' => $userId,
            'username' => $username
        ]
    ]);
} catch (Exception $e) {
    // Log error
    error_log("Registration error: " . $e->getMessage());

    // ส่งข้อผิดพลาด
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
