<?php
/**
 * صفحة تعديل الخبر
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

// التحقق من وجود معرف الخبر
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: news.php');
    exit;
}

$id = (int)$_GET['id'];

// جلب بيانات الخبر
$query = "SELECT * FROM news WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->execute([$id]);
$news = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$news) {
    header('Location: news.php');
    exit;
}

// جلب التصنيفات
$query = "SELECT * FROM categories WHERE type = 'news' ORDER BY name ASC";
$stmt = $conn->prepare($query);
$stmt->execute();
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// معالجة نموذج التحديث
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $summary = trim($_POST['summary'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $category_id = (int)($_POST['category_id'] ?? 0);
    $author = trim($_POST['author'] ?? '');
    $status = $_POST['status'] ?? 'active';
    $remove_image = isset($_POST['remove_image']);
    
    // التحقق من البيانات
    $errors = [];
    
    if (empty($title)) {
        $errors[] = 'عنوان الخبر مطلوب';
    }
    
    if (empty($summary)) {
        $errors[] = 'ملخص الخبر مطلوب';
    }
    
    if (empty($content)) {
        $errors[] = 'محتوى الخبر مطلوب';
    }
    
    if (empty($author)) {
        $author = $_SESSION['admin_username'] ?? 'المشرف';
    }
    
    $image = $news['image']; // الاحتفاظ بالصورة القديمة افتراضياً
    
    // معالجة الصورة الجديدة
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = '../uploads/';
        
        // إنشاء المجلد إذا لم يكن موجوداً
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $maxSize = 5 * 1024 * 1024; // 5 ميجابايت
        
        $fileType = $_FILES['image']['type'];
        $fileSize = $_FILES['image']['size'];
        $fileName = $_FILES['image']['name'];
        $fileTmp = $_FILES['image']['tmp_name'];
        
        if (!in_array($fileType, $allowedTypes)) {
            $errors[] = 'نوع الملف غير مسموح به. يُرجى رفع صورة بصيغة JPG أو PNG أو GIF أو WebP';
        }
        
        if ($fileSize > $maxSize) {
            $errors[] = 'حجم الصورة كبير جداً. الحد الأقصى هو 5 ميجابايت';
        }
        
        if (empty($errors)) {
            // حذف الصورة القديمة إذا كانت موجودة
            if (!empty($image)) {
                $oldImagePath = $uploadDir . $image;
                if (file_exists($oldImagePath)) {
                    unlink($oldImagePath);
                }
            }
            
            // إنشاء اسم ملف فريد
            $extension = pathinfo($fileName, PATHINFO_EXTENSION);
            $newFileName = uniqid('news_') . '.' . $extension;
            $targetPath = $uploadDir . $newFileName;
            
            if (move_uploaded_file($fileTmp, $targetPath)) {
                $image = $newFileName;
            } else {
                $errors[] = 'فشل في رفع الصورة';
            }
        }
    }
    
    // إزالة الصورة
    if ($remove_image && !empty($image)) {
        $uploadDir = '../uploads/';
        $oldImagePath = $uploadDir . $image;
        if (file_exists($oldImagePath)) {
            unlink($oldImagePath);
        }
        $image = '';
    }
    
    // إذا لا توجد أخطاء، تحديث البيانات
    if (empty($errors)) {
        $query = "UPDATE news SET title = ?, summary = ?, content = ?, category_id = ?, author = ?, status = ?, image = ?, updated_at = NOW() WHERE id = ?";
        $stmt = $conn->prepare($query);
        
        if ($stmt->execute([$title, $summary, $content, $category_id, $author, $status, $image, $id])) {
            $message = 'تم تحديث الخبر بنجاح';
            $messageType = 'success';
            
            // إعادة جلب البيانات المحدثة
            $query = "SELECT * FROM news WHERE id = ?";
            $stmt = $conn->prepare($query);
            $stmt->execute([$id]);
            $news = $stmt->fetch(PDO::FETCH_ASSOC);
        } else {
            $message = 'حدث خطأ أثناء تحديث الخبر';
            $messageType = 'danger';
        }
    } else {
        $message = implode('<br>', $errors);
        $messageType = 'danger';
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تعديل الخبر - أمان اليمن</title>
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
        
        .form-container {
            background: var(--bg-white);
            border-radius: var(--radius-lg);
            padding: 35px;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--border-color);
        }
        
        .form-section {
            margin-bottom: 30px;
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
        
        .form-group label .required {
            color: var(--danger-color);
            margin-right: 3px;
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
        
        select.form-control {
            cursor: pointer;
        }
        
        .char-count {
            text-align: left;
            font-size: 0.85rem;
            color: var(--text-light);
            margin-top: 5px;
        }
        
        .char-count.warning {
            color: var(--warning-color);
        }
        
        .char-count.danger {
            color: var(--danger-color);
        }
        
        /* منطقة رفع الصورة */
        .image-upload-area {
            border: 2px dashed var(--border-color);
            border-radius: var(--radius-md);
            padding: 40px;
            text-align: center;
            cursor: pointer;
            transition: all var(--transition-speed) ease;
            background: var(--bg-light);
        }
        
        .image-upload-area:hover {
            border-color: var(--primary-color);
            background: rgba(15, 76, 129, 0.02);
        }
        
        .image-upload-area.dragover {
            border-color: var(--primary-color);
            background: rgba(15, 76, 129, 0.05);
        }
        
        .image-upload-area i {
            font-size: 3rem;
            color: var(--text-light);
            margin-bottom: 15px;
        }
        
        .image-upload-area p {
            color: var(--text-light);
            margin-bottom: 10px;
        }
        
        .image-upload-area .upload-hint {
            font-size: 0.85rem;
            color: var(--text-light);
        }
        
        #imageInput {
            display: none;
        }
        
        .image-preview {
            margin-top: 20px;
            display: none;
        }
        
        .image-preview img {
            max-width: 300px;
            max-height: 200px;
            border-radius: var(--radius-md);
            box-shadow: var(--shadow-sm);
        }
        
        .image-preview .remove-image {
            display: inline-block;
            margin-top: 10px;
            padding: 8px 15px;
            background: rgba(229, 57, 53, 0.1);
            color: var(--danger-color);
            border: none;
            border-radius: var(--radius-sm);
            cursor: pointer;
            font-size: 0.85rem;
            transition: all var(--transition-speed) ease;
        }
        
        .image-preview .remove-image:hover {
            background: var(--danger-color);
            color: white;
        }
        
        .existing-image {
            margin-top: 20px;
            padding: 15px;
            background: var(--bg-light);
            border-radius: var(--radius-md);
        }
        
        .existing-image img {
            max-width: 200px;
            max-height: 150px;
            border-radius: var(--radius-sm);
            display: block;
            margin-bottom: 10px;
        }
        
        /* خيارات الحالة */
        .status-options {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }
        
        .status-option {
            flex: 1;
            min-width: 150px;
        }
        
        .status-option input {
            display: none;
        }
        
        .status-option label {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 15px 20px;
            border: 2px solid var(--border-color);
            border-radius: var(--radius-md);
            cursor: pointer;
            transition: all var(--transition-speed) ease;
        }
        
        .status-option input:checked + label {
            border-color: var(--primary-color);
            background: rgba(15, 76, 129, 0.05);
        }
        
        .status-option label i {
            font-size: 1.2rem;
        }
        
        .status-option.status-active label {
            color: var(--success-color);
        }
        
        .status-option.status-inactive label {
            color: var(--text-light);
        }
        
        /* معلومات الخبر */
        .news-meta-info {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
            padding: 15px 20px;
            background: var(--bg-light);
            border-radius: var(--radius-md);
            margin-bottom: 25px;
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
        
        .meta-item strong {
            color: var(--text-dark);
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
        
        @media (max-width: 768px) {
            .page-content {
                padding: 20px;
            }
            
            .page-header-section {
                flex-direction: column;
                gap: 15px;
                align-items: flex-start;
            }
            
            .form-container {
                padding: 20px;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .status-options {
                flex-direction: column;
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
                <h1>تعديل الخبر</h1>
                <p>تعديل بيانات الخبر الموجود</p>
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
                <h1>تعديل الخبر</h1>
                <a href="news.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-right"></i>
                    العودة للأخبار
                </a>
            </div>

            <!-- عرض الرسائل -->
            <?php if (!empty($message)): ?>
                <div class="alert alert-<?php echo $messageType; ?>">
                    <i class="fas <?php echo $messageType === 'success' ? 'fa-check-circle' : 'fa-times-circle'; ?>"></i>
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <!-- معلومات الخبر -->
            <div class="news-meta-info">
                <div class="meta-item">
                    <i class="fas fa-calendar-alt"></i>
                    <span>تاريخ الإضافة: <strong><?php echo date('Y/m/d', strtotime($news['created_at'])); ?></strong></span>
                </div>
                <?php if (!empty($news['updated_at'])): ?>
                    <div class="meta-item">
                        <i class="fas fa-edit"></i>
                        <span>آخر تعديل: <strong><?php echo date('Y/m/d', strtotime($news['updated_at'])); ?></strong></span>
                    </div>
                <?php endif; ?>
                <div class="meta-item">
                    <i class="fas fa-eye"></i>
                    <span>المشاهدات: <strong><?php echo number_format($news['views'] ?? 0); ?></strong></span>
                </div>
            </div>

            <!-- نموذج تعديل الخبر -->
            <form method="POST" enctype="multipart/form-data" class="form-container" data-validate="true">
                <!-- معلومات الخبر الأساسية -->
                <div class="form-section">
                    <h3 class="form-section-title">
                        <i class="fas fa-info-circle"></i>
                        معلومات الخبر الأساسية
                    </h3>
                    
                    <div class="form-group">
                        <label for="title">عنوان الخبر <span class="required">*</span></label>
                        <input type="text" id="title" name="title" class="form-control" 
                               placeholder="أدخل عنوان الخبر..."
                               value="<?php echo htmlspecialchars($news['title'] ?? ''); ?>"
                               maxlength="200"
                               oninput="updateCharCount('titleCount', this.value.length, 200)"
                               required>
                        <div class="char-count" id="titleCount"><?php echo strlen($news['title'] ?? ''); ?> / 200 حرف</div>
                    </div>
                    
                    <div class="form-group">
                        <label for="summary">ملخص الخبر <span class="required">*</span></label>
                        <textarea id="summary" name="summary" class="form-control" 
                                  placeholder="ملخص قصير للخبر يظهر في الصفحة الرئيسية..."
                                  maxlength="500"
                                  oninput="updateCharCount('summaryCount', this.value.length, 500)"
                                  required><?php echo htmlspecialchars($news['summary'] ?? ''); ?></textarea>
                        <div class="char-count" id="summaryCount"><?php echo strlen($news['summary'] ?? ''); ?> / 500 حرف</div>
                    </div>
                    
                    <div class="form-group">
                        <label for="category_id">التصنيف</label>
                        <select id="category_id" name="category_id" class="form-control">
                            <option value="">-- اختر التصنيف --</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>"
                                        <?php echo ($news['category_id'] ?? 0) == $cat['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- محتوى الخبر -->
                <div class="form-section">
                    <h3 class="form-section-title">
                        <i class="fas fa-paragraph"></i>
                        محتوى الخبر
                    </h3>
                    
                    <div class="form-group">
                        <label for="content">محتوى الخبر الكامل <span class="required">*</span></label>
                        <textarea id="content" name="content" class="form-control" 
                                  placeholder="اكتب الخبر الكامل هنا..."
                                  style="min-height: 300px;"
                                  required><?php echo htmlspecialchars($news['content'] ?? ''); ?></textarea>
                    </div>
                </div>

                <!-- صورة الخبر -->
                <div class="form-section">
                    <h3 class="form-section-title">
                        <i class="fas fa-image"></i>
                        صورة الخبر
                    </h3>
                    
                    <?php if (!empty($news['image'])): ?>
                        <div class="existing-image" id="existingImage">
                            <img src="../uploads/<?php echo htmlspecialchars($news['image']); ?>" alt="صورة الخبر الحالية">
                            <div>
                                <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                                    <input type="checkbox" name="remove_image" value="1">
                                    <span>إزالة الصورة الحالية</span>
                                </label>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <div class="image-upload-area" id="imageUploadArea" onclick="document.getElementById('imageInput').click()"
                         style="<?php echo !empty($news['image']) ? 'margin-top: 20px;' : ''; ?>">
                        <i class="fas fa-cloud-upload-alt"></i>
                        <p>اسحب وأفلت الصورة الجديدة هنا أو انقر للاختيار</p>
                        <span class="upload-hint">الصيغ المسموحة: JPG, PNG, GIF, WebP (الحد الأقصى: 5 ميجابايت)</span>
                    </div>
                    
                    <input type="file" id="imageInput" name="image" accept="image/*" onchange="previewImage(event)">
                    
                    <div class="image-preview" id="imagePreview">
                        <img id="previewImg" src="" alt="معاينة الصورة">
                        <br>
                        <button type="button" class="remove-image" onclick="removeImage()">
                            <i class="fas fa-times"></i>
                            إلغاء الصورة الجديدة
                        </button>
                    </div>
                </div>

                <!-- معلومات إضافية -->
                <div class="form-section">
                    <h3 class="form-section-title">
                        <i class="fas fa-user-edit"></i>
                        معلومات إضافية
                    </h3>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="author">اسم الكاتب</label>
                            <input type="text" id="author" name="author" class="form-control" 
                                   placeholder="اسم الكاتب..."
                                   value="<?php echo htmlspecialchars($news['author'] ?? ($_SESSION['admin_username'] ?? '')); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="status">حالة النشر</label>
                            <div class="status-options">
                                <div class="status-option status-active">
                                    <input type="radio" id="statusActive" name="status" value="active" 
                                           <?php echo (!isset($news['status']) || $news['status'] === 'active') ? 'checked' : ''; ?>>
                                    <label for="statusActive">
                                        <i class="fas fa-check-circle"></i>
                                        <span>نشر الآن</span>
                                    </label>
                                </div>
                                
                                <div class="status-option status-inactive">
                                    <input type="radio" id="statusInactive" name="status" value="inactive"
                                           <?php echo (isset($news['status']) && $news['status'] === 'inactive') ? 'checked' : ''; ?>>
                                    <label for="statusInactive">
                                        <i class="fas fa-eye-slash"></i>
                                        <span>حفظ كمسودة</span>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- أزرار الإرسال -->
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i>
                        حفظ التغييرات
                    </button>
                    <a href="news.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i>
                        إلغاء
                    </a>
                </div>
            </form>
        </div>
    </main>

    <script src="../js/admin.js"></script>
    <script>
        // تحديث عداد الأحرف
        function updateCharCount(elementId, current, max) {
            const element = document.getElementById(elementId);
            element.textContent = current + ' / ' + max + ' حرف';
            
            element.classList.remove('warning', 'danger');
            if (current >= max * 0.9) {
                element.classList.add('danger');
            } else if (current >= max * 0.75) {
                element.classList.add('warning');
            }
        }
        
        // تهيئة عداد الأحرف للنماذج المحملة مسبقاً
        document.addEventListener('DOMContentLoaded', function() {
            const titleInput = document.getElementById('title');
            const summaryInput = document.getElementById('summary');
            
            if (titleInput.value) {
                updateCharCount('titleCount', titleInput.value.length, 200);
            }
            
            if (summaryInput.value) {
                updateCharCount('summaryCount', summaryInput.value.length, 500);
            }
        });
        
        // معاينة الصورة
        function previewImage(event) {
            const file = event.target.files[0];
            if (file) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    document.getElementById('previewImg').src = e.target.result;
                    document.getElementById('imagePreview').style.display = 'block';
                    document.getElementById('imageUploadArea').style.display = 'none';
                    
                    // إخفاء الصورة القديمة
                    const existingImage = document.getElementById('existingImage');
                    if (existingImage) {
                        existingImage.style.display = 'none';
                    }
                }
                
                reader.readAsDataURL(file);
            }
        }
        
        // إزالة الصورة
        function removeImage() {
            document.getElementById('imageInput').value = '';
            document.getElementById('previewImg').src = '';
            document.getElementById('imagePreview').style.display = 'none';
            document.getElementById('imageUploadArea').style.display = 'block';
        }
        
        // دعم السحب والإفلات
        const imageUploadArea = document.getElementById('imageUploadArea');
        
        imageUploadArea.addEventListener('dragover', function(e) {
            e.preventDefault();
            this.classList.add('dragover');
        });
        
        imageUploadArea.addEventListener('dragleave', function(e) {
            e.preventDefault();
            this.classList.remove('dragover');
        });
        
        imageUploadArea.addEventListener('drop', function(e) {
            e.preventDefault();
            this.classList.remove('dragover');
            
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                const fileInput = document.getElementById('imageInput');
                fileInput.files = files;
                previewImage({ target: fileInput });
            }
        });
    </script>
</body>
</html>
