<?php
/**
 * واجهة برمجة التطبيقات (API) - إدارة الفئات
 * Yemen Aman Categories API
 * 
 * هذه الوحدة تتعامل مع عمليات الفئات (الأخبار، الأدلة، البلاغات)
 */

require_once '../config/database.php';
require_once '../utils/functions.php';
require_once '../utils/auth_middleware.php';

// تعيين نوع الاستجابة
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, PATCH');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// معالجة طلب OPTIONS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    sendResponse(true, 'OK', null, 200);
}

// تحديد طريقة الطلب والإجراء
$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$type = isset($_GET['type']) ? $_GET['type'] : 'news';

// التحقق من المصادقة للعمليات الإدارية
$isAdmin = checkAdminAuth($pdo);

// التوجيه بناءً على طريقة الطلب
switch ($method) {
    case 'GET':
        handleGetRequest($pdo, $action, $type, $isAdmin);
        break;
    case 'POST':
        handlePostRequest($pdo, $action, $type, $isAdmin);
        break;
    case 'PUT':
    case 'PATCH':
        handlePutPatchRequest($pdo, $action, $type, $isAdmin);
        break;
    case 'DELETE':
        handleDeleteRequest($pdo, $action, $type, $isAdmin);
        break;
    default:
        sendResponse(false, 'طريقة الطلب غير مدعومة', null, 405);
}

/**
 * معالجة طلبات GET
 */
function handleGetRequest($pdo, $action, $type, $isAdmin) {
    try {
        if ($action === 'list') {
            // قائمة الفئات
            getCategoriesList($pdo, $type, $isAdmin);
        } elseif ($action === 'view' && isset($_GET['id'])) {
            // فئة محددة
            getCategoryById($pdo, (int)$_GET['id'], $type, $isAdmin);
        } elseif ($action === 'tree') {
            // هيكل الفئات الشجري
            getCategoriesTree($pdo, $type);
        } elseif ($action === 'all') {
            // جميع الفئات لفئة معينة
            getAllCategories($pdo, $type);
        } else {
            sendResponse(false, 'الإجراء غير معروف', null, 400);
        }
    } catch (Exception $e) {
        logError("Error in GET categories: " . $e->getMessage());
        sendResponse(false, 'حدث خطأ أثناء جلب البيانات', null, 500);
    }
}

/**
 * معالجة طلبات POST
 */
function handlePostRequest($pdo, $action, $type, $isAdmin) {
    try {
        if (!$isAdmin) {
            sendResponse(false, 'غير مصرح لك بتنفيذ هذه العملية', null, 403);
        }

        if ($action === 'create') {
            createCategory($pdo, $type);
        } else {
            sendResponse(false, 'الإجراء غير معروف', null, 400);
        }
    } catch (Exception $e) {
        logError("Error in POST categories: " . $e->getMessage());
        sendResponse(false, 'حدث خطأ أثناء إنشاء الفئة', null, 500);
    }
}

/**
 * معالجة طلبات PUT/PATCH
 */
function handlePutPatchRequest($pdo, $action, $type, $isAdmin) {
    try {
        if (!$isAdmin) {
            sendResponse(false, 'غير مصرح لك بتنفيذ هذه العملية', null, 403);
        }

        if ($action === 'update' && isset($_GET['id'])) {
            updateCategory($pdo, (int)$_GET['id'], $type);
        } elseif ($action === 'reorder' && isset($_GET['id'])) {
            reorderCategory($pdo, (int)$_GET['id']);
        } else {
            sendResponse(false, 'الإجراء غير معروف', null, 400);
        }
    } catch (Exception $e) {
        logError("Error in PUT/PATCH categories: " . $e->getMessage());
        sendResponse(false, 'حدث خطأ أثناء تحديث الفئة', null, 500);
    }
}

/**
 * معالجة طلبات DELETE
 */
function handleDeleteRequest($pdo, $action, $type, $isAdmin) {
    try {
        if (!$isAdmin) {
            sendResponse(false, 'غير مصرح لك بتنفيذ هذه العملية', null, 403);
        }

        if ($action === 'delete' && isset($_GET['id'])) {
            deleteCategory($pdo, (int)$_GET['id'], $type);
        } else {
            sendResponse(false, 'معرف الفئة مطلوب', null, 400);
        }
    } catch (Exception $e) {
        logError("Error in DELETE categories: " . $e->getMessage());
        sendResponse(false, 'حدث خطأ أثناء حذف الفئة', null, 500);
    }
}

/**
 * جلب قائمة الفئات
 */
function getCategoriesList($pdo, $type, $isAdmin) {
    $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
    $limit = isset($_GET['limit']) ? min(100, max(1, (int)$_GET['limit'])) : 20;
    $offset = ($page - 1) * $limit;
    
    // التحقق من صحة نوع الفئة
    $validTypes = ['news', 'guides', 'reports'];
    if (!in_array($type, $validTypes)) {
        sendResponse(false, 'نوع الفئة غير صالح', null, 400);
    }

    $table = getCategoryTable($type);

    // جلب العدد الإجمالي
    $countSql = "SELECT COUNT(*) as total FROM {$table}";
    $stmt = $pdo->query($countSql);
    $total = $stmt->fetch()['total'];

    // جلب الفئات
    $sql = "SELECT id, name, slug, description, icon, color, 
                   parent_id, sort_order, is_active, created_at
            FROM {$table} 
            ORDER BY sort_order ASC, name ASC 
            LIMIT ? OFFSET ?";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$limit, $offset]);
    $categories = $stmt->fetchAll();

    // تنسيق البيانات
    $formattedCategories = array_map(function($cat) use ($type) {
        return [
            'id' => (int)$cat['id'],
            'name' => $cat['name'],
            'slug' => $cat['slug'],
            'description' => $cat['description'],
            'icon' => $cat['icon'],
            'color' => $cat['color'],
            'parent_id' => $cat['parent_id'] ? (int)$cat['parent_id'] : null,
            'sort_order' => (int)$cat['sort_order'],
            'is_active' => (bool)$cat['is_active'],
            'type' => $type
        ];
    }, $categories);

    sendResponse(true, 'تم جلب الفئات بنجاح', [
        'categories' => $formattedCategories,
        'pagination' => [
            'page' => $page,
            'limit' => $limit,
            'total' => $total,
            'total_pages' => ceil($total / $limit)
        ]
    ]);
}

/**
 * جلب فئة محددة
 */
function getCategoryById($pdo, $id, $type, $isAdmin) {
    $validTypes = ['news', 'guides', 'reports'];
    if (!in_array($type, $validTypes)) {
        sendResponse(false, 'نوع الفئة غير صالح', null, 400);
    }

    $table = getCategoryTable($type);
    $sql = "SELECT * FROM {$table} WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id]);
    $category = $stmt->fetch();

    if (!$category) {
        sendResponse(false, 'الفئة غير موجودة', null, 404);
    }

    $formattedCategory = [
        'id' => (int)$category['id'],
        'name' => $category['name'],
        'slug' => $category['slug'],
        'description' => $category['description'],
        'icon' => $category['icon'],
        'color' => $category['color'],
        'parent_id' => $category['parent_id'] ? (int)$category['parent_id'] : null,
        'sort_order' => (int)$category['sort_order'],
        'is_active' => (bool)$category['is_active'],
        'meta_title' => $category['meta_title'] ?? null,
        'meta_description' => $category['meta_description'] ?? null,
        'created_at' => $category['created_at'],
        'updated_at' => $category['updated_at'] ?? null,
        'type' => $type
    ];

    sendResponse(true, 'تم جلب الفئة بنجاح', ['category' => $formattedCategory]);
}

/**
 * جلب هيكل الفئات الشجري
 */
function getCategoriesTree($pdo, $type) {
    $validTypes = ['news', 'guides', 'reports'];
    if (!in_array($type, $validTypes)) {
        sendResponse(false, 'نوع الفئة غير صالح', null, 400);
    }

    $table = getCategoryTable($type);
    $sql = "SELECT id, name, slug, icon, color, parent_id, sort_order 
            FROM {$table} 
            WHERE is_active = 1 
            ORDER BY sort_order ASC, name ASC";
    
    $stmt = $pdo->query($sql);
    $categories = $stmt->fetchAll();

    // بناء الهيكل الشجري
    $tree = buildCategoryTree($categories);

    sendResponse(true, 'تم جلب هيكل الفئات', ['tree' => $tree]);
}

/**
 * بناء الهيكل الشجري من المصفوفة المسطحة
 */
function buildCategoryTree($categories, $parentId = null) {
    $tree = [];
    
    foreach ($categories as $category) {
        if ($category['parent_id'] == $parentId) {
            $children = buildCategoryTree($categories, $category['id']);
            
            $node = [
                'id' => (int)$category['id'],
                'name' => $category['name'],
                'slug' => $category['slug'],
                'icon' => $category['icon'],
                'color' => $category['color'],
                'sort_order' => (int)$category['sort_order']
            ];
            
            if (!empty($children)) {
                $node['children'] = $children;
            }
            
            $tree[] = $node;
        }
    }
    
    return $tree;
}

/**
 * جلب جميع الفئات (بدون تقسيم)
 */
function getAllCategories($pdo, $type) {
    $validTypes = ['news', 'guides', 'reports'];
    if (!in_array($type, $validTypes)) {
        sendResponse(false, 'نوع الفئة غير صالح', null, 400);
    }

    $table = getCategoryTable($type);
    $sql = "SELECT id, name, slug, icon, color, parent_id, sort_order, is_active
            FROM {$table} 
            WHERE is_active = 1
            ORDER BY sort_order ASC, name ASC";
    
    $stmt = $pdo->query($sql);
    $categories = $stmt->fetchAll();

    $formattedCategories = array_map(function($cat) {
        return [
            'id' => (int)$cat['id'],
            'name' => $cat['name'],
            'slug' => $cat['slug'],
            'icon' => $cat['icon'],
            'color' => $cat['color'],
            'parent_id' => $cat['parent_id'] ? (int)$cat['parent_id'] : null,
            'sort_order' => (int)$cat['sort_order']
        ];
    }, $categories);

    sendResponse(true, 'تم جلب جميع الفئات', ['categories' => $formattedCategories]);
}

/**
 * إنشاء فئة جديدة
 */
function createCategory($pdo, $type) {
    $validTypes = ['news', 'guides', 'reports'];
    if (!in_array($type, $validTypes)) {
        sendResponse(false, 'نوع الفئة غير صالح', null, 400);
    }

    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        sendResponse(false, 'بيانات الفئة مطلوبة', null, 400);
    }

    // التحقق من البيانات المطلوبة
    if (empty($input['name'])) {
        sendResponse(false, 'اسم الفئة مطلوب', null, 400);
    }

    // تنظيف البيانات
    $name = sanitizeInput($input['name']);
    $slug = isset($input['slug']) ? createSlug($input['slug']) : createSlug($name);
    $description = isset($input['description']) ? sanitizeInput($input['description']) : '';
    $icon = isset($input['icon']) ? sanitizeInput($input['icon']) : 'folder';
    $color = isset($input['color']) ? sanitizeInput($input['color']) : '#3498db';
    $parentId = isset($input['parent_id']) && !empty($input['parent_id']) ? (int)$input['parent_id'] : null;
    $sortOrder = isset($input['sort_order']) ? (int)$input['sort_order'] : 0;
    $metaTitle = isset($input['meta_title']) ? sanitizeInput($input['meta_title']) : null;
    $metaDescription = isset($input['meta_description']) ? sanitizeInput($input['meta_description']) : null;

    // التحقق من عدم تكرار الاسم أو الرابط
    $table = getCategoryTable($type);
    $checkSql = "SELECT id FROM {$table} WHERE slug = ?";
    $stmt = $pdo->prepare($checkSql);
    $stmt->execute([$slug]);
    
    if ($stmt->fetch()) {
        // إذا كان الرابط موجوداً، إضافة رقم فريد
        $slug = $slug . '-' . time();
    }

    // إدخال الفئة الجديدة
    $sql = "INSERT INTO {$table} (
        name, slug, description, icon, color, parent_id, 
        sort_order, is_active, meta_title, meta_description, created_at
    ) VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?, ?, NOW())";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $name, $slug, $description, $icon, $color, 
        $parentId, $sortOrder, $metaTitle, $metaDescription
    ]);

    $categoryId = $pdo->lastInsertId();

    sendResponse(true, 'تم إنشاء الفئة بنجاح', [
        'category_id' => (int)$categoryId,
        'slug' => $slug
    ], 201);
}

/**
 * تحديث فئة
 */
function updateCategory($pdo, $id, $type) {
    $validTypes = ['news', 'guides', 'reports'];
    if (!in_array($type, $validTypes)) {
        sendResponse(false, 'نوع الفئة غير صالح', null, 400);
    }

    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        sendResponse(false, 'بيانات التحديث مطلوبة', null, 400);
    }

    // التحقق من وجود الفئة
    $table = getCategoryTable($type);
    $checkSql = "SELECT id FROM {$table} WHERE id = ?";
    $stmt = $pdo->prepare($checkSql);
    $stmt->execute([$id]);
    
    if (!$stmt->fetch()) {
        sendResponse(false, 'الفئة غير موجودة', null, 404);
    }

    // الحقول المسموح بتحديثها
    $allowedFields = ['name', 'slug', 'description', 'icon', 'color', 'parent_id', 'sort_order', 'is_active', 'meta_title', 'meta_description'];
    $updates = [];
    $params = [];

    foreach ($input as $key => $value) {
        if (in_array($key, $allowedFields)) {
            if ($key === 'name' || $key === 'slug' || $key === 'description' || $key === 'icon' || $key === 'color' || $key === 'meta_title' || $key === 'meta_description') {
                $updates[] = "{$key} = ?";
                $params[] = sanitizeInput($value);
            } elseif ($key === 'parent_id') {
                $updates[] = "{$key} = ?";
                $params[] = $value !== null ? (int)$value : null;
            } elseif ($key === 'sort_order') {
                $updates[] = "{$key} = ?";
                $params[] = (int)$value;
            } elseif ($key === 'is_active') {
                $updates[] = "{$key} = ?";
                $params[] = (bool)$value;
            }
        }
    }

    if (empty($updates)) {
        sendResponse(false, 'لا توجد بيانات لتحديثها', null, 400);
    }

    // إذا تم تحديث الاسم، إعادة إنشاء الرابط
    if (isset($input['name'])) {
        $newSlug = isset($input['slug']) && !empty($input['slug']) 
            ? createSlug($input['slug']) 
            : createSlug($input['name']);
        $updates[] = "slug = ?";
        $params[] = $newSlug;
    }

    $params[] = $id;
    $sql = "UPDATE {$table} SET " . implode(', ', $updates) . ", updated_at = NOW() WHERE id = ?";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    sendResponse(true, 'تم تحديث الفئة بنجاح', ['category_id' => $id]);
}

/**
 * إعادة ترتيب الفئات
 */
function reorderCategory($pdo, $id) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($input['sort_order'])) {
        sendResponse(false, 'ترتيب الفئة مطلوب', null, 400);
    }

    $type = isset($_GET['type']) ? $_GET['type'] : 'news';
    $validTypes = ['news', 'guides', 'reports'];
    if (!in_array($type, $validTypes)) {
        sendResponse(false, 'نوع الفئة غير صالح', null, 400);
    }

    $table = getCategoryTable($type);
    $sql = "UPDATE {$table} SET sort_order = ?, updated_at = NOW() WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([(int)$input['sort_order'], $id]);

    sendResponse(true, 'تم إعادة ترتيب الفئة', ['category_id' => $id]);
}

/**
 * حذف فئة
 */
function deleteCategory($pdo, $id, $type) {
    $validTypes = ['news', 'guides', 'reports'];
    if (!in_array($type, $validTypes)) {
        sendResponse(false, 'نوع الفئة غير صالح', null, 400);
    }

    $table = getCategoryTable($type);

    // التحقق من وجود الفئة
    $checkSql = "SELECT id FROM {$table} WHERE id = ?";
    $stmt = $pdo->prepare($checkSql);
    $stmt->execute([$id]);
    
    if (!$stmt->fetch()) {
        sendResponse(false, 'الفئة غير موجودة', null, 404);
    }

    // التحقق من وجود فئات فرعية
    $childrenSql = "SELECT COUNT(*) as count FROM {$table} WHERE parent_id = ?";
    $stmt = $pdo->prepare($childrenSql);
    $stmt->execute([$id]);
    
    if ($stmt->fetch()['count'] > 0) {
        sendResponse(false, 'لا يمكن حذف الفئة لأنها تحتوي على فئات فرعية', null, 400);
    }

    // التحقق من وجود محتوى مرتبط
    $contentTable = getContentTable($type);
    $contentSql = "SELECT COUNT(*) as count FROM {$contentTable} WHERE category_id = ?";
    $stmt = $pdo->prepare($contentSql);
    $stmt->execute([$id]);
    
    if ($stmt->fetch()['count'] > 0) {
        sendResponse(false, 'لا يمكن حذف الفئة لأنها تحتوي على محتوى', null, 400);
    }

    // حذف الفئة
    $sql = "DELETE FROM {$table} WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id]);

    sendResponse(true, 'تم حذف الفئة بنجاح', ['category_id' => $id]);
}

/**
 * الحصول على اسم جدول الفئات
 */
function getCategoryTable($type) {
    $tables = [
        'news' => 'categories_news',
        'guides' => 'categories_guides',
        'reports' => 'categories_reports'
    ];
    
    return $tables[$type] ?? 'categories_news';
}

/**
 * الحصول على اسم جدول المحتوى
 */
function getContentTable($type) {
    $tables = [
        'news' => 'news',
        'guides' => 'guides',
        'reports' => 'reports'
    ];
    
    return $tables[$type] ?? 'news';
}
