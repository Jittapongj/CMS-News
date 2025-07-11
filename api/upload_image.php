<?php
include '../config.php';

header('Content-Type: application/json');

$uploadDir = 'uploads/images/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

if (empty($_FILES['file'])) {
    echo json_encode(['error' => 'No file uploaded']);
    exit;
}

$file = $_FILES['file'];
$allowedTypes = ['image/jpeg', 'image/png'];
$maxSize = 2 * 1024 * 1024; // 2MB

if (!in_array($file['type'], $allowedTypes)) {
    echo json_encode(['error' => 'รองรับเฉพาะ JPG/PNG เท่านั้น']);
    exit;
}

if ($file['size'] > $maxSize) {
    echo json_encode(['error' => 'ขนาดไฟล์ต้องไม่เกิน 2MB']);
    exit;
}

$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
$newName = uniqid('img_') . '.' . $ext;

if (move_uploaded_file($file['tmp_name'], $uploadDir . $newName)) {
    // ส่ง path relative ที่เว็บเบราว์เซอร์เข้าถึงได้
    echo json_encode(['location' => $uploadDir . $newName]);
} else {
    echo json_encode(['error' => 'ไม่สามารถอัปโหลดไฟล์ได้']);
}
