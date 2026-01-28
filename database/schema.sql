-- =====================================================================
-- قاعدة بيانات منصة أمان اليمن - التوعية السيبرانية الشاملة
-- Database Schema for Aman Yemen Cybersecurity Awareness Platform
-- =====================================================================

-- إنشاء قاعدة البيانات إذا لم تكن موجودة
CREATE DATABASE IF NOT EXISTS aman_yemen_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE aman_yemen_db;

-- =====================================================================
-- جدول المستخدمين (المشرفين)
-- =====================================================================
DROP TABLE IF EXISTS users;
CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE COMMENT 'اسم المستخدم',
    password_hash VARCHAR(255) NOT NULL COMMENT 'كلمة المرور المشفرة',
    email VARCHAR(100) NULL COMMENT 'البريد الإلكتروني',
    full_name VARCHAR(100) NULL COMMENT 'الاسم الكامل',
    role ENUM('admin', 'editor', 'viewer') DEFAULT 'admin' COMMENT 'دور المستخدم',
    last_login DATETIME NULL COMMENT 'آخر تسجيل دخول',
    last_activity DATETIME NULL COMMENT 'آخر نشاط',
    login_attempts INT UNSIGNED DEFAULT 0 COMMENT 'عدد محاولات تسجيل الدخول الفاشلة',
    locked_until DATETIME NULL COMMENT 'تاريخ انتهاء القفل',
    is_active TINYINT(1) DEFAULT 1 COMMENT 'حالة الحساب',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'تاريخ الإنشاء',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'تاريخ التحديث',
    INDEX idx_username (username),
    INDEX idx_email (email),
    INDEX idx_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='جدول المستخدمين والمشرفين';

-- =====================================================================
-- جدول التصنيفات
-- =====================================================================
DROP TABLE IF EXISTS categories;
CREATE TABLE categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL COMMENT 'اسم التصنيف',
    slug VARCHAR(100) NOT NULL UNIQUE COMMENT 'رابط التصنيف',
    type ENUM('news', 'protection', 'tools', 'general') DEFAULT 'news' COMMENT 'نوع التصنيف',
    description TEXT NULL COMMENT 'وصف التصنيف',
    icon VARCHAR(50) DEFAULT 'folder' COMMENT 'أيقونة التصنيف',
    color VARCHAR(7) DEFAULT '#0F4C81' COMMENT 'لون التصنيف',
    sort_order INT UNSIGNED DEFAULT 0 ترتيب',
    is_active TINYINT(1) DEFAULT 1 COMMENT 'حالة التصنيف',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'تاريخ الإنشاء',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'تاريخ التحديث',
    INDEX idx_slug (slug),
    INDEX idx_type (type),
    INDEX idx_active (is_active),
    INDEX idx_sort (sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='جدول تصنيفات الأخبار والمحتوى';

-- =====================================================================
-- جدول الأخبار
-- =====================================================================
DROP TABLE IF EXISTS news;
CREATE TABLE news (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id INT UNSIGNED NULL COMMENT 'معرف التصنيف',
    title VARCHAR(200) NOT NULL COMMENT 'عنوان الخبر',
    slug VARCHAR(200) NOT NULL UNIQUE COMMENT 'رابط الخبر',
    summary TEXT NOT NULL COMMENT 'ملخص الخبر',
    content LONGTEXT NOT NULL COMMENT 'محتوى الخبر الكامل',
    image VARCHAR(255) NULL COMMENT 'اسم ملف الصورة',
    author VARCHAR(100) DEFAULT 'أمان اليمن' COMMENT 'اسم الكاتب',
    source VARCHAR(200) NULL COMMENT 'المصدر',
    tags VARCHAR(255) NULL COMMENT 'الكلمات المفتاحية',
    views INT UNSIGNED DEFAULT 0 COMMENT 'عدد المشاهدات',
    status ENUM('draft', 'published', 'archived') DEFAULT 'draft' COMMENT 'حالة النشر',
    is_featured TINYINT(1) DEFAULT 0 COMMENT 'خبر مميز',
    is_pinned TINYINT(1) DEFAULT 0 COMMENT 'خبر مثبت',
    created_by INT UNSIGNED NULL COMMENT 'معرف المستخدم الذي أنشأ الخبر',
    published_at DATETIME NULL COMMENT 'تاريخ النشر',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'تاريخ الإنشاء',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'تاريخ التحديث',
    INDEX idx_slug (slug),
    INDEX idx_category (category_id),
    INDEX idx_status (status),
    INDEX idx_author (author),
    INDEX idx_created_at (created_at),
    INDEX idx_views (views),
    INDEX idx_featured (is_featured),
    INDEX idx_pinned (is_pinned),
    CONSTRAINT fk_news_category FOREIGN KEY (category_id) 
        REFERENCES categories(id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_news_user FOREIGN KEY (created_by) 
        REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='جدول الأخبار والتحذيرات الأمنية';

-- =====================================================================
-- جدول البلاغات والاستفسارات
-- =====================================================================
DROP TABLE IF EXISTS reports;
CREATE TABLE reports (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    type ENUM('report', 'inquiry') NOT NULL COMMENT 'نوع البلاغ (بلاغ/استفسار)',
    category VARCHAR(50) NULL COMMENT 'فئة البلاغ',
    name VARCHAR(100) NOT NULL COMMENT 'اسم المُبلِّغ',
    email VARCHAR(100) NULL COMMENT 'بريد المُبلِّغ',
    phone VARCHAR(20) NULL COMMENT 'هاتف المُبلِّغ',
    organization VARCHAR(100) NULL COMMENT 'المؤسسة/الجهة',
    location VARCHAR(100) NULL COMMENT 'الموقع/المدينة',
    subject VARCHAR(200) NOT NULL COMMENT 'موضوع البلاغ',
    message TEXT NOT NULL COMMENT 'محتوى البلاغ',
    priority ENUM('low', 'medium', 'high', 'critical') DEFAULT 'medium' COMMENT 'الأولوية',
    status ENUM('pending', 'in_progress', 'resolved', 'closed') DEFAULT 'pending' الحالة',
    admin_response TEXT NULL COMMENT 'رد المشرف',
    responded_by INT UNSIGNED NULL COMMENT 'معرف المشرف الذي رد',
    responded_at DATETIME NULL COMMENT 'تاريخ الرد',
    attachments JSON NULL COMMENT 'المرفقات (إذا وجدت)',
    ip_address VARCHAR(45) NULL COMMENT 'عنوان IP',
    user_agent TEXT NULL COMMENT 'معلومات المتصفح',
    notes TEXT NULL COMMENT 'ملاحظات داخلية',
    created_by INT UNSIGNED NULL COMMENT 'المستخدم الذي أنشأ البلاغ (إذا كان مسجلاً)',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'تاريخ الإنشاء',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'تاريخ التحديث',
    INDEX idx_type (type),
    INDEX idx_status (status),
    INDEX idx_priority (priority),
    INDEX idx_email (email),
    INDEX idx_created_at (created_at),
    INDEX idx_responded_at (responded_at),
    CONSTRAINT fk_reports_responder FOREIGN KEY (responded_by) 
        REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_reports_creator FOREIGN KEY (created_by) 
        REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='جدول البلاغات والاستفسارات';

-- =====================================================================
-- جدول الإعدادات
-- =====================================================================
DROP TABLE IF EXISTS settings;
CREATE TABLE settings (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE COMMENT 'مفتاح الإعداد',
    setting_value TEXT NULL COMMENT 'قيمة الإعداد',
    setting_type ENUM('string', 'integer', 'boolean', 'json') DEFAULT 'string' نوع القيمة',
    description VARCHAR(255) NULL وصف الإعداد',
    group_name VARCHAR(50) DEFAULT 'general' مجموعة الإعداد',
    is_public TINYINT(1) DEFAULT 0 COMMENT 'هل الإعداد عام',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'تاريخ الإنشاء',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'تاريخ التحديث',
    INDEX idx_key (setting_key),
    INDEX idx_group (group_name),
    INDEX idx_public (is_public)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='جدول إعدادات الموقع';

-- =====================================================================
-- جدول سجلات الأنشطة (Logging)
-- =====================================================================
DROP TABLE IF EXISTS activity_logs;
CREATE TABLE activity_logs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NULL COMMENT 'معرف المستخدم',
    action VARCHAR(50) NOT NULL COMMENT 'الإجراء',
    entity_type VARCHAR(50) NULL COMMENT 'نوع الكيان',
    entity_id INT UNSIGNED NULL COMMENT 'معرف الكيان',
    old_value TEXT NULL COMMENT 'القيمة القديمة',
    new_value TEXT NULL COMMENT 'القيمة الجديدة',
    ip_address VARCHAR(45) NULL COMMENT 'عنوان IP',
    user_agent TEXT NULL COMMENT 'معلومات المتصفح',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP تاريخ الإنشاء',
    INDEX idx_user (user_id),
    INDEX idx_action (action),
    INDEX idx_entity (entity_type, entity_id),
    INDEX idx_created_at (created_at),
    CONSTRAINT fk_logs_user FOREIGN KEY (user_id) 
        REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='جدول سجلات الأنشطة';

-- =====================================================================
-- إنشاء مستخدم ADMIN افتراضي
-- Password: admin123 (يجب تغييرها بعد أول تسجيل دخول)
-- =====================================================================
INSERT INTO users (username, password_hash, email, full_name, role) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin@aman-yemen.com', 'المشرف العام', 'admin');

-- =====================================================================
-- إدخال التصنيفات الافتراضية
-- =====================================================================
INSERT INTO categories (name, slug, type, description, icon, color) VALUES
('أخبار عامة', 'news', 'news', 'أخبار عامة حول الأمن السيبراني', 'newspaper', '#0F4C81'),
('تحذيرات أمنية', 'alerts', 'news', 'تحذيرات أمنية عاجلة', 'exclamation-triangle', '#E53935'),
('حماية الهاتف', 'mobile-protection', 'protection', 'نصائح لحماية الأجهزة المحمولة', 'mobile-alt', '#43A047'),
('حماية الحاسوب', 'computer-protection', 'protection', 'نصائح لحماية الأجهزة واللابتوب', 'laptop', '#1A73E8'),
('الهندسة الاجتماعية', 'social-engineering', 'protection', 'التوعية بهجمات الهندسة الاجتماعية', 'user-secret', '#FB8C00'),
('أدوات التوعية', 'tools', 'tools', 'أدوات مفيدة للتوعية الأمنية', 'tools', '#7B1FA2'),
('أسئلة شائعة', 'faq', 'general', 'الأسئلة الشائعة حول الأمن السيبراني', 'question-circle', '#00ACC1');

-- =====================================================================
-- إدخال الإعدادات الافتراضية
-- =====================================================================
INSERT INTO settings (setting_key, setting_value, setting_type, description, group_name, is_public) VALUES
('site_name', 'أمان اليمن', 'string', 'اسم الموقع', 'general', 1),
('site_description', 'منصة التوعية السيبرانية الشاملة في اليمن', 'string', 'وصف الموقع', 'general', 1),
('site_keywords', 'توعية رقمية, أمان سيبراني, حماية, اليمن', 'string', 'الكلمات المفتاحية', 'general', 1),
('site_author', 'أمان اليمن', 'string', 'مؤلف الموقع', 'general', 0),
('site_language', 'ar', 'string', 'لغة الموقع الافتراضية', 'general', 1),
('contact_email', 'info@aman-yemen.com', 'string', 'البريد الإلكتروني للتواصل', 'contact', 1),
('contact_phone', '+967 1 234 567', 'string', 'رقم الهاتف', 'contact', 1),
('contact_address', 'صنعاء، اليمن', 'string', 'العنوان', 'contact', 1),
('social_facebook', '', 'string', 'رابط فيسبوك', 'social', 1),
('social_twitter', '', 'string', 'رابط تويتر', 'social', 1),
('social_youtube', '', 'string', 'رابط يوتيوب', 'social', 1),
('social_telegram', '', 'string', 'رابط تيليجرام', 'social', 1),
('maintenance_mode', '0', 'boolean', 'وضع الصيانة', 'system', 0),
('reports_per_page', '10', 'integer', 'عدد البلاغات في الصفحة', 'system', 0),
('news_per_page', '10', 'integer', 'عدد الأخبار في الصفحة', 'system', 0),
('enable_registration', '0', 'boolean', 'تفعيل تسجيل المستخدمين', 'system', 0),
('max_upload_size', '5242880', 'integer', 'أقصى حجم للرفع بالبايت (5MB)', 'system', 0);

-- =====================================================================
-- إنشاء بعض الأخبار الافتراضية
-- =====================================================================
INSERT INTO news (category_id, title, slug, summary, content, author, status, is_featured, published_at) VALUES
(1, 'أمان اليمن يُطلق منصة التوعية السيبرانية الشاملة', 'aman-yemen-launch', 
'يسر فريق أمان اليمن الإعلان عن إطلاق منصته الجديدة للتوعية السيبرانية الشاملة...',
'<h2>مرحباً بكم في منصة أمان اليمن</h2><p>يسر فريق أمان اليمن الإعلان عن إطلاق منصته الجديدة للتوعية السيبرانية الشاملة. تهدف هذه المنصة إلى رفع مستوى الوعي الرقمي لدى المواطنين والمؤسسات في الجمهورية اليمنية.</p><h3>أهداف المنصة</h3><ul><li>توعية الأفراد بالمخاطر السيبرانية</li><li>توفير نصائح عملية للحماية</li><li>استقبال البلاغات الأمنية</li><li>نشر آخر التطورات الأمنية</li></ul>',
'فريق أمان اليمن', 'published', 1, NOW()),
(2, 'تحذير: موجة جديدة من هجمات التصيد الاحتيالي', 'new-phishing-wave',
'نحذر المواطنين من موجة جديدة من هجمات التصيد الاحتيالي التي تستهدف الحسابات الشخصية...',
'<h2>تحذير أمني</h2><p>رصد فريق أمان اليمن موجة جديدة من هجمات التصيد الاحتيالي تستهدف المستخدمين في اليمن. تستخدم هذه الهجمات أساليب احتيالية متطورة.</p><h3>كيفية الحماية</h3><p>لا تضغط على روابط مشبوهة ولا تشارك معلوماتك الشخصية مع أي جهة غير موثوقة.</p>',
'فريق أمان اليمن', 'published', 0, NOW()),
(3, '10 نصائح لحماية هاتفك الذكي من الاختراق', 'smartphone-protection-tips',
'تعرف على أهم النصائح لحماية هاتفك الذكي من الاختراق والتهديدات الأمنية...',
'<h2>حماية الهاتف الذكي</h2><p>أصبحت الهواتف الذكية جزءاً أساسياً من حياتنا اليومية، لذا من الضروري حمايتها من الاختراق.</p><h3>النصائح العشر</h3><ol><li>حدث نظام التشغيل بانتظام</li><li>استخدم تطبيقات الحماية</li><li>لا تثبت تطبيقات من مصادر مجهولة</li><li>استخدم كلمة مرور قوية</li><li>فعّل التحقق الثنائي</li></ol>',
'فريق أمان اليمن', 'published', 0, NOW());

-- =====================================================================
-- إنشاء بعض البلاغات الافتراضية للاختبار
-- =====================================================================
INSERT INTO reports (type, category, name, email, subject, message, priority, status) VALUES
('report', 'malware', 'أحمد محمد', 'ahmed@example.com', 'مشكلة في الحاسوب',
'لدي فيروس في جهازي يطلب فدية، أرجو المساعدة في إزالته.', 'high', 'pending'),
('inquiry', 'general', 'سارة علي', 'sara@example.com', 'استفسار عن التوعية',
'هل توفرون دورات تدريبية للشركات حول الأمن السيبراني؟', 'low', 'in_progress'),
('report', 'phishing', 'خالد حسن', 'khalid@example.com', 'حساب مخترق',
'تم اختراق حسابي على وسائل التواصل الاجتماعي.', 'critical', 'pending');

-- =====================================================================
-- إنشاء فهرس لتحسين الأداء
-- =====================================================================
-- إضافة فهارس إضافية لتحسين الأداء في الجداول الكبيرة
CREATE INDEX idx_news_status_published ON news(status, published_at);
CREATE INDEX idx_reports_status_created ON reports(status, created_at);
CREATE INDEX idx_users_active ON users(is_active, role);

-- =====================================================================
-- نهاية ملف إنشاء قاعدة البيانات
-- =====================================================================
