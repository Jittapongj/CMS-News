<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// เพิ่ม error logging
error_reporting(E_ALL);
ini_set('display_errors', 1);

try {
    // ตรวจสอบว่ามีไฟล์ส่งมาหรือไม่
    if (!isset($_FILES['file'])) {
        throw new Exception('ไม่พบไฟล์');
    }

    $file = $_FILES['file'];

    // ตรวจสอบข้อผิดพลาด
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('เกิดข้อผิดพลาดในการอัปโหลด: ' . $file['error']);
    }

    // ตรวจสอบชนิดไฟล์
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mimeType, $allowedTypes)) {
        throw new Exception('รองรับเฉพาะไฟล์ภาพ JPG, PNG, GIF, WebP');
    }

    // ตรวจสอบขนาดไฟล์ (ไม่เกิน 5MB)
    $maxSize = 5 * 1024 * 1024; // 5MB
    if ($file['size'] > $maxSize) {
        throw new Exception('ขนาดไฟล์ต้องไม่เกิน 5MB');
    }

    // สร้างชื่อไฟล์ใหม่
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    if (empty($ext)) {
        // ถ้าไม่มี extension ให้ดูจาก mime type
        switch ($mimeType) {
            case 'image/jpeg':
                $ext = 'jpg';
                break;
            case 'image/png':
                $ext = 'png';
                break;
            case 'image/gif':
                $ext = 'gif';
                break;
            case 'image/webp':
                $ext = 'webp';
                break;
            default:
                $ext = 'jpg';
        }
    }

    $newName = 'tinymce_' . uniqid() . '.' . $ext;

    // สร้างโฟลเดอร์ถ้ายังไม่มี
    $uploadDir = '../uploads/tinymce/';
    if (!is_dir($uploadDir)) {
        if (!mkdir($uploadDir, 0755, true)) {
            throw new Exception('ไม่สามารถสร้างโฟลเดอร์ได้');
        }
    }

    $uploadPath = $uploadDir . $newName;

    // ย้ายไฟล์ไปยังโฟลเดอร์
    if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
        // ส่งกลับ URL ของไฟล์ (ปรับ path ให้ถูกต้อง)
        $fileUrl = 'uploads/tinymce/' . $newName;
        echo json_encode(['location' => $fileUrl]);
    } else {
        throw new Exception('ไม่สามารถย้ายไฟล์ได้');
    }
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
