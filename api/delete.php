<?php
include '../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? null;

    if (!$id) {
        echo json_encode(['success' => false, 'message' => 'ID ไม่ถูกต้อง']);
        exit;
    }

    // ดึงข้อมูลข่าวเพื่อเอาชื่อไฟล์ภาพเก่า
    $stmt = $pdo->prepare("SELECT image FROM news WHERE id = ?");
    $stmt->execute([$id]);
    $news = $stmt->fetch();

    if (!$news) {
        echo json_encode(['success' => false, 'message' => 'ไม่พบข่าวที่ต้องการลบ']);
        exit;
    }

    // ลบไฟล์ภาพถ้ามี
    if ($news['image'] && file_exists('../' . $news['image'])) {
        unlink('../' . $news['image']);
    }

    // ลบข่าวจากฐานข้อมูล
    $stmt = $pdo->prepare("DELETE FROM news WHERE id = ?");
    $ok = $stmt->execute([$id]);

    if ($ok) {
        echo json_encode(['success' => true, 'message' => 'ลบข่าวเรียบร้อยแล้ว']);
    } else {
        echo json_encode(['success' => false, 'message' => 'เกิดข้อผิดพลาดในการลบข่าว']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'วิธีการเรียกใช้งานไม่ถูกต้อง']);
}
