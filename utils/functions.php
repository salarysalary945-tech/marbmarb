<?php
/**
 * دوال مساعدة للمنصة - Utility Functions
 * منصة أمان اليمن للتوعية السيبرانية
 */

// منع الوصول المباشر للملف
if (!defined('AMAN_YEMEN')) {
    die('الوصول المباشر غير مسموح');
}

/**
 * إرسال استجابة JSON موحدة
 */
function sendResponse($data = null, $status = 'success', $message = '', $httpCode = 200) {
    http_response_code($httpCode);
    
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-cache, no-store, must-revalidate');
    
    $response = [
        'status' => $status,
        'message' => $message,
        'data' => $data,
        'timestamp' => date('c')
    ];
    
    // إزالة المفاتيح الفارغة
    if ($data === null) {
        unset($response['data']);
    }
    if (empty($message)) {
        unset($response['message']);
    }
    
    echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

/**
 * إرسال استجابة نجاح
 */
function successResponse($data = null, $message = '', $httpCode = 200) {
    sendResponse($data, 'success', $message, $httpCode);
}

/**
 * إرسال استجابة خطأ
 */
function errorResponse($message = '', $httpCode = 400, $errors = null) {
    $data = null;
    if ($errors !== null) {
        $data = ['errors' => $errors];
    }
    sendResponse($data, 'error', $message, $httpCode);
}

/**
 * التحقق من تسجيل الدخول
 */
function requireAuth() {
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        errorResponse('غير مصرح لك بالوصول', 401);
    }
    
    // تحديث وقت النشاط
    $_SESSION['last_activity'] = time();
    
    // التحقق من انتهاء الجلسة
    $sessionTimeout = getSetting('admin_session_timeout', 30) * 60;
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $sessionTimeout)) {
        session_destroy();
        errorResponse('انتهت جلسة العمل، يرجى إعادة تسجيل الدخول', 401);
    }
}

/**
 * التحقق من صلاحية المستخدم
 */
function requireRole($roles = []) {
    requireAuth();
    
    if (!in_array($_SESSION['admin_role'], $roles) && !in_array('all', $roles)) {
        errorResponse('ليس لديك صلاحية لهذا الإجراء', 403);
    }
}

/**
 * تنظيف المدخلات
 */
function sanitize($input, $type = 'string') {
    if ($input === null) {
        return null;
    }
    
    switch ($type) {
        case 'email':
            return filter_var(trim($input), FILTER_SANITIZE_EMAIL);
        case 'url':
            return filter_var(trim($input), FILTER_SANITIZE_URL);
        case 'int':
            return (int) preg_replace('/[^0-9]/', '', $input);
        case 'float':
            return (float) preg_replace('/[^0-9.]/', '', $input);
        case 'alphanum':
            return preg_replace('/[^a-zA-Z0-9]/', '', $input);
        case 'slug':
            return preg_replace('/[^a-zA-Z0-9\-_]/', '', strtolower(trim($input)));
        case 'text':
            return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
        case 'html':
            return allowedHtmlTags(trim($input));
        case 'array':
            if (is_array($input)) {
                return array_map(function($item) use ($type) {
                    return sanitize($item, 'string');
                }, $input);
            }
            return [];
        default:
            return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
    }
}

/**
 * السماح ببعض علامات HTML الآمنة
 */
function allowedHtmlTags($html) {
    $allowedTags = ['p', 'br', 'strong', 'em', 'ul', 'ol', 'li', 'a', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'blockquote', 'code', 'pre'];
    $allowedAttributes = ['href', 'title', 'target'];
    
    $dom = new DOMDocument();
    libxml_use_internal_errors(true);
    $dom->loadHTML('<meta http-equiv="Content-Type" content="text/html; charset=utf-8">' . $html);
    libxml_clear_errors();
    
    // إزالة جميع العناصر غير المسموحة
    $allElements = $dom->getElementsByTagName('*');
    $toRemove = [];
    
    foreach ($allElements as $element) {
        if (!in_array($element->tagName, $allowedTags)) {
            $toRemove[] = $element;
        }
    }
    
    foreach ($toRemove as $element) {
        $element->parentNode->removeChild($element);
    }
    
    // إزالة السمات غير المسموحة
    foreach ($allElements as $element) {
        $attrs = [];
        foreach ($element->attributes as $attr) {
            $attrs[] = $attr->name;
        }
        foreach ($attrs as $attr) {
            if (!in_array($attr, $allowedAttributes)) {
                $element->removeAttribute($attr);
            }
        }
    }
    
    $body = $dom->getElementsByTagName('body')->item(0);
    return $dom->saveHTML($body);
}

/**
 * التحقق من صحة البريد الإلكتروني
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * التحقق من صحة رقم الهاتف
 */
function isValidPhone($phone) {
    // دعم الأرقام الدولية واليمنية
    $phone = preg_replace('/[\s\-]/', '', $phone);
    return preg_match('/^\+?[0-9]{10,15}$/', $phone) === 1;
}

/**
 * إنشاء رابط ثابت (slug)
 */
function createSlug($text, $separator = '-') {
    // التحويل للحروف اللاتينية
    $arabic = ['أ', 'ب', 'ت', 'ث', 'ج', 'ح', 'خ', 'د', 'ذ', 'ر', 'ز', 'س', 'ش', 'ص', 'ض', 'ط', 'ظ', 'ع', 'غ', 'ف', 'ق', 'ك', 'ل', 'م', 'ن', 'ه', 'و', 'ي', 'ا', 'ى', 'ة', 'ؤ', 'ئ', 'إ', 'أ', 'آ'];
    $english = ['a', 'b', 't', 'th', 'j', 'h', 'kh', 'd', 'dh', 'r', 'z', 's', 'sh', 's', 'd', 't', 'z', 'a', 'gh', 'f', 'q', 'k', 'l', 'm', 'n', 'h', 'w', 'y', 'a', 'y', 'a', 'w', 'y', 'e', 'a', 'a'];
    
    $text = str_replace($arabic, $english, $text);
    $text = strtolower($text);
    $text = preg_replace('/[^a-z0-9\s\-_]/', '', $text);
    $text = preg_replace('/[\s\-_]+/', $separator, $text);
    $text = trim($text, $separator);
    
    return $text;
}

/**
 * إنشاء رمز عشوائي
 */
function generateToken($length = 32) {
    return bin2hex(random_bytes($length));
}

/**
 * تنسيق التاريخ للعرض
 */
function formatDate($date, $format = 'd/m/Y H:i') {
    if ($date instanceof DateTime) {
        return $date->format($format);
    }
    return date($format, strtotime($date));
}

/**
 * تنسيق الوقت المنقضي
 */
function timeAgo($datetime) {
    $time = strtotime($datetime);
    $now = time();
    $diff = $now - $time;
    
    if ($diff < 60) {
        return 'منذ لحظات';
    } elseif ($diff < 3600) {
        $minutes = floor($diff / 60);
        return "منذ $minutes دقيقة" . ($minutes > 1 ? '' : '');
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return "منذ $hours ساعة" . ($hours > 1 ? '' : '');
    } elseif ($diff < 604800) {
        $days = floor($diff / 86400);
        return "منذ $days يوم" . ($days > 1 ? '' : '');
    } elseif ($diff < 2592000) {
        $weeks = floor($diff / 604800);
        return "منذ $weeks أسبوع" . ($weeks > 1 ? '' : '');
    } else {
        return formatDate($datetime);
    }
}

/**
 * اقتطاع النص
 */
function truncate($text, $length = 100, $suffix = '...') {
    if (mb_strlen($text, 'UTF-8') <= $length) {
        return $text;
    }
    return mb_substr($text, 0, $length, 'UTF-8') . $suffix;
}

/**
 * التحقق من نوع الملف المرفوع
 */
function isAllowedFileType($filename, $allowedTypes = ['jpg', 'jpeg', 'png', 'gif', 'webp']) {
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    return in_array($ext, $allowedTypes);
}

/**
 * التحقق من حجم الملف
 */
function isAllowedFileSize($size, $maxSize = 5242880) {
    return $size <= $maxSize;
}

/**
 * رفع الملف
 */
function uploadFile($file, $uploadDir, $prefix = 'file_') {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => getUploadErrorMessage($file['error'])];
    }
    
    // التحقق من الحجم
    if (!isAllowedFileSize($file['size'])) {
        return ['success' => false, 'error' => 'حجم الملف كبير جداً'];
    }
    
    // التحقق من النوع
    if (!isAllowedFileType($file['name'])) {
        return ['success' => false, 'error' => 'نوع الملف غير مسموح'];
    }
    
    // إنشاء المجلد إذا لم يكن موجوداً
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    // إنشاء اسم ملف فريد
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = $prefix . generateToken(16) . '.' . $extension;
    $targetPath = $uploadDir . $filename;
    
    // نقل الملف
    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        return ['success' => true, 'filename' => $filename, 'path' => $targetPath];
    }
    
    return ['success' => false, 'error' => 'فشل في رفع الملف'];
}

/**
 * الحصول على رسالة خطأ الرفع
 */
function getUploadErrorMessage($errorCode) {
    $errors = [
        UPLOAD_ERR_INI_SIZE => 'حجم الملف يتجاوز الحد الأقصى المسموح به في الخادم',
        UPLOAD_ERR_FORM_SIZE => 'حجم الملف يتجاوز الحد الأقصى المسموح به في النموذج',
        UPLOAD_ERR_PARTIAL => 'تم رفع الملف جزئياً',
        UPLOAD_ERR_NO_FILE => 'لم يتم اختيار ملف',
        UPLOAD_ERR_NO_TMP_DIR => 'مجلد مؤقت غير موجود',
        UPLOAD_ERR_CANT_WRITE => 'فشل في كتابة الملف على القرص',
        UPLOAD_ERR_EXTENSION => 'تم إيقاف الرفع بواسطة إضافة'
    ];
    
    return $errors[$errorCode] ?? 'حدث خطأ غير معروف';
}

/**
 * حذف الملف
 */
function deleteFile($filePath) {
    if (file_exists($filePath) && is_file($filePath)) {
        return unlink($filePath);
    }
    return false;
}

/**
 * الحصول على عنوان IP
 */
function getClientIP() {
    $ipKeys = [
        'HTTP_CF_CONNECTING_IP',
        'HTTP_X_FORWARDED_FOR',
        'HTTP_X_REAL_IP',
        'HTTP_CLIENT_IP',
        'REMOTE_ADDR'
    ];
    
    foreach ($ipKeys as $key) {
        if (isset($_SERVER[$key])) {
            $ip = $_SERVER[$key];
            if (filter_var($ip, FILTER_VALIDATE_IP)) {
                return $ip;
            }
        }
    }
    
    return '0.0.0.0';
}

/**
 * تسجيل النشاط
 */
function logActivity($action, $entityType = null, $entityId = null, $oldValue = null, $newValue = null) {
    global $conn;
    
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        return false;
    }
    
    $query = "INSERT INTO activity_logs (user_id, action, entity_type, entity_id, old_value, new_value, ip_address, user_agent) 
              VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $conn->prepare($query);
    return $stmt->execute([
        $_SESSION['admin_id'] ?? null,
        $action,
        $entityType,
        $entityId,
        $oldValue ? json_encode($oldValue, JSON_UNESCAPED_UNICODE) : null,
        $newValue ? json_encode($newValue, JSON_UNESCAPED_UNICODE) : null,
        getClientIP(),
        $_SERVER['HTTP_USER_AGENT'] ?? null
    ]);
}

/**
 * تحويل الاستعلام إلى مصفوفة
 */
function fetchAll($query, $params = []) {
    global $conn;
    
    $stmt = $conn->prepare($query);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 *_fetchRow($query, $params = []) {
    global $conn;
    
    $stmt = $conn->prepare($query);
    $stmt->execute($params);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

/**
 * الحصول على قيمة واحدة
 */
function fetchColumn($query, $params = []) {
    global $conn;
    
    $stmt = $conn->prepare($query);
    $stmt->execute($params);
    return $stmt->fetchColumn();
}

/**
 * إنشاء استجابة ترقيم الصفحات
 */
function paginate($query, $params = [], $page = 1, $perPage = 10) {
    global $conn;
    
    // حساب الإجمالي
    $countQuery = preg_replace('/SELECT.*FROM/', 'SELECT COUNT(*) as total FROM', $query);
    $countQuery = preg_replace('/ORDER BY.*$/i', '', $countQuery);
    $countQuery = preg_replace('/GROUP BY.*$/i', '', $countQuery);
    
    $total = fetchColumn($countQuery, $params);
    $totalPages = ceil($total / $perPage);
    
    // التحقق من رقم الصفحة
    $page = max(1, min($page, max(1, $totalPages)));
    
    // حساب الإزاحة
    $offset = ($page - 1) * $perPage;
    
    // إضافة LIMIT و OFFSET
    $query .= " LIMIT $perPage OFFSET $offset";
    
    // تنفيذ الاستعلام
    $items = fetchAll($query, $params);
    
    return [
        'items' => $items,
        'total' => (int)$total,
        'page' => (int)$page,
        'per_page' => (int)$perPage,
        'total_pages' => (int)$totalPages,
        'has_next' => $page < $totalPages,
        'has_prev' => $page > 1
    ];
}

/**
 * إنشاء رابط URL
 */
function url($path = '') {
    $baseUrl = defined('BASE_URL') ? BASE_URL : (($_SERVER['HTTPS'] ?? '') === 'on' ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'];
    return rtrim($baseUrl, '/') . '/' . ltrim($path, '/');
}

/**
 * تحويل المصفوفة إلى استعلام URL
 */
function buildQuery($params) {
    return http_build_query($params, '', '&', PHP_QUERY_RFC3986);
}

/**
 * التحقق من الطلب AJAX
 */
function isAjaxRequest() {
    return isset($_SERVER['HTTP_X_REQUESTED_WITH']) && 
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

/**
 * تعيين رؤوس الأمان
 */
function setSecurityHeaders() {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('X-XSS-Protection: 1; mode=block');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
}

/**
 * إضافة CORS headers
 */
function setCorsHeaders() {
    $allowedOrigins = defined('CORS_ALLOWED_ORIGINS') ? 
        explode(',', CORS_ALLOWED_ORIGINS) : 
        ['*'];
    
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    
    if (in_array('*', $allowedOrigins) || in_array($origin, $allowedOrigins)) {
        header('Access-Control-Allow-Origin: ' . ($origin ?: '*'));
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
        header('Access-Control-Allow-Credentials: true');
    }
}

/**
 * معالجة طلب OPTIONS (Pre-flight)
 */
function handleCors() {
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
}
