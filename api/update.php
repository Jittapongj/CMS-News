<?php
include '../config.php';
header('Content-Type: application/json');

$id = $_POST['id'] ?? null;
$pin = isset($_POST['pin']) ? ($_POST['pin'] == '1' ? 1 : 0) : null;
$title = trim($_POST['title'] ?? '');
$content = trim($_POST['content'] ?? '');
$category = $_POST['category'] ?? '';
$status = $_POST['status'] ?? 'inactive';
$status = ($status === 'active') ? 'active' : 'inactive';

$response = ['success' => false];

// ตรวจสอบ id
if ($id === null) {
    echo json_encode(['success' => false, 'message' => 'ไม่พบรหัสข่าว']);
    exit;
}

// อัปเดตเฉพาะ pin อย่างเดียว
if ($pin !== null && $title === '' && $content === '' && $category === '') {
    try {
        $stmt = $pdo->prepare("UPDATE news SET pin=? WHERE id=?");
        $ok = $stmt->execute([$pin, $id]);
        echo json_encode(['success' => $ok]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

// ตรวจสอบข้อมูลที่ต้องอัปเดต
if ($title === '' || $content === '' || !in_array($category, ['ทั่วไป', 'ประกาศ', 'ข่าวกิจกรรม']) || !in_array($status, ['active', 'inactive'])) {
    echo json_encode(['success' => false, 'message' => 'ข้อมูลไม่ถูกต้อง']);
    exit;
}

// ดึงข้อมูลเก่า
$stmtOld = $pdo->prepare("SELECT image FROM news WHERE id = ?");
$stmtOld->execute([$id]);
$oldData = $stmtOld->fetch();
$oldImage = $oldData['image'] ?? null;

if (!$oldData) {
    echo json_encode(['success' => false, 'message' => 'ไม่พบข่าวที่ต้องการแก้ไข']);
    exit;
}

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
        echo json_encode(['success' => false, 'message' => 'อนุญาตเฉพาะไฟล์ JPG และ PNG']);
        exit;
    }

    if ($_FILES['image']['size'] > 2 * 1024 * 1024) {
        echo json_encode(['success' => false, 'message' => 'ขนาดไฟล์เกิน 2MB']);
        exit;
    }

    // บันทึกไฟล์
    if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadPath)) {
        $imagePath = 'uploads/' . $newFilename;

        // ลบรูปเก่าหากมีและไม่ใช่ placeholder
        if ($oldImage && file_exists('../' . $oldImage) && $oldImage !== $imagePath && !str_contains($oldImage, 'placeholder')) {
            unlink('../' . $oldImage);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'อัปโหลดรูปภาพไม่สำเร็จ']);
        exit;
    }
}

// อัปเดตฐานข้อมูล
try {
    $stmt = $pdo->prepare("UPDATE news SET title=?, content=?, category=?, image=?, status=?, pin=? WHERE id=?");
    $ok = $stmt->execute([$title, $content, $category, $imagePath, $status, $pin ?? 0, $id]);
    echo json_encode(['success' => $ok]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
