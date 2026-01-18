<?php
include '../config.php';

// กำหนด path รูป placeholder
$placeholder = 'assets/images/placeholder.png';

// รับค่ากรองจาก query string
$category = $_GET['category'] ?? '';
$status = $_GET['status'] ?? '';
$keyword = $_GET['keyword'] ?? '';
$source = $_GET['source'] ?? '';
$viewsOrder = $_GET['views_order'] ?? ''; // เพิ่มการกรองยอดวิว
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

// เพิ่มคำสั่งจัดเรียง
$orderBy = " ORDER BY pin DESC";

// เพิ่มการเรียงตามยอดวิว
if ($viewsOrder === 'most') {
    $orderBy .= ", views DESC, created_at DESC";
} elseif ($viewsOrder === 'least') {
    $orderBy .= ", views ASC, created_at DESC";
} else {
    $orderBy .= ", created_at DESC";
}

$sql .= $orderBy;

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

// ฟังก์ชันตัดข้อความสำหรับการแสดงผล
function truncateContent($content, $maxLength = 150)
{
    // ลบ HTML tags เพื่อนับความยาวข้อความ
    $plainText = strip_tags($content);

    if (strlen($plainText) <= $maxLength) {
        return $content;
    }

    // ตัดข้อความแต่รักษา HTML structure
    $truncated = substr($plainText, 0, $maxLength);
    $lastSpace = strrpos($truncated, ' ');

    if ($lastSpace !== false) {
        $truncated = substr($truncated, 0, $lastSpace);
    }

    return $truncated . '...';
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
    $news['views'] = (int)$news['views']; // แปลงยอดวิวเป็น integer

    // เพิ่มข้อมูลสำหรับการแสดงผล
    $news['content_full'] = $news['content']; // เก็บเนื้อหาเต็ม
    $news['content_preview'] = truncateContent($news['content'], 150); // เนื้อหาสำหรับ preview
    $news['content_plain'] = strip_tags($news['content']); // ข้อความล้วนไม่มี HTML
}
unset($news);

// ส่งผลลัพธ์เป็น JSON
header('Content-Type: application/json; charset=utf-8');
echo json_encode([
    'data' => $newsList,
    'total' => $total
], JSON_UNESCAPED_UNICODE);
