<?php
include '../config.php';

// กำหนด path รูป placeholder
$placeholder = 'assets/images/placeholder.png';

// รับค่ากรองจาก query string
$category = $_GET['category'] ?? '';
$status = $_GET['status'] ?? '';
$keyword = $_GET['keyword'] ?? '';
$source = $_GET['source'] ?? '';
$usePagination = isset($_GET['page']) && isset($_GET['limit']);
$page  = $usePagination ? (int)$_GET['page'] : 1;
$limit = $usePagination ? (int)$_GET['limit'] : 10;
$offset = $usePagination ? ($page - 1) * $limit : 0;

// สร้างคำสั่ง SQL แบบ dynamic
$sql = "SELECT * FROM news WHERE 1=1";
$params = [];

if ($source === 'news') {
    $sql .= " AND status = 'active'";
} else {
    if ($status) {
        $sql .= " AND status = ?";
        $params[] = $status;
    }
}

if ($category) {
    $sql .= " AND category = ?";
    $params[] = $category;
}

if ($keyword) {
    $sql .= " AND (title LIKE ? OR content LIKE ?)";
    $params[] = "%$keyword%";
    $params[] = "%$keyword%";
}

// นับจำนวนรวม
$countSql = "SELECT COUNT(*) FROM news WHERE 1=1";
$countSql .= str_replace("SELECT * FROM news WHERE 1=1", "", $sql);
$countParams = $params;

// เพิ่มคำสั่งจัดเรียง และ limit สำหรับข้อมูลหลัก
$sql .= " ORDER BY pin DESC, created_at DESC";

// เพิ่ม pagination ถ้ามีการส่ง limit/page มา
if ($usePagination && $limit > 0) {
    $sql .= " LIMIT $limit OFFSET $offset";
}

// ดึงรายการข่าว
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$newsList = $stmt->fetchAll();

// ดึงจำนวนทั้งหมด (เฉพาะถ้าใช้ pagination)
$total = 0;
if ($usePagination) {
    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute($countParams);
    $total = (int)$countStmt->fetchColumn();
}

// เช็คภาพ และแปลงวันที่
foreach ($newsList as &$news) {
    $imagePath = $news['image'];
    $fullImagePath = __DIR__ . '/../' . $imagePath;

    if (empty($imagePath) || !file_exists($fullImagePath)) {
        $news['image'] = $placeholder;
    }

    // แปลงวันที่ให้เป็นไทย
    $news['created_at_th'] = formatThaiDate($news['created_at']);
    $news['pin'] = (int)$news['pin'];
}
unset($news);

// ส่งผลลัพธ์เป็น JSON
header('Content-Type: application/json; charset=utf-8');
echo json_encode([
    'data' => $newsList,
    'total' => $total
], JSON_UNESCAPED_UNICODE);
