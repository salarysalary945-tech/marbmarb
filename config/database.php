<?php
/**
 * أسمان اليمن - ملف الاتصال بقاعدة البيانات
 * Yemen Aman - Database Connection
 */

// إعدادات قاعدة البيانات
define('DB_HOST', 'localhost');
define('DB_NAME', 'aman_yemen');
define('DB_USER', 'root');
define('DB_PASS', '');

// إنشاء الاتصال
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    // في حالة فشل الاتصال، نعرض رسالة خطأ مناسبة
    error_log("Database Connection Error: " . $e->getMessage());
    die("حدث خطأ في الاتصال بقاعدة البيانات. يرجى المحاولة لاحقاً.");
}

// دالة لتنظيف المدخلات
function sanitizeInput($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

// دالة للتحقق من صحة البريد الإلكتروني
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// دالة لإرسال استجابة JSON
function jsonResponse($success, $message, $data = null, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ]);
    exit;
}

// دالة لتسجيل الأخطاء
function logError($message, $context = []) {
    $logMessage = date('Y-m-d H:i:s') . " - " . $message;
    if (!empty($context)) {
        $logMessage .= " - Context: " . json_encode($context);
    }
    error_log($logMessage);
}
