<?php
// بدء الجلسة والتحقق من تسجيل الدخول
session_start();

// التحقق من أن المستخدم مسجل الدخول
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

// تضمين ملف الاتصال بقاعدة البيانات
require_once '../config/database.php';

// إنشاء الاتصال بقاعدة البيانات
$database = new Database();
$conn = $database->getConnection();

// التحقق من نجاح الاتصال
$stats = [
    'total_reports' => 0,
    'new_reports' => 0,
    'total_news' => 0,
    'pending_reports' => 0
];

if ($conn) {
    // جلب عدد البلاغات الكلي
    $query = "SELECT COUNT(*) as total FROM reports";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats['total_reports'] = $result['total'];

    // جلب عدد البلاغات الجديدة (الحالة معلقة)
    $query = "SELECT COUNT(*) as new FROM reports WHERE status = 'pending'";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats['new_reports'] = $result['new'];
    $stats['pending_reports'] = $result['new'];

    // جلب عدد الأخبار
    $query = "SELECT COUNT(*) as total FROM news";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats['total_news'] = $result['total'];

    // جلب آخر 5 بلاغات
    $query = "SELECT * FROM reports ORDER BY created_at DESC LIMIT 5";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $recent_reports = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // جلب آخر 5 أخبار
    $query = "SELECT * FROM news ORDER BY created_at DESC LIMIT 5";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $recent_news = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة التحكم - أمان اليمن</title>
    <link rel="stylesheet" href="../css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
            <a href="index.php" class="active">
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
                <h1>لوحة التحكم</h1>
                <p>مرحباً بك في نظام إدارة أمان اليمن</p>
            </div>
            <div class="header-actions">
                <div class="admin-info">
                    <span class="admin-name"><?php echo htmlspecialchars($_SESSION['admin_username']); ?></span>
                    <i class="fas fa-user-circle"></i>
                </div>
            </div>
        </header>

        <!-- إحصائيات الموقع -->
        <section class="stats-section">
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon reports-icon">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['total_reports']; ?></h3>
                        <p>إجمالي البلاغات</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon new-icon">
                        <i class="fas fa-bell"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['new_reports']; ?></h3>
                        <p>بلاغات جديدة</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon news-icon">
                        <i class="fas fa-newspaper"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['total_news']; ?></h3>
                        <p>عدد الأخبار</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon pending-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['pending_reports']; ?></h3>
                        <p>قيد المعالجة</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- قسم الإجراءات السريعة -->
        <section class="quick-actions">
            <h2>الإجراءات السريعة</h2>
            <div class="actions-grid">
                <a href="news-add.php" class="action-card">
                    <i class="fas fa-plus-circle"></i>
                    <span>إضافة خبر جديد</span>
                </a>
                <a href="reports.php?status=pending" class="action-card">
                    <i class="fas fa-eye"></i>
                    <span>مراجعة البلاغات الجديدة</span>
                </a>
                <a href="reports.php" class="action-card">
                    <i class="fas fa-list"></i>
                    <span>جميع البلاغات</span>
                </a>
                <a href="settings.php" class="action-card">
                    <i class="fas fa-sliders-h"></i>
                    <span>إعدادات الموقع</span>
                </a>
            </div>
        </section>

        <!-- قسم آخر الأخبار والبلاغات -->
        <section class="recent-section">
            <div class="recent-grid">
                <!-- آخر الأخبار -->
                <div class="recent-card">
                    <div class="card-header">
                        <h3>أحدث الأخبار</h3>
                        <a href="news.php" class="view-all">عرض الكل <i class="fas fa-arrow-left"></i></a>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($recent_news)): ?>
                            <ul class="recent-list">
                                <?php foreach ($recent_news as $news): ?>
                                    <li>
                                        <a href="news-edit.php?id=<?php echo $news['id']; ?>">
                                            <span class="news-title"><?php echo htmlspecialchars($news['title']); ?></span>
                                            <span class="news-date"><?php echo date('Y/m/d', strtotime($news['created_at'])); ?></span>
                                        </a>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <p class="empty-message">لا توجد أخبار حالياً</p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- آخر البلاغات -->
                <div class="recent-card">
                    <div class="card-header">
                        <h3>أحدث البلاغات</h3>
                        <a href="reports.php" class="view-all">عرض الكل <i class="fas fa-arrow-left"></i></a>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($recent_reports)): ?>
                            <ul class="recent-list reports-list">
                                <?php foreach ($recent_reports as $report): ?>
                                    <li>
                                        <a href="report-view.php?id=<?php echo $report['id']; ?>">
                                            <span class="report-type">
                                                <?php 
                                                    $type_icon = $report['type'] === 'report' ? 'exclamation-circle' : 'question-circle';
                                                    $type_text = $report['type'] === 'report' ? 'بلاغ' : 'استفسار';
                                                ?>
                                                <i class="fas fa-<?php echo $type_icon; ?>"></i>
                                                <?php echo $type_text; ?>
                                            </span>
                                            <span class="report-name"><?php echo htmlspecialchars($report['name']); ?></span>
                                            <span class="report-status status-<?php echo $report['status']; ?>">
                                                <?php 
                                                    $status_map = [
                                                        'pending' => 'معلق',
                                                        'in_progress' => 'قيد المعالجة',
                                                        'resolved' => 'تم الحل',
                                                        'closed' => 'مغلق'
                                                    ];
                                                    echo $status_map[$report['status']] ?? $report['status'];
                                                ?>
                                            </span>
                                        </a>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <p class="empty-message">لا توجد بلاغات حالياً</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </section>

        <!-- معلومات النظام -->
        <section class="system-info">
            <div class="info-card">
                <h3><i class="fas fa-info-circle"></i> معلومات النظام</h3>
                <div class="info-grid">
                    <div class="info-item">
                        <span class="label">إصدار PHP:</span>
                        <span class="value"><?php echo phpversion(); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="label">حالة قاعدة البيانات:</span>
                        <span class="value status-connected">متصل</span>
                    </div>
                    <div class="info-item">
                        <span class="label">وقت الخادم:</span>
                        <span class="value"><?php echo date('Y-m-d H:i:s'); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="label">مستخدم:</span>
                        <span class="value"><?php echo htmlspecialchars($_SESSION['admin_username']); ?></span>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <script src="../js/admin.js"></script>
</body>
</html>
