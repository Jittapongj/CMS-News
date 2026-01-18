<?php
include '../auth.php';

header('Content-Type: application/json; charset=utf-8');

try {
    // ตรวจสอบว่ามี session หรือไม่
    if (!isLoggedIn()) {
        echo json_encode([
            'success' => true,
            'message' => 'ออกจากระบบแล้ว',
            'redirect' => 'login.php'
        ]);
        exit();
    }

    // Log การ logout (optional)
    $currentUser = getCurrentUser();
    if ($currentUser) {
        error_log("Logout: " . $currentUser['username'] . " (Role: " . $currentUser['role'] . ")");
    }

    // ทำลาย session
    session_destroy();

    // ส่งผลลัพธ์
    echo json_encode([
        'success' => true,
        'message' => 'ออกจากระบบสำเร็จ',
        'redirect' => 'login.php'
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'เกิดข้อผิดพลาดในการออกจากระบบ'
    ]);
}
