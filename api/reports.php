<?php
/**
 * واجهة برمجة التطبيقات (API) - نظام البلاغات
 * Yemen Aman Reports API
 * 
 * هذه الوحدة تتعامل مع عمليات البلاغات السيبرانية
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

// تحديد طريقة الطلب
$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? $_GET['action'] : 'list';

// التحقق من المصادقة للعمليات الإدارية
$isAdmin = checkAdminAuth($pdo);

// التوجيه بناءً على الإجراء المطلوب
switch ($method) {
    case 'GET':
        handleGetRequest($pdo, $action, $isAdmin);
        break;
    case 'POST':
        handlePostRequest($pdo, $action, $isAdmin);
        break;
    case 'PUT':
    case 'PATCH':
        handlePutPatchRequest($pdo, $action, $isAdmin);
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
        if ($action === 'stats' && $isAdmin) {
            // إحصائيات البلاغات (لوحة التحكم)
            getReportStats($pdo);
        } elseif ($action === 'types') {
            // أنواع البلاغات المتاحة
            getReportTypes($pdo);
        } elseif ($action === 'view' && isset($_GET['id'])) {
            // عرض بلاغ محدد
            getReportById($pdo, (int)$_GET['id'], $isAdmin);
        } else {
            // قائمة البلاغات
            getReportsList($pdo, $isAdmin);
        }
    } catch (Exception $e) {
        logError("Error in GET reports: " . $e->getMessage());
        sendResponse(false, 'حدث خطأ أثناء جلب البيانات', null, 500);
    }
}

/**
 * معالجة طلبات POST
 */
function handlePostRequest($pdo, $action, $isAdmin) {
    try {
        if ($action === 'create' && !$isAdmin) {
            // إنشاء بلاغ جديد (الجمهور)
            createPublicReport($pdo);
        } elseif ($action === 'respond' && $isAdmin) {
            // الرد على بلاغ
            respondToReport($pdo);
        } else {
            sendResponse(false, 'الإجراء غير مسموح', null, 403);
        }
    } catch (Exception $e) {
        logError("Error in POST reports: " . $e->getMessage());
        sendResponse(false, 'حدث خطأ أثناء معالجة الطلب', null, 500);
    }
}

/**
 * معالجة طلبات PUT/PATCH
 */
function handlePutPatchRequest($pdo, $action, $isAdmin) {
    try {
        if (!$isAdmin) {
            sendResponse(false, 'غير مصرح لك بتنفيذ هذه العملية', null, 403);
        }

        if ($action === 'update' && isset($_GET['id'])) {
            updateReport($pdo, (int)$_GET['id']);
        } elseif ($action === 'status' && isset($_GET['id'])) {
            updateReportStatus($pdo, (int)$_GET['id']);
        } else {
            sendResponse(false, 'الإجراء غير معروف', null, 400);
        }
    } catch (Exception $e) {
        logError("Error in PUT/PATCH reports: " . $e->getMessage());
        sendResponse(false, 'حدث خطأ أثناء تحديث البيانات', null, 500);
    }
}

/**
 * معالجة طلبات DELETE
 */
function handleDeleteRequest($pdo, $action, $isAdmin) {
    try {
        if (!$isAdmin) {
            sendResponse(false, 'غير مصرح لك بتنفيذ هذه العملية', null, 403);
        }

        if ($action === 'delete' && isset($_GET['id'])) {
            deleteReport($pdo, (int)$_GET['id']);
        } else {
            sendResponse(false, 'معرف البلاغ مطلوب', null, 400);
        }
    } catch (Exception $e) {
        logError("Error in DELETE reports: " . $e->getMessage());
        sendResponse(false, 'حدث خطأ أثناء حذف البلاغ', null, 500);
    }
}

/**
 * جلب قائمة البلاغات
 */
function getReportsList($pdo, $isAdmin) {
    $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
    $limit = isset($_GET['limit']) ? min(100, max(1, (int)$_GET['limit'])) : 10;
    $offset = ($page - 1) * $limit;
    
    $whereConditions = [];
    $params = [];

    // تصفية حسب الحالة
    if (isset($_GET['status']) && !empty($_GET['status'])) {
        $whereConditions[] = "status = ?";
        $params[] = $_GET['status'];
    }

    // تصفية حسب النوع
    if (isset($_GET['type']) && !empty($_GET['type'])) {
        $whereConditions[] = "report_type = ?";
        $params[] = $_GET['type'];
    }

    // تصفية حسب التاريخ
    if (isset($_GET['date_from']) && !empty($_GET['date_from'])) {
        $whereConditions[] = "created_at >= ?";
        $params[] = $_GET['date_from'];
    }

    if (isset($_GET['date_to']) && !empty($_GET['date_to'])) {
        $whereConditions[] = "created_at <= ?";
        $params[] = $_GET['date_to'];
    }

    // البحث
    if (isset($_GET['search']) && !empty($_GET['search'])) {
        $whereConditions[] = "(report_number LIKE ? OR description LIKE ?)";
        $params[] = '%' . $_GET['search'] . '%';
        $params[] = '%' . $_GET['search'] . '%';
    }

    // بناء جملة WHERE
    $whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

    // جلب العدد الإجمالي
    $countSql = "SELECT COUNT(*) as total FROM reports {$whereClause}";
    $stmt = $pdo->prepare($countSql);
    $stmt->execute($params);
    $total = $stmt->fetch()['total'];

    // جلب البلاغات
    $sql = "SELECT id, report_number, report_type, status, name, email, 
                   location, created_at, incident_date, priority
            FROM reports 
            {$whereClause} 
            ORDER BY priority DESC, created_at DESC 
            LIMIT ? OFFSET ?";
    
    $params[] = $limit;
    $params[] = $offset;
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $reports = $stmt->fetchAll();

    // تنسيق البيانات للعرض
    $formattedReports = array_map(function($report) {
        return [
            'id' => (int)$report['id'],
            'report_number' => $report['report_number'],
            'report_type' => $report['report_type'],
            'status' => $report['status'],
            'name' => $report['name'] ? maskSensitiveData($report['name']) : null,
            'location' => $report['location'],
            'incident_date' => $report['incident_date'],
            'created_at' => $report['created_at'],
            'priority' => $report['priority']
        ];
    }, $reports);

    sendResponse(true, 'تم جلب البلاغات بنجاح', [
        'reports' => $formattedReports,
        'pagination' => [
            'page' => $page,
            'limit' => $limit,
            'total' => $total,
            'total_pages' => ceil($total / $limit)
        ]
    ]);
}

/**
 * جلب بلاغ محدد
 */
function getReportById($pdo, $id, $isAdmin) {
    $sql = "SELECT * FROM reports WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id]);
    $report = $stmt->fetch();

    if (!$report) {
        sendResponse(false, 'البلاغ غير موجود', null, 404);
    }

    if (!$isAdmin) {
        // للمستخدمين العاديين، عرض بيانات محدودة
        $formattedReport = [
            'id' => (int)$report['id'],
            'report_number' => $report['report_number'],
            'report_type' => $report['report_type'],
            'status' => $report['status'],
            'created_at' => $report['created_at'],
            'updated_at' => $report['updated_at']
        ];
    } {
        // للمسؤولين، عرض جميع البيانات
        $formattedReport = [
            'id' => (int)$report['id'],
            'report_number' => $report['report_number'],
            'report_type' => $report['report_type'],
            'description' => $report['description'],
            'status' => $report['status'],
            'name' => $report['name'],
            'email' => $report['email'] ? maskSensitiveData($report['email']) : null,
            'phone' => $report['phone'] ? maskSensitiveData($report['phone']) : null,
            'location' => $report['location'],
            'incident_date' => $report['incident_date'],
            'is_anonymous' => (bool)$report['is_anonymous'],
            'created_at' => $report['created_at'],
            'updated_at' => $report['updated_at'],
            'admin_response' => $report['admin_response'],
            'admin_id' => $report['admin_id'],
            'priority' => $report['priority']
        ];
    }

    sendResponse(true, 'تم جلب البلاغ بنجاح', ['report' => $formattedReport]);
}

/**
 * إنشاء بلاغ جديد (للجمهور)
 */
function createPublicReport($pdo) {
    // قراءة البيانات المرسلة
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        $input = $_POST;
    }

    // التحقق من البيانات المطلوبة
    $requiredFields = ['report_type', 'description'];
    $missingFields = [];

    foreach ($requiredFields as $field) {
        if (empty($input[$field])) {
            $missingFields[] = $field;
        }
    }

    if (!empty($missingFields)) {
        sendResponse(false, 'البيانات التالية مطلوبة: ' . implode(', ', $missingFields), null, 400);
    }

    // تنظيف وتعقيم البيانات
    $reportType = sanitizeInput($input['report_type']);
    $description = sanitizeInput($input['description']);
    $name = isset($input['name']) ? sanitizeInput($input['name']) : null;
    $email = isset($input['email']) ? sanitizeInput($input['email']) : null;
    $phone = isset($input['phone']) ? sanitizeInput($input['phone']) : null;
    $location = isset($input['location']) ? sanitizeInput($input['location']) : null;
    $incidentDate = isset($input['incident_date']) && !empty($input['incident_date']) 
        ? sanitizeInput($input['incident_date']) 
        : date('Y-m-d');
    $isAnonymous = isset($input['is_anonymous']) && $input['is_anonymous'] == true;

    // التحقق من صحة البريد الإلكتروني
    if ($email && !isValidEmail($email)) {
        sendResponse(false, 'البريد الإلكتروني غير صالح', null, 400);
    }

    // التحقق من صحة رقم الهاتف
    if ($phone && !isValidPhone($phone)) {
        sendResponse(false, 'رقم الهاتف غير صالح', null, 400);
    }

    // التحقق من نوع البلاغ
    $validTypes = getReportTypesList();
    if (!in_array($reportType, $validTypes)) {
        sendResponse(false, 'نوع البلاغ غير صالح', null, 400);
    }

    // تحديد الأولوية بناءً على نوع البلاغ
    $priority = determinePriority($reportType);

    // إنشاء رقم البلاغ الفريد
    $reportNumber = 'REP-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(4)));

    // إعداد الاستعلام
    $sql = "INSERT INTO reports (
        report_number, report_type, description, name, email, phone, 
        location, incident_date, is_anonymous, status, priority, created_at
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?, NOW())";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $reportNumber,
        $reportType,
        $description,
        $isAnonymous ? null : $name,
        $isAnonymous ? null : $email,
        $isAnonymous ? null : $phone,
        $location,
        $incidentDate,
        $isAnonymous,
        $priority
    ]);

    // الحصول على ID البلاغ الجديد
    $reportId = $pdo->lastInsertId();

    // معالجة رفع الملفات إن وجدت
    $uploadedFiles = handleFileUploads($reportNumber);

    // تحديث مسار الملفات في قاعدة البيانات إن وجدت
    if (!empty($uploadedFiles)) {
        $updateSql = "UPDATE reports SET attachments = ? WHERE id = ?";
        $updateStmt = $pdo->prepare($updateSql);
        $updateStmt->execute([json_encode($uploadedFiles), $reportId]);
    }

    sendResponse(true, 'تم إرسال البلاغ بنجاح', [
        'report_id' => (int)$reportId,
        'report_number' => $reportNumber,
        'message' => 'سيتم مراجعة بلاغك خلال 24-48 ساعة'
    ], 201);
}

/**
 * الرد على بلاغ (للمسؤولين)
 */
function respondToReport($pdo) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        sendResponse(false, 'بيانات الطلب غير صالحة', null, 400);
    }

    $reportId = isset($input['report_id']) ? (int)$input['report_id'] : 0;
    $response = isset($input['response']) ? sanitizeInput($input['response']) : '';
    $newStatus = isset($input['status']) ? sanitizeInput($input['status']) : '';

    if (empty($reportId) || empty($response)) {
        sendResponse(false, 'معرف البلاغ والرد مطلوبان', null, 400);
    }

    // التحقق من وجود البلاغ
    $checkSql = "SELECT id, status FROM reports WHERE id = ?";
    $stmt = $pdo->prepare($checkSql);
    $stmt->execute([$reportId]);
    
    if (!$stmt->fetch()) {
        sendResponse(false, 'البلاغ غير موجود', null, 404);
    }

    // التحقق من صحة الحالة
    $validStatuses = ['pending', 'in_progress', 'resolved', 'closed'];
    if (!empty($newStatus) && !in_array($newStatus, $validStatuses)) {
        sendResponse(false, 'حالة البلاغ غير صالحة', null, 400);
    }

    // تحديث البلاغ
    $updateSql = "UPDATE reports SET 
        admin_response = ?, 
        status = COALESCE(?, status),
        admin_id = ?,
        updated_at = NOW()
        WHERE id = ?";
    
    $stmt = $pdo->prepare($updateSql);
    $stmt->execute([$response, $newStatus, $_SESSION['admin_id'], $reportId]);

    sendResponse(true, 'تم الرد على البلاغ بنجاح', [
        'report_id' => $reportId,
        'status' => $newStatus ?: 'in_progress'
    ]);
}

/**
 * تحديث بلاغ
 */
function updateReport($pdo, $id) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        sendResponse(false, 'بيانات الطلب غير صالحة', null, 400);
    }

    // الحقول المسموح بتحديثها
    $allowedFields = ['report_type', 'description', 'name', 'email', 'phone', 'location', 'incident_date', 'priority'];
    $updates = [];
    $params = [];

    foreach ($input as $key => $value) {
        if (in_array($key, $allowedFields)) {
            $updates[] = "{$key} = ?";
            $params[] = sanitizeInput($value);
        }
    }

    if (empty($updates)) {
        sendResponse(false, 'لا توجد بيانات لتحديثها', null, 400);
    }

    $params[] = $id;
    $sql = "UPDATE reports SET " . implode(', ', $updates) . ", updated_at = NOW() WHERE id = ?";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    sendResponse(true, 'تم تحديث البلاغ بنجاح', ['report_id' => $id]);
}

/**
 * تحديث حالة بلاغ
 */
function updateReportStatus($pdo, $id) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input || !isset($input['status'])) {
        sendResponse(false, 'حالة البلاغ مطلوبة', null, 400);
    }

    $newStatus = sanitizeInput($input['status']);
    $validStatuses = ['pending', 'in_progress', 'resolved', 'closed'];

    if (!in_array($newStatus, $validStatuses)) {
        sendResponse(false, 'حالة البلاغ غير صالحة', null, 400);
    }

    $sql = "UPDATE reports SET status = ?, updated_at = NOW() WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$newStatus, $id]);

    sendResponse(true, 'تم تحديث حالة البلاغ بنجاح', [
        'report_id' => $id,
        'status' => $newStatus
    ]);
}

/**
 * حذف بلاغ
 */
function deleteReport($pdo, $id) {
    // التحقق من وجود البلاغ
    $stmt = $pdo->prepare("SELECT id, attachments FROM reports WHERE id = ?");
    $stmt->execute([$id]);
    $report = $stmt->fetch();

    if (!$report) {
        sendResponse(false, 'البلاغ غير موجود', null, 404);
    }

    // حذف الملفات المرفقة إن وجدت
    if ($report['attachments']) {
        $attachments = json_decode($report['attachments'], true);
        if (is_array($attachments)) {
            foreach ($attachments as $file) {
                if (isset($file['path']) && file_exists($file['path'])) {
                    unlink($file['path']);
                }
            }
        }
    }

    // حذف البلاغ
    $stmt = $pdo->prepare("DELETE FROM reports WHERE id = ?");
    $stmt->execute([$id]);

    sendResponse(true, 'تم حذف البلاغ بنجاح', ['report_id' => $id]);
}

/**
 * جلب إحصائيات البلاغات
 */
function getReportStats($pdo) {
    $stats = [];

    // إجمالي البلاغات
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM reports");
    $stats['total_reports'] = (int)$stmt->fetch()['total'];

    // البلاغات حسب الحالة
    $stmt = $pdo->query("SELECT status, COUNT(*) as count FROM reports GROUP BY status");
    $stats['by_status'] = $stmt->fetchAll();

    // البلاغات حسب النوع
    $stmt = $pdo->query("SELECT report_type, COUNT(*) as count FROM reports GROUP BY report_type");
    $stats['by_type'] = $stmt->fetchAll();

    // البلاغات المعلقة
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM reports WHERE status = 'pending'");
    $stats['pending'] = (int)$stmt->fetch()['count'];

    // البلاغات المحلولة
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM reports WHERE status = 'resolved'");
    $stats['resolved'] = (int)$stmt->fetch()['count'];

    // البلاغات الجديدة اليوم
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM reports WHERE DATE(created_at) = CURDATE()");
    $stats['today'] = (int)$stmt->fetch()['count'];

    sendResponse(true, 'تم جلب الإحصائيات بنجاح', ['stats' => $stats]);
}

/**
 * جلب أنواع البلاغات المتاحة
 */
function getReportTypes($pdo) {
    $types = getReportTypesList();
    $typesFormatted = [];

    foreach ($types as $type) {
        $typesFormatted[] = [
            'value' => $type,
            'label' => getReportTypeLabel($type),
            'description' => getReportTypeDescription($type)
        ];
    }

    sendResponse(true, 'تم جلب أنواع البلاغات', ['types' => $typesFormatted]);
}

/**
 * الحصول على قائمة أنواع البلاغات
 */
function getReportTypesList() {
    return [
        'phishing',
        'account_hack',
        'financial_fraud',
        'harmful_content',
        'child_safety',
        'cyberbullying',
        'malware',
        'unauthorized_access',
        'data_breach',
        'general_inquiry'
    ];
}

/**
 * الحصول على وصف نوع البلاغ
 */
function getReportTypeLabel($type) {
    $labels = [
        'phishing' => 'تصيد واحتيال',
        'account_hack' => 'اختراق حسابات',
        'financial_fraud' => 'احتيال مالي',
        'harmful_content' => 'محتوى ضار',
        'child_safety' => 'سلامة الأطفال',
        'cyberbullying' => 'التنمر الإلكتروني',
        'malware' => 'برامج خبيثة',
        'unauthorized_access' => 'وصول غير مصرح به',
        'data_breach' => 'تسريب بيانات',
        'general_inquiry' => 'استفسار عام'
    ];

    return $labels[$type] ?? $type;
}

/**
 * الحصول على وصف تفصيلي لنوع البلاغ
 */
function getReportTypeDescription($type) {
    $descriptions = [
        'phishing' => 'محاولات خداع للحصول على معلوماتك الشخصية أو المالية',
        'account_hack' => 'اختراق أو اختراق محتمل لحساباتك الإلكترونية',
        'financial_fraud' => 'عمليات احتيال مالي أو معاملات مشبوهة',
        'harmful_content' => 'محتوى غير قانوني أو ضار',
        'child_safety' => 'مخاطر تواجه الأطفال على الإنترنت',
        'cyberbullying' => 'تنمر أو مضايقة إلكترونية',
        'malware' => 'إصابة ببرامج خبيثة أو فيروسات',
        'unauthorized_access' => 'وصول غير مصرح به لأنظمة أو شبكات',
        'data_breach' => 'تسريب أو سرقة بيانات شخصية أو حساسة',
        'general_inquiry' => 'استفسارات عامة حول الأمن السيبراني'
    ];

    return $descriptions[$type] ?? '';
}

/**
 * تحديد أولوية البلاغ
 */
function determinePriority($reportType) {
    $highPriority = ['child_safety', 'data_breach', 'financial_fraud'];
    $mediumPriority = ['account_hack', 'unauthorized_access', 'malware'];
    
    if (in_array($reportType, $highPriority)) {
        return 'high';
    } elseif (in_array($reportType, $mediumPriority)) {
        return 'medium';
    }
    
    return 'low';
}

/**
 * معالجة رفع الملفات
 */
function handleFileUploads($reportNumber) {
    $uploadedFiles = [];
    
    if (isset($_FILES['attachments']) && !empty($_FILES['attachments']['name'][0])) {
        $uploadDir = '../uploads/reports/' . $reportNumber . '/';
        
        // إنشاء المجلد إن لم يوجد
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        $files = $_FILES['attachments'];
        $fileCount = count($files['name']);
        $maxFiles = 5;
        $maxSize = 10 * 1024 * 1024; // 10 ميجابايت
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'application/pdf', 'application/msword'];
        
        for ($i = 0; $i < min($fileCount, $maxFiles); $i++) {
            if ($files['error'][$i] === UPLOAD_ERR_OK) {
                $fileName = $files['name'][$i];
                $fileTmpName = $files['tmp_name'][$i];
                $fileSize = $files['size'][$i];
                $fileType = $files['type'][$i];
                
                // التحقق من حجم الملف
                if ($fileSize > $maxSize) {
                    continue;
                }
                
                // التحقق من نوع الملف
                if (!in_array($fileType, $allowedTypes)) {
                    continue;
                }
                
                // إنشاء اسم ملف آمن
                $safeFileName = preg_replace('/[^a-zA-Z0-9._-]/', '_', $fileName);
                $newFileName = time() . '_' . $safeFileName;
                $filePath = $uploadDir . $newFileName;
                
                if (move_uploaded_file($fileTmpName, $filePath)) {
                    $uploadedFiles[] = [
                        'name' => $safeFileName,
                        'path' => $filePath,
                        'size' => $fileSize,
                        'type' => $fileType
                    ];
                }
            }
        }
    }
    
    return $uploadedFiles;
}
