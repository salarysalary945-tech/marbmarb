<?php
/**
 * واجهة برمجة التطبيقات (API) - إدارة الأخبار
 * Yemen Aman News API
 */

require_once '../config/database.php';

// تعيين نوع الاستجابة
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

// التحقق من المصادقة
function checkAuth($pdo) {
    $headers = getallheaders();
    $token = isset($headers['Authorization']) ? str_replace('Bearer ', '', $headers['Authorization']) : (isset($_COOKIE['admin_token']) ? $_COOKIE['admin_token'] : '');
    
    if (empty($token)) {
        jsonResponse(false, 'غير مصرح لك بالوصول', null, 401);
    }
    
    // التحقق من صلاحية التوكن
    $sql = "SELECT * FROM admin_users WHERE remember_token = ? AND is_active = 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$token]);
    $user = $stmt->fetch();
    
    if (!$user) {
        jsonResponse(false, 'جلسة المستخدم منتهية', null, 401);
    }
    
    return $user;
}

// معالجة طلب OPTIONS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// تحديد طريقة الطلب
$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? $_GET['action'] : '';

// دالة معالجة الطلب
function handleRequest($pdo, $method, $action) {
    switch ($method) {
        case 'GET':
            return getNews($pdo, $action);
        case 'POST':
            return createNews($pdo);
        case 'PUT':
            return updateNews($pdo);
        case 'DELETE':
            return deleteNews($pdo);
        default:
            jsonResponse(false, 'طريقة الطلب غير مدعومة', null, 405);
    }
}

// دالة لجلب الأخبار
function getNews($pdo, $action) {
    try {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : null;
        $category = isset($_GET['category']) ? $_GET['category'] : null;
        $limit = isset($_GET['limit']) ? min(50, max(1, (int)$_GET['limit'])) : 10;
        $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
        $offset = ($page - 1) * $limit;
        
        // جلب خبر واحد إذا تم تحديد ID
        if ($id) {
            $stmt = $pdo->prepare("SELECT * FROM news WHERE id = ? AND is_published = 1");
            $stmt->execute([$id]);
            $news = $stmt->fetch();
            
            if (!$news) {
                jsonResponse(false, 'الخبر غير موجود', null, 404);
            }
            
            jsonResponse(true, 'تم جلب الخبر', $news);
        }
        
        // بناء الاستعلام
        $sql = "SELECT * FROM news WHERE is_published = 1";
        $params = [];
        
        if ($category) {
            $sql .= " AND category = ?";
            $params[] = $category;
        }
        
        // جلب العدد الإجمالي
        $countSql = "SELECT COUNT(*) as total FROM news WHERE is_published = 1";
        if ($category) {
            $countSql .= " AND category = ?";
        }
        $stmt = $pdo->prepare($countSql);
        $stmt->execute($params);
        $total = $stmt->fetch()['total'];
        
        // إضافة الترتيب والحد
        $sql .= " ORDER BY created_at DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $news = $stmt->fetchAll();
        
        jsonResponse(true, 'تم جلب الأخبار بنجاح', [
            'news' => $news,
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total' => $total,
                'total_pages' => ceil($total / $limit)
            ]
        ]);
        
    } catch (Exception $e) {
        logError("Error fetching news: " . $e->getMessage());
        jsonResponse(false, 'حدث خطأ أثناء جلب الأخبار', null, 500);
    }
}

// دالة لإنشاء خبر جديد
function createNews($pdo) {
    // التحقق من المصادقة
    checkAuth($pdo);
    
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input) {
            $input = $_POST;
        }
        
        // التحقق من البيانات المطلوبة
        if (empty($input['title']) || empty($input['content'])) {
            jsonResponse(false, 'عنوان الخبر والمحتوى مطلوبان', null, 400);
        }
        
        // تنظيف البيانات
        $title = sanitizeInput($input['title']);
        $content = sanitizeInput($input['content']);
        $category = isset($input['category']) ? sanitizeInput($input['category']) : 'general';
        $isPublished = isset($input['is_published']) && $input['is_published'] == true;
        $imageUrl = isset($input['image']) ? sanitizeInput($input['image']) : null;
        
        $sql = "INSERT INTO news (title, content, category, image, is_published, created_at) 
                VALUES (?, ?, ?, ?, ?, NOW())";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$title, $content, $category, $imageUrl, $isPublished]);
        
        $newsId = $pdo->lastInsertId();
        
        jsonResponse(true, 'تم إضافة الخبر بنجاح', [
            'news_id' => $newsId,
            'title' => $title
        ], 201);
        
    } catch (Exception $e) {
        logError("Error creating news: " . $e->getMessage());
        jsonResponse(false, 'حدث خطأ أثناء إضافة الخبر', null, 500);
    }
}

// دالة لتحديث خبر
function updateNews($pdo) {
    // التحقق من المصادقة
    checkAuth($pdo);
    
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        $id = isset($input['id']) ? (int)$input['id'] : null;
        
        if (!$id) {
            jsonResponse(false, 'معرف الخبر مطلوب', null, 400);
        }
        
        // التحقق من وجود الخبر
        $stmt = $pdo->prepare("SELECT id FROM news WHERE id = ?");
        $stmt->execute([$id]);
        if (!$stmt->fetch()) {
            jsonResponse(false, 'الخبر غير موجود', null, 404);
        }
        
        // تحديث الحقول المتاحة
        $updates = [];
        $params = [];
        
        $allowedFields = ['title', 'content', 'category', 'image', 'is_published'];
        
        foreach ($allowedFields as $field) {
            if (isset($input[$field])) {
                $updates[] = "$field = ?";
                $params[] = $field === 'is_published' ? (bool)$input[$field] : sanitizeInput($input[$field]);
            }
        }
        
        if (empty($updates)) {
            jsonResponse(false, 'لا توجد بيانات لتحديثها', null, 400);
        }
        
        $params[] = $id;
        $sql = "UPDATE news SET " . implode(', ', $updates) . " WHERE id = ?";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        
        jsonResponse(true, 'تم تحديث الخبر بنجاح', ['id' => $id]);
        
    } catch (Exception $e) {
        logError("Error updating news: " . $e->getMessage());
        jsonResponse(false, 'حدث خطأ أثناء تحديث الخبر', null, 500);
    }
}

// دالة لحذف خبر
function deleteNews($pdo) {
    // التحقق من المصادقة
    checkAuth($pdo);
    
    try {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : null;
        
        if (!$id) {
            jsonResponse(false, 'معرف الخبر مطلوب', null, 400);
        }
        
        // التحقق من وجود الخبر
        $stmt = $pdo->prepare("SELECT id FROM news WHERE id = ?");
        $stmt->execute([$id]);
        if (!$stmt->fetch()) {
            jsonResponse(false, 'الخبر غير موجود', null, 404);
        }
        
        // حذف الخبر
        $stmt = $pdo->prepare("DELETE FROM news WHERE id = ?");
        $stmt->execute([$id]);
        
        jsonResponse(true, 'تم حذف الخبر بنجاح');
        
    } catch (Exception $e) {
        logError("Error deleting news: " . $e->getMessage());
        jsonResponse(false, 'حدث خطأ أثناء حذف الخبر', null, 500);
    }
}

// تنفيذ الطلب
handleRequest($pdo, $method, $action);
