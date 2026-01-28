<?php
/**
 * وسيط التحقق من الصلاحيات - Auth Middleware
 * منصة أمان اليمن للتوعية السيبرانية
 */

// بدء الجلسة
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// تضمين الدوال المساعدة
require_once dirname(__DIR__) . '/utils/functions.php';

// تعيين رؤوس الأمان
setSecurityHeaders();
handleCors();

// منع التخزين المؤقت للصفحات المحمية
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

// تعريف ثابت لمنع الوصول المباشر
define('AMAN_YEMEN', true);

/**
 * التحقق من تسجيل الدخول للصفحات
 */
function requireAdminAuth() {
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        // حفظ الصفحة المطلوبة للعودة إليها بعد تسجيل الدخول
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        
        // التوجيه لصفحة تسجيل الدخول
        if (isAjaxRequest()) {
            errorResponse('غير مصرح لك بالوصول', 401);
        }
        
        header('Location: /admin/login.php');
        exit;
    }
    
    // تحديث وقت النشاط
    $_SESSION['last_activity'] = time();
    
    // التحقق من انتهاء الجلسة
    $sessionTimeout = 30 * 60; // 30 دقيقة
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $sessionTimeout)) {
        session_destroy();
        
        if (isAjaxRequest()) {
            errorResponse('انتهت جلسة العمل، يرجى إعادة تسجيل الدخول', 401);
        }
        
        header('Location: /admin/login.php?reason=timeout');
        exit;
    }
}

/**
 * التحقق من صلاحية الدور
 */
function requireAdminRole($allowedRoles = []) {
    requireAdminAuth();
    
    if (!empty($allowedRoles) && !in_array($_SESSION['admin_role'] ?? '', $allowedRoles)) {
        if (isAjaxRequest()) {
            errorResponse('ليس لديك صلاحية لهذا الإجراء', 403);
        }
        
        // عرض صفحة 403
        http_response_code(403);
        include dirname(__DIR__) . '/admin/403.php';
        exit;
    }
}

/**
 * الحصول على المستخدم الحالي
 */
function getCurrentAdmin() {
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        return null;
    }
    
    return [
        'id' => $_SESSION['admin_id'] ?? null,
        'username' => $_SESSION['admin_username'] ?? null,
        'email' => $_SESSION['admin_email'] ?? null,
        'full_name' => $_SESSION['admin_full_name'] ?? null,
        'role' => $_SESSION['admin_role'] ?? null,
        'last_login' => $_SESSION['admin_last_login'] ?? null
    ];
}

/**
 * التحقق مما إذا كان المستخدم مسجلاً
 */
function isAdminLoggedIn() {
    return isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
}

/**
 * إنشاء جلسة للمستخدم
 */
function createAdminSession($user) {
    // تجديد معرف الجلسة لمنع هجمات تثبيت الجلسة
    session_regenerate_id(true);
    
    // تعيين متغيرات الجلسة
    $_SESSION['admin_logged_in'] = true;
    $_SESSION['admin_id'] = $user['id'];
    $_SESSION['admin_username'] = $user['username'];
    $_SESSION['admin_email'] = $user['email'];
    $_SESSION['admin_full_name'] = $user['full_name'];
    $_SESSION['admin_role'] = $user['role'];
    $_SESSION['admin_last_login'] = $user['last_login'];
    $_SESSION['last_activity'] = time();
    $_SESSION['ip_address'] = getClientIP();
    $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    // تحديث آخر تسجيل دخول
    updateLastLogin($user['id']);
}

/**
 * تحديث آخر تسجيل دخول
 */
function updateLastLogin($userId) {
    global $conn;
    
    $query = "UPDATE users SET last_login = NOW(), login_attempts = 0, locked_until = NULL WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->execute([$userId]);
}

/**
 * تدمير الجلسة
 */
function destroyAdminSession() {
    $_SESSION = [];
    
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    
    session_destroy();
}

/**
 * التحقق من عنوان IP
 */
function checkIpAddress() {
    if (!isset($_SESSION['ip_address'])) {
        return true;
    }
    
    // التحقق من تغير عنوان IP
    $currentIp = getClientIP();
    if ($_SESSION['ip_address'] !== $currentIp) {
        // قد يكون هناك محاولة اختراق، إنهاء الجلسة
        destroyAdminSession();
        return false;
    }
    
    return true;
}

/**
 * التحقق من المتصفح
 */
function checkUserAgent() {
    if (!isset($_SESSION['user_agent'])) {
        return true;
    }
    
    $currentAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    if (strlen($currentAgent) < 20) {
        // قد يكون هناك محاولة اختراق
        destroyAdminSession();
        return false;
    }
    
    return true;
}

/**
 * التحقق من حساب محظور
 */
function isAccountLocked($userId) {
    global $conn;
    
    $query = "SELECT locked_until FROM users WHERE id = ?";
    $lockedUntil = fetchColumn($query, [$userId]);
    
    if ($lockedUntil === null) {
        return false;
    }
    
    if (strtotime($lockedUntil) > time()) {
        return true;
    }
    
    // إزالة القفل إذا انتهى
    $query = "UPDATE users SET locked_until = NULL WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->execute([$userId]);
    
    return false;
}

/**
 * زيادة عدد محاولات تسجيل الدخول الفاشلة
 */
function incrementLoginAttempts($userId) {
    global $conn;
    
    $maxAttempts = 5;
    $lockoutMinutes = 15;
    
    $query = "UPDATE users SET login_attempts = login_attempts + 1 WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->execute([$userId]);
    
    // التحقق من الوصول للحد الأقصى
    $query = "SELECT login_attempts FROM users WHERE id = ?";
    $attempts = fetchColumn($query, [$userId]);
    
    if ($attempts >= $maxAttempts) {
        $query = "UPDATE users SET locked_until = DATE_ADD(NOW(), INTERVAL ? MINUTE) WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->execute([$lockoutMinutes, $userId]);
    }
}

/**
 * إعادة تعيين محاولات تسجيل الدخول
 */
function resetLoginAttempts($userId) {
    global $conn;
    
    $query = "UPDATE users SET login_attempts = 0, locked_until = NULL WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->execute([$userId]);
}

/**
 * التحقق من كلمة المرور
 */
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * إنشاء كلمة مرور آمنة
 */
function hashPassword($password) {
    return password_hash($password, PASSWORD_ARGON2ID, [
        'memory_cost' => 1 << 17, // 128MB
        'time_cost' => 4,
        'threads' => 2
    ]);
}

/**
 * التحقق من قوة كلمة المرور
 */
function validatePasswordStrength($password) {
    $errors = [];
    
    if (strlen($password) < 8) {
        $errors[] = 'كلمة المرور يجب أن تكون 8 أحرف على الأقل';
    }
    
    if (!preg_match('/[A-Z]/', $password)) {
        $errors[] = 'كلمة المرور يجب أن تحتوي على حرف كبير واحد على الأقل';
    }
    
    if (!preg_match('/[a-z]/', $password)) {
        $errors[] = 'كلمة المرور يجب أن تحتوي على حرف صغير واحد على الأقل';
    }
    
    if (!preg_match('/[0-9]/', $password)) {
        $errors[] = 'كلمة المرور يجب أن تحتوي على رقم واحد على الأقل';
    }
    
    if (!preg_match('/[^A-Za-z0-9]/', $password)) {
        $errors[] = 'كلمة المرور يجب أن تحتوي على رمز خاص واحد على الأقل';
    }
    
    return [
        'valid' => empty($errors),
        'errors' => $errors,
        'strength' => calculatePasswordStrength($password)
    ];
}

/**
 * حساب قوة كلمة المرور (0-100)
 */
function calculatePasswordStrength($password) {
    $strength = 0;
    
    $length = strlen($password);
    $strength += min($length * 4, 40);
    
    if (preg_match('/[A-Z]/', $password)) $strength += 10;
    if (preg_match('/[a-z]/', $password)) $strength += 10;
    if (preg_match('/[0-9]/', $password)) $strength += 10;
    if (preg_match('/[^A-Za-z0-9]/', $password)) $strength += 15;
    
    // تقليل القوة إذا كان هناك تكرار
    if (preg_match('/(.)\1{2,}/', $password)) {
        $strength -= 10;
    }
    
    return min(100, max(0, $strength));
}

/**
 * التحقق من صلاحية API
 */
function requireApiAuth() {
    $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    
    if (empty($authHeader)) {
        errorResponse('مطلوب توثيق', 401);
    }
    
    // التحقق من Bearer token
    if (strpos($authHeader, 'Bearer ') !== 0) {
        errorResponse('نوع التوثيق غير صالح', 401);
    }
    
    $token = substr($authHeader, 7);
    
    // التحقق من صلاحية الرمز
    global $conn;
    
    $query = "SELECT * FROM users WHERE api_token = ? AND api_token_expires > NOW() AND is_active = 1";
    $user = fetchRow($query, [$token]);
    
    if (!$user) {
        errorResponse('الرمز غير صالح أو منتهي', 401);
    }
    
    // تحديث آخر نشاط
    $_SESSION['admin_id'] = $user['id'];
    $_SESSION['admin_role'] = $user['role'];
    
    return $user;
}

/**
 * إنشاء رمز API
 */
function generateApiToken() {
    return bin2hex(random_bytes(32));
}
