<?php
// بدء الجلسة والتحقق من تسجيل الدخول
session_start();

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

// تضمين ملف الاتصال بقاعدة البيانات
require_once '../config/database.php';

$database = new Database();
$conn = $database->getConnection();

$message = '';
$messageType = '';

// معالجة إجراءات النموذج
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    // تحديث حالة البلاغ
    if ($action === 'update_status') {
        $id = (int)$_POST['id'];
        $newStatus = $_POST['status'];
        $adminResponse = $_POST['admin_response'] ?? '';
        
        $query = "UPDATE reports SET status = ?, admin_response = ?, responded_at = NOW() WHERE id = ?";
        $stmt = $conn->prepare($query);
        
        if ($stmt->execute([$newStatus, $adminResponse, $id])) {
            $message = 'تم تحديث حالة البلاغ بنجاح';
            $messageType = 'success';
        } else {
            $message = 'حدث خطأ أثناء تحديث الحالة';
            $messageType = 'danger';
        }
    }
    
    // حذف بلاغ
    if ($action === 'delete' && isset($_POST['id'])) {
        $id = (int)$_POST['id'];
        
        $query = "DELETE FROM reports WHERE id = ?";
        $stmt = $conn->prepare($query);
        
        if ($stmt->execute([$id])) {
            $message = 'تم حذف البلاغ بنجاح';
            $messageType = 'success';
        } else {
            $message = 'حدث خطأ أثناء حذف البلاغ';
            $messageType = 'danger';
        }
    }
    
    // حذف جماعي
    if ($action === 'bulk_delete' && isset($_POST['ids'])) {
        $ids = $_POST['ids'];
        if (is_array($ids) && !empty($ids)) {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $query = "DELETE FROM reports WHERE id IN ($placeholders)";
            $stmt = $conn->prepare($query);
            
            if ($stmt->execute($ids)) {
                $deletedCount = $stmt->rowCount();
                $message = "تم حذف $deletedCount بلاغ بنجاح";
                $messageType = 'success';
            } else {
                $message = 'حدث خطأ أثناء حذف البلاغات';
                $messageType = 'danger';
            }
        }
    }
}

// إحصائيات البلاغات
$stats = [
    'total' => 0,
    'pending' => 0,
    'in_progress' => 0,
    'resolved' => 0,
    'closed' => 0
];

$query = "SELECT status, COUNT(*) as count FROM reports GROUP BY status";
$stmt = $conn->prepare($query);
$stmt->execute();
$statusCounts = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

foreach ($stats as $key => &$value) {
    if (isset($statusCounts[$key])) {
        $value = $statusCounts[$key];
    }
}
$stats['total'] = array_sum($stats);

// جلب البلاغات مع التصفية
$search = $_GET['search'] ?? '';
$status = $_GET['status'] ?? '';
$type = $_GET['type'] ?? '';
$sort = $_GET['sort'] ?? 'newest';

$query = "SELECT * FROM reports WHERE 1=1";

$params = [];

if (!empty($search)) {
    $query .= " AND (name LIKE ? OR email LIKE ? OR phone LIKE ? OR subject LIKE ? OR message LIKE ?)";
    $searchTerm = "%$search%";
    $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm]);
}

if (!empty($status)) {
    $query .= " AND status = ?";
    $params[] = $status;
}

if (!empty($type)) {
    $query .= " AND type = ?";
    $params[] = $type;
}

// ترتيب النتائج
switch ($sort) {
    case 'oldest':
        $query .= " ORDER BY created_at ASC";
        break;
    case 'priority':
        $query .= " ORDER BY priority DESC, created_at DESC";
        break;
    default:
        $query .= " ORDER BY created_at DESC";
}

$stmt = $conn->prepare($query);
$stmt->execute($params);
$reportsList = $stmt->fetchAll(PDO::FETCH_ASSOC);

// تهيئة الصفحة مع تفاصيل البلاغ
$viewReport = null;
if (isset($_GET['view']) && is_numeric($_GET['view'])) {
    $id = (int)$$_GET['view'];
    $query = "SELECT * FROM reports WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->execute([$id]);
    $viewReport = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>البلاغات والاستفسارات - أمان اليمن</title>
    <link rel="stylesheet" href="../css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .page-content {
            padding: 30px 40px;
        }
        
        .page-title {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }
        
        .page-title h1 {
            font-size: 1.6rem;
            color: var(--primary-color);
            font-weight: 700;
        }
        
        /* إحصائيات سريعة */
        .quick-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-bottom: 25px;
        }
        
        .quick-stat {
            background: var(--bg-white);
            padding: 20px;
            border-radius: var(--radius-md);
            text-align: center;
            cursor: pointer;
            border: 2px solid transparent;
            transition: all var(--transition-speed) ease;
            box-shadow: var(--shadow-sm);
        }
        
        .quick-stat:hover {
            border-color: var(--primary-color);
            transform: translateY(-2px);
        }
        
        .quick-stat.active {
            border-color: var(--primary-color);
            background: rgba(15, 76, 129, 0.05);
        }
        
        .quick-stat .stat-value {
            font-size: 1.8rem;
            font-weight: 700;
            display: block;
        }
        
        .quick-stat .stat-label {
            font-size: 0.85rem;
            color: var(--text-light);
            margin-top: 5px;
        }
        
        .quick-stat.pending .stat-value { color: var(--warning-color); }
        .quick-stat.progress .stat-value { color: var(--secondary-color); }
        .quick-stat.resolved .stat-value { color: var(--success-color); }
        .quick-stat.closed .stat-value { color: var(--text-light); }
        
        /* فلاتر البحث */
        .filters-section {
            background: var(--bg-white);
            padding: 25px;
            border-radius: var(--radius-lg);
            margin-bottom: 25px;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--border-color);
        }
        
        .filters-form {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            align-items: flex-end;
        }
        
        .filter-group {
            flex: 1;
            min-width: 180px;
        }
        
        .filter-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--text-dark);
            font-size: 0.9rem;
        }
        
        .filter-group input,
        .filter-group select {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid var(--border-color);
            border-radius: var(--radius-md);
            font-size: 0.95rem;
            font-family: inherit;
            background: var(--bg-white);
            transition: all var(--transition-speed) ease;
        }
        
        .filter-group input:focus,
        .filter-group select:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(15, 76, 129, 0.1);
        }
        
        .filter-actions {
            display: flex;
            gap: 10px;
        }
        
        /* جدول البلاغات */
        .reports-table {
            background: var(--bg-white);
            border-radius: var(--radius-lg);
            overflow: hidden;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--border-color);
        }
        
        .report-row {
            display: flex;
            align-items: center;
            padding: 20px 25px;
            border-bottom: 1px solid var(--border-color);
            transition: all var(--transition-speed) ease;
            cursor: pointer;
        }
        
        .report-row:last-child {
            border-bottom: none;
        }
        
        .report-row:hover {
            background: var(--bg-light);
        }
        
        .report-row.selected {
            background: rgba(26, 115, 232, 0.05);
        }
        
        .report-row.unread {
            background: rgba(251, 140, 0, 0.03);
        }
        
        .report-checkbox {
            margin-left: 20px;
        }
        
        .report-checkbox input {
            width: 18px;
            height: 18px;
            cursor: pointer;
        }
        
        .report-icon {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-left: 20px;
            font-size: 1.2rem;
        }
        
        .report-icon.report {
            background: rgba(229, 57, 53, 0.1);
            color: var(--danger-color);
        }
        
        .report-icon.inquiry {
            background: rgba(26, 115, 232, 0.1);
            color: var(--secondary-color);
        }
        
        .report-info {
            flex: 1;
            min-width: 0;
        }
        
        .report-header {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 5px;
        }
        
        .report-name {
            font-weight: 600;
            color: var(--text-dark);
        }
        
        .report-subject {
            color: var(--text-light);
            font-size: 0.9rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        
        .report-message {
            color: var(--text-light);
            font-size: 0.85rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            margin-top: 3px;
        }
        
        .report-meta {
            display: flex;
            gap: 15px;
            font-size: 0.85rem;
            color: var(--text-light);
            margin-right: 20px;
            white-space: nowrap;
        }
        
        .report-meta span {
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .report-status {
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            white-space: nowrap;
            margin-right: 15px;
        }
        
        .report-type-badge {
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            white-space: nowrap;
            margin-right: 15px;
        }
        
        .type-report {
            background: rgba(229, 57, 53, 0.1);
            color: var(--danger-color);
        }
        
        .type-inquiry {
            background: rgba(26, 115, 232, 0.1);
            color: var(--secondary-color);
        }
        
        .status-pending {
            background: rgba(251, 140, 0, 0.1);
            color: var(--warning-color);
        }
        
        .status-in_progress {
            background: rgba(26, 115, 232, 0.1);
            color: var(--secondary-color);
        }
        
        .status-resolved {
            background: rgba(67, 160, 71, 0.1);
            color: var(--success-color);
        }
        
        .status-closed {
            background: rgba(113, 128, 150, 0.1);
            color: var(--text-light);
        }
        
        .report-actions {
            display: flex;
            gap: 8px;
            margin-right: 20px;
            opacity: 0;
            transition: opacity var(--transition-speed) ease;
        }
        
        .report-row:hover .report-actions {
            opacity: 1;
        }
        
        .report-actions a,
        .report-actions button {
            padding: 8px 12px;
            border-radius: var(--radius-sm);
            font-size: 0.85rem;
            cursor: pointer;
            transition: all var(--transition-speed) ease;
            border: none;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        
        .btn-view {
            background: rgba(26, 115, 232, 0.1);
            color: var(--secondary-color);
        }
        
        .btn-view:hover {
            background: var(--secondary-color);
            color: white;
        }
        
        .btn-delete {
            background: rgba(229, 57, 53, 0.1);
            color: var(--danger-color);
        }
        
        .btn-delete:hover {
            background: var(--danger-color);
            color: white;
        }
        
        .bulk-actions {
            display: none;
            align-items: center;
            gap: 15px;
            padding: 15px 25px;
            background: rgba(26, 115, 232, 0.05);
            border-bottom: 1px solid var(--border-color);
        }
        
        .bulk-actions.active {
            display: flex;
        }
        
        .selected-count {
            font-weight: 600;
            color: var(--secondary-color);
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: var(--text-light);
        }
        
        .empty-state i {
            font-size: 4rem;
            margin-bottom: 20px;
            opacity: 0.3;
        }
        
        .empty-state h3 {
            font-size: 1.2rem;
            margin-bottom: 10px;
            color: var(--text-dark);
        }
        
        .table-header {
            display: flex;
            align-items: center;
            padding: 20px 25px;
            background: var(--bg-light);
            border-bottom: 2px solid var(--border-color);
        }
        
        .table-header h3 {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--text-dark);
        }
        
        /* نافذة تفاصيل البلاغ */
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 2000;
            align-items: center;
            justify-content: center;
        }
        
        .modal-overlay.active {
            display: flex;
        }
        
        .modal-content {
            background: var(--bg-white);
            border-radius: var(--radius-lg);
            width: 90%;
            max-width: 700px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: var(--shadow-lg);
        }
        
        .modal-header {
            padding: 25px;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            background: var(--bg-white);
            z-index: 1;
        }
        
        .modal-header h2 {
            font-size: 1.3rem;
            color: var(--text-dark);
        }
        
        .modal-close {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--text-light);
            padding: 5px;
            transition: color var(--transition-speed) ease;
        }
        
        .modal-close:hover {
            color: var(--danger-color);
        }
        
        .modal-body {
            padding: 25px;
        }
        
        .report-detail-section {
            margin-bottom: 25px;
        }
        
        .report-detail-section h4 {
            font-size: 1rem;
            color: var(--primary-color);
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .report-detail-section p {
            color: var(--text-dark);
            line-height: 1.8;
            padding: 15px;
            background: var(--bg-light);
            border-radius: var(--radius-md);
        }
        
        .detail-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .detail-item {
            padding: 15px;
            background: var(--bg-light);
            border-radius: var(--radius-md);
        }
        
        .detail-item .label {
            font-size: 0.85rem;
            color: var(--text-light);
            margin-bottom: 5px;
        }
        
        .detail-item .value {
            font-weight: 600;
            color: var(--text-dark);
        }
        
        .response-form {
            background: var(--bg-light);
            padding: 20px;
            border-radius: var(--radius-md);
            margin-top: 20px;
        }
        
        .response-form textarea {
            width: 100%;
            min-height: 100px;
            padding: 15px;
            border: 1px solid var(--border-color);
            border-radius: var(--radius-md);
            font-family: inherit;
            font-size: 0.95rem;
            resize: vertical;
            margin-bottom: 15px;
        }
        
        .response-form textarea:focus {
            outline: none;
            border-color: var(--primary-color);
        }
        
        .response-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        @media (max-width: 1024px) {
            .page-content {
                padding: 20px;
            }
            
            .report-row {
                flex-wrap: wrap;
            }
            
            .report-meta {
                width: 100%;
                margin-top: 10px;
                margin-right: 0;
                padding-right: 65px;
            }
            
            .report-status,
            .report-type-badge {
                margin-top: 10px;
            }
            
            .report-actions {
                width: 100%;
                justify-content: flex-end;
                margin-top: 15px;
                opacity: 1;
            }
        }
        
        @media (max-width: 768px) {
            .filters-form {
                flex-direction: column;
            }
            
            .filter-group {
                width: 100%;
            }
            
            .filter-actions {
                width: 100%;
            }
            
            .filter-actions button {
                flex: 1;
            }
            
            .page-title {
                flex-direction: column;
                gap: 15px;
                align-items: flex-start;
            }
            
            .quick-stats {
                grid-template-columns: repeat(2, 1fr);
            }
        }
    </style>
</head>
<body>
    <!-- القائمة الجانبية -->
    <aside class="sidebar">
        <div class="sidebar-header">
            <div class="logo">
                <i class="fas fa-shield-alt"></i>
                <span>أمان اليمن</span>
            </div>
            <p class="subtitle">لوحة التحكم</p>
        </div>
        
        <nav class="sidebar-nav">
            <a href="index.php">
                <i class="fas fa-home"></i>
                <span>الرئيسية</span>
            </a>
            <a href="news.php">
                <i class="fas fa-newspaper"></i>
                <span>إدارة الأخبار</span>
            </a>
            <a href="reports.php" class="active">
                <i class="fas fa-exclamation-triangle"></i>
                <span>البلاغات والاستفسارات</span>
            </a>
            <a href="categories.php">
                <i class="fas fa-list"></i>
                <span>التصنيفات</span>
            </a>
            <a href="settings.php">
                <i class="fas fa-cog"></i>
                <span>الإعدادات</span>
            </a>
        </nav>
        
        <div class="sidebar-footer">
            <a href="logout.php" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i>
                <span>تسجيل الخروج</span>
            </a>
        </div>
    </aside>

    <!-- المحتوى الرئيسي -->
    <main class="main-content">
        <!-- رأس الصفحة -->
        <header class="page-header">
            <div class="header-title">
                <h1>البلاغات والاستفسارات</h1>
                <p>استقبال ومعالجة بلاغات المستخدمين واستفساراتهم</p>
            </div>
            <div class="header-actions">
                <div class="admin-info">
                    <span class="admin-name"><?php echo htmlspecialchars($_SESSION['admin_username']); ?></span>
                    <i class="fas fa-user-circle"></i>
                </div>
            </div>
        </header>

        <!-- محتوى الصفحة -->
        <div class="page-content">
            <!-- عنوان الصفحة -->
            <div class="page-title">
                <h1>البلاغات والاستفسارات</h1>
            </div>

            <!-- عرض الرسائل -->
            <?php if (!empty($message)): ?>
                <div class="alert alert-<?php echo $messageType; ?>">
                    <i class="fas <?php echo $messageType === 'success' ? 'fa-check-circle' : 'fa-times-circle'; ?>"></i>
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <!-- إحصائيات سريعة -->
            <div class="quick-stats">
                <a href="?status=" class="quick-stat <?php echo empty($status) ? 'active' : ''; ?>">
                    <span class="stat-value"><?php echo $stats['total']; ?></span>
                    <span class="stat-label">الكل</span>
                </a>
                <a href="?status=pending" class="quick-stat pending <?php echo $status === 'pending' ? 'active' : ''; ?>">
                    <span class="stat-value"><?php echo $stats['pending']; ?></span>
                    <span class="stat-label">معلق</span>
                </a>
                <a href="?status=in_progress" class="quick-stat progress <?php echo $status === 'in_progress' ? 'active' : ''; ?>">
                    <span class="stat-value"><?php echo $stats['in_progress']; ?></span>
                    <span class="stat-label">قيد المعالجة</span>
                </a>
                <a href="?status=resolved" class="quick-stat resolved <?php echo $status === 'resolved' ? 'active' : ''; ?>">
                    <span class="stat-value"><?php echo $stats['resolved']; ?></span>
                    <span class="stat-label">تم الحل</span>
                </a>
                <a href="?status=closed" class="quick-stat closed <?php echo $status === 'closed' ? 'active' : ''; ?>">
                    <span class="stat-value"><?php echo $stats['closed']; ?></span>
                    <span class="stat-label">مغلق</span>
                </a>
            </div>

            <!-- فلاتر البحث -->
            <div class="filters-section">
                <form method="GET" class="filters-form">
                    <div class="filter-group">
                        <label for="search">البحث</label>
                        <input type="text" id="search" name="search" 
                               placeholder="بحث بالاسم، البريد، الهاتف، الموضوع..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    
                    <div class="filter-group">
                        <label for="type">النوع</label>
                        <select id="type" name="type">
                            <option value="">الكل</option>
                            <option value="report" <?php echo $type === 'report' ? 'selected' : ''; ?>>بلاغات</option>
                            <option value="inquiry" <?php echo $type === 'inquiry' ? 'selected' : ''; ?>>استفسارات</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label for="sort">الترتيب</label>
                        <select id="sort" name="sort">
                            <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>الأحدث أولاً</option>
                            <option value="oldest" <?php echo $sort === 'oldest' ? 'selected' : ''; ?>>الأقدم أولاً</option>
                            <option value="priority" <?php echo $sort === 'priority' ? 'selected' : ''; ?>>الأولوية</option>
                        </select>
                    </div>
                    
                    <div class="filter-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i>
                            بحث
                        </button>
                        <a href="reports.php" class="btn btn-secondary">
                            <i class="fas fa-redo"></i>
                            إعادة تعيين
                        </a>
                    </div>
                </form>
            </div>

            <!-- نموذج الحذف الجماعي -->
            <form method="POST" id="bulkDeleteForm">
                <input type="hidden" name="action" value="bulk_delete">
                <input type="hidden" name="ids" id="selectedIds">
                
                <!-- جدول البلاغات -->
                <div class="reports-table">
                    <!-- الإجراءات الجماعية -->
                    <div class="bulk-actions" id="bulkActions">
                        <span class="selected-count">تم تحديد <span id="selectedCount">0</span> عنصر</span>
                        <button type="submit" class="btn btn-danger" onclick="return confirmBulkDelete()">
                            <i class="fas fa-trash"></i>
                            حذف المحدد
                        </button>
                        <button type="button" class="btn btn-secondary" onclick="deselectAll()">
                            <i class="fas fa-times"></i>
                            إلغاء التحديد
                        </button>
                    </div>
                    
                    <!-- رأس الجدول -->
                    <div class="table-header">
                        <div class="report-checkbox">
                            <input type="checkbox" id="selectAll" onchange="toggleSelectAll()">
                        </div>
                        <h3>البلاغات والاستفسارات (<?php echo count($reportsList); ?>)</h3>
                    </div>
                    
                    <?php if (!empty($reportsList)): ?>
                        <?php foreach ($reportsList as $report): ?>
                            <div class="report-row <?php echo $report['status'] === 'pending' ? 'unread' : ''; ?>" 
                                 data-id="<?php echo $report['id']; ?>"
                                 onclick="openReportModal(<?php echo $report['id']; ?>)">
                                <div class="report-checkbox" onclick="event.stopPropagation()">
                                    <input type="checkbox" name="ids[]" value="<?php echo $report['id']; ?>" 
                                           onchange="updateBulkActions()">
                                </div>
                                
                                <div class="report-icon <?php echo $report['type']; ?>">
                                    <i class="fas fa-<?php echo $report['type'] === 'report' ? 'exclamation-circle' : 'question-circle'; ?>"></i>
                                </div>
                                
                                <div class="report-info">
                                    <div class="report-header">
                                        <span class="report-name"><?php echo htmlspecialchars($report['name']); ?></span>
                                    </div>
                                    <div class="report-subject"><?php echo htmlspecialchars($report['subject']); ?></div>
                                    <div class="report-message"><?php echo htmlspecialchars(mb_substr($report['message'], 0, 100, 'UTF-8') . '...'); ?></div>
                                </div>
                                
                                <div class="report-meta">
                                    <span><i class="far fa-calendar-alt"></i> <?php echo date('Y/m/d', strtotime($report['created_at'])); ?></span>
                                    <?php if (!empty($report['phone'])): ?>
                                        <span><i class="fas fa-phone"></i> <?php echo htmlspecialchars($report['phone']); ?></span>
                                    <?php endif; ?>
                                </div>
                                
                                <span class="report-type-badge type-<?php echo $report['type']; ?>">
                                    <?php echo $report['type'] === 'report' ? 'بلاغ' : 'استفسار'; ?>
                                </span>
                                
                                <span class="report-status status-<?php echo $report['status']; ?>">
                                    <?php 
                                        $statusMap = [
                                            'pending' => 'معلق',
                                            'in_progress' => 'قيد المعالجة',
                                            'resolved' => 'تم الحل',
                                            'closed' => 'مغلق'
                                        ];
                                        echo $statusMap[$report['status']] ?? $report['status'];
                                    ?>
                                </span>
                                
                                <div class="report-actions" onclick="event.stopPropagation()">
                                    <form method="POST" style="display: inline;" onsubmit="return confirm('هل أنت متأكد من حذف هذا البلاغ؟')">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo $report['id']; ?>">
                                        <button type="submit" class="btn-delete" title="حذف">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-inbox"></i>
                            <h3>لا توجد بلاغات</h3>
                            <p>لم يتم استلام أي بلاغات أو استفسارات حتى الآن.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </main>

    <!-- نافذة تفاصيل البلاغ -->
    <div class="modal-overlay" id="reportModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>تفاصيل البلاغ</h2>
                <button class="modal-close" onclick="closeReportModal()">&times;</button>
            </div>
            <div class="modal-body" id="reportModalBody">
                <!-- سيتم ملؤها بواسطة JavaScript -->
            </div>
        </div>
    </div>

    <script src="../js/admin.js"></script>
    <script>
        // تخزين البلاغات للاستخدام في النافذة المنبثقة
        const reportsData = <?php echo json_encode(array_column($reportsList, null, 'id')); ?>;
        
        function toggleSelectAll() {
            const selectAll = document.getElementById('selectAll');
            const checkboxes = document.querySelectorAll('.report-row input[type="checkbox"]');
            
            checkboxes.forEach(cb => {
                cb.checked = selectAll.checked;
                const row = cb.closest('.report-row');
                if (row) {
                    row.classList.toggle('selected', cb.checked);
                }
            });
            
            updateBulkActions();
        }
        
        function updateBulkActions() {
            const checkboxes = document.querySelectorAll('.report-row input[type="checkbox"]:checked');
            const count = checkboxes.length;
            const bulkActions = document.getElementById('bulkActions');
            const selectedCount = document.getElementById('selectedCount');
            const selectedIds = document.getElementById('selectedIds');
            
            selectedCount.textContent = count;
            
            const ids = [];
            checkboxes.forEach(cb => ids.push(cb.value));
            selectedIds.value = ids.join(',');
            
            if (count > 0) {
                bulkActions.classList.add('active');
            } else {
                bulkActions.classList.remove('active');
            }
        }
        
        function deselectAll() {
            const checkboxes = document.querySelectorAll('.report-row input[type="checkbox"]');
            checkboxes.forEach(cb => {
                cb.checked = false;
                const row = cb.closest('.report-row');
                if (row) {
                    row.classList.remove('selected');
                }
            });
            document.getElementById('selectAll').checked = false;
            updateBulkActions();
        }
        
        function confirmBulkDelete() {
            return confirm('هل أنت متأكد من حذف جميع البلاغات المحددة؟ لا يمكن التراجع عن هذا الإجراء.');
        }
        
        function openReportModal(reportId) {
            const report = reportsData[reportId];
            if (!report) return;
            
            const modal = document.getElementById('reportModal');
            const modalBody = document.getElementById('reportModalBody');
            
            const statusMap = {
                'pending': 'معلق',
                'in_progress': 'قيد المعالجة',
                'resolved': 'تم الحل',
                'closed': 'مغلق'
            };
            
            const statusClass = 'status-' + report.status;
            const statusText = statusMap[report.status] || report.status;
            
            const typeIcon = report.type === 'report' ? 'exclamation-circle' : 'question-circle';
            const typeText = report.type === 'report' ? 'بلاغ' : 'استفسار';
            
            modalBody.innerHTML = `
                <div class="detail-grid">
                    <div class="detail-item">
                        <div class="label">الاسم</div>
                        <div class="value">${escapeHtml(report.name)}</div>
                    </div>
                    <div class="detail-item">
                        <div class="label">البريد الإلكتروني</div>
                        <div class="value">${report.email ? escapeHtml(report.email) : 'غير محدد'}</div>
                    </div>
                    <div class="detail-item">
                        <div class="label">الهاتف</div>
                        <div class="value">${report.phone ? escapeHtml(report.phone) : 'غير محدد'}</div>
                    </div>
                    <div class="detail-item">
                        <div class="label">النوع</div>
                        <div class="value">${typeText}</div>
                    </div>
                    <div class="detail-item">
                        <div class="label">الحالة</div>
                        <div class="value"><span class="report-status ${statusClass}">${statusText}</span></div>
                    </div>
                    <div class="detail-item">
                        <div class="label">تاريخ الإرسال</div>
                        <div class="value">${formatDate(report.created_at)}</div>
                    </div>
                </div>
                
                <div class="report-detail-section">
                    <h4><i class="fas fa-tag"></i> الموضوع</h4>
                    <p>${escapeHtml(report.subject)}</p>
                </div>
                
                <div class="report-detail-section">
                    <h4><i class="fas fa-align-right"></i> الرسالة</h4>
                    <p>${escapeHtml(report.message)}</p>
                </div>
                
                ${report.admin_response ? `
                    <div class="report-detail-section">
                        <h4><i class="fas fa-reply"></i> الرد المقدم</h4>
                        <p>${escapeHtml(report.admin_response)}</p>
                        <small style="color: var(--text-light); margin-top: 10px; display: block;">
                            <i class="far fa-clock"></i> ${formatDate(report.responded_at)}
                        </small>
                    </div>
                ` : ''}
                
                <form method="POST" class="response-form">
                    <input type="hidden" name="action" value="update_status">
                    <input type="hidden" name="id" value="${report.id}">
                    
                    <div class="form-group">
                        <label for="status_${report.id}">تغيير الحالة</label>
                        <select id="status_${report.id}" name="status" class="form-control" onchange="toggleResponseField(this)">
                            <option value="pending" ${report.status === 'pending' ? 'selected' : ''}>معلق</option>
                            <option value="in_progress" ${report.status === 'in_progress' ? 'selected' : ''}>قيد المعالجة</option>
                            <option value="resolved" ${report.status === 'resolved' ? 'selected' : ''}>تم الحل</option>
                            <option value="closed" ${report.status === 'closed' ? 'selected' : ''}>مغلق</option>
                        </select>
                    </div>
                    
                    <div class="form-group" id="responseGroup_${report.id}" style="${report.status === 'pending' ? '' : 'display: none;'}">
                        <label for="response_${report.id}">الرد على البلاغ</label>
                        <textarea id="response_${report.id}" name="admin_response" placeholder="أدخل ردك هنا...">${report.admin_response ? escapeHtml(report.admin_response) : ''}</textarea>
                    </div>
                    
                    <div class="response-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i>
                            حفظ التغييرات
                        </button>
                        <button type="button" class="btn btn-secondary" onclick="closeReportModal()">
                            <i class="fas fa-times"></i>
                            إلغاء
                        </button>
                    </div>
                </form>
            `;
            
            modal.classList.add('active');
        }
        
        function closeReportModal() {
            const modal = document.getElementById('reportModal');
            modal.classList.remove('active');
        }
        
        function toggleResponseField(select) {
            const reportId = select.id.split('_')[1];
            const responseGroup = document.getElementById('responseGroup_' + reportId);
            const selectedValue = select.value;
            
            // إظهار حقل الرد إذا تم تغيير الحالة
            if (selectedValue === 'resolved' || selectedValue === 'in_progress' || selectedValue === 'closed') {
                responseGroup.style.display = 'block';
            } else {
                responseGroup.style.display = 'none';
            }
        }
        
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
        
        function formatDate(dateString) {
            const options = { 
                year: 'numeric', 
                month: '2-digit', 
                day: '2-digit',
                hour: '2-digit',
                minute: '2-digit'
            };
            return new Date(dateString).toLocaleDateString('ar-SA', options);
        }
        
        // إغلاق النافذة عند النقر خارجها
        document.getElementById('reportModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeReportModal();
            }
        });
        
        // إغلاق النافذة بالمسافة
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeReportModal();
            }
        });
    </script>
</body>
</html>
