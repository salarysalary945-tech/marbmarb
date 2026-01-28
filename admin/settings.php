<?php
/**
 * صفحة الإعدادات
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

// دالة للحصول على إعداد أو قيمته الافتراضية
function getSetting($conn, $key, $default = '') {
    $query = "SELECT value FROM settings WHERE setting_key = ?";
    $stmt = $conn->prepare($query);
    $stmt->execute([$key]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result ? $result['value'] : $default;
}

// دالة لحفظ إعداد
function saveSetting($conn, $key, $value) {
    // التحقق من وجود الإعداد
    $query = "SELECT id FROM settings WHERE setting_key = ?";
    $stmt = $conn->prepare($query);
    $stmt->execute([$key]);
    
    if ($stmt->fetch()) {
        // تحديث الإعداد الموجود
        $query = "UPDATE settings SET value = ?, updated_at = NOW() WHERE setting_key = ?";
        $stmt = $conn->prepare($query);
        return $stmt->execute([$value, $key]);
    } else {
        // إضافة إعداد جديد
        $query = "INSERT INTO settings (setting_key, value, created_at) VALUES (?, ?, NOW())";
        $stmt = $conn->prepare($query);
        return $stmt->execute([$key, $value]);
    }
}

// معالجة نموذج الإعدادات
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tab = $_POST['tab'] ?? 'general';
    
    if ($tab === 'general') {
        // إعدادات عامة
        saveSetting($conn, 'site_name', $_POST['site_name'] ?? '');
        saveSetting($conn, 'site_description', $_POST['site_description'] ?? '');
        saveSetting($conn, 'site_keywords', $_POST['site_keywords'] ?? '');
        saveSetting($conn, 'site_author', $_POST['site_author'] ?? '');
        saveSetting($conn, 'site_language', $_POST['site_language'] ?? 'ar');
        saveSetting($conn, 'maintenance_mode', isset($_POST['maintenance_mode']) ? '1' : '0');
        
        $message = 'تم حفظ الإعدادات العامة بنجاح';
        $messageType = 'success';
    }
    
    if ($tab === 'contact') {
        // معلومات الاتصال
        saveSetting($conn, 'contact_email', $_POST['contact_email'] ?? '');
        saveSetting($conn, 'contact_phone', $_POST['contact_phone'] ?? '');
        saveSetting($conn, 'contact_address', $_POST['contact_address'] ?? '');
        saveSetting($conn, 'hotline', $_POST['hotline'] ?? '');
        
        $message = 'تم حفظ معلومات الاتصال بنجاح';
        $messageType = 'success';
    }
    
    if ($tab === 'social') {
        // وسائل التواصل الاجتماعي
        saveSetting($conn, 'social_facebook', $_POST['social_facebook'] ?? '');
        saveSetting($conn, 'social_twitter', $_POST['social_twitter'] ?? '');
        saveSetting($conn, 'social_youtube', $_POST['social_youtube'] ?? '');
        saveSetting($conn, 'social_telegram', $_POST['social_telegram'] ?? '');
        saveSetting($conn, 'social_instagram', $_POST['social_instagram'] ?? '');
        
        $message = 'تم حفظ روابط التواصل الاجتماعي بنجاح';
        $messageType = 'success';
    }
    
    if ($tab === 'reports') {
        // إعدادات البلاغات
        saveSetting($conn, 'reports_email_notifications', isset($_POST['reports_email_notifications']) ? '1' : '0');
        saveSetting($conn, 'reports_auto_response', isset($_POST['reports_auto_response']) ? '1' : '0');
        saveSetting($conn, 'reports_default_response', $_POST['reports_default_response'] ?? '');
        saveSetting($conn, 'reports_notification_email', $_POST['reports_notification_email'] ?? '');
        
        $message = 'تم حفظ إعدادات البلاغات بنجاح';
        $messageType = 'success';
    }
    
    if ($tab === 'security') {
        // إعدادات الأمان
        saveSetting($conn, 'admin_session_timeout', $_POST['admin_session_timeout'] ?? '30');
        saveSetting($conn, 'max_login_attempts', $_POST['max_login_attempts'] ?? '3');
        saveSetting($conn, 'lockout_duration', $_POST['lockout_duration'] ?? '15');
        
        $message = 'تم حفظ إعدادات الأمان بنجاح';
        $messageType = 'success';
    }
}

// جلب الإعدادات الحالية
$settings = [];
$query = "SELECT setting_key, value FROM settings";
$stmt = $conn->prepare($query);
$stmt->execute();
$results = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

foreach ($results as $key => $value) {
    $settings[$key] = $value;
}

// علامات التبويب النشطة
$activeTab = $_GET['tab'] ?? 'general';
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الإعدادات - أمان اليمن</title>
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
        
        /* tabs */
        .tabs-container {
            background: var(--bg-white);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--border-color);
            overflow: hidden;
        }
        
        .tabs-nav {
            display: flex;
            background: var(--bg-light);
            border-bottom: 2px solid var(--border-color);
            overflow-x: auto;
        }
        
        .tab-btn {
            flex: 1;
            min-width: 150px;
            padding: 18px 25px;
            border: none;
            background: none;
            font-size: 0.95rem;
            font-weight: 600;
            color: var(--text-light);
            cursor: pointer;
            transition: all var(--transition-speed) ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            border-bottom: 3px solid transparent;
            margin-bottom: -2px;
            white-space: nowrap;
        }
        
        .tab-btn:hover {
            color: var(--primary-color);
            background: rgba(15, 76, 129, 0.02);
        }
        
        .tab-btn.active {
            color: var(--primary-color);
            background: var(--bg-white);
            border-bottom-color: var(--primary-color);
        }
        
        .tab-btn i {
            font-size: 1.1rem;
        }
        
        .tab-content {
            display: none;
            padding: 35px;
        }
        
        .tab-content.active {
            display: block;
        }
        
        .tab-header {
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid var(--border-color);
        }
        
        .tab-header h2 {
            font-size: 1.3rem;
            color: var(--text-dark);
            margin-bottom: 8px;
        }
        
        .tab-header p {
            color: var(--text-light);
            font-size: 0.9rem;
        }
        
        .form-section {
            margin-bottom: 35px;
            padding-bottom: 30px;
            border-bottom: 1px solid var(--border-color);
        }
        
        .form-section:last-child {
            margin-bottom: 0;
            padding-bottom: 0;
            border-bottom: none;
        }
        
        .form-section-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .form-section-title i {
            color: var(--primary-color);
        }
        
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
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
        
        .form-group label .hint {
            font-weight: 400;
            color: var(--text-light);
            font-size: 0.85rem;
            display: block;
            margin-top: 3px;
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
            min-height: 100px;
            resize: vertical;
        }
        
        /* خانات اختيار مخصصة */
        .checkbox-group {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 15px 20px;
            background: var(--bg-light);
            border-radius: var(--radius-md);
            cursor: pointer;
            transition: all var(--transition-speed) ease;
        }
        
        .checkbox-group:hover {
            background: rgba(15, 76, 129, 0.05);
        }
        
        .checkbox-group input[type="checkbox"] {
            width: 20px;
            height: 20px;
            margin-top: 2px;
            cursor: pointer;
        }
        
        .checkbox-label {
            flex: 1;
        }
        
        .checkbox-label .title {
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 3px;
        }
        
        .checkbox-label .description {
            font-size: 0.85rem;
            color: var(--text-light);
        }
        
        /* أزرار النموذج */
        .form-actions {
            display: flex;
            gap: 15px;
            justify-content: flex-end;
            margin-top: 30px;
            padding-top: 30px;
            border-top: 1px solid var(--border-color);
        }
        
        /* معلومات النظام */
        .system-info-box {
            background: var(--bg-light);
            padding: 25px;
            border-radius: var(--radius-md);
            margin-top: 30px;
        }
        
        .system-info-box h4 {
            font-size: 1rem;
            color: var(--text-dark);
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        
        .info-item {
            padding: 12px 15px;
            background: var(--bg-white);
            border-radius: var(--radius-sm);
            display: flex;
            justify-content: space-between;
        }
        
        .info-item .label {
            color: var(--text-light);
            font-size: 0.9rem;
        }
        
        .info-item .value {
            font-weight: 600;
            color: var(--text-dark);
        }
        
        @media (max-width: 1024px) {
            .tabs-nav {
                flex-wrap: nowrap;
                overflow-x: auto;
            }
            
            .tab-btn {
                min-width: 130px;
                padding: 15px 20px;
                font-size: 0.9rem;
            }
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
            
            .tab-content {
                padding: 20px;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .form-actions {
                flex-direction: column;
            }
            
            .form-actions button {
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
            <a href="reports.php">
                <i class="fas fa-exclamation-triangle"></i>
                <span>البلاغات والاستفسارات</span>
            </a>
            <a href="categories.php">
                <i class="fas fa-list"></i>
                <span>التصنيفات</span>
            </a>
            <a href="settings.php" class="active">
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
                <h1>الإعدادات</h1>
                <p>إدارة إعدادات الموقع والتحكم بالميزات</p>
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
                <h1>إعدادات الموقع</h1>
            </div>

            <!-- عرض الرسائل -->
            <?php if (!empty($message)): ?>
                <div class="alert alert-<?php echo $messageType; ?>">
                    <i class="fas <?php echo $messageType === 'success' ? 'fa-check-circle' : 'fa-times-circle'; ?>"></i>
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <!-- علامات التبويب -->
            <div class="tabs-container">
                <form method="POST" id="settingsForm">
                    <input type="hidden" name="tab" id="activeTab" value="<?php echo $activeTab; ?>">
                    
                    <!-- علامات التبويب -->
                    <div class="tabs-nav">
                        <button type="button" class="tab-btn <?php echo $activeTab === 'general' ? 'active' : ''; ?>" 
                                onclick="switchTab('general')">
                            <i class="fas fa-globe"></i>
                            عامة
                        </button>
                        <button type="button" class="tab-btn <?php echo $activeTab === 'contact' ? 'active' : ''; ?>" 
                                onclick="switchTab('contact')">
                            <i class="fas fa-address-card"></i>
                            الاتصال
                        </button>
                        <button type="button" class="tab-btn <?php echo $activeTab === 'social' ? 'active' : ''; ?>" 
                                onclick="switchTab('social')">
                            <i class="fas fa-share-alt"></i>
                            التواصل الاجتماعي
                        </button>
                        <button type="button" class="tab-btn <?php echo $activeTab === 'reports' ? 'active' : ''; ?>" 
                                onclick="switchTab('reports')">
                            <i class="fas fa-exclamation-triangle"></i>
                            البلاغات
                        </button>
                        <button type="button" class="tab-btn <?php echo $activeTab === 'security' ? 'active' : ''; ?>" 
                                onclick="switchTab('security')">
                            <i class="fas fa-shield-alt"></i>
                            الأمان
                        </button>
                    </div>
                    
                    <!-- محتوى التبويب: عامة -->
                    <div class="tab-content <?php echo $activeTab === 'general' ? 'active' : ''; ?>" id="tab-general">
                        <div class="tab-header">
                            <h2>الإعدادات العامة</h2>
                            <p>الإعدادات الأساسية للموقع</p>
                        </div>
                        
                        <div class="form-section">
                            <h3 class="form-section-title">
                                <i class="fas fa-info-circle"></i>
                                معلومات الموقع
                            </h3>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="site_name">اسم الموقع</label>
                                    <input type="text" id="site_name" name="site_name" class="form-control" 
                                           placeholder="أمان اليمن"
                                           value="<?php echo htmlspecialchars($settings['site_name'] ?? 'أمان اليمن'); ?>">
                                </div>
                                
                                <div class="form-group">
                                    <label for="site_language">لغة الموقع الافتراضية</label>
                                    <select id="site_language" name="site_language" class="form-control">
                                        <option value="ar" <?php echo ($settings['site_language'] ?? '') === 'ar' ? 'selected' : ''; ?>>العربية</option>
                                        <option value="en" <?php echo ($settings['site_language'] ?? '') === 'en' ? 'selected' : ''; ?>>الإنجليزية</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="site_description">وصف الموقع</label>
                                <textarea id="site_description" name="site_description" class="form-control" 
                                          placeholder="وصف مختصر عن موقع أمان اليمن..."
                                          style="min-height: 100px;"><?php echo htmlspecialchars($settings['site_description'] ?? ''); ?></textarea>
                            </div>
                            
                            <div class="form-group">
                                <label for="site_keywords">الكلمات المفتاحية</label>
                                <input type="text" id="site_keywords" name="site_keywords" class="form-control" 
                                       placeholder="توعية رقمية، أمان سيبراني، حماية، Yemen"
                                       value="<?php echo htmlspecialchars($settings['site_keywords'] ?? ''); ?>">
                                <span class="hint">افصل بين الكلمات بفواصل</span>
                            </div>
                            
                            <div class="form-group">
                                <label for="site_author">المالك/المطور</label>
                                <input type="text" id="site_author" name="site_author" class="form-control" 
                                       placeholder="اسم المالك أو المطور"
                                       value="<?php echo htmlspecialchars($settings['site_author'] ?? ''); ?>">
                            </div>
                        </div>
                        
                        <div class="form-section">
                            <h3 class="form-section-title">
                                <i class="fas fa-tools"></i>
                                وضع الصيانة
                            </h3>
                            
                            <label class="checkbox-group">
                                <input type="checkbox" name="maintenance_mode" 
                                       <?php echo isset($settings['maintenance_mode']) && $settings['maintenance_mode'] === '1' ? 'checked' : ''; ?>>
                                <div class="checkbox-label">
                                    <div class="title">تفعيل وضع الصيانة</div>
                                    <div class="description">إظهار صفحة الصيانة للزوار بدلاً من الموقع</div>
                                </div>
                            </label>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i>
                                حفظ الإعدادات
                            </button>
                        </div>
                    </div>
                    
                    <!-- محتوى التبويب: الاتصال -->
                    <div class="tab-content <?php echo $activeTab === 'contact' ? 'active' : ''; ?>" id="tab-contact">
                        <div class="tab-header">
                            <h2>معلومات الاتصال</h2>
                            <p>كيف يمكن للمستخدمين التواصل معكم</p>
                        </div>
                        
                        <div class="form-section">
                            <h3 class="form-section-title">
                                <i class="fas fa-envelope"></i>
                                البريد الإلكتروني
                            </h3>
                            
                            <div class="form-group">
                                <label for="contact_email">البريد الإلكتروني الرئيسي</label>
                                <input type="email" id="contact_email" name="contact_email" class="form-control" 
                                       placeholder="info@aman-yemen.com"
                                       value="<?php echo htmlspecialchars($settings['contact_email'] ?? ''); ?>">
                            </div>
                        </div>
                        
                        <div class="form-section">
                            <h3 class="form-section-title">
                                <i class="fas fa-phone"></i>
                                أرقام الهاتف
                            </h3>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="contact_phone">الهاتف</label>
                                    <input type="text" id="contact_phone" name="contact_phone" class="form-control" 
                                           placeholder="+967 1 xxx xxx"
                                           value="<?php echo htmlspecialchars($settings['contact_phone'] ?? ''); ?>">
                                </div>
                                
                                <div class="form-group">
                                    <label for="hotline">الخط الساخن</label>
                                    <input type="text" id="hotline" name="hotline" class="form-control" 
                                           placeholder="الخط الساخن للبلاغات العاجلة"
                                           value="<?php echo htmlspecialchars($settings['hotline'] ?? ''); ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-section">
                            <h3 class="form-section-title">
                                <i class="fas fa-map-marker-alt"></i>
                                العنوان
                            </h3>
                            
                            <div class="form-group">
                                <label for="contact_address">عنوان المقر</label>
                                <textarea id="contact_address" name="contact_address" class="form-control" 
                                          placeholder="العنوان الكامل للمقر..."
                                          style="min-height: 80px;"><?php echo htmlspecialchars($settings['contact_address'] ?? ''); ?></textarea>
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i>
                                حفظ الإعدادات
                            </button>
                        </div>
                    </div>
                    
                    <!-- محتوى التبويب: التواصل الاجتماعي -->
                    <div class="tab-content <?php echo $activeTab === 'social' ? 'active' : ''; ?>" id="tab-social">
                        <div class="tab-header">
                            <h2>التواصل الاجتماعي</h2>
                            <p>روابط حساباتكم على منصات التواصل الاجتماعي</p>
                        </div>
                        
                        <div class="form-section">
                            <h3 class="form-section-title">
                                <i class="fab fa-facebook"></i>
                                فيسبوك
                            </h3>
                            
                            <div class="form-group">
                                <label for="social_facebook">رابط صفحة فيسبوك</label>
                                <input type="url" id="social_facebook" name="social_facebook" class="form-control" 
                                       placeholder="https://facebook.com/yourpage"
                                       value="<?php echo htmlspecialchars($settings['social_facebook'] ?? ''); ?>">
                            </div>
                        </div>
                        
                        <div class="form-section">
                            <h3 class="form-section-title">
                                <i class="fab fa-twitter"></i>
                                تويتر/X
                            </h3>
                            
                            <div class="form-group">
                                <label for="social_twitter">رابط حساب تويتر</label>
                                <input type="url" id="social_twitter" name="social_twitter" class="form-control" 
                                       placeholder="https://twitter.com/youraccount"
                                       value="<?php echo htmlspecialchars($settings['social_twitter'] ?? ''); ?>">
                            </div>
                        </div>
                        
                        <div class="form-section">
                            <h3 class="form-section-title">
                                <i class="fab fa-youtube"></i>
                                يوتيوب
                            </h3>
                            
                            <div class="form-group">
                                <label for="social_youtube">رابط قناة يوتيوب</label>
                                <input type="url" id="social_youtube" name="social_youtube" class="form-control" 
                                       placeholder="https://youtube.com/yourchannel"
                                       value="<?php echo htmlspecialchars($settings['social_youtube'] ?? ''); ?>">
                            </div>
                        </div>
                        
                        <div class="form-section">
                            <h3 class="form-section-title">
                                <i class="fab fa-telegram"></i>
                                تيليجرام
                            </h3>
                            
                            <div class="form-group">
                                <label for="social_telegram">رابط قناة/مجموعة تيليجرام</label>
                                <input type="url" id="social_telegram" name="social_telegram" class="form-control" 
                                       placeholder="https://t.me/yourchannel"
                                       value="<?php echo htmlspecialchars($settings['social_telegram'] ?? ''); ?>">
                            </div>
                        </div>
                        
                        <div class="form-section">
                            <h3 class="form-section-title">
                                <i class="fab fa-instagram"></i>
                                إنستغرام
                            </h3>
                            
                            <div class="form-group">
                                <label for="social_instagram">رابط حساب إنستغرام</label>
                                <input type="url" id="social_instagram" name="social_instagram" class="form-control" 
                                       placeholder="https://instagram.com/youraccount"
                                       value="<?php echo htmlspecialchars($settings['social_instagram'] ?? ''); ?>">
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i>
                                حفظ الإعدادات
                            </button>
                        </div>
                    </div>
                    
                    <!-- محتوى التبويب: البلاغات -->
                    <div class="tab-content <?php echo $activeTab === 'reports' ? 'active' : ''; ?>" id="tab-reports">
                        <div class="tab-header">
                            <h2>إعدادات البلاغات</h2>
                            <p>إعدادات نظام استقبال البلاغات والاستفسارات</p>
                        </div>
                        
                        <div class="form-section">
                            <h3 class="form-section-title">
                                <i class="fas fa-bell"></i>
                                الإشعارات
                            </h3>
                            
                            <label class="checkbox-group">
                                <input type="checkbox" name="reports_email_notifications" 
                                       <?php echo isset($settings['reports_email_notifications']) && $settings['reports_email_notifications'] === '1' ? 'checked' : ''; ?>>
                                <div class="checkbox-label">
                                    <div class="title">إشعارات البريد الإلكتروني</div>
                                    <div class="description">إرسال إشعار عند استلام بلاغ جديد</div>
                                </div>
                            </label>
                            
                            <div class="form-group" style="margin-top: 15px;">
                                <label for="reports_notification_email">البريد الإلكتروني للإشعارات</label>
                                <input type="email" id="reports_notification_email" name="reports_notification_email" class="form-control" 
                                       placeholder="alerts@aman-yemen.com"
                                       value="<?php echo htmlspecialchars($settings['reports_notification_email'] ?? ''); ?>">
                            </div>
                        </div>
                        
                        <div class="form-section">
                            <h3 class="form-section-title">
                                <i class="fas fa-reply"></i>
                                الرد الآلي
                            </h3>
                            
                            <label class="checkbox-group">
                                <input type="checkbox" name="reports_auto_response" 
                                       <?php echo isset($settings['reports_auto_response']) && $settings['reports_auto_response'] === '1' ? 'checked' : ''; ?>>
                                <div class="checkbox-label">
                                    <div class="title">تفعيل الرد الآلي</div>
                                    <div class="description">إرسال رد تلقائي للمستخدم عند استلام بلاغه</div>
                                </div>
                            </label>
                            
                            <div class="form-group" style="margin-top: 15px;">
                                <label for="reports_default_response">نص الرد الآلي</label>
                                <textarea id="reports_default_response" name="reports_default_response" class="form-control" 
                                          placeholder="شكراً لتواصلكم معنا. لقد استلمنا بلاغكم ونقوم بدراسته حالياً..."
                                          style="min-height: 120px;"><?php echo htmlspecialchars($settings['reports_default_response'] ?? ''); ?></textarea>
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i>
                                حفظ الإعدادات
                            </button>
                        </div>
                    </div>
                    
                    <!-- محتوى التبويب: الأمان -->
                    <div class="tab-content <?php echo $activeTab === 'security' ? 'active' : ''; ?>" id="tab-security">
                        <div class="tab-header">
                            <h2>إعدادات الأمان</h2>
                            <p>إعدادات أمان لوحة التحكم</p>
                        </div>
                        
                        <div class="form-section">
                            <h3 class="form-section-title">
                                <i class="fas fa-clock"></i>
                                مدة الجلسة
                            </h3>
                            
                            <div class="form-group">
                                <label for="admin_session_timeout">مهلة انتهاء الجلسة (بالدقائق)</label>
                                <input type="number" id="admin_session_timeout" name="admin_session_timeout" class="form-control" 
                                       placeholder="30"
                                       min="5"
                                       max="120"
                                       value="<?php echo htmlspecialchars($settings['admin_session_timeout'] ?? '30'); ?>">
                                <span class="hint">بعد هذه المدة من عدم النشاط، يتم تسجيل الخروج تلقائياً</span>
                            </div>
                        </div>
                        
                        <div class="form-section">
                            <h3 class="form-section-title">
                                <i class="fas fa-user-lock"></i>
                                حماية تسجيل الدخول
                            </h3>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="max_login_attempts">عدد محاولات تسجيل الدخول المسموحة</label>
                                    <input type="number" id="max_login_attempts" name="max_login_attempts" class="form-control" 
                                           placeholder="3"
                                           min="1"
                                           max="10"
                                           value="<?php echo htmlspecialchars($settings['max_login_attempts'] ?? '3'); ?>">
                                </div>
                                
                                <div class="form-group">
                                    <label for="lockout_duration">مدة الحظر بعد فشل المحاولات (بالدقائق)</label>
                                    <input type="number" id="lockout_duration" name="lockout_duration" class="form-control" 
                                           placeholder="15"
                                           min="1"
                                           max="60"
                                           value="<?php echo htmlspecialchars($settings['lockout_duration'] ?? '15'); ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i>
                                حفظ الإعدادات
                            </button>
                        </div>
                    </div>
                </form>
                
                <!-- معلومات النظام -->
                <div class="system-info-box">
                    <h4><i class="fas fa-info-circle"></i> معلومات النظام</h4>
                    <div class="info-grid">
                        <div class="info-item">
                            <span class="label">إصدار PHP</span>
                            <span class="value"><?php echo phpversion(); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="label">عدد المشرفين</span>
                            <span class="value">1</span>
                        </div>
                        <div class="info-item">
                            <span class="label">عدد الإعدادات</span>
                            <span class="value"><?php echo count($settings); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="label">آخر تحديث</span>
                            <span class="value"><?php echo date('Y/m/d'); ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script src="../js/admin.js"></script>
    <script>
        function switchTab(tabName) {
            // تحديث الحقل المخفي
            document.getElementById('activeTab').value = tabName;
            
            // تحديث حالة الأزرار
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            event.target.closest('.tab-btn').classList.add('active');
            
            // تحديث محتوى التبويب
            document.querySelectorAll('.tab-content').forEach(content => {
                content.classList.remove('active');
            });
            document.getElementById('tab-' + tabName).classList.add('active');
            
            // التمرير لأعلى
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
        
        // تحديث عنوان الصفحة بناءً على التبويب النشط
        const tabTitles = {
            'general': 'الإعدادات العامة',
            'contact': 'معلومات الاتصال',
            'social': 'التواصل الاجتماعي',
            'reports': 'إعدادات البلاغات',
            'security': 'إعدادات الأمان'
        };
        
        document.querySelectorAll('.tab-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const tabName = this.textContent.trim().toLowerCase();
                const persianTabName = Object.keys(tabTitles).find(key => 
                    this.innerHTML.includes(tabTitles[key])
                );
            });
        });
    </script>
</body>
</html>
