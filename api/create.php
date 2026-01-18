<?php
include '../config.php';

header('Content-Type: application/json');

// เพิ่ม error logging
error_reporting(E_ALL);
ini_set('display_errors', 1);

try {
    // รับข้อมูล POST
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? ''); // เก็บ HTML content จาก TinyMCE
    $category = $_POST['category'] ?? '';
    $status = $_POST['status'] ?? 'inactive';
    $status = ($status === 'active') ? 'active' : 'inactive';
    $pin = isset($_POST['pin']) && $_POST['pin'] == '1' ? 1 : 0;
    $imagePath = null;

    // Debug: บันทึกข้อมูลที่ได้รับ
    error_log("Title: " . $title);
    error_log("Content length: " . strlen($content));
    error_log("Category: " . $category);
    error_log("Status: " . $status);
    error_log("Pin: " . $pin);

    // Validate เบื้องต้น (server-side)
    if ($title === '') {
        throw new Exception('กรุณากรอกหัวข้อข่าว');
    }

    if ($content === '') {
        throw new Exception('กรุณากรอกเนื้อหาข่าว');
    }

    if (!in_array($category, ['ทั่วไป', 'ประกาศ', 'ข่าวกิจกรรม'])) {
        throw new Exception('กรุณาเลือกหมวดหมู่ที่ถูกต้อง');
    }

    if (!in_array($status, ['active', 'inactive'])) {
        throw new Exception('สถานะไม่ถูกต้อง');
    }

    // ตรวจสอบและอัปโหลดไฟล์ภาพ (ถ้ามี)
    if (!empty($_FILES['image']['name'])) {
        $allowedTypes = ['image/jpeg', 'image/png'];
        $maxSize = 2 * 1024 * 1024; // 2MB

        if (!in_array($_FILES['image']['type'], $allowedTypes)) {
            throw new Exception('รองรับเฉพาะไฟล์ JPG/PNG เท่านั้น');
        }

        if ($_FILES['image']['size'] > $maxSize) {
            throw new Exception('ขนาดไฟล์ต้องไม่เกิน 2MB');
        }

        $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $newName = uniqid() . "." . $ext;
        $uploadDir = "../uploads/images/";
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $newName)) {
            $imagePath = "uploads/images/" . $newName;
        } else {
            throw new Exception('ไม่สามารถอัปโหลดไฟล์ภาพได้');
        }
    }

    // --- อัปโหลด PDF (ถ้ามี) ---
    $pdf_path = '';
    if (!empty($_FILES['pdf']['name'])) {
        $file = $_FILES['pdf'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if ($ext !== 'pdf') {
            throw new Exception('รองรับเฉพาะ PDF เท่านั้น');
        }
        if ($file['size'] > 5 * 1024 * 1024) {
            throw new Exception('PDF ต้องไม่เกิน 5MB');
        }
        $newName = uniqid() . '.' . $ext;
        $pdf_path = 'uploads/' . $newName;
        if (!move_uploaded_file($file['tmp_name'], '../' . $pdf_path)) {
            throw new Exception('ไม่สามารถอัปโหลด PDF ได้');
        }
    }

    // บันทึกลงฐานข้อมูล (เพิ่ม views = 0 สำหรับข่าวใหม่)
    $stmt = $pdo->prepare("INSERT INTO news (title, content, category, image, status, pin, views, created_at) VALUES (?, ?, ?, ?, ?, ?, 0, NOW())");
    $result = $stmt->execute([$title, $content, $category, $imagePath, $status, $pin]);

    if ($result) {
        echo json_encode([
            'success' => true,
            'message' => 'เพิ่มข่าวสำเร็จ',
            'id' => $pdo->lastInsertId()
        ]);
    } else {
        throw new Exception('ไม่สามารถบันทึกข้อมูลได้');
    }
} catch (Exception $e) {
    error_log("Error in create.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
