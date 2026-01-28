/**
 * أمان اليمن - ملف الجافاسكريبت الرئيسي
 * Yemen Cyber Awareness Platform - Main JavaScript
 */

document.addEventListener('DOMContentLoaded', function () {
    // تهيئة جميع المكونات
    initMobileMenu();
    initBreakingNewsTicker();
    initStatisticsAnimation();
    initSecurityTabs();
    initPasswordChecker();
    initPasswordGenerator();
    initUrlChecker();
    initQuiz();
    initReportForm();
    initFaqAccordion();
    initAdminPanel();
    initScrollEffects();
    initNewsletter();
});

/* ============================================
   قائمة الجوال الجانبية
   ============================================ */
function initMobileMenu() {
    const menuToggle = document.querySelector('.mobile-toggle');
    const mobileSidebar = document.querySelector('.mobile-sidebar');
    const closeSidebar = document.querySelector('.close-sidebar');
    const sidebarOverlay = document.querySelector('.sidebar-overlay');
    const sidebarLinks = document.querySelectorAll('.sidebar-menu a');

    function openSidebar() {
        if (mobileSidebar && sidebarOverlay) {
            mobileSidebar.classList.add('active');
            sidebarOverlay.classList.add('active');
            document.body.style.overflow = 'hidden';
        }
    }

    function closeSidebarFunction() {
        if (mobileSidebar && sidebarOverlay) {
            mobileSidebar.classList.remove('active');
            sidebarOverlay.classList.remove('active');
            document.body.style.overflow = '';
        }
    }

    if (menuToggle && mobileSidebar) {
        menuToggle.addEventListener('click', function (e) {
            e.preventDefault();
            openSidebar();
        });

        if (closeSidebar) {
            closeSidebar.addEventListener('click', closeSidebarFunction);
        }

        if (sidebarOverlay) {
            sidebarOverlay.addEventListener('click', closeSidebarFunction);
        }

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && mobileSidebar.classList.contains('active')) {
                closeSidebarFunction();
            }
        });

        sidebarLinks.forEach(link => {
            link.addEventListener('click', function () {
                closeSidebarFunction();
            });
        });
    }
}

/* ============================================
   شريط الأخبار العاجلة
   ============================================ */
function initBreakingNewsTicker() {
    const tickerContent = document.querySelector('.ticker-content');
    if (tickerContent) {
        const items = tickerContent.querySelectorAll('.ticker-item');
        if (items.length > 0) {
            // تكرار العناصر لإنشاء تأثير الحركة المستمرة
            items.forEach(item => {
                const clone = item.cloneNode(true);
                tickerContent.appendChild(clone);
            });
        }
    }
}

/* ============================================
   الإحصائيات المتحركة
   ============================================ */
function initStatisticsAnimation() {
    const statNumbers = document.querySelectorAll('.stat-number[data-count]');

    const observerOptions = {
        threshold: 0.5
    };

    const observer = new IntersectionObserver(function (entries) {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const target = parseInt(entry.target.getAttribute('data-count'));
                animateNumber(entry.target, target);
                observer.unobserve(entry.target);
            }
        });
    }, observerOptions);

    statNumbers.forEach(stat => {
        observer.observe(stat);
    });
}

function animateNumber(element, target) {
    const duration = 2000;
    const start = 0;
    const startTime = performance.now();

    function update(currentTime) {
        const elapsed = currentTime - startTime;
        const progress = Math.min(elapsed / duration, 1);

        // دالة التخفيف
        const easeOut = 1 - Math.pow(1 - progress, 3);
        const current = Math.floor(start + (target - start) * easeOut);

        element.textContent = formatNumber(current);

        if (progress < 1) {
            requestAnimationFrame(update);
        } else {
            element.textContent = formatNumber(target);
        }
    }

    requestAnimationFrame(update);
}

function formatNumber(num) {
    return num.toLocaleString('ar-SA');
}

/* ============================================
   تبويبات الأمان
   ============================================ */
function initSecurityTabs() {
    const tabButtons = document.querySelectorAll('.tab-btn');
    const tabPanels = document.querySelectorAll('.tab-panel');
    tabButtons.forEach(button => {
        button.addEventListener('click', function () {
            const targetTab = this.getAttribute('data-tab');

            // إزالة النشاط من جميع الأزرار
            tabButtons.forEach(btn => btn.classList.remove('active'));
            // إضافة النشاط للزر الحالي
            this.classList.add('active');

            // إخفاء جميع المحتويات
            tabPanels.forEach(panel => {
                panel.classList.remove('active');
            });

            // إظهار المحتوى المستهدف
            const targetPanel = document.querySelector(`#${targetTab}`);
            if (targetPanel) {
                targetPanel.classList.add('active');
            }
        });
    });
}

/* ============================================
   فحص قوة كلمة المرور
   ============================================ */
function initPasswordChecker() {
    const passwordInput = document.getElementById('password-check-input');

    if (passwordInput) {
        const requirements = [
            { id: 'pass-req-length', regex: /.{8,}/ },
            { id: 'pass-req-upper', regex: /[A-Z]/ },
            { id: 'pass-req-lower', regex: /[a-z]/ },
            { id: 'pass-req-number', regex: /[0-9]/ },
            { id: 'pass-req-special', regex: /[!@#$%^&*(),.?":{}|<>]/ }
        ];

        passwordInput.addEventListener('input', function () {
            const password = this.value;
            let strength = 0;

            requirements.forEach(req => {
                const element = document.getElementById(req.id);
                if (element) {
                    if (req.regex.test(password)) {
                        element.classList.add('valid');
                        element.querySelector('i').classList.remove('fa-circle');
                        element.querySelector('i').classList.add('fa-check-circle');
                        strength += 20;
                    } else {
                        element.classList.remove('valid');
                        element.querySelector('i').classList.add('fa-circle');
                        element.querySelector('i').classList.remove('fa-check-circle');
                    }
                }
            });

            // تحديث شريط القوة
            const strengthFill = document.getElementById('password-strength-fill');
            const strengthText = document.getElementById('password-strength-text');

            if (strengthFill) {
                strengthFill.style.width = password.length === 0 ? '0%' : strength + '%';
                strengthFill.className = 'strength-fill';

                if (strength <= 20) {
                    strengthFill.classList.add('weak');
                    if (strengthText) strengthText.textContent = 'ضعيفة جداً';
                } else if (strength <= 40) {
                    strengthFill.classList.add('fair');
                    if (strengthText) strengthText.textContent = 'ضعيفة';
                } else if (strength <= 60) {
                    strengthFill.classList.add('good');
                    if (strengthText) strengthText.textContent = 'متوسطة';
                } else {
                    strengthFill.classList.add('strong');
                    if (strengthText) strengthText.textContent = 'قوية جداً';
                }
            }
        });
    }
}

/* ============================================
   مولد كلمات المرور
   ============================================ */
function initPasswordGenerator() {
    const generateBtn = document.getElementById('generate-password-btn');
    const passwordInput = document.getElementById('generated-password');
    const copyBtn = document.getElementById('copy-password');
    const refreshBtn = document.getElementById('regenerate-password');
    const lengthSlider = document.getElementById('password-length');
    const lengthValue = document.getElementById('pass-length-value');

    function generatePassword() {
        const length = parseInt(lengthSlider ? lengthSlider.value : 16);
        const chars = {
            uppercase: 'ABCDEFGHIJKLMNOPQRSTUVWXYZ',
            lowercase: 'abcdefghijklmnopqrstuvwxyz',
            numbers: '0123456789',
            symbols: '!@#$%^&*(),.?":{}|<>'
        };

        const checkboxes = {
            uppercase: document.getElementById('gen-uppercase'),
            lowercase: document.getElementById('gen-lowercase'),
            numbers: document.getElementById('gen-nums'),
            symbols: document.getElementById('gen-symbols')
        };

        let availableChars = '';

        for (const key in checkboxes) {
            if (checkboxes[key] && checkboxes[key].checked) {
                availableChars += chars[key];
            }
        }

        if (availableChars === '') {
            availableChars = chars.lowercase + chars.numbers;
        }

        let password = '';
        for (let i = 0; i < length; i++) {
            password += availableChars.charAt(Math.floor(Math.random() * availableChars.length));
        }

        return password;
    }

    // تحديث قيمة الطول
    if (lengthSlider && lengthValue) {
        lengthSlider.addEventListener('input', function () {
            lengthValue.textContent = this.value;
        });
    }

    // توليد كلمة المرور
    if (generateBtn && passwordInput) {
        generateBtn.addEventListener('click', function () {
            passwordInput.value = generatePassword();
        });

        // توليد كلمة مرور عند تحميل الصفحة
        passwordInput.value = generatePassword();
    }

    // نسخ كلمة المرور
    if (copyBtn && passwordInput) {
        copyBtn.addEventListener('click', function () {
            passwordInput.select();
            document.execCommand('copy');

            const icon = this.querySelector('i');
            const originalClass = icon.className;
            icon.className = 'fas fa-check';

            setTimeout(() => {
                icon.className = originalClass;
            }, 2000);
        });
    }

    // إعادة التوليد
    if (refreshBtn && passwordInput) {
        refreshBtn.addEventListener('click', function () {
            passwordInput.value = generatePassword();
        });
    }
}

/* ============================================
   فحص الروابط
   ============================================ */
function initUrlChecker() {
    const urlInput = document.getElementById('url-check-input');
    const checkBtn = document.getElementById('check-url-btn');
    const urlResult = document.getElementById('url-check-result');

    if (checkBtn && urlInput) {
        checkBtn.addEventListener('click', function () {
            const url = urlInput.value.trim();

            if (!url) {
                if (urlResult) {
                    urlResult.style.display = 'block';
                    urlResult.className = 'url-result warning';
                    urlResult.innerHTML = `
                        <div class="result-icon"><i class="fas fa-exclamation-triangle"></i></div>
                        <p class="result-text">الرجاء إدخال رابط للتحقق منه</p>
                    `;
                }
                return;
            }

            const result = analyzeUrl(url);

            if (urlResult) {
                urlResult.style.display = 'block';
                urlResult.className = 'url-result ' + result.status;

                let icon = '';
                if (result.status === 'safe') {
                    icon = '<i class="fas fa-check-circle"></i>';
                } else if (result.status === 'danger') {
                    icon = '<i class="fas fa-times-circle"></i>';
                } else {
                    icon = '<i class="fas fa-exclamation-triangle"></i>';
                }

                urlResult.innerHTML = `
                    <div class="result-icon">${icon}</div>
                    <p class="result-text">${result.message}</p>
                `;
            }
        });

        // فحص عند الضغط على Enter
        urlInput.addEventListener('keypress', function (e) {
            if (e.key === 'Enter') {
                checkBtn.click();
            }
        });
    }

    function analyzeUrl(url) {
        try {
            const urlObj = new URL(url);

            const suspiciousPatterns = [
                /login\./i,
                /secure\./i,
                /verify\./i,
                /update\./i,
                /account\./i,
                /bank\./i,
                /paypal/i,
                /\d{1,3}\.\d{1,3}\.\d{1,3}\.\d{1,3}/
            ];

            const isSuspicious = suspiciousPatterns.some(pattern => pattern.test(url));

            if (isSuspicious) {
                return {
                    status: 'warning',
                    message: 'هذا الرابط يحتوي على مؤشرات مشبوهة. تأكد من مصدره قبل المتابعة.'
                };
            }

            const maliciousExtensions = ['.exe', '.scr', '.bat', '.cmd', '.com', '.pif'];
            const hasMaliciousExtension = maliciousExtensions.some(ext => url.toLowerCase().endsWith(ext));

            if (hasMaliciousExtension) {
                return {
                    status: 'danger',
                    message: 'تحذير: هذا الرابط قد يحتوي على ملف خبيث!'
                };
            }

            if (url.length > 200) {
                return {
                    status: 'warning',
                    message: 'هذا الرابط طويل بشكل غير عادي. كن حذراً!'
                };
            }

            return {
                status: 'safe',
                message: 'لم يتم اكتشاف مؤشرات خبيثة واضحة، لكن كن حذراً دائماً.'
            };
        } catch (e) {
            return {
                status: 'warning',
                message: 'الرابط غير صالح. الرجاء إدخال رابط صحيح.'
            };
        }
    }
}

/* ============================================
   اختبار الوعي الأمني
   ============================================ */
function initQuiz() {
    const quizOptions = document.querySelectorAll('#quiz-se-options .quiz-option');
    const quizResult = document.getElementById('quiz-se-result');
    const nextQuestionBtn = document.getElementById('next-se-q');

    let currentQuestion = 0;

    // أسئلة الاختبار
    const quizQuestions = [
        {
            question: 'أي من هذه الرسائل يبدو رسالة تصيد احتيالي؟',
            options: [
                { text: 'رسالة من صديق تسألك كيف حالك', correct: false },
                { text: 'رسالة تدعي من البنك تطلب منك النقر على رابط لتحديث بياناتك', correct: true },
                { text: 'إشعار من متجر إلكتروني بتأكيد طلبية قمت بها', correct: false },
                { text: 'رسالة من تطبيق موثوق بتحديث للإعدادات', correct: false }
            ]
        },
        {
            question: 'ماذا يجب أن تفعل عند تلقي مكالمة من شخص يدّعي أنه من البنك؟',
            options: [
                { text: 'إعطائه معلوماتك الشخصية للتحقق', correct: false },
                { text: 'إغلاق المكالمة والاتصال بالبنك من رقمه الرسمي', correct: true },
                { text: 'سؤاله عن رقم حسابك للتأكد', correct: false },
                { text: 'إعطائه رمز التحقق الذي وصلك', correct: false }
            ]
        },
        {
            question: 'أي مما يلي يعد من علامات التصيد الاحتيالي؟',
            options: [
                { text: 'البريد الإلكتروني من عنوان معروف', correct: false },
                { text: 'طلب عاجل لإدخال كلمة المرور', correct: true },
                { text: 'رسالة بلغة عربية سليمة', correct: false },
                { text: 'توقيع رقمي معتمد', correct: false }
            ]
        }
    ];

    function loadQuestion() {
        if (currentQuestion >= quizQuestions.length) {
            currentQuestion = 0; // إعادة البدء
        }

        const q = quizQuestions[currentQuestion];
        const questionEl = document.getElementById('quiz-se');
        const optionsEl = document.getElementById('quiz-se-options');

        if (questionEl) {
            questionEl.innerHTML = `<p>${q.question} (${currentQuestion + 1}/${quizQuestions.length})</p>`;
        }

        if (optionsEl) {
            optionsEl.innerHTML = '';
            q.options.forEach((option, index) => {
                const button = document.createElement('button');
                button.className = 'quiz-option';
                button.setAttribute('data-correct', option.correct);
                button.textContent = option.text;
                button.addEventListener('click', selectOption);
                optionsEl.appendChild(button);
            });
        }

        if (quizResult) {
            quizResult.style.display = 'none';
        }
    }

    function selectOption(e) {
        const button = e.target;
        const isCorrect = button.getAttribute('data-correct') === 'true';

        const buttons = document.querySelectorAll('#quiz-se-options .quiz-option');
        buttons.forEach(btn => {
            btn.disabled = true;
            if (btn.getAttribute('data-correct') === 'true') {
                btn.classList.add('correct');
            }
        });

        if (!isCorrect) {
            button.classList.add('incorrect');
        }

        if (quizResult) {
            quizResult.style.display = 'block';
            const resultMsg = quizResult.querySelector('.result-msg');
            if (resultMsg) {
                resultMsg.textContent = isCorrect ? 'إجابة صحيحة! أحسنت.' : 'إجابة خاطئة. الجواب الصحيح محدد بالأخضر.';
            }
        }

        currentQuestion++;
    }

    if (nextQuestionBtn) {
        nextQuestionBtn.addEventListener('click', loadQuestion);
    }

    // تحميل السؤال الأول
    loadQuestion();
}

/* ============================================
   نموذج البلاغات
   ============================================ */
function initReportForm() {
    const reportForm = document.getElementById('report-form');
    const reportSuccess = document.getElementById('report-success');
    const newReportBtn = document.getElementById('new-report-btn');
    const fileInput = document.getElementById('report-files');
    const fileList = document.getElementById('file-list');

    // التعامل مع رفع الملفات
    if (fileInput && fileList) {
        fileInput.addEventListener('change', updateFileList);
    }

    function updateFileList() {
        const files = fileInput.files;

        if (fileList) {
            fileList.innerHTML = '';

            if (files.length > 0) {
                for (let i = 0; i < files.length; i++) {
                    const file = files[i];
                    const fileItem = document.createElement('div');
                    fileItem.className = 'file-item';
                    fileItem.innerHTML = `
                        <span><i class="fas fa-file"></i> ${file.name} (${formatFileSize(file.size)})</span>
                        <button type="button" data-index="${i}"><i class="fas fa-times"></i></button>
                    `;
                    fileList.appendChild(fileItem);
                }

                // إضافة حدث الحذف
                fileList.querySelectorAll('button').forEach(btn => {
                    btn.addEventListener('click', function () {
                        const index = parseInt(this.getAttribute('data-index'));
                        removeFile(index);
                    });
                });
            }
        }
    }

    function removeFile(index) {
        const dt = new DataTransfer();
        const files = fileInput.files;

        for (let i = 0; i < files.length; i++) {
            if (i !== index) {
                dt.items.add(files[i]);
            }
        }

        fileInput.files = dt.files;
        updateFileList();
    }

    function formatFileSize(bytes) {
        if (bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    }

    // إرسال النموذج
    if (reportForm) {
        reportForm.addEventListener('submit', function (e) {
            e.preventDefault();

            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;

            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> جاري الإرسال...';
            submitBtn.disabled = true;

            // محاكاة إرسال النموذج
            setTimeout(() => {
                // إنشاء رقم بلاغ عشوائي
                const reportNumber = 'REP-' + new Date().getFullYear() + '-' + Math.floor(10000 + Math.random() * 90000);
                document.getElementById('report-reference').textContent = reportNumber;

                // إظهار رسالة النجاح
                reportForm.style.display = 'none';
                if (reportSuccess) {
                    reportSuccess.style.display = 'block';
                }

                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }, 2000);
        });
    }

    // بلاغ جديد
    if (newReportBtn && reportForm && reportSuccess) {
        newReportBtn.addEventListener('click', function () {
            reportForm.reset();
            reportForm.style.display = 'block';
            reportSuccess.style.display = 'none';

            // إعادة تعيين قائمة الملفات
            if (fileList) {
                fileList.innerHTML = '';
            }
        });
    }
}

/* ============================================
   الأسئلة الشائعة (الأكورديون)
   ============================================ */
function initFaqAccordion() {
    const faqItems = document.querySelectorAll('.faq-item');

    faqItems.forEach(item => {
        const question = item.querySelector('.faq-question');

        if (question) {
            question.addEventListener('click', function () {
                const isActive = item.classList.contains('active');

                // إغلاق جميع العناصر الأخرى
                faqItems.forEach(otherItem => {
                    otherItem.classList.remove('active');
                });

                // تبديل العنصر الحالي
                if (!isActive) {
                    item.classList.add('active');
                }
            });
        }
    });
}

/* ============================================
   لوحة الإدارة
   ============================================ */
function initAdminPanel() {
    const adminToggle = document.getElementById('admin-toggle');
    const adminModal = document.getElementById('admin-modal');
    const closeAdmin = document.querySelector('.close-admin');
    const adminTabs = document.querySelectorAll('.admin-tab');
    const adminPanels = document.querySelectorAll('.admin-panel');

    // فتح/إغلاق لوحة الإدارة
    if (adminToggle && adminModal) {
        adminToggle.addEventListener('click', function () {
            adminModal.classList.add('active');
        });

        if (closeAdmin) {
            closeAdmin.addEventListener('click', function () {
                adminModal.classList.remove('active');
            });
        }

        adminModal.addEventListener('click', function (e) {
            if (e.target === adminModal) {
                adminModal.classList.remove('active');
            }
        });
    }

    // تبديل التبويبات
    adminTabs.forEach(tab => {
        tab.addEventListener('click', function () {
            const targetTab = this.getAttribute('data-admin-tab');

            adminTabs.forEach(t => t.classList.remove('active'));
            adminPanels.forEach(p => p.classList.remove('active'));

            this.classList.add('active');
            const targetPanel = document.getElementById(`${targetTab}-panel`);
            if (targetPanel) {
                targetPanel.classList.add('active');
            }
        });
    });

    // إضافة خبر جديد
    const addNewsForm = document.getElementById('add-news-form');
    if (addNewsForm) {
        addNewsForm.addEventListener('submit', function (e) {
            e.preventDefault();

            const title = document.getElementById('news-title').value;
            const type = document.getElementById('news-type').value;
            const content = document.getElementById('news-content').value;

            if (title && content) {
                addNewsItem(title, type, content);
                this.reset();
                showNotification('تم إضافة الخبر بنجاح!', 'success');
            }
        });
    }

    // إضافة تنبيه جديد
    const addAlertForm = document.getElementById('add-alert-form');
    if (addAlertForm) {
        addAlertForm.addEventListener('submit', function (e) {
            e.preventDefault();

            const alertText = document.getElementById('alert-text').value;

            if (alertText) {
                addAlertItem(alertText);
                this.reset();
                showNotification('تم إضافة التنبيه بنجاح!', 'success');
            }
        });
    }

    // تحديث عدد الزوار
    const updateVisitorsBtn = document.getElementById('update-visitors-btn');
    if (updateVisitorsBtn) {
        updateVisitorsBtn.addEventListener('click', function () {
            const newCount = document.getElementById('update-visitors').value;
            if (newCount) {
                document.getElementById('visitor-count').textContent = parseInt(newCount).toLocaleString();
                document.getElementById('total-visitors').textContent = newCount;
                showNotification('تم تحديث عدد الزوار!', 'success');
            }
        });
    }

    // تحميل البيانات المحفوظة
    loadSavedData();
}

function addNewsItem(title, type, content) {
    const newsList = document.getElementById('news-list');
    if (newsList) {
        const newsItem = document.createElement('div');
        newsItem.className = 'news-item';
        newsItem.innerHTML = `
            <span>${title}</span>
            <button onclick="this.parentElement.remove()"><i class="fas fa-trash"></i></button>
        `;
        newsList.insertBefore(newsItem, newsList.firstChild);

        // حفظ في localStorage
        saveNewsToStorage();
    }
}

function addAlertItem(text) {
    const alertsList = document.getElementById('alerts-list');
    if (alertsList) {
        const alertItem = document.createElement('div');
        alertItem.className = 'alert-item';
        alertItem.innerHTML = `
            <span>${text}</span>
            <button onclick="this.parentElement.remove()"><i class="fas fa-trash"></i></button>
        `;
        alertsList.insertBefore(alertItem, alertsList.firstChild);

        // حفظ في localStorage
        saveAlertsToStorage();
    }
}

function saveNewsToStorage() {
    const newsList = document.getElementById('news-list');
    const news = [];
    if (newsList) {
        newsList.querySelectorAll('.news-item').forEach(item => {
            news.push(item.querySelector('span').textContent);
        });
        localStorage.setItem('aman_yemen_news', JSON.stringify(news));
    }
}

function saveAlertsToStorage() {
    const alertsList = document.getElementById('alerts-list');
    const alerts = [];
    if (alertsList) {
        alertsList.querySelectorAll('.alert-item').forEach(item => {
            alerts.push(item.querySelector('span').textContent);
        });
        localStorage.setItem('aman_yemen_alerts', JSON.stringify(alerts));
    }
}

function loadSavedData() {
    // تحميل الأخبار
    const savedNews = localStorage.getItem('aman_yemen_news');
    if (savedNews) {
        const news = JSON.parse(savedNews);
        const newsList = document.getElementById('news-list');
        if (newsList) {
            newsList.innerHTML = '';
            news.forEach(title => {
                const newsItem = document.createElement('div');
                newsItem.className = 'news-item';
                newsItem.innerHTML = `
                    <span>${title}</span>
                    <button onclick="this.parentElement.remove(); saveNewsToStorage();"><i class="fas fa-trash"></i></button>
                `;
                newsList.appendChild(newsItem);
            });
        }
    }

    // تحميل التنبيهات
    const savedAlerts = localStorage.getItem('aman_yemen_alerts');
    if (savedAlerts) {
        const alerts = JSON.parse(savedAlerts);
        const alertsList = document.getElementById('alerts-list');
        if (alertsList) {
            alertsList.innerHTML = '';
            alerts.forEach(text => {
                const alertItem = document.createElement('div');
                alertItem.className = 'alert-item';
                alertItem.innerHTML = `
                    <span>${text}</span>
                    <button onclick="this.parentElement.remove(); saveAlertsToStorage();"><i class="fas fa-trash"></i></button>
                `;
                alertsList.appendChild(alertItem);
            });
        }
    }
}

/* ============================================
   تأثيرات التمرير
   ============================================ */
function initScrollEffects() {
    // التنقل السلس للروابط
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            const targetId = this.getAttribute('href');
            if (targetId === '#') return;

            const targetElement = document.querySelector(targetId);
            if (targetElement) {
                e.preventDefault();

                const headerHeight = document.querySelector('.main-header').offsetHeight;
                const tickerHeight = document.querySelector('.breaking-news-ticker')?.offsetHeight || 0;
                const targetPosition = targetElement.offsetTop - headerHeight - tickerHeight - 20;

                window.scrollTo({
                    top: targetPosition,
                    behavior: 'smooth'
                });
            }
        });
    });

    // تحديث الرابط النشط في القائمة
    const sections = document.querySelectorAll('section[id]');
    const navLinks = document.querySelectorAll('.nav-list a');

    window.addEventListener('scroll', function () {
        let current = '';
        const headerHeight = document.querySelector('.main-header').offsetHeight;
        const tickerHeight = document.querySelector('.breaking-news-ticker')?.offsetHeight || 0;

        sections.forEach(section => {
            const sectionTop = section.offsetTop - headerHeight - tickerHeight - 100;
            const sectionHeight = section.offsetHeight;

            if (window.pageYOffset >= sectionTop && window.pageYOffset < sectionTop + sectionHeight) {
                current = section.getAttribute('id');
            }
        });

        navLinks.forEach(link => {
            link.classList.remove('active');
            if (link.getAttribute('href') === `#${current}`) {
                link.classList.add('active');
            }
        });
    });

    // تأثير الظهور عند التمرير
    const animatedElements = document.querySelectorAll('.news-card, .guide-card, .pc-card, .se-card, .tool-card, .tip-item, .type-item');

    const animationObserver = new IntersectionObserver(function (entries) {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
                animationObserver.unobserve(entry.target);
            }
        });
    }, {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    });

    animatedElements.forEach(el => {
        el.style.opacity = '0';
        el.style.transform = 'translateY(20px)';
        el.style.transition = 'all 0.6s ease';
        animationObserver.observe(el);
    });
}

/* ============================================
   النشرة البريدية
   ============================================ */
function initNewsletter() {
    const newsletterForms = document.querySelectorAll('.newsletter-form');

    newsletterForms.forEach(form => {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            const email = this.querySelector('input[type="email"]').value;

            if (isValidEmail(email)) {
                showNotification('شكراً لاشتراكك في النشرة البريدية!', 'success');
                this.reset();
            } else {
                showNotification('الرجاء إدخال بريد إلكتروني صحيح', 'error');
            }
        });
    });
}

/* ============================================
   أدوات مساعدة
   ============================================ */

// دالة للانتقال إلى قسم
function scrollToSection(sectionId) {
    const section = document.getElementById(sectionId);
    if (section) {
        const headerHeight = document.querySelector('.main-header').offsetHeight;
        const tickerHeight = document.querySelector('.breaking-news-ticker')?.offsetHeight || 0;
        const targetPosition = section.offsetTop - headerHeight - tickerHeight - 20;

        window.scrollTo({
            top: targetPosition,
            behavior: 'smooth'
        });
    }
}

// دالة للتحقق من صحة البريد الإلكتروني
function isValidEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
}

// دالة لإظهار الإشعارات
function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.innerHTML = `
        <i class="fas fa-info-circle"></i>
        <span>${message}</span>
    `;

    const colors = {
        success: '#2A9D8F',
        error: '#E63946',
        info: '#0075FF',
        warning: '#F59E0B'
    };

    notification.style.cssText = `
        position: fixed;
        bottom: 30px;
        left: 50%;
        transform: translateX(-50%) translateY(100px);
        padding: 16px 28px;
        background: ${colors[type] || colors.info};
        color: white;
        border-radius: 10px;
        display: flex;
        align-items: center;
        gap: 12px;
        z-index: 6000;
        font-family: 'Cairo', sans-serif;
        font-size: 15px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        transition: transform 0.4s ease;
    `;

    document.body.appendChild(notification);

    // إظهار الإشعار
    setTimeout(() => {
        notification.style.transform = 'translateX(-50%) translateY(0)';
    }, 10);

    // إزالة الإشعار بعد 3 ثوانٍ
    setTimeout(() => {
        notification.style.transform = 'translateX(-50%) translateY(100px)';
        setTimeout(() => {
            notification.remove();
        }, 400);
    }, 3000);
}



