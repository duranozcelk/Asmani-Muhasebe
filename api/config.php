<?php
// =============================================
// Veritabanı Yapılandırması
// =============================================

define('DB_HOST', 'localhost');
define('DB_USER', 'root');         // MySQL kullanıcı adınız
define('DB_PASS', '');             // MySQL şifreniz
define('DB_NAME', 'muhasebe_db');
define('DB_CHARSET', 'utf8mb4');

$doviz_sembolleri = [
    'TRY' => '₺',
    'USD' => '$',
    'EUR' => '€'
];

function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            http_response_code(500);
            die(json_encode(['error' => 'Veritabanı bağlantı hatası: ' . $e->getMessage()]));
        }
    }
    return $pdo;
}

function jsonResponse($data, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function sanitize($val) {
    return htmlspecialchars(strip_tags(trim($val)));
}
