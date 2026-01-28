<?php
/**
 * صفحة إدارة التصنيفات
 * للوحة تحكم أمان اليمن
 */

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
    
    // إضافة تصنيف جديد
    if ($action === 'add') {
        $name = trim($_POST['name'] ?? '');
        $type = $_POST['type'] ?? 'news';
        $description = trim($_POST['description'] ?? '');
        $icon = trim($_POST['icon'] ?? '');
        $status = $_POST['status'] ?? 'active';
        
        if (empty($name)) {
            $message = 'اسم التصنيف مطلوب';
            $messageType = 'danger';
        } else {
            // التحقق من عدم وجود تصنيف بنفس الاسم والنوع
            $query = "SELECT id FROM categories WHERE name = ? AND type = ?";
            $stmt = $conn->prepare($query);
            $stmt->execute([$name, $type]);
            
            if ($stmt->fetch()) {
                $message = 'يوجد تصنيف بنفس الاسم في هذا النوع';
                $messageType = 'danger';
            } else {
                $query = "INSERT INTO categories (name, type, description, icon, status, created_at) 
                          VALUES (?, ?, ?, ?, ?, NOW())";
                $stmt = $conn->prepare($query);
                
                if ($stmt->execute([$name, $type, $description, $icon, $status])) {
                    $message = 'تم إضافة التصنيف بنجاح';
                    $messageType = 'success';
                } else {
                    $message = 'حدث خطأ أثناء إضافة التصنيف';
                    $messageType = 'danger';
                }
            }
        }
    }
    
    // تحديث تصنيف
    if ($action === 'update') {
        $id = (int)$_POST['id'];
        $name = trim($_POST['name'] ?? '');
        $type = $_POST['type'] ?? 'news';
        $description = trim($_POST['description'] ?? '');
        $icon = trim($_POST['icon'] ?? '');
        $status = $_POST['status'] ?? 'active';
        
        if (empty($name)) {
            $message = 'اسم التصنيف مطلوب';
            $messageType = 'danger';
        } else {
            // التحقق من عدم وجود تصنيف آخر بنفس الاسم والنوع
            $query = "SELECT id FROM categories WHERE name = ? AND type = ? AND id != ?";
            $stmt = $conn->prepare($query);
            $stmt->execute([$name, $type, $id]);
            
            if ($stmt->fetch()) {
                $message = 'يوجد تصنيف آخر بنفس الاسم في هذا النوع';
                $messageType = 'danger';
            } else {
                $query = "UPDATE categories SET name = ?, type = ?, description = ?, icon = ?, status = ? WHERE id = ?";
                $stmt = $conn->prepare($query);
                
                if ($stmt->execute([$name, $type, $description, $icon, $status, $id])) {
                    $message = 'تم تحديث التصنيف بنجاح';
                    $messageType = 'success';
                } else {
                    $message = 'حدث خطأ أثناء تحديث التصنيف';
                    $messageType = 'danger';
                }
            }
        }
    }
    
    // حذف تصنيف
    if ($action === 'delete' && isset($_POST['id'])) {
        $id = (int)$_POST['id'];
        
        // التحقق من وجود محتوى مرتبط
        $query = "SELECT COUNT(*) as count FROM news WHERE category_id = ?";
        $stmt = $conn->prepare($query);
        $stmt->execute([$id]);
        $count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        
        if ($count > 0) {
            $message = "لا يمكن حذف هذا التصنيف لأنه مرتبط بـ $count خبر";
            $messageType = 'danger';
        } else {
            $query = "DELETE FROM categories WHERE id = ?";
            $stmt = $conn->prepare($query);
            
            if ($stmt->execute([$id])) {
                $message = 'تم حذف التصنيف بنجاح';
                $messageType = 'success';
            } else {
                $message = 'حدث خطأ أثناء حذف التصنيف';
                $messageType = 'danger';
            }
        }
    }
    
    // تغيير حالة التصنيف
    if ($action === 'toggle_status' && isset($_POST['id'])) {
        $id = (int)$_POST['id'];
        $currentStatus = $_POST['current_status'] ?? 'active';
        $newStatus = $currentStatus === 'active' ? 'inactive' : 'active';
        
        $query = "UPDATE categories SET status = ? WHERE id = ?";
        $stmt = $conn->prepare($query);
        
        if ($stmt->execute([$newStatus, $id])) {
            $message = 'تم تغيير حالة التصنيف بنجاح';
            $messageType = 'success';
        } else {
            $message = 'حدث خطأ أثناء تحديث الحالة';
            $messageType = 'danger';
        }
    }
}

// جلب التصنيفات
$type = $_GET['type'] ?? '';
$status = $_GET['status'] ?? '';

$query = "SELECT c.*, COUNT(n.id) as news_count 
          FROM categories c 
          LEFT JOIN news n ON c.id = n.category_id 
          WHERE 1=1";

$params = [];

if (!empty($type)) {
    $query .= " AND c.type = ?";
    $params[] = $type;
}

if (!empty($status)) {
    $query .= " AND c.status = ?";
    $params[] = $status;
}

$query .= " GROUP BY c.id ORDER BY c.type ASC, c.name ASC";

$stmt = $conn->prepare($query);
$stmt->execute($params);
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// إحصائيات التصنيفات
$stats = [
    'total' => count($categories),
    'active' => count(array_filter($categories, fn($c) => $c['status'] === 'active')),
    'inactive' => count(array_filter($categories, fn($c) => $c['status'] === 'inactive'))
];
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة التصنيفات - أمان اليمن</title>
    <link rel="stylesheet" href="../css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .page-content {
            padding: 30px 40px;
        }
        
        .page-header-section {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }
        
        .page-header-section h1 {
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
        
        .filter-group select:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(15, 76, 129, 0.1);
        }
        
        /* جدول التصنيفات */
        .categories-table {
            background: var(--bg-white);
            border-radius: var(--radius-lg);
            overflow: hidden;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--border-color);
        }
        
        .category-row {
            display: flex;
            align-items: center;
            padding: 20px 25px;
            border-bottom: 1px solid var(--border-color);
            transition: all var(--transition-speed) ease;
        }
        
        .category-row:last-child {
            border-bottom: none;
        }
        
        .category-row:hover {
            background: var(--bg-light);
        }
        
        .category-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: rgba(15, 76, 129, 0.1);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-left: 20px;
            font-size: 1.4rem;
            color: var(--primary-color);
        }
        
        .category-info {
            flex: 1;
            min-width: 0;
        }
        
        .category-name {
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 5px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .category-type {
            font-size: 0.8rem;
            padding: 3px 10px;
            border-radius: 15px;
            background: rgba(26, 115, 232, 0.1);
            color: var(--secondary-color);
            font-weight: 600;
        }
        
        .category-description {
            font-size: 0.9rem;
            color: var(--text-light);
        }
        
        .category-stats {
            display: flex;
            gap: 20px;
            margin-right: 20px;
        }
        
        .category-stat {
            text-align: center;
            padding: 8px 15px;
            background: var(--bg-light);
            border-radius: var(--radius-sm);
        }
        
        .category-stat .value {
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--text-dark);
        }
        
        .category-stat .label {
            font-size: 0.75rem;
            color: var(--text-light);
        }
        
        .category-status {
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            white-space: nowrap;
            margin-right: 15px;
        }
        
        .status-active {
            background: rgba(67, 160, 71, 0.1);
            color: var(--success-color);
        }
        
        .status-inactive {
            background: rgba(113, 128, 150, 0.1);
            color: var(--text-light);
        }
        
        .category-actions {
            display: flex;
            gap: 8px;
            margin-right: 20px;
        }
        
        .category-actions a,
        .category-actions button {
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
        
        .btn-edit {
            background: rgba(251, 140, 0, 0.1);
            color: var(--warning-color);
        }
        
        .btn-edit:hover {
            background: var(--warning-color);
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
        
        /* نافذة إضافة/تعديل التصنيف */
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
            max-width: 600px;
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
        
        .icon-picker {
            display: grid;
            grid-template-columns: repeat(8, 1fr);
            gap: 10px;
            margin-top: 10px;
        }
        
        .icon-option {
            width: 40px;
            height: 40px;
            border: 2px solid var(--border-color);
            border-radius: var(--radius-sm);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 1.2rem;
            color: var(--text-light);
            transition: all var(--transition-speed) ease;
        }
        
        .icon-option:hover {
            border-color: var(--primary-color);
            color: var(--primary-color);
        }
        
        .icon-option.selected {
            border-color: var(--primary-color);
            background: rgba(15, 76, 129, 0.1);
            color: var(--primary-color);
        }
        
        @media (max-width: 1024px) {
            .page-content {
                padding: 20px;
            }
            
            .category-row {
                flex-wrap: wrap;
            }
            
            .category-stats {
                width: 100%;
                margin-top: 10px;
                margin-right: 70px;
                justify-content: flex-start;
            }
            
            .category-status {
                margin-top: 10px;
            }
            
            .category-actions {
                width: 100%;
                justify-content: flex-end;
                margin-top: 15px;
            }
        }
        
        @media (max-width: 768px) {
            .filters-form {
                flex-direction: column;
            }
            
            .filter-group {
                width: 100%;
            }
            
            .page-header-section {
                flex-direction: column;
                gap: 15px;
                align-items: flex-start;
            }
            
            .quick-stats {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .icon-picker {
                grid-template-columns: repeat(5, 1fr);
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
            <a href="reports.php">
                <i class="fas fa-exclamation-triangle"></i>
                <span>البلاغات والاستفسارات</span>
            </a>
            <a href="categories.php" class="active">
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
                <h1>إدارة التصنيفات</h1>
                <p>إنشاء وتعديل تصنيفات الأخبار والمحتوى</p>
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
            <div class="page-header-section">
                <h1>التصنيفات</h1>
                <button class="btn btn-primary" onclick="openAddModal()">
                    <i class="fas fa-plus"></i>
                    إضافة تصنيف جديد
                </button>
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
                <a href="?status=active" class="quick-stat active <?php echo $status === 'active' ? 'active' : ''; ?>">
                    <span class="stat-value"><?php echo $stats['active']; ?></span>
                    <span class="stat-label">نشط</span>
                </a>
                <a href="?status=inactive" class="quick-stat <?php echo $status === 'inactive' ? 'active' : ''; ?>">
                    <span class="stat-value"><?php echo $stats['inactive']; ?></span>
                    <span class="stat-label">غير نشط</span>
                </a>
            </div>

            <!-- فلاتر البحث -->
            <div class="filters-section">
                <form method="GET" class="filters-form">
                    <div class="filter-group">
                        <label for="type">النوع</label>
                        <select id="type" name="type" onchange="this.form.submit()">
                            <option value="">جميع الأنواع</option>
                            <option value="news" <?php echo $type === 'news' ? 'selected' : ''; ?>>أخبار</option>
                            <option value="protection" <?php echo $type === 'protection' ? 'selected' : ''; ?>>حماية</option>
                            <option value="tools" <?php echo $type === 'tools' ? 'selected' : ''; ?>">أدوات</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label for="status">الحالة</label>
                        <select id="status" name="status" onchange="this.form.submit()">
                            <option value="">جميع الحالات</option>
                            <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>نشط</option>
                            <option value="inactive" <?php echo $status === 'inactive' ? 'selected' : ''; ?>>غير نشط</option>
                        </select>
                    </div>
                    
                    <a href="categories.php" class="btn btn-secondary">
                        <i class="fas fa-redo"></i>
                        إعادة تعيين
                    </a>
                </form>
            </div>

            <!-- جدول التصنيفات -->
            <div class="categories-table">
                <!-- رأس الجدول -->
                <div class="table-header">
                    <h3>التصنيفات (<?php echo count($categories); ?>)</h3>
                </div>
                
                <?php if (!empty($categories)): ?>
                    <?php foreach ($categories as $category): ?>
                        <div class="category-row">
                            <div class="category-icon">
                                <i class="fas <?php echo !empty($category['icon']) ? $category['icon'] : 'folder'; ?>"></i>
                            </div>
                            
                            <div class="category-info">
                                <div class="category-name">
                                    <?php echo htmlspecialchars($category['name']); ?>
                                    <span class="category-type">
                                        <?php 
                                            $typeMap = [
                                                'news' => 'أخبار',
                                                'protection' => 'حماية',
                                                'tools' => 'أدوات'
                                            ];
                                            echo $typeMap[$category['type']] ?? $category['type'];
                                        ?>
                                    </span>
                                </div>
                                <?php if (!empty($category['description'])): ?>
                                    <div class="category-description"><?php echo htmlspecialchars($category['description']); ?></div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="category-stats">
                                <div class="category-stat">
                                    <div class="value"><?php echo $category['news_count']; ?></div>
                                    <div class="label">أخبار</div>
                                </div>
                            </div>
                            
                            <span class="category-status status-<?php echo $category['status']; ?>">
                                <?php echo $category['status'] === 'active' ? 'نشط' : 'غير نشط'; ?>
                            </span>
                            
                            <div class="category-actions">
                                <button class="btn-edit" onclick="openEditModal(<?php echo $category['id']; ?>)" title="تعديل">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <form method="POST" style="display: inline;" onsubmit="return confirm('تغيير حالة التصنيف؟')">
                                    <input type="hidden" name="action" value="toggle_status">
                                    <input type="hidden" name="id" value="<?php echo $category['id']; ?>">
                                    <input type="hidden" name="current_status" value="<?php echo $category['status']; ?>">
                                    <button type="submit" class="btn-edit" title="<?php echo $category['status'] === 'active' ? 'تعطيل' : 'تفعيل'; ?>">
                                        <i class="fas <?php echo $category['status'] === 'active' ? 'fa-eye-slash' : 'fa-eye'; ?>"></i>
                                    </button>
                                </form>
                                <form method="POST" style="display: inline;" onsubmit="return confirm('هل أنت متأكد من حذف هذا التصنيف؟')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo $category['id']; ?>">
                                    <button type="submit" class="btn-delete" title="حذف">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-folder-open"></i>
                        <h3>لا توجد تصنيفات</h3>
                        <p>لم يتم إضافة أي تصنيفات بعد. ابدأ بإضافة تصنيف جديد.</p>
                        <button class="btn btn-primary" style="margin-top: 20px;" onclick="openAddModal()">
                            <i class="fas fa-plus"></i>
                            إضافة أول تصنيف
                        </button>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- نافذة إضافة/تعديل التصنيف -->
    <div class="modal-overlay" id="categoryModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="modalTitle">إضافة تصنيف جديد</h2>
                <button class="modal-close" onclick="closeModal()">&times;</button>
            </div>
            <div class="modal-body">
                <form method="POST" id="categoryForm">
                    <input type="hidden" name="action" id="formAction" value="add">
                    <input type="hidden" name="id" id="categoryId" value="">
                    
                    <div class="form-group">
                        <label for="categoryName">اسم التصنيف <span class="required">*</span></label>
                        <input type="text" id="categoryName" name="name" class="form-control" 
                               placeholder="أدخل اسم التصنيف..." required>
                    </div>
                    
                    <div class="form-group">
                        <label for="categoryType">النوع <span class="required">*</span></label>
                        <select id="categoryType" name="type" class="form-control" required>
                            <option value="news">أخبار وتحذيرات</option>
                            <option value="protection">حماية الأجهزة</option>
                            <option value="tools">أدوات التوعية</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="categoryDescription">الوصف</label>
                        <textarea id="categoryDescription" name="description" class="form-control" 
                                  placeholder="وصف مختصر للتصنيف..."
                                  style="min-height: 80px;"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>الأيقونة</label>
                        <div class="icon-picker" id="iconPicker">
                            <?php
                            $icons = ['folder', 'newspaper', 'exclamation-triangle', 'shield-alt', 'lock', 
                                      'mobile-alt', 'laptop', 'user-secret', 'bug', 'virus', 
                                      'file-shield', 'graduation-cap', 'book', 'lightbulb', 'info-circle',
                                      'star', 'certificate', 'medal', 'trophy', 'award'];
                            foreach ($icons as $icon): ?>
                                <div class="icon-option" data-icon="<?php echo $icon; ?>" 
                                     onclick="selectIcon('<?php echo $icon; ?>')">
                                    <i class="fas fa-<?php echo $icon; ?>"></i>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <input type="hidden" name="icon" id="selectedIcon" value="folder">
                    </div>
                    
                    <div class="form-group">
                        <label>الحالة</label>
                        <div class="status-options">
                            <div class="status-option status-active" style="min-width: 120px;">
                                <input type="radio" id="statusActive" name="status" value="active" checked>
                                <label for="statusActive">
                                    <i class="fas fa-check-circle"></i>
                                    <span>نشط</span>
                                </label>
                            </div>
                            <div class="status-option status-inactive" style="min-width: 120px;">
                                <input type="radio" id="statusInactive" name="status" value="inactive">
                                <label for="statusInactive">
                                    <i class="fas fa-eye-slash"></i>
                                    <span>غير نشط</span>
                                </label>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-actions" style="margin-top: 25px; padding-top: 20px; border-top: 1px solid var(--border-color);">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i>
                            حفظ
                        </button>
                        <button type="button" class="btn btn-secondary" onclick="closeModal()">
                            <i class="fas fa-times"></i>
                            إلغاء
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="../js/admin.js"></script>
    <script>
        // تخزين التصنيفات
        const categoriesData = <?php echo json_encode(array_column($categories, null, 'id')); ?>;
        
        function openAddModal() {
            document.getElementById('modalTitle').textContent = 'إضافة تصنيف جديد';
            document.getElementById('formAction').value = 'add';
            document.getElementById('categoryId').value = '';
            document.getElementById('categoryName').value = '';
            document.getElementById('categoryType').value = 'news';
            document.getElementById('categoryDescription').value = '';
            document.getElementById('selectedIcon').value = 'folder';
            
            // إعادة تعيين الأيقونات
            document.querySelectorAll('.icon-option').forEach(opt => {
                opt.classList.remove('selected');
            });
            document.querySelector('.icon-option[data-icon="folder"]').classList.add('selected');
            
            // تعيين الحالة للنشط
            document.getElementById('statusActive').checked = true;
            
            document.getElementById('categoryModal').classList.add('active');
        }
        
        function openEditModal(id) {
            const category = categoriesData[id];
            if (!category) return;
            
            document.getElementById('modalTitle').textContent = 'تعديل التصنيف';
            document.getElementById('formAction').value = 'update';
            document.getElementById('categoryId').value = id;
            document.getElementById('categoryName').value = category.name;
            document.getElementById('categoryType').value = category.type;
            document.getElementById('categoryDescription').value = category.description || '';
            document.getElementById('selectedIcon').value = category.icon || 'folder';
            
            // تحديث الأيقونة المحددة
            document.querySelectorAll('.icon-option').forEach(opt => {
                opt.classList.remove('selected');
            });
            const selectedIcon = document.querySelector(`.icon-option[data-icon="${category.icon || 'folder'}"]`);
            if (selectedIcon) {
                selectedIcon.classList.add('selected');
            }
            
            // تعيين الحالة
            if (category.status === 'inactive') {
                document.getElementById('statusInactive').checked = true;
            } else {
                document.getElementById('statusActive').checked = true;
            }
            
            document.getElementById('categoryModal').classList.add('active');
        }
        
        function closeModal() {
            document.getElementById('categoryModal').classList.remove('active');
        }
        
        function selectIcon(icon) {
            document.getElementById('selectedIcon').value = icon;
            
            document.querySelectorAll('.icon-option').forEach(opt => {
                opt.classList.remove('selected');
            });
            document.querySelector(`.icon-option[data-icon="${icon}"]`).classList.add('selected');
        }
        
        // إغلاق النافذة عند النقر خارجها
        document.getElementById('categoryModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });
        
        // إغلاق النافذة بالمسافة
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeModal();
            }
        });
    </script>
</body>
</html>
