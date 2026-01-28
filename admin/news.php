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
    
    // حذف خبر
    if ($action === 'delete' && isset($_POST['id'])) {
        $id = (int)$_POST['id'];
        
        // أولاً الحصول على اسم الملف المرفق لحذفه
        $query = "SELECT image FROM news WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->execute([$id]);
        $newsItem = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($newsItem && !empty($newsItem['image'])) {
            $imagePath = '../uploads/' . $newsItem['image'];
            if (file_exists($imagePath)) {
                unlink($imagePath);
            }
        }
        
        // حذف السجل من قاعدة البيانات
        $query = "DELETE FROM news WHERE id = ?";
        $stmt = $conn->prepare($query);
        
        if ($stmt->execute([$id])) {
            $message = 'تم حذف الخبر بنجاح';
            $messageType = 'success';
        } else {
            $message = 'حدث خطأ أثناء حذف الخبر';
            $messageType = 'danger';
        }
    }
    
    // تغيير حالة الخبر
    if ($action === 'toggle_status' && isset($_POST['id'])) {
        $id = (int)$_POST['id'];
        $currentStatus = $_POST['current_status'] ?? 'active';
        $newStatus = $currentStatus === 'active' ? 'inactive' : 'active';
        
        $query = "UPDATE news SET status = ? WHERE id = ?";
        $stmt = $conn->prepare($query);
        
        if ($stmt->execute([$newStatus, $id])) {
            $message = 'تم تغيير حالة الخبر بنجاح';
            $messageType = 'success';
        } else {
            $message = 'حدث خطأ أثناء تحديث الحالة';
            $messageType = 'danger';
        }
    }
    
    // حذف جماعي
    if ($action === 'bulk_delete' && isset($_POST['ids'])) {
        $ids = $_POST['ids'];
        if (is_array($ids) && !empty($ids)) {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $query = "DELETE FROM news WHERE id IN ($placeholders)";
            $stmt = $conn->prepare($query);
            
            if ($stmt->execute($ids)) {
                $deletedCount = $stmt->rowCount();
                $message = "تم حذف $deletedCount خبر بنجاح";
                $messageType = 'success';
            } else {
                $message = 'حدث خطأ أثناء حذف الأخبار';
                $messageType = 'danger';
            }
        }
    }
}

// جلب الأخبار مع التصفية والترتيب
$search = $_GET['search'] ?? '';
$status = $_GET['status'] ?? '';
$category = $_GET['category'] ?? '';
$sort = $_GET['sort'] ?? 'newest';

$query = "SELECT n.*, c.name as category_name 
          FROM news n 
          LEFT JOIN categories c ON n.category_id = c.id 
          WHERE 1=1";

$params = [];

if (!empty($search)) {
    $query .= " AND (n.title LIKE ? OR n.summary LIKE ? OR n.content LIKE ?)";
    $searchTerm = "%$search%";
    $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm]);
}

if (!empty($status)) {
    $query .= " AND n.status = ?";
    $params[] = $status;
}

if (!empty($category)) {
    $query .= " AND n.category_id = ?";
    $params[] = $category;
}

// ترتيب النتائج
switch ($sort) {
    case 'oldest':
        $query .= " ORDER BY n.created_at ASC";
        break;
    case 'title':
        $query .= " ORDER BY n.title ASC";
        break;
    case 'views':
        $query .= " ORDER BY n.views DESC";
        break;
    default:
        $query .= " ORDER BY n.created_at DESC";
}

$stmt = $conn->prepare($query);
$stmt->execute($params);
$newsList = $stmt->fetchAll(PDO::FETCH_ASSOC);

// جلب التصنيفات للفلتر
$query = "SELECT * FROM categories WHERE type = 'news' ORDER BY name ASC";
$stmt = $conn->prepare($query);
$stmt->execute();
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// جلب عدد الأخبار لإحصائيات الصفحة
$query = "SELECT COUNT(*) as total FROM news";
$stmt = $conn->prepare($query);
$stmt->execute();
$totalNews = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة الأخبار - أمان اليمن</title>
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
            min-width: 200px;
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
        
        .news-table {
            background: var(--bg-white);
            border-radius: var(--radius-lg);
            overflow: hidden;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--border-color);
        }
        
        .news-row {
            display: flex;
            align-items: center;
            padding: 20px 25px;
            border-bottom: 1px solid var(--border-color);
            transition: all var(--transition-speed) ease;
        }
        
        .news-row:last-child {
            border-bottom: none;
        }
        
        .news-row:hover {
            background: var(--bg-light);
        }
        
        .news-row.selected {
            background: rgba(26, 115, 232, 0.05);
        }
        
        .news-checkbox {
            margin-left: 20px;
        }
        
        .news-checkbox input {
            width: 18px;
            height: 18px;
            cursor: pointer;
        }
        
        .news-image {
            width: 80px;
            height: 60px;
            border-radius: var(--radius-sm);
            object-fit: cover;
            margin-left: 20px;
            background: var(--bg-light);
        }
        
        .news-info {
            flex: 1;
            min-width: 0;
        }
        
        .news-title {
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 5px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        
        .news-meta {
            display: flex;
            gap: 15px;
            font-size: 0.85rem;
            color: var(--text-light);
        }
        
        .news-meta span {
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .news-category {
            padding: 5px 12px;
            background: rgba(15, 76, 129, 0.1);
            color: var(--primary-color);
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            white-space: nowrap;
            margin-right: 15px;
        }
        
        .news-status {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            white-space: nowrap;
        }
        
        .status-active {
            background: rgba(67, 160, 71, 0.1);
            color: var(--success-color);
        }
        
        .status-inactive {
            background: rgba(113, 128, 150, 0.1);
            color: var(--text-light);
        }
        
        .news-actions {
            display: flex;
            gap: 8px;
            margin-right: 20px;
        }
        
        .news-actions a,
        .news-actions button {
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
        
        .header-stats {
            margin-right: auto;
            display: flex;
            gap: 20px;
            font-size: 0.9rem;
            color: var(--text-light);
        }
        
        @media (max-width: 1024px) {
            .page-content {
                padding: 20px;
            }
            
            .news-row {
                flex-wrap: wrap;
            }
            
            .news-category {
                margin-top: 10px;
                order: 5;
            }
            
            .news-status {
                margin-top: 10px;
                order: 6;
            }
            
            .news-actions {
                width: 100%;
                justify-content: flex-end;
                margin-top: 15px;
                order: 7;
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
            <a href="news.php" class="active">
                <i class="fas fa-newspaper"></i>
                <span>إدارة الأخبار</span>
            </a>
            <a href="reports.php">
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
                <h1>إدارة الأخبار</h1>
                <p>إضافة وتعديل وحذف الأخبار والتحذيرات</p>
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
                <h1>جميع الأخبار (<?php echo count($newsList); ?>)</h1>
                <a href="news-add.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i>
                    إضافة خبر جديد
                </a>
            </div>

            <!-- عرض الرسائل -->
            <?php if (!empty($message)): ?>
                <div class="alert alert-<?php echo $messageType; ?>">
                    <i class="fas <?php echo $messageType === 'success' ? 'fa-check-circle' : 'fa-times-circle'; ?>"></i>
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <!-- فلاتر البحث -->
            <div class="filters-section">
                <form method="GET" class="filters-form">
                    <div class="filter-group">
                        <label for="search">البحث</label>
                        <input type="text" id="search" name="search" 
                               placeholder="بحث في العناوين والمحتوى..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    
                    <div class="filter-group">
                        <label for="category">التصنيف</label>
                        <select id="category" name="category">
                            <option value="">جميع التصنيفات</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>" 
                                        <?php echo $category == $cat['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label for="status">الحالة</label>
                        <select id="status" name="status">
                            <option value="">جميع الحالات</option>
                            <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>نشط</option>
                            <option value="inactive" <?php echo $status === 'inactive' ? 'selected' : ''; ?>>غير نشط</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label for="sort">الترتيب</label>
                        <select id="sort" name="sort">
                            <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>الأحدث أولاً</option>
                            <option value="oldest" <?php echo $sort === 'oldest' ? 'selected' : ''; ?>>الأقدم أولاً</option>
                            <option value="title" <?php echo $sort === 'title' ? 'selected' : ''; ?>>حسب العنوان</option>
                            <option value="views" <?php echo $sort === 'views' ? 'selected' : ''; ?>>الأكثر مشاهدة</option>
                        </select>
                    </div>
                    
                    <div class="filter-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i>
                            بحث
                        </button>
                        <a href="news.php" class="btn btn-secondary">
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
                
                <!-- جدول الأخبار -->
                <div class="news-table">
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
                        <div class="news-checkbox">
                            <input type="checkbox" id="selectAll" onchange="toggleSelectAll()">
                        </div>
                        <h3>الأخبار (<?php echo count($newsList); ?>)</h3>
                        <div class="header-stats">
                            <span>نشط: <?php echo count(array_filter($newsList, fn($n) => $n['status'] === 'active')); ?></span>
                            <span>غير نشط: <?php echo count(array_filter($newsList, fn($n) => $n['status'] === 'inactive')); ?></span>
                        </div>
                    </div>
                    
                    <?php if (!empty($newsList)): ?>
                        <?php foreach ($newsList as $news): ?>
                            <div class="news-row" data-id="<?php echo $news['id']; ?>">
                                <div class="news-checkbox">
                                    <input type="checkbox" name="ids[]" value="<?php echo $news['id']; ?>" 
                                           onchange="updateBulkActions()">
                                </div>
                                
                                <?php if (!empty($news['image'])): ?>
                                    <img src="../uploads/<?php echo htmlspecialchars($news['image']); ?>" 
                                         alt="<?php echo htmlspecialchars($news['title']); ?>" 
                                         class="news-image">
                                <?php else: ?>
                                    <div class="news-image" style="display: flex; align-items: center; justify-content: center; background: var(--bg-light);">
                                        <i class="fas fa-image" style="color: var(--text-light);"></i>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="news-info">
                                    <div class="news-title"><?php echo htmlspecialchars($news['title']); ?></div>
                                    <div class="news-meta">
                                        <span><i class="far fa-calendar-alt"></i> <?php echo date('Y/m/d', strtotime($news['created_at'])); ?></span>
                                        <span><i class="far fa-eye"></i> <?php echo number_format($news['views'] ?? 0); ?></span>
                                        <span><i class="far fa-user"></i> <?php echo htmlspecialchars($news['author'] ?? 'المشرف'); ?></span>
                                    </div>
                                </div>
                                
                                <?php if (!empty($news['category_name'])): ?>
                                    <span class="news-category"><?php echo htmlspecialchars($news['category_name']); ?></span>
                                <?php endif; ?>
                                
                                <span class="news-status status-<?php echo $news['status']; ?>">
                                    <?php echo $news['status'] === 'active' ? 'نشط' : 'غير نشط'; ?>
                                </span>
                                
                                <div class="news-actions">
                                    <a href="news-edit.php?id=<?php echo $news['id']; ?>" class="btn-edit" title="تعديل">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <form method="POST" style="display: inline;" onsubmit="return confirm('تغيير حالة الخبر؟')">
                                        <input type="hidden" name="action" value="toggle_status">
                                        <input type="hidden" name="id" value="<?php echo $news['id']; ?>">
                                        <input type="hidden" name="current_status" value="<?php echo $news['status']; ?>">
                                        <button type="submit" class="btn-view" title="<?php echo $news['status'] === 'active' ? 'إلغاء التفعيل' : 'تفعيل'; ?>">
                                            <i class="fas <?php echo $news['status'] === 'active' ? 'fa-eye-slash' : 'fa-eye'; ?>"></i>
                                        </button>
                                    </form>
                                    <form method="POST" style="display: inline;" onsubmit="return confirm('هل أنت متأكد من حذف هذا الخبر؟')">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo $news['id']; ?>">
                                        <button type="submit" class="btn-delete" title="حذف">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-newspaper"></i>
                            <h3>لا توجد أخبار</h3>
                            <p>لم يتم إضافة أي أخبار بعد. ابدأ بإضافة خبر جديد.</p>
                            <a href="news-add.php" class="btn btn-primary" style="margin-top: 20px;">
                                <i class="fas fa-plus"></i>
                                إضافة أول خبر
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </main>

    <script src="../js/admin.js"></script>
    <script>
        function toggleSelectAll() {
            const selectAll = document.getElementById('selectAll');
            const checkboxes = document.querySelectorAll('.news-row input[type="checkbox"]');
            
            checkboxes.forEach(cb => {
                cb.checked = selectAll.checked;
                const row = cb.closest('.news-row');
                if (row) {
                    row.classList.toggle('selected', cb.checked);
                }
            });
            
            updateBulkActions();
        }
        
        function updateBulkActions() {
            const checkboxes = document.querySelectorAll('.news-row input[type="checkbox"]:checked');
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
            
            // تحديث حالة الصفوف
            document.querySelectorAll('.news-row').forEach(row => {
                const checkbox = row.querySelector('input[type="checkbox"]');
                if (checkbox) {
                    row.classList.toggle('selected', checkbox.checked);
                }
            });
        }
        
        function deselectAll() {
            const checkboxes = document.querySelectorAll('.news-row input[type="checkbox"]');
            checkboxes.forEach(cb => {
                cb.checked = false;
                const row = cb.closest('.news-row');
                if (row) {
                    row.classList.remove('selected');
                }
            });
            document.getElementById('selectAll').checked = false;
            updateBulkActions();
        }
        
        function confirmBulkDelete() {
            return confirm('هل أنت متأكد من حذف جميع الأخبار المحددة؟ لا يمكن التراجع عن هذا الإجراء.');
        }
        
        // تحديث حالة الصف عند النقر على مربع الاختيار
        document.querySelectorAll('.news-row input[type="checkbox"]').forEach(cb => {
            cb.addEventListener('change', function() {
                const row = this.closest('.news-row');
                if (row) {
                    row.classList.toggle('selected', this.checked);
                }
            });
        });
    </script>
</body>
</html>
