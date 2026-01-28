<?php
/**
 * واجهة برمجة التطبيقات (API) - إعدادات النظام
 * Yemen Aman Settings API
 * 
 * هذه الوحدة تتعامل مع عمليات إعدادات النظام
 */

require_once '../config/database.php';
require_once '../utils/functions.php';
require_once '../utils/auth_middleware.php';

// تعيين نوع الاستجابة
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// معالجة طلب OPTIONS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    sendResponse(true, 'OK', null, 200);
}

// تحديد طريقة الطلب والإجراء
$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? $_GET['action'] : 'get';

// التحقق من المصادقة للعمليات الإدارية
$isAdmin = checkAdminAuth($pdo);

// التوجيه بناءً على طريقة الطلب
switch ($method) {
    case 'GET':
        handleGetRequest($pdo, $action, $isAdmin);
        break;
    case 'POST':
    case 'PUT':
    case 'PATCH':
        handlePostPutPatchRequest($pdo, $action, $isAdmin);
        break;
    case 'DELETE':
        handleDeleteRequest($pdo, $action, $isAdmin);
        break;
    default:
        sendResponse(false, 'طريقة الطلب غير مدعومة', null, 405);
}

/**
 * معالجة طلبات GET
 */
function handleGetRequest($pdo, $action, $isAdmin) {
    try {
        if ($action === 'get') {
            // الحصول على إعداد واحد أو جميع الإعدادات
            $key = isset($_GET['key']) ? $_GET['key'] : null;
            getSettings($pdo, $key, $isAdmin);
        } elseif ($action === 'list') {
            // قائمة الإعدادات مع التصفية
            listSettings($pdo, $isAdmin);
        } elseif ($action === 'groups') {
            // مجموعات الإعدادات
            getSettingsGroups($pdo);
        } elseif ($action === 'site') {
            // إعدادات الموقع العامة
            getSiteSettings($pdo);
        } elseif ($action === 'contact') {
            // معلومات الاتصال
            getContactSettings($pdo);
        } elseif ($action === 'security') {
            // إعدادات الأمان (للمسؤولين فقط)
            if (!$isAdmin) {
                sendResponse(false, 'غير مصرح لك بالوصول إلى هذه البيانات', null, 403);
            }
            getSecuritySettings($pdo);
        } else {
            sendResponse(false, 'الإجراء غير معروف', null, 400);
        }
    } catch (Exception $e) {
        logError("Error in GET settings: " . $e->getMessage());
        sendResponse(false, 'حدث خطأ أثناء جلب الإعدادات', null, 500);
    }
}

/**
 * معالجة طلبات POST/PUT/PATCH
 */
function handlePostPutPatchRequest($pdo, $action, $isAdmin) {
    try {
        if (!$isAdmin) {
            sendResponse(false, 'غير مصرح لك بتعديل الإعدادات', null, 403);
        }

        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input) {
            sendResponse(false, 'بيانات الإعدادات مطلوبة', null, 400);
        }

        if ($action === 'update') {
            updateSettings($pdo, $input);
        } elseif ($action === 'set') {
            setSetting($pdo, $input);
        } elseif ($action === 'update-site') {
            updateSiteSettings($pdo, $input);
        } elseif ($action === 'update-contact') {
            updateContactSettings($pdo, $input);
        } elseif ($action === 'update-security') {
            updateSecuritySettings($pdo, $input);
        } else {
            sendResponse(false, 'الإجراء غير معروف', null, 400);
        }
    } catch (Exception $e) {
        logError("Error in POST/PUT/PATCH settings: " . $e->getMessage());
        sendResponse(false, 'حدث خطأ أثناء تحديث الإعدادات', null, 500);
    }
}

/**
 * معالجة طلبات DELETE
 */
function handleDeleteRequest($pdo, $action, $isAdmin) {
    try {
        if (!$isAdmin) {
            sendResponse(false, 'غير مصرح بحذف الإعدادات', null, 403);
        }

        if ($action === 'delete' && isset($_GET['key'])) {
            deleteSetting($pdo, $_GET['key']);
        } else {
            sendResponse(false, 'مفتاح الإعداد مطلوب', null, 400);
        }
    } catch (Exception $e) {
        logError("Error in DELETE settings: " . $e->getMessage());
        sendResponse(false, 'حدث خطأ أثناء حذف الإعداد', null, 500);
    }
}

/**
 * جلب الإعدادات
 */
function getSettings($pdo, $key = null, $isAdmin = false) {
    if ($key) {
        // جلب إعداد واحد
        $sql = "SELECT setting_key, setting_value, setting_type, description, updated_at 
                FROM settings WHERE setting_key = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$key]);
        $setting = $stmt->fetch();

        if (!$setting) {
            sendResponse(false, 'الإعداد غير موجود', null, 404);
        }

        // التحقق من صلاحية الوصول
        if (isProtectedSetting($key) && !$isAdmin) {
            sendResponse(false, 'غير مصرح لك بالوصول إلى هذا الإعداد', null, 403);
        }

        $formattedSetting = formatSetting($setting);
        sendResponse(true, 'تم جلب الإعداد بنجاح', ['setting' => $formattedSetting]);
    } else {
        // جلب جميع الإعدادات
        $sql = "SELECT setting_key, setting_value, setting_type, setting_group, description, updated_at 
                FROM settings ORDER BY setting_group ASC, setting_key ASC";
        $stmt = $pdo->query($sql);
        $settings = $stmt->fetchAll();

        // تجميع الإعدادات
        $groupedSettings = [];
        foreach ($settings as $setting) {
            // إخفاء القيم الحساسة للمستخدمين غير المسؤولين
            if (isProtectedSetting($setting['setting_key']) && !$isAdmin) {
                continue;
            }

            $group = $setting['setting_group'] ?? 'general';
            if (!isset($groupedSettings[$group])) {
                $groupedSettings[$group] = [];
            }
            $groupedSettings[$group][$setting['setting_key']] = formatSettingValue($setting['setting_value'], $setting['setting_type']);
        }

        sendResponse(true, 'تم جلب الإعدادات بنجاح', ['settings' => $groupedSettings]);
    }
}

/**
 * قائمة الإعدادات مع التصفية
 */
function listSettings($pdo, $isAdmin) {
    $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
    $limit = isset($_GET['limit']) ? min(100, max(1, (int)$_GET['limit'])) : 50;
    $offset = ($page - 1) * $limit;
    $group = isset($_GET['group']) ? $_GET['group'] : null;
    $search = isset($_GET['search']) ? $_GET['search'] : null;

    $whereConditions = [];
    $params = [];

    // تصفية حسب المجموعة
    if ($group) {
        $whereConditions[] = "setting_group = ?";
        $params[] = $group;
    }

    // البحث
    if ($search) {
        $whereConditions[] = "(setting_key LIKE ? OR description LIKE ?)";
        $params[] = '%' . $search . '%';
        $params[] = '%' . $search . '%';
    }

    // بناء جملة WHERE
    $whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

    // جلب العدد الإجمالي
    $countSql = "SELECT COUNT(*) as total FROM settings {$whereClause}";
    $stmt = $pdo->prepare($countSql);
    $stmt->execute($params);
    $total = $stmt->fetch()['total'];

    // جلب الإعدادات
    $sql = "SELECT setting_key, setting_value, setting_type, setting_group, description, created_at, updated_at 
            FROM {$whereClause} 
            ORDER BY setting_group ASC, setting_key ASC 
            LIMIT ? OFFSET ?";
    
    $params[] = $limit;
    $params[] = $offset;
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $settings = $stmt->fetchAll();

    $formattedSettings = array_map(function($setting) use ($isAdmin) {
        // إخفاء القيم الحساسة
        $value = $setting['setting_value'];
        if (isProtectedSetting($setting['setting_key']) && !$isAdmin) {
            $value = '••••••••';
        }

        return [
            'key' => $setting['setting_key'],
            'value' => $value,
            'type' => $setting['setting_type'],
            'group' => $setting['setting_group'],
            'description' => $setting['description'],
            'updated_at' => $setting['updated_at']
        ];
    }, $settings);

    sendResponse(true, 'تم جلب قائمة الإعدادات', [
        'settings' => $formattedSettings,
        'pagination' => [
            'page' => $page,
            'limit' => $limit,
            'total' => $total,
            'total_pages' => ceil($total / $limit)
        ]
    ]);
}

/**
 * جلب مجموعات الإعدادات
 */
function getSettingsGroups($pdo) {
    $sql = "SELECT DISTINCT setting_group as `group`, COUNT(*) as count 
            FROM settings 
            GROUP BY setting_group 
            ORDER BY setting_group ASC";
    $stmt = $pdo->query($sql);
    $groups = $stmt->fetchAll();

    $formattedGroups = array_map(function($group) {
        return [
            'name' => $group['group'],
            'count' => (int)$group['count'],
            'label' => getSettingsGroupLabel($group['group'])
        ];
    }, $groups);

    sendResponse(true, 'تم جلب مجموعات الإعدادات', ['groups' => $formattedGroups]);
}

/**
 * جلب إعدادات الموقع العامة
 */
function getSiteSettings($pdo) {
    $keys = [
        'site_name', 'site_title', 'site_description', 'site_keywords',
        'site_logo', 'site_favicon', 'site_url', 'admin_email',
        'timezone', 'language', 'date_format', 'time_format'
    ];

    $settings = [];
    $placeholders = implode(',', array_fill(0, count($keys), '?'));
    
    $sql = "SELECT setting_key, setting_value, setting_type FROM settings WHERE setting_key IN ({$placeholders})";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($keys);
    $results = $stmt->fetchAll();

    foreach ($results as $result) {
        $settings[$result['setting_key']] = formatSettingValue($result['setting_value'], $result['setting_type']);
    }

    // إضافة القيم الافتراضية للإعدادات المفقودة
    $defaults = [
        'site_name' => 'أمان اليمن',
        'site_title' => 'منصة أمان اليمن للتوعية السيبرانية',
        'site_description' => 'منصة يمنية شاملة للتوعية بالأمن السيبراني والسلامة الرقمية',
        'timezone' => 'Asia/Aden',
        'language' => 'ar',
        'date_format' => 'Y-m-d',
        'time_format' => 'H:i'
    ];

    foreach ($defaults as $key => $value) {
        if (!isset($settings[$key])) {
            $settings[$key] = $value;
        }
    }

    sendResponse(true, 'تم جلب إعدادات الموقع', ['site_settings' => $settings]);
}

/**
 * جلب معلومات الاتصال
 */
function getContactSettings($pdo) {
    $keys = [
        'contact_email', 'contact_phone', 'contact_address',
        'social_facebook', 'social_twitter', 'social_instagram',
        'social_youtube', 'working_hours'
    ];

    $settings = [];
    $placeholders = implode(',', array_fill(0, count($keys), '?'));
    
    $sql = "SELECT setting_key, setting_value, setting_type FROM settings WHERE setting_key IN ({$placeholders})";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($keys);
    $results = $stmt->fetchAll();

    foreach ($results as $result) {
        $settings[$result['setting_key']] = formatSettingValue($result['setting_value'], $result['setting_type']);
    }

    sendResponse(true, 'تم جلب معلومات الاتصال', ['contact' => $settings]);
}

/**
 * جلب إعدادات الأمان
 */
function getSecuritySettings($pdo) {
    $keys = [
        'max_login_attempts', 'lockout_duration', 'password_min_length',
        'password_require_uppercase', 'password_require_numbers',
        'password_require_special', 'session_lifetime', 'two_factor_enabled'
    ];

    $settings = [];
    $placeholders = implode(',', array_fill(0, count($keys), '?'));
    
    $sql = "SELECT setting_key, setting_value, setting_type FROM settings WHERE setting_key IN ({$placeholders})";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($keys);
    $results = $stmt->fetchAll();

    foreach ($results as $result) {
        $settings[$result['setting_key']] = formatSettingValue($result['setting_value'], $result['setting_type']);
    }

    // القيم الافتراضية
    $defaults = [
        'max_login_attempts' => 5,
        'lockout_duration' => 30,
        'password_min_length' => 8,
        'password_require_uppercase' => true,
        'password_require_numbers' => true,
        'password_require_special' => false,
        'session_lifetime' => 3600,
        'two_factor_enabled' => false
    ];

    foreach ($defaults as $key => $value) {
        if (!isset($settings[$key])) {
            $settings[$key] = $value;
        }
    }

    sendResponse(true, 'تم جلب إعدادات الأمان', ['security' => $settings]);
}

/**
 * تحديث الإعدادات
 */
function updateSettings($pdo, $settings) {
    if (!is_array($settings) || empty($settings)) {
        sendResponse(false, 'بيانات الإعدادات مطلوبة', null, 400);
    }

    $updated = 0;
    $errors = [];

    foreach ($settings as $key => $value) {
        if (isProtectedSetting($key)) {
            $errors[] = "لا يمكن تعديل الإعداد: {$key}";
            continue;
        }

        // التحقق من وجود الإعداد
        $checkSql = "SELECT setting_type FROM settings WHERE setting_key = ?";
        $stmt = $pdo->prepare($checkSql);
        $stmt->execute([$key]);

        if ($stmt->fetch()) {
            // تحديث الإعداد الموجود
            $type = $stmt->fetch()['setting_type'];
            $sql = "UPDATE settings SET setting_value = ?, updated_at = NOW() WHERE setting_key = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([sanitizeInput($value), $key]);
            $updated++;
        } else {
            // إنشاء إعداد جديد
            $sql = "INSERT INTO settings (setting_key, setting_value, setting_type, created_at) 
                    VALUES (?, ?, 'text', NOW())";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$key, sanitizeInput($value)]);
            $updated++;
        }
    }

    if ($updated > 0) {
        // تسجيل في سجل الأنشطة
        logActivity($pdo, $_SESSION['admin_id'] ?? 0, 'settings_update', "تم تحديث {$updated} إعداد(s)");
    }

    sendResponse(true, 'تم تحديث الإعدادات بنجاح', [
        'updated' => $updated,
        'errors' => $errors
    ]);
}

/**
 * تعيين إعداد واحد
 */
function setSetting($pdo, $input) {
    if (!isset($input['key']) || empty($input['key'])) {
        sendResponse(false, 'مفتاح الإعداد مطلوب', null, 400);
    }

    if (!isset($input['value'])) {
        sendResponse(false, 'قيمة الإعداد مطلوبة', null, 400);
    }

    $key = sanitizeInput($input['key']);
    $value = sanitizeInput($input['value']);
    $type = isset($input['type']) ? sanitizeInput($input['type']) : 'text';
    $group = isset($input['group']) ? sanitizeInput($input['group']) : 'general';
    $description = isset($input['description']) ? sanitizeInput($input['description']) : '';

    if (isProtectedSetting($key)) {
        sendResponse(false, 'لا يمكن تعديل هذا الإعداد', null, 403);
    }

    // التحقق من وجود الإعداد
    $checkSql = "SELECT id FROM settings WHERE setting_key = ?";
    $stmt = $pdo->prepare($checkSql);
    $stmt->execute([$key]);

    if ($stmt->fetch()) {
        // تحديث
        $sql = "UPDATE settings SET setting_value = ?, setting_type = ?, setting_group = ?, 
                description = ?, updated_at = NOW() WHERE setting_key = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$value, $type, $group, $description, $key]);
    } else {
        // إنشاء جديد
        $sql = "INSERT INTO settings (setting_key, setting_value, setting_type, setting_group, description, created_at) 
                VALUES (?, ?, ?, ?, ?, NOW())";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$key, $value, $type, $group, $description]);
    }

    sendResponse(true, 'تم تعيين الإعداد بنجاح', ['key' => $key]);
}

/**
 * تحديث إعدادات الموقع
 */
function updateSiteSettings($pdo, $input) {
    $allowedKeys = [
        'site_name', 'site_title', 'site_description', 'site_keywords',
        'site_logo', 'site_favicon', 'admin_email', 'timezone',
        'language', 'date_format', 'time_format'
    ];

    $updates = [];
    foreach ($input as $key => $value) {
        if (in_array($key, $allowedKeys)) {
            $updates[$key] = $value;
        }
    }

    if (empty($updates)) {
        sendResponse(false, 'لا توجد بيانات صالحة للتحديث', null, 400);
    }

    updateSettings($pdo, $updates);
}

/**
 * تحديث معلومات الاتصال
 */
function updateContactSettings($pdo, $input) {
    $allowedKeys = [
        'contact_email', 'contact_phone', 'contact_address',
        'social_facebook', 'social_twitter', 'social_instagram',
        'social_youtube', 'working_hours'
    ];

    $updates = [];
    foreach ($input as $key => $value) {
        if (in_array($key, $allowedKeys)) {
            $updates[$key] = $value;
        }
    }

    if (empty($updates)) {
        sendResponse(false, 'لا توجد بيانات صالحة للتحديث', null, 400);
    }

    // التحقق من صحة البريد الإلكتروني
    if (isset($updates['contact_email']) && !isValidEmail($updates['contact_email'])) {
        sendResponse(false, 'البريد الإلكتروني غير صالح', null, 400);
    }

    updateSettings($pdo, $updates);
}

/**
 * تحديث إعدادات الأمان
 */
function updateSecuritySettings($pdo, $input) {
    $allowedKeys = [
        'max_login_attempts', 'lockout_duration', 'password_min_length',
        'password_require_uppercase', 'password_require_numbers',
        'password_require_special', 'session_lifetime', 'two_factor_enabled'
    ];

    $updates = [];
    foreach ($input as $key => $value) {
        if (in_array($key, $allowedKeys)) {
            // التحقق من صحة القيم
            if (in_array($key, ['max_login_attempts', 'lockout_duration', 'password_min_length', 'session_lifetime'])) {
                $value = (int)$value;
                if ($value <= 0) {
                    sendResponse(false, "قيمة {$key} غير صالحة", null, 400);
                }
            }
            $updates[$key] = $value;
        }
    }

    if (empty($updates)) {
        sendResponse(false, 'لا توجد بيانات صالحة للتحديث', null, 400);
    }

    updateSettings($pdo, $updates);
}

/**
 * حذف إعداد
 */
function deleteSetting($pdo, $key) {
    $key = sanitizeInput($key);

    if (isProtectedSetting($key)) {
        sendResponse(false, 'لا يمكن حذف هذا الإعداد', null, 403);
    }

    $sql = "DELETE FROM settings WHERE setting_key = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$key]);

    if ($stmt->rowCount() === 0) {
        sendResponse(false, 'الإعداد غير موجود', null, 404);
    }

    sendResponse(true, 'تم حذف الإعداد بنجاح', ['key' => $key]);
}

/**
 * تنسيق الإعداد
 */
function formatSetting($setting) {
    return [
        'key' => $setting['setting_key'],
        'value' => formatSettingValue($setting['setting_value'], $setting['setting_type']),
        'description' => $setting['description'],
        'updated_at' => $setting['updated_at']
    ];
}

/**
 * تنسيق قيمة الإعداد بناءً على نوعها
 */
function formatSettingValue($value, $type) {
    if ($value === null || $value === '') {
        return null;
    }

    switch ($type) {
        case 'boolean':
            return $value === '1' || $value === 'true' || $value === true;
        case 'integer':
            return (int)$value;
        case 'json':
            return json_decode($value, true);
        default:
            return $value;
    }
}

/**
 * التحقق مما إذا كان الإعداد محمي
 */
function isProtectedSetting($key) {
    $protectedKeys = [
        'db_password', 'api_secret', 'encryption_key',
        'admin_password', 'system_critical'
    ];
    
    return in_array($key, $protectedKeys);
}

/**
 * الحصول على تسمية مجموعة الإعدادات
 */
function getSettingsGroupLabel($group) {
    $labels = [
        'general' => 'الإعدادات العامة',
        'site' => 'إعدادات الموقع',
        'contact' => 'معلومات الاتصال',
        'security' => 'إعدادات الأمان',
        'seo' => 'إعدادات SEO',
        'email' => 'إعدادات البريد',
        'social' => 'وسائل التواصل',
        'advanced' => 'إعدادات متقدمة'
    ];
    
    return $labels[$group] ?? ucfirst($group);
}

/**
 * تسجيل الأنشطة
 */
function logActivity($pdo, $adminId, $action, $description) {
    try {
        $sql = "INSERT INTO activity_logs (admin_id, action, description, ip_address, created_at) 
                VALUES (?, ?, ?, ?, NOW())";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $adminId,
            $action,
            $description,
            $_SERVER['REMOTE_ADDR'] ?? 'unknown'
        ]);
    } catch (Exception $e) {
        logError("Error logging activity: " . $e->getMessage());
    }
}
