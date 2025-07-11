<?php
include 'config.php';

$id = $_GET['id'] ?? 0;
$stmt = $pdo->prepare("SELECT * FROM news WHERE id = ?");
$stmt->execute([$id]);
$news = $stmt->fetch();
$thaiDate = formatThaiDate($news['created_at']);

if (!$news) {
    die("ไม่พบข่าวที่คุณต้องการ");
}
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($news['title']) ?></title>
    <link rel="stylesheet" href="assets/scss/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

</head>

<body>
    <div class="viewpage">
        <a href="news.php" class="back-btn">
            <i class="fa-solid fa-angle-left"></i> กลับ
        </a>
        <div class="news-detail">
            <?php if ($news['image']) : ?>
                <img src="<?= htmlspecialchars($news['image']) ?>" alt="ภาพประกอบข่าว">
            <?php endif; ?>

            <h1><?= htmlspecialchars($news['title']) ?></h1>
            <div class="meta">
                หมวด: <?= htmlspecialchars($news['category']) ?> |
                สถานะ: <?= htmlspecialchars($news['status']) ?> |
                วันที่ลงข่าว: <?= htmlspecialchars($thaiDate) ?>
            </div>

            <div class="text-content">
                <?= nl2br(htmlspecialchars($news['content'])) ?>
            </div>

            <!-- <a href="index.php" class="back-btn">ย้อนกลับ</a> -->
        </div>
    </div>

</body>

</html>