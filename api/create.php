<?php
include '../config.php';

header('Content-Type: application/json');

// รับข้อมูล POST
$title = trim($_POST['title'] ?? '');
$content = trim($_POST['content'] ?? '');
$category = $_POST['category'] ?? '';
$status = isset($_POST['status']) && $_POST['status'] === 'on' ? 'active' : 'inactive';
$pin = isset($_POST['pin']) && $_POST['pin'] == '1' ? 1 : 0;
$imagePath = "assets/images/placeholder.png";


// Validate เบื้องต้น (server-side)
if ($title === '' || $content === '' || !in_array($category, ['ทั่วไป', 'ประกาศ', 'ข่าวกิจกรรม']) || !in_array($status, ['active', 'inactive'])) {
    echo json_encode(['success' => false, 'message' => 'ข้อมูลไม่ถูกต้อง']);
    exit;
}

$imagePath = null;

// ตรวจสอบและอัปโหลดไฟล์ภาพ (ถ้ามี)
if (!empty($_FILES['image']['name'])) {
    $allowedTypes = ['image/jpeg', 'image/png'];
    $maxSize = 2 * 1024 * 1024; // 2MB

    if (!in_array($_FILES['image']['type'], $allowedTypes)) {
        echo json_encode(['success' => false, 'message' => 'รองรับเฉพาะไฟล์ JPG/PNG เท่านั้น']);
        exit;
    }

    if ($_FILES['image']['size'] > $maxSize) {
        echo json_encode(['success' => false, 'message' => 'ขนาดไฟล์ต้องไม่เกิน 2MB']);
        exit;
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
        echo json_encode(['success' => false, 'message' => 'ไม่สามารถอัปโหลดไฟล์ภาพได้']);
        exit;
    }
}

// --- อัปโหลด PDF ---
$pdf_path = '';
if (!empty($_FILES['pdf']['name'])) {
    $file = $_FILES['pdf'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if ($ext !== 'pdf') {
        echo json_encode(['success' => false, 'message' => 'รองรับเฉพาะ PDF เท่านั้น']);
        exit;
    }
    if ($file['size'] > 5 * 1024 * 1024) {
        echo json_encode(['success' => false, 'message' => 'PDF ต้องไม่เกิน 5MB']);
        exit;
    }
    $newName = uniqid() . '.' . $ext;
    $pdf_path = 'uploads/' . $newName;
    move_uploaded_file($file['tmp_name'], '../' . $pdf_path);
}


try {
    $stmt = $pdo->prepare("INSERT INTO news (title, content, category, image, status, pin, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
    $ok = $stmt->execute([$title, $content, $category, $imagePath, $status, $pin]);
    echo json_encode(['success' => $ok]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
