<?php
/**
 * صفحة عرض تفاصيل البلاغ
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

// التحقق من وجود معرف البلاغ
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: reports.php');
    exit;
}

$id = (int)$_GET['id'];

// جلب بيانات البلاغ
$query = "SELECT * FROM reports WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->execute([$id]);
$report = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$report) {
    header('Location: reports.php');
    exit;
}

// معالجة تحديث حالة البلاغ
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $newStatus = $_POST['status'] ?? 'pending';
    $adminResponse = trim($_POST['admin_response'] ?? '');
    
    $query = "UPDATE reports SET status = ?, admin_response = ?, responded_at = NOW() WHERE id = ?";
    $stmt = $conn->prepare($query);
    
    if ($stmt->execute([$newStatus, $adminResponse, $id])) {
        $message = 'تم تحديث حالة البلاغ بنجاح';
        $messageType = 'success';
        
        // إعادة جلب البيانات المحدثة
        $query = "SELECT * FROM reports WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->execute([$id]);
        $report = $stmt->fetch(PDO::FETCH_ASSOC);
    } else {
        $message = 'حدث خطأ أثناء تحديث الحالة';
        $messageType = 'danger';
    }
}

// حذف البلاغ
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $query = "DELETE FROM reports WHERE id = ?";
    $stmt = $conn->prepare($query);
    
    if ($stmt->execute([$id])) {
        header('Location: reports.php?message=deleted');
        exit;
    } else {
        $message = 'حدث خطأ أثناء حذف البلاغ';
        $messageType = 'danger';
    }
}

// دالة مساعدة للتنسيق
function formatDate($dateString) {
    $date = new DateTime($dateString);
    return $date->format('Y/m/d H:i');
}

function getStatusInfo($status) {
    $statuses = [
        'pending' => ['label' => 'معلق', 'class' => 'status-pending', 'icon' => 'clock'],
        'in_progress' => ['label' => 'قيد المعالجة', 'class' => 'status-in_progress', 'icon' => 'spinner'],
        'resolved' => ['label' => 'تم الحل', 'class' => 'status-resolved', 'icon' => 'check-circle'],
        'closed' => ['label' => 'مغلق', 'class' => 'status-closed', 'icon' => 'lock']
    ];
    return $statuses[$status] ?? ['label' => $status, 'class' => '', 'icon' => 'question'];
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تفاصيل البلاغ #<?php echo $id; ?> - أمان اليمن</title>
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
        
        /* بطاقة تفاصيل البلاغ */
        .report-detail-card {
            background: var(--bg-white);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--border-color);
            overflow: hidden;
        }
        
        .report-header {
            padding: 30px;
            border-bottom: 1px solid var(--border-color);
            background: var(--bg-light);
        }
        
        .report-header-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
        }
        
        .report-type-badge {
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .type-report {
            background: rgba(229, 57, 53, 0.1);
            color: var(--danger-color);
        }
        
        .type-inquiry {
            background: rgba(26, 115, 232, 0.1);
            color: var(--secondary-color);
        }
        
        .report-status {
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 600;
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
        
        .report-title {
            font-size: 1.4rem;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 10px;
        }
        
        .report-id {
            font-size: 0.9rem;
            color: var(--text-light);
        }
        
        .report-meta {
            display: flex;
            gap: 25px;
            flex-wrap: wrap;
            margin-top: 15px;
        }
        
        .meta-item {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.9rem;
            color: var(--text-light);
        }
        
        .meta-item i {
            color: var(--primary-color);
        }
        
        .report-body {
            padding: 30px;
        }
        
        .detail-section {
            margin-bottom: 30px;
        }
        
        .detail-section:last-child {
            margin-bottom: 0;
        }
        
        .detail-section-title {
            font-size: 1rem;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
            padding-bottom: 10px;
            border-bottom: 1px solid var(--border-color);
        }
        
        .detail-section-title i {
            color: var(--primary-color);
        }
        
        .detail-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }
        
        .detail-item {
            padding: 15px 20px;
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
            word-break: break-word;
        }
        
        .message-box {
            padding: 25px;
            background: var(--bg-light);
            border-radius: var(--radius-md);
            line-height: 1.8;
            color: var(--text-dark);
            border-right: 4px solid var(--primary-color);
        }
        
        /* نموذج الرد */
        .response-section {
            background: var(--bg-light);
            padding: 30px;
            border-top: 1px solid var(--border-color);
        }
        
        .response-form {
            max-width: 600px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--text-dark);
        }
        
        .form-control {
            width: 100%;
            padding: 14px 18px;
            border: 1px solid var(--border-color);
            border-radius: var(--radius-md);
            font-size: 0.95rem;
            font-family: inherit;
            transition: all var(--transition-speed) ease;
            background: var(--bg-white);
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(15, 76, 129, 0.1);
        }
        
        textarea.form-control {
            min-height: 150px;
            resize: vertical;
        }
        
        .status-select-group {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        .status-option {
            flex: 1;
            min-width: 120px;
        }
        
        .status-option input {
            display: none;
        }
        
        .status-option label {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 12px 15px;
            border: 2px solid var(--border-color);
            border-radius: var(--radius-md);
            cursor: pointer;
            transition: all var(--transition-speed) ease;
            font-weight: 600;
        }
        
        .status-option input:checked + label {
            border-color: var(--primary-color);
            background: rgba(15, 76, 129, 0.1);
        }
        
        .status-option label:hover {
            border-color: var(--primary-color);
        }
        
        .status-option.status-pending label { color: var(--warning-color); }
        .status-option.status-in_progress label { color: var(--secondary-color); }
        .status-option.status-resolved label { color: var(--success-color); }
        .status-option.status-closed label { color: var(--text-light); }
        
        /* قسم الاستجابة السابقة */
        .previous-response {
            background: var(--bg-white);
            padding: 20px;
            border-radius: var(--radius-md);
            border: 1px solid var(--border-color);
            margin-bottom: 20px;
        }
        
        .previous-response-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--border-color);
        }
        
        .previous-response-header h4 {
            font-size: 1rem;
            color: var(--text-dark);
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .previous-response-content {
            color: var(--text-dark);
            line-height: 1.8;
            padding: 15px;
            background: var(--bg-light);
            border-radius: var(--radius-sm);
        }
        
        /* أزرار الإجراءات */
        .action-buttons {
            display: flex;
            gap: 15px;
            margin-top: 25px;
            padding-top: 25px;
            border-top: 1px solid var(--border-color);
        }
        
        /* سجل التغييرات */
        .history-section {
            margin-top: 30px;
            background: var(--bg-white);
            border-radius: var(--radius-lg);
            padding: 25px;
            border: 1px solid var(--border-color);
        }
        
        .history-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .history-title i {
            color: var(--primary-color);
        }
        
        .history-list {
            list-style: none;
        }
        
        .history-item {
            display: flex;
            gap: 15px;
            padding: 15px 0;
            border-bottom: 1px solid var(--border-color);
        }
        
        .history-item:last-child {
            border-bottom: none;
        }
        
        .history-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: rgba(15, 76, 129, 0.1);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary-color);
            flex-shrink: 0;
        }
        
        .history-content {
            flex: 1;
        }
        
        .history-action {
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 5px;
        }
        
        .history-time {
            font-size: 0.85rem;
            color: var(--text-light);
        }
        
        @media (max-width: 768px) {
            .page-content {
                padding: 20px;
            }
            
            .page-header-section {
                flex-direction: column;
                gap: 15px;
                align-items: flex-start;
            }
            
            .report-header {
                padding: 20px;
            }
            
            .report-body {
                padding: 20px;
            }
            
            .report-meta {
                flex-direction: column;
                gap: 10px;
            }
            
            .response-section {
                padding: 20px;
            }
            
            .status-select-group {
                flex-direction: column;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .action-buttons button {
                width: 100%;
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
                <h1>تفاصيل البلاغ</h1>
                <p>عرض ومعالجة بلاغات المستخدمين واستفساراتهم</p>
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
                <h1>البلاغ #<?php echo $id; ?></h1>
                <a href="reports.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-right"></i>
                    العودة للبلاغات
                </a>
            </div>

            <!-- عرض الرسائل -->
            <?php if (!empty($message)): ?>
                <div class="alert alert-<?php echo $messageType; ?>">
                    <i class="fas <?php echo $messageType === 'success' ? 'fa-check-circle' : 'fa-times-circle'; ?>"></i>
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <!-- بطاقة تفاصيل البلاغ -->
            <div class="report-detail-card">
                <!-- رأس البطاقة -->
                <div class="report-header">
                    <div class="report-header-top">
                        <div>
                            <span class="report-type-badge type-<?php echo $report['type']; ?>">
                                <i class="fas fa-<?php echo $report['type'] === 'report' ? 'exclamation-circle' : 'question-circle'; ?>"></i>
                                <?php echo $report['type'] === 'report' ? 'بلاغ' : 'استفسار'; ?>
                            </span>
                            <?php
                                $statusInfo = getStatusInfo($report['status']);
                            ?>
                            <span class="report-status <?php echo $statusInfo['class']; ?>">
                                <i class="fas fa-<?php echo $statusInfo['icon']; ?>"></i>
                                <?php echo $statusInfo['label']; ?>
                            </span>
                        </div>
                    </div>
                    
                    <h2 class="report-title"><?php echo htmlspecialchars($report['subject']); ?></h2>
                    <div class="report-id">معرف البلاغ: #<?php echo $report['id']; ?></div>
                    
                    <div class="report-meta">
                        <div class="meta-item">
                            <i class="fas fa-user"></i>
                            <span><?php echo htmlspecialchars($report['name']); ?></span>
                        </div>
                        <?php if (!empty($report['email'])): ?>
                            <div class="meta-item">
                                <i class="fas fa-envelope"></i>
                                <span><?php echo htmlspecialchars($report['email']); ?></span>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($report['phone'])): ?>
                            <div class="meta-item">
                                <i class="fas fa-phone"></i>
                                <span><?php echo htmlspecialchars($report['phone']); ?></span>
                            </div>
                        <?php endif; ?>
                        <div class="meta-item">
                            <i class="fas fa-calendar-alt"></i>
                            <span>تاريخ الإرسال: <?php echo formatDate($report['created_at']); ?></span>
                        </div>
                    </div>
                </div>
                
                <!-- جسم البطاقة -->
                <div class="report-body">
                    <!-- معلومات إضافية -->
                    <div class="detail-section">
                        <h3 class="detail-section-title">
                            <i class="fas fa-info-circle"></i>
                            معلومات المُبلِّغ
                        </h3>
                        
                        <div class="detail-grid">
                            <div class="detail-item">
                                <div class="label">الاسم</div>
                                <div class="value"><?php echo htmlspecialchars($report['name']); ?></div>
                            </div>
                            <?php if (!empty($report['email'])): ?>
                                <div class="detail-item">
                                    <div class="label">البريد الإلكتروني</div>
                                    <div class="value"><?php echo htmlspecialchars($report['email']); ?></div>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($report['phone'])): ?>
                                <div class="detail-item">
                                    <div class="label">رقم الهاتف</div>
                                    <div class="value"><?php echo htmlspecialchars($report['phone']); ?></div>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($report['location'])): ?>
                                <div class="detail-item">
                                    <div class="label">الموقع/المدينة</div>
                                    <div class="value"><?php echo htmlspecialchars($report['location']); ?></div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- رسالة البلاغ -->
                    <div class="detail-section">
                        <h3 class="detail-section-title">
                            <i class="fas fa-align-right"></i>
                            محتوى البلاغ
                        </h3>
                        
                        <div class="message-box">
                            <?php echo nl2br(htmlspecialchars($report['message'])); ?>
                        </div>
                    </div>
                    
                    <!-- الردود السابقة -->
                    <?php if (!empty($report['admin_response'])): ?>
                        <div class="detail-section">
                            <h3 class="detail-section-title">
                                <i class="fas fa-reply"></i>
                                الردود السابقة
                            </h3>
                            
                            <div class="previous-response">
                                <div class="previous-response-header">
                                    <h4>
                                        <i class="fas fa-check-circle" style="color: var(--success-color);"></i>
                                        تم الرد في: <?php echo formatDate($report['responded_at'] ?? $report['updated_at']); ?>
                                    </h4>
                                </div>
                                <div class="previous-response-content">
                                    <?php echo nl2br(htmlspecialchars($report['admin_response'])); ?>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- نموذج الرد -->
                <div class="response-section">
                    <h3 class="detail-section-title">
                        <i class="fas fa-edit"></i>
                        <?php echo !empty($report['admin_response']) ? 'تحديث الرد' : 'إضافة رد'; ?>
                    </h3>
                    
                    <form method="POST" class="response-form">
                        <input type="hidden" name="action" value="update_status">
                        
                        <div class="form-group">
                            <label>تغيير الحالة</label>
                            <div class="status-select-group">
                                <div class="status-option status-pending">
                                    <input type="radio" id="statusPending" name="status" value="pending" 
                                           <?php echo $report['status'] === 'pending' ? 'checked' : ''; ?>>
                                    <label for="statusPending">
                                        <i class="fas fa-clock"></i>
                                        <span>معلق</span>
                                    </label>
                                </div>
                                
                                <div class="status-option status-in_progress">
                                    <input type="radio" id="statusProgress" name="status" value="in_progress"
                                           <?php echo $report['status'] === 'in_progress' ? 'checked' : ''; ?>>
                                    <label for="statusProgress">
                                        <i class="fas fa-spinner"></i>
                                        <span>قيد المعالجة</span>
                                    </label>
                                </div>
                                
                                <div class="status-option status-resolved">
                                    <input type="radio" id="statusResolved" name="status" value="resolved"
                                           <?php echo $report['status'] === 'resolved' ? 'checked' : ''; ?>>
                                    <label for="statusResolved">
                                        <i class="fas fa-check-circle"></i>
                                        <span>تم الحل</span>
                                    </label>
                                </div>
                                
                                <div class="status-option status-closed">
                                    <input type="radio" id="statusClosed" name="status" value="closed"
                                           <?php echo $report['status'] === 'closed' ? 'checked' : ''; ?>>
                                    <label for="statusClosed">
                                        <i class="fas fa-lock"></i>
                                        <span>مغلق</span>
                                    </label>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="admin_response">الرد على المُبلِّغ</label>
                            <textarea id="admin_response" name="admin_response" class="form-control" 
                                      placeholder="أدخل ردك هنا... يمكنك شرح الإجراء المتخذ أو طلب معلومات إضافية"><?php echo htmlspecialchars($report['admin_response'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="action-buttons">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i>
                                حفظ التغييرات
                            </button>
                            
                            <form method="POST" style="display: inline;" onsubmit="return confirm('هل أنت متأكد من حذف هذا البلاغ؟ لا يمكن التراجع عن هذا الإجراء.')">
                                <input type="hidden" name="action" value="delete">
                                <button type="submit" class="btn btn-danger">
                                    <i class="fas fa-trash"></i>
                                    حذف البلاغ
                                </button>
                            </form>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </main>

    <script src="../js/admin.js"></script>
</body>
</html>
