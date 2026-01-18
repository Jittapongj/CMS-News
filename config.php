<?php
// เริ่ม session เฉพาะเมื่อยังไม่ได้เริ่ม
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// การตั้งค่าฐานข้อมูล
$host = 'localhost';
$db   = 'toonnew';
$user = 'root';
$pass = 'rootroot';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    error_log("Database connection failed: " . $e->getMessage());
    die("เกิดข้อผิดพลาดในการเชื่อมต่อฐานข้อมูล");
}

// ฟังก์ชันแปลงวันที่เป็นภาษาไทย
function formatThaiDate($datetime)
{
    $months = [
        1 => 'ม.ค.',
        2 => 'ก.พ.',
        3 => 'มี.ค.',
        4 => 'เม.ย.',
        5 => 'พ.ค.',
        6 => 'มิ.ย.',
        7 => 'ก.ค.',
        8 => 'ส.ค.',
        9 => 'ก.ย.',
        10 => 'ต.ค.',
        11 => 'พ.ย.',
        12 => 'ธ.ค.'
    ];

    $dt = new DateTime($datetime);
    $day = $dt->format('j');
    $month = $months[(int)$dt->format('n')];
    $year = (int)$dt->format('Y') + 543;
    $time = $dt->format('H:i');

    return "{$day} {$month} {$year} {$time} น.";
}
