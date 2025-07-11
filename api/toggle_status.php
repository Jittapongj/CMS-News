<?php
include '../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval($_POST['id']);
    $status = $_POST['status'] === 'active' ? 'active' : 'inactive';

    $stmt = $pdo->prepare("UPDATE news SET status = ? WHERE id = ?");
    $ok = $stmt->execute([$status, $id]);

    echo json_encode(['success' => $ok]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid request']);
