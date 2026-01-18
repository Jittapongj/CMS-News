<?php
include 'config.php';
include 'auth.php';

// ตรวจสอบการ login
if (!isLoggedIn()) {
    header("Location: login.php");
    exit();
}

$id = $_GET['id'] ?? 0;

// อัปเดตยอดวิวก่อนแสดงข่าว
if ($id > 0) {
    $updateViews = $pdo->prepare("UPDATE news SET views = views + 1 WHERE id = ?");
    $updateViews->execute([$id]);
}

$stmt = $pdo->prepare("SELECT * FROM news WHERE id = ? AND status = 'active'");
$stmt->execute([$id]);
$news = $stmt->fetch();

if (!$news) {
    die("ไม่พบข่าวที่คุณต้องการ หรือข่าวนี้ถูกซ่อนแล้ว");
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
    <div class="view-page">
        <!-- Header -->
        <div class="view-header">
            <a href="news.php" class="back-btn">
                <i class="fa-solid fa-angle-left"></i>
                กลับไปหน้าข่าว
            </a>
        </div>

        <div class="view-container">
            <!-- Main Content -->
            <article class="main-content">
                <div class="article-header">
                    <?php if ($news['image'] && $news['image'] !== 'assets/images/placeholder.png'): ?>
                        <img src="<?= htmlspecialchars($news['image']) ?>"
                            alt="<?= htmlspecialchars($news['title']) ?>"
                            class="article-image">
                    <?php endif; ?>
                    <?php
                    $categoryColor = '#007bff';
                    switch ($news['category']) {
                        case 'ประกาศ':
                            $categoryColor = '#dc3545';
                            break;
                        case 'ข่าวกิจกรรม':
                            $categoryColor = '#28a745';
                            break;
                    }
                    ?>

                    <h1 class="article-title">
                        <?= htmlspecialchars($news['title']) ?>
                    </h1>

                    <div class="article-meta">
                        <div class="meta-item">
                            <i class="far fa-calendar-alt"></i>
                            <span><?= formatThaiDate($news['created_at']) ?></span>
                        </div>
                        <div class="meta-item">
                            <i class="far fa-eye"></i>
                            <span><?= number_format($news['views']) ?> ครั้ง</span>
                        </div>
                        <span class="category-badge" style="background: <?= $categoryColor ?>">
                            <?= htmlspecialchars($news['category']) ?>
                        </span>
                        <?php if ($news['pin'] == 1): ?>
                            <span class="pin-badge">
                                <i class="fa-solid fa-thumbtack"></i>
                            </span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="article-content">
                    <?= $news['content'] ?>
                </div>
            </article>
        </div>
    </div>
</body>

</html>