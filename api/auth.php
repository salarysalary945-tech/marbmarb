<?php
/**
 * واجهة برمجة التطبيقات - واجهة المصادقة (API Auth)
 * منصة أمان اليمن للتوعية السيبرانية
 * جميع الحقوق محفوظة © 2025
 */

// منع الوصول المباشر
if (!defined('AMAN_YEMEN')) {
    die('الوصول المباشر غير مسموح');
}

// تضمين الملفات المطلوبة
require_once dirname(__DIR__) . '/utils/functions.php';
require_once dirname(__DIR__) . '/config/database.php';

// تعيين نوع الاستجابة
header('Content-Type: application/json; charset=utf-8');

// معالجة طلب CORS
handleCors();

// تحديد طريقة الطلب
$method = $_SERVER['REQUEST_METHOD'];

// تحليل البيانات
$data = [];
if (in_array($method, ['POST', 'PUT', 'PATCH'])) {
    $rawData = file_get_contents('php://input');
    $data = json_decode($rawData, true) ?? [];
    
    // أيضاً دمج بيانات النموذج
    $data = array_merge($_POST, $data);
}

// التوجيه بناءً على الطلب
$action = $_GET['action'] ?? '';

// =====================================================
// POST /api/auth/login - تسجيل الدخول
// =====================================================
if ($method === 'POST' && $action === 'login') {
    $username = sanitize($data['username'] ?? '', 'string');
    $password = $data['password'] ?? '';
    
    // التحقق من المدخلات
    if (empty($username)) {
        errorResponse('اسم المستخدم مطلوب', 400);
    }
    
    if (empty($password)) {
        errorResponse('كلمة المرور مطلوبة', 400);
    }
    
    try {
        // البحث عن المستخدم
        $query = "SELECT * FROM users WHERE username = ? AND is_active = 1";
        $user = fetchRow($query, [$username]);
        
        if (!$user) {
            // تأخير لمحاكاة وقت التحقق (منع توقيت الهجمات)
            password_verify('dummy_password', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');
            errorResponse('اسم المستخدم أو كلمة المرور غير صحيحة', 401);
        }
        
        // التحقق من حساب محظور
        if ($user['locked_until'] !== null && strtotime($user['locked_until']) > time()) {
            $remaining = ceil((strtotime($user['locked_until']) - time()) / 60);
            errorResponse("الحساب محظور. يرجى المحاولة بعد $remaining دقيقة", 423);
        }
        
        // التحقق من كلمة المرور
        if (!password_verify($password, $user['password_hash'])) {
            incrementLoginAttempts($user['id']);
            
            $remaining = 5 - $user['login_attempts'] - 1;
            errorResponse("كلمة المرور غير صحيحة. {$remaining} محاولات متبقية", 401);
        }
        
        // التحقق من قوة كلمة المرور (إذا كانت قديمة)
        if (password_get_info($user['password_hash'])['algo'] === PASSWORD_DEFAULT) {
            // كلمة المرور حديثة، لا حاجة للترقية
        }
        
        // إنشاء الجلسة
        createAdminSession([
            'id' => $user['id'],
            'username' => $user['username'],
            'email' => $user['email'],
            'full_name' => $user['full_name'],
            'role' => $user['role'],
            'last_login' => $user['last_login']
        ]);
        
        // تسجيل النشاط
        logActivity('login', 'users', $user['id']);
        
        successResponse([
            'user' => [
                'id' => $user['id'],
                'username' => $user['username'],
                'email' => $user['email'],
                'full_name' => $user['full_name'],
                'role' => $user['role']
            ],
            'session' => [
                'id' => session_id(),
                'expires' => ini_get('session.gc_maxlifetime')
            ]
        ], 'تم تسجيل الدخول بنجاح');
        
    } catch (Exception $e) {
        errorResponse('حدث خطأ أثناء تسجيل الدخول', 500);
    }
}

// =====================================================
// POST /api/auth/logout - تسجيل الخروج
// =====================================================
if ($method === 'POST' && $action === 'logout') {
    // تسجيل النشاط قبل تسجيل الخروج
    if (isset($_SESSION['admin_id'])) {
        logActivity('logout', 'users', $_SESSION['admin_id']);
    }
    
    // تدمير الجلسة
    destroyAdminSession();
    
    successResponse(null, 'تم تسجيل الخروج بنجاح');
}

// =====================================================
// GET /api/auth/check - التحقق من حالة الجلسة
// =====================================================
if ($method === 'GET' && $action === 'check') {
    if (isAdminLoggedIn()) {
        $user = getCurrentAdmin();
        
        // التحقق من عنوان IP والمتصفح
        if (!checkIpAddress() || !checkUserAgent()) {
            destroyAdminSession();
            errorResponse('انتهت جلسة العمل', 401);
        }
        
        successResponse([
            'authenticated' => true,
            'user' => $user
        ]);
    } else {
        errorResponse('غير مصادق عليه', 401);
    }
}

// =====================================================
// POST /api/auth/refresh - تجديد الجلسة
// =====================================================
if ($method === 'POST' && $action === 'refresh') {
    if (!isAdminLoggedIn()) {
        errorResponse('غير مصادق عليه', 401);
    }
    
    // تحديث وقت النشاط
    $_SESSION['last_activity'] = time();
    
    successResponse([
        'refreshed' => true,
        'session_expires' => ini_get('session.gc_maxlifetime')
    ], 'تم تجديد الجلسة');
}

// =====================================================
// POST /api/auth/change-password - تغيير كلمة المرور
// =====================================================
if ($method === 'POST' && $action === 'change-password') {
    requireAdminAuth();
    
    $currentPassword = $data['current_password'] ?? '';
    $newPassword = $data['new_password'] ?? '';
    $confirmPassword = $data['confirm_password'] ?? '';
    
    // التحقق من المدخلات
    if (empty($currentPassword)) {
        errorResponse('كلمة المرور الحالية مطلوبة', 400);
    }
    
    if (empty($newPassword)) {
        errorResponse('كلمة المرور الجديدة مطلوبة', 400);
    }
    
    if ($newPassword !== $confirmPassword) {
        errorResponse('كلمتا المرور غير متطابقتين', 400);
    }
    
    // التحقق من قوة كلمة المرور
    $strength = validatePasswordStrength($newPassword);
    if (!$strength['valid']) {
        errorResponse('كلمة المرور الجديدة ضعيفة: ' . implode(', ', $strength['errors']), 400);
    }
    
    try {
        // الحصول على كلمة المرور الحالية
        $query = "SELECT password_hash FROM users WHERE id = ?";
        $currentHash = fetchColumn($query, [$_SESSION['admin_id']]);
        
        if (!$currentHash) {
            errorResponse('المستخدم غير موجود', 404);
        }
        
        // التحقق من كلمة المرور الحالية
        if (!password_verify($currentPassword, $currentHash)) {
            errorResponse('كلمة المرور الحالية غير صحيحة', 401);
        }
        
        // التحقق من أن كلمة المرور الجديدة مختلفة
        if (password_verify($newPassword, $currentHash)) {
            errorResponse('كلمة المرور الجديدة يجب أن تختلف عن كلمة المرور الحالية', 400);
        }
        
        // تشفير كلمة المرور الجديدة
        $newHash = hashPassword($newPassword);
        
        // تحديث كلمة المرور
        $query = "UPDATE users SET password_hash = ?, updated_at = NOW() WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->execute([$newHash, $_SESSION['admin_id']]);
        
        // تسجيل النشاط
        logActivity('change_password', 'users', $_SESSION['admin_id']);
        
        successResponse(null, 'تم تغيير كلمة المرور بنجاح');
        
    } catch (Exception $e) {
        errorResponse('حدث خطأ أثناء تغيير كلمة المرور', 500);
    }
}

// =====================================================
// POST /api/auth/forgot-password - نسيت كلمة المرور
// =====================================================
if ($method === 'POST' && $action === 'forgot-password') {
    $email = sanitize($data['email'] ?? '', 'email');
    
    if (empty($email)) {
        errorResponse('البريد الإلكتروني مطلوب', 400);
    }
    
    if (!isValidEmail($email)) {
        errorResponse('البريد الإلكتروني غير صالح', 400);
    }
    
    try {
        // البحث عن المستخدم
        $query = "SELECT id, username, email FROM users WHERE email = ? AND is_active = 1";
        $user = fetchRow($query, [$email]);
        
        if (!$user) {
            // عدم الكشف عن وجود البريد الإلكتروني
            successResponse(null, 'إذا كان البريد الإلكتروني مسجلاً، ست收到 رسالة إعادة تعيين كلمة المرور');
            return;
        }
        
        // إنشاء رمز إعادة التعيين
        $resetToken = generateToken(64);
        $resetExpires = date('Y-m-d H:i:s', strtotime('+1 hour'));
        
        $query = "UPDATE users SET reset_token = ?, reset_token_expires = ? WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->execute([$resetToken, $resetExpires, $user['id']]);
        
        // في بيئة الإنتاج، إرسال البريد الإلكتروني هنا
        // $resetLink = url("/admin/reset-password.php?token=$resetToken");
        // sendEmail($email, 'إعادة تعيين كلمة المرور', "رابط إعادة التعيين: $resetLink");
        
        successResponse(null, 'إذا كان البريد الإلكتروني مسجلاً، ست收到 رسالة إعادة تعيين كلمة المرور');
        
    } catch (Exception $e) {
        errorResponse('حدث خطأ أثناء معالجة الطلب', 500);
    }
}

// =====================================================
// طلب غير معروف
// =====================================================
errorResponse('طلب غير معروف', 400);
