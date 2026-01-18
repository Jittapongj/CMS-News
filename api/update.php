<?php
include '../config.php';
header('Content-Type: application/json');

// เพิ่ม error logging
error_reporting(E_ALL);
ini_set('display_errors', 1);

try {
    $id = $_POST['id'] ?? null;
    $pin = isset($_POST['pin']) ? ($_POST['pin'] == '1' ? 1 : 0) : null;
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? ''); // เก็บ HTML content จาก TinyMCE
    $category = $_POST['category'] ?? '';
    $status = $_POST['status'] ?? 'inactive';
    $status = ($status === 'active') ? 'active' : 'inactive';

    // ตรวจสอบ id
    if ($id === null) {
        throw new Exception('ไม่พบรหัสข่าว');
    }

    // อัปเดตเฉพาะ pin อย่างเดียว
    if ($pin !== null && $title === '' && $content === '' && $category === '') {
        $stmt = $pdo->prepare("UPDATE news SET pin=? WHERE id=?");
        $result = $stmt->execute([$pin, $id]);
        echo json_encode(['success' => $result]);
        exit;
    }

    // Debug: บันทึกข้อมูลที่ได้รับ
    error_log("Update - ID: " . $id);
    error_log("Update - Title: " . $title);
    error_log("Update - Content length: " . strlen($content));
    error_log("Update - Category: " . $category);
    error_log("Update - Status: " . $status);

    // ตรวจสอบข้อมูลที่ต้องอัปเดต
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

    // ดึงข้อมูลเก่า
    $stmtOld = $pdo->prepare("SELECT image FROM news WHERE id = ?");
    $stmtOld->execute([$id]);
    $oldData = $stmtOld->fetch();

    if (!$oldData) {
        throw new Exception('ไม่พบข่าวที่ต้องการแก้ไข');
    }

    $oldImage = $oldData['image'] ?? null;

    // เตรียมรูปภาพใหม่ (ถ้ามี)
    $imagePath = $oldImage;
    if (!empty($_FILES['image']['name'])) {
        $uploadDir = '../uploads/';
        $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $newFilename = uniqid('img_', true) . '.' . $ext;
        $uploadPath = $uploadDir . $newFilename;

        // ตรวจสอบชนิดและขนาด
        $allowedTypes = ['image/jpeg', 'image/png'];
        if (!in_array($_FILES['image']['type'], $allowedTypes)) {
            throw new Exception('อนุญาตเฉพาะไฟล์ JPG และ PNG');
        }

        if ($_FILES['image']['size'] > 2 * 1024 * 1024) {
            throw new Exception('ขนาดไฟล์เกิน 2MB');
        }

        // บันทึกไฟล์
        if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadPath)) {
            $imagePath = 'uploads/' . $newFilename;

            // ลบรูปเก่าหากมีและไม่ใช่ placeholder
            if ($oldImage && file_exists('../' . $oldImage) && $oldImage !== $imagePath && !str_contains($oldImage, 'placeholder')) {
                unlink('../' . $oldImage);
            }
        } else {
            throw new Exception('อัปโหลดรูปภาพไม่สำเร็จ');
        }
    }

    // อัปเดตฐานข้อมูล
    $stmt = $pdo->prepare("UPDATE news SET title=?, content=?, category=?, image=?, status=?, pin=? WHERE id=?");
    $result = $stmt->execute([$title, $content, $category, $imagePath, $status, $pin ?? 0, $id]);

    if ($result) {
        echo json_encode([
            'success' => true,
            'message' => 'อัปเดตข่าวสำเร็จ'
        ]);
    } else {
        throw new Exception('ไม่สามารถอัปเดตข้อมูลได้');
    }
} catch (Exception $e) {
    error_log("Error in update.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
