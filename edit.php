<?php
include 'config.php';
if (!isset($_GET['id'])) {
    die("ไม่พบรหัสข่าว");
}
$id = $_GET['id'];
$stmt = $pdo->prepare("SELECT * FROM news WHERE id = ?");
$stmt->execute([$id]);
$news = $stmt->fetch();
if (!$news) {
    die("ไม่พบข่าวนี้");
}
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <title>แก้ไขข่าว</title>
    <link rel="stylesheet" href="assets/scss/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body>
    <div class="header">
        <a href="index.php" class="back-btn"><i class="fa-solid fa-angle-left"></i></a>
        <h2>แก้ไขข่าว</h2>
    </div>

    <form id="editForm" enctype="multipart/form-data">
        <input type="hidden" name="id" value="<?= $news['id'] ?>" />

        <label>หัวข้อข่าว *</label>
        <input type="text" name="title" value="<?= htmlspecialchars($news['title']) ?>" required />

        <label>เนื้อหา *</label>
        <textarea name="content" rows="5" required><?= htmlspecialchars($news['content']) ?></textarea>

        <label>หมวดหมู่ *</label>
        <select name="category" required>
            <option value="ทั่วไป" <?= $news['category'] === 'ทั่วไป' ? 'selected' : '' ?>>ทั่วไป</option>
            <option value="ประกาศ" <?= $news['category'] === 'ประกาศ' ? 'selected' : '' ?>>ประกาศ</option>
            <option value="ข่าวกิจกรรม" <?= $news['category'] === 'ข่าวกิจกรรม' ? 'selected' : '' ?>>ข่าวกิจกรรม</option>
        </select>

        <label>ภาพประกอบ (jpg/png, ≤ 2MB)</label>
        <input type="file" name="image" id="image" accept="image/jpeg,image/png" />
        <br />

        <?php if ($news['image']): ?>
            <img id="preview" src="<?= $news['image'] ?? 'assets/images/placeholder.png' ?>" class="thumbnail" />
        <?php else: ?>
            <span>** ไม่มีภาพ **</span>
        <?php endif; ?>

        <label for="statusToggle">สถานะ *</label>
        <label class="switch">
            <input type="checkbox" name="status" id="statusToggle" <?= $news['status'] === 'active' ? 'checked' : '' ?> />
            <span class="slider"></span>
        </label>
        <span id="statusText"><?= $news['status'] === 'active' ? 'Active' : 'Inactive' ?></span>

        <br />

        <label for="pinToggle">ปักหมุด</label>
        <label class="switch">
            <input type="checkbox" name="pin" id="pinToggle" value="1" <?= $news['pin'] == 1 ? 'checked' : '' ?>>
            <span class="slider"></span>
        </label>

        <br>
        <button type="submit">อัปเดตข่าว</button>
    </form>


    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="assets/js/main.js"></script>
</body>

</html>