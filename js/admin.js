/**
 * لوحة تحكم أمان اليمن - ملف JavaScript
 * يحتوي على جميع الوظائف التفاعلية للوحة التحكم
 */

document.addEventListener('DOMContentLoaded', function() {
    // تهيئة جميع المكونات عند تحميل الصفحة
    initSidebarToggle();
    initConfirmDialogs();
    initAutoHideAlerts();
    initFormValidation();
    initTableActions();
    initSearchFunctionality();
    initStatusFilters();
});

/**
 * تبديل القائمة الجانبية في الأجهزة المحمولة
 */
function initSidebarToggle() {
    const toggleBtn = document.createElement('button');
    toggleBtn.className = 'sidebar-toggle';
    toggleBtn.innerHTML = '<i class="fas fa-bars"></i>';
    toggleBtn.setAttribute('aria-label', 'تبديل القائمة');
    
    const header = document.querySelector('.page-header');
    if (header) {
        header.insertBefore(toggleBtn, header.firstChild);
    }
    
    const sidebar = document.querySelector('.sidebar');
    
    toggleBtn.addEventListener('click', function() {
        sidebar.classList.toggle('active');
        const icon = this.querySelector('i');
        if (sidebar.classList.contains('active')) {
            icon.classList.remove('fa-bars');
            icon.classList.add('fa-times');
        } else {
            icon.classList.remove('fa-times');
            icon.classList.add('fa-bars');
        }
    });
    
    // إغلاق القائمة عند النقر خارجها في الشاشات الصغيرة
    document.addEventListener('click', function(e) {
        if (window.innerWidth <= 768) {
            if (!sidebar.contains(e.target) && !toggleBtn.contains(e.target)) {
                sidebar.classList.remove('active');
                const icon = toggleBtn.querySelector('i');
                icon.classList.remove('fa-times');
                icon.classList.add('fa-bars');
            }
        }
    });
}

/**
 * تهيئة مربعات الحوار للتأكيد
 */
function initConfirmDialogs() {
    const confirmLinks = document.querySelectorAll('.btn-delete, a[onclick*="delete"], button[onclick*="delete"]');
    
    confirmLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            // استخراج رسالة التأكيد من السمة data-confirm
            const message = this.getAttribute('data-confirm') || 'هل أنت متأكد من حذف هذا العنصر؟ لا يمكن التراجع عن هذا الإجراء.';
            
            if (!confirm(message)) {
                e.preventDefault();
                e.stopPropagation();
                return false;
            }
        });
    });
    
    // معالجة نماذج الحذف
    const deleteForms = document.querySelectorAll('form[method="post"]');
    deleteForms.forEach(form => {
        if (form.querySelector('input[name="action"][value="delete"]') ||
            form.querySelector('input[name="_action"][value="delete"]')) {
            
            form.addEventListener('submit', function(e) {
                const message = form.getAttribute('data-confirm') || 'هل أنت متأكد من حذف هذا العنصر؟ لا يمكن التراجع عن هذا الإجراء.';
                
                if (!confirm(message)) {
                    e.preventDefault();
                    return false;
                }
            });
        }
    });
}

/**
 * إخفاء التنبيهات تلقائياً بعد فترة
 */
function initAutoHideAlerts() {
    const alerts = document.querySelectorAll('.alert');
    
    alerts.forEach(alert => {
        // إضافة زر إغلاق إذا لم يكن موجوداً
        if (!alert.querySelector('.alert-close')) {
            const closeBtn = document.createElement('button');
            closeBtn.className = 'alert-close';
            closeBtn.innerHTML = '&times;';
            closeBtn.style.cssText = 'background: none; border: none; font-size: 1.5rem; cursor: pointer; padding: 0; margin-right: auto; color: inherit; opacity: 0.7;';
            alert.appendChild(closeBtn);
            
            closeBtn.addEventListener('click', function() {
                alert.style.opacity = '0';
                alert.style.transform = 'translateY(-10px)';
                setTimeout(() => alert.remove(), 300);
            });
        }
        
        // إخفاء تلقائي بعد 5 ثوانٍ
        setTimeout(() => {
            if (alert.parentElement) {
                alert.style.opacity = '0';
                alert.style.transform = 'translateY(-10px)';
                setTimeout(() => alert.remove(), 300);
            }
        }, 5000);
    });
}

/**
 * التحقق من صحة النماذج
 */
function initFormValidation() {
    const forms = document.querySelectorAll('form[data-validate]');
    
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            let isValid = true;
            const requiredFields = form.querySelectorAll('[required]');
            
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    isValid = false;
                    showFieldError(field, 'هذا الحقل مطلوب');
                } else {
                    clearFieldError(field);
                }
                
                // التحقق من البريد الإلكتروني
                if (field.type === 'email' && field.value) {
                    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                    if (!emailRegex.test(field.value)) {
                        isValid = false;
                        showFieldError(field, 'يرجى إدخال بريد إلكتروني صحيح');
                    }
                }
                
                // التحقق من رقم الهاتف
                if (field.type === 'tel' && field.value) {
                    const phoneRegex = /^[\d\s\-\+\(\)]{10,}$/;
                    if (!phoneRegex.test(field.value)) {
                        isValid = false;
                        showFieldError(field, 'يرجى إدخال رقم هاتف صحيح');
                    }
                }
            });
            
            if (!isValid) {
                e.preventDefault();
                
                // إضافة تأثير اهتزاز للنموذج
                form.style.animation = 'none';
                form.offsetHeight; // إجبار إعادة العرض
                form.style.animation = 'shake 0.5s ease';
            }
        });
        
        // إزالة رسالة الخطأ عند الكتابة
        const inputs = form.querySelectorAll('input, textarea, select');
        inputs.forEach(input => {
            input.addEventListener('input', function() {
                clearFieldError(this);
            });
        });
    });
}

/**
 * عرض خطأ الحقل
 */
function showFieldError(field, message) {
    clearFieldError(field);
    
    field.style.borderColor = '#E53935';
    
    const errorDiv = document.createElement('div');
    errorDiv.className = 'field-error';
    errorDiv.style.cssText = 'color: #E53935; font-size: 0.85rem; margin-top: 5px;';
    errorDiv.textContent = message;
    
    field.parentElement.appendChild(errorDiv);
}

/**
 * مسح خطأ الحقل
 */
function clearFieldError(field) {
    field.style.borderColor = '';
    const parent = field.parentElement;
    const errorDiv = parent.querySelector('.field-error');
    if (errorDiv) {
        errorDiv.remove();
    }
}

/**
 * تهيئة إجراءات الجداول
 */
function initTableActions() {
    // تحديد جميع الصفوف عند النقر على مربع الاختيار الرئيسي
    const mainCheckbox = document.querySelector('.table-container input[type="checkbox"][name="select_all"]');
    if (mainCheckbox) {
        mainCheckbox.addEventListener('change', function() {
            const checkboxes = document.querySelectorAll('.table-container input[type="checkbox"]:not([name="select_all"])');
            checkboxes.forEach(cb => {
                cb.checked = this.checked;
            });
            updateBulkActions();
        });
        
        // إضافة حالة محددة للصف عند تحديد المربع
        const rowCheckboxes = document.querySelectorAll('.table-container tbody input[type="checkbox"]');
        rowCheckboxes.forEach(cb => {
            cb.addEventListener('change', function() {
                const row = this.closest('tr');
                if (this.checked) {
                    row.classList.add('selected');
                } else {
                    row.classList.remove('selected');
                }
                updateBulkActions();
            });
        });
    }
    
    // تحديث أزرار الإجراءات الجماعية
    function updateBulkActions() {
        const selectedCount = document.querySelectorAll('.table-container tbody input[type="checkbox"]:checked').length;
        const bulkActions = document.querySelector('.bulk-actions');
        
        if (bulkActions) {
            const countSpan = bulkActions.querySelector('.selected-count');
            if (countSpan) {
                countSpan.textContent = selectedCount;
            }
            
            bulkActions.style.display = selectedCount > 0 ? 'flex' : 'none';
        }
    }
}

/**
 * تهيئة وظيفة البحث
 */
function initSearchFunctionality() {
    const searchInputs = document.querySelectorAll('.search-input, input[name="search"]');
    
    searchInputs.forEach(input => {
        // البحث الفوري عند الكتابة
        input.addEventListener('input', debounce(function() {
            const table = this.closest('.table-container, .content-area');
            if (table) {
                filterTable(table, this.value);
            }
        }, 300));
        
        // البحث عند الضغط على Enter
        input.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                const table = this.closest('.table-container, .content-area');
                if (table) {
                    filterTable(table, this.value);
                }
            }
        });
    });
}

/**
 * تصفية الجدول بناءً على نص البحث
 */
function filterTable(container, searchTerm) {
    const rows = container.querySelectorAll('tbody tr');
    const term = searchTerm.toLowerCase().trim();
    
    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        if (term === '' || text.includes(term)) {
            row.style.display = '';
            row.classList.remove('hidden');
        } else {
            row.style.display = 'none';
            row.classList.add('hidden');
        }
    });
    
    // عرض رسالة إذا لم توجد نتائج
    const visibleRows = container.querySelectorAll('tbody tr:not(.hidden)');
    let emptyMessage = container.querySelector('.no-results-message');
    
    if (visibleRows.length === 0 && term !== '') {
        if (!emptyMessage) {
            emptyMessage = document.createElement('div');
            emptyMessage.className = 'no-results-message';
            emptyMessage.style.cssText = 'text-align: center; padding: 40px; color: #718096; font-style: italic;';
            emptyMessage.textContent = 'لا توجد نتائج تطابق بحثك';
            
            const tbody = container.querySelector('tbody');
            if (tbody) {
                tbody.parentElement.insertBefore(emptyMessage, tbody.nextSibling);
            }
        }
    } else if (emptyMessage) {
        emptyMessage.remove();
    }
}

/**
 * تهيئة فلاتر الحالة
 */
function initStatusFilters() {
    const statusFilters = document.querySelectorAll('.status-filter, select[name="status_filter"]');
    
    statusFilters.forEach(filter => {
        filter.addEventListener('change', function() {
            const table = this.closest('.table-container, .content-area');
            if (table) {
                const status = this.value;
                const rows = table.querySelectorAll('tbody tr');
                
                rows.forEach(row => {
                    if (status === '' || row.dataset.status === status) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                });
            }
        });
    });
}

/**
 * دالة Debounce للتأخير في التنفيذ
 */
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func.apply(this, args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

/**
 * عرض إشعار للمستخدم
 */
function showNotification(message, type = 'info', duration = 3000) {
    // إزالة إشعار موجود
    const existingNotification = document.querySelector('.notification');
    if (existingNotification) {
        existingNotification.remove();
    }
    
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        left: 20px;
        padding: 15px 25px;
        border-radius: 10px;
        color: white;
        font-weight: 600;
        z-index: 10000;
        animation: slideIn 0.3s ease;
        display: flex;
        align-items: center;
        gap: 10px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.2);
    `;
    
    // تحديد اللون بناءً على النوع
    const colors = {
        success: '#43A047',
        error: '#E53935',
        warning: '#FB8C00',
        info: '#1A73E8'
    };
    notification.style.backgroundColor = colors[type] || colors.info;
    
    // إضافة الأيقونة
    const icons = {
        success: 'fa-check-circle',
        error: 'fa-times-circle',
        warning: 'fa-exclamation-triangle',
        info: 'fa-info-circle'
    };
    notification.innerHTML = `<i class="fas ${icons[type] || icons.info}"></i> <span>${message}</span>`;
    
    document.body.appendChild(notification);
    
    // إزالة الإشعار بعد المدة المحددة
    setTimeout(() => {
        notification.style.opacity = '0';
        notification.style.transform = 'translateX(-100px)';
        setTimeout(() => notification.remove(), 300);
    }, duration);
}

/**
 * تحديث الإحصائيات
 */
function refreshStats() {
    // إعادة تحميل الصفحة للحصول على أحدث الإحصائيات
    window.location.reload();
}

/**
 * تصدير البيانات
 */
function exportData(format = 'csv') {
    const table = document.querySelector('.table-container table');
    if (!table) {
        showNotification('لا توجد بيانات للتصدير', 'warning');
        return;
    }
    
    let content = '';
    let filename = `export_${new Date().toISOString().slice(0, 10)}`;
    let mimeType = 'text/csv';
    
    if (format === 'csv') {
        // تحويل الجدول إلى CSV
        const rows = table.querySelectorAll('tr');
        rows.forEach(row => {
            const cells = row.querySelectorAll('th, td');
            const rowData = [];
            cells.forEach(cell => {
                let text = cell.textContent.trim();
                // إزالة الأزرار من الخلية
                const actions = cell.querySelector('.actions-btns');
                if (actions) {
                    text = text.replace(actions.textContent, '').trim();
                }
                // معالجة النصوص التي تحتوي على فواصل
                if (text.includes(',')) {
                    text = `"${text}"`;
                }
                rowData.push(text);
            });
            content += rowData.join(',') + '\n';
        });
        filename += '.csv';
    } else if (format === 'json') {
        // تصدير كـ JSON
        const data = [];
        const rows = table.querySelectorAll('tbody tr');
        rows.forEach(row => {
            const cells = row.querySelectorAll('td');
            const rowData = {};
            cells.forEach((cell, index) => {
                const header = table.querySelectorAll('th')[index];
                if (header) {
                    let key = header.textContent.trim();
                    let value = cell.textContent.trim();
                    // إزالة الأزرار من القيمة
                    const actions = cell.querySelector('.actions-btns');
                    if (actions) {
                        value = value.replace(actions.textContent, '').trim();
                    }
                    rowData[key] = value;
                }
            });
            data.push(rowData);
        });
        content = JSON.stringify(data, null, 2);
        filename += '.json';
        mimeType = 'application/json';
    }
    
    // إنشاء ملف للتحميل
    const blob = new Blob([content], { type: mimeType });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = filename;
    a.click();
    URL.revokeObjectURL(url);
    
    showNotification(`تم تصدير البيانات بنجاح (${format.toUpperCase()})`, 'success');
}

/**
 * طباعة الصفحة
 */
function printPage() {
    window.print();
}

/**
 * نسخ النص إلى الحافظة
 */
function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(() => {
        showNotification('تم نسخ النص إلى الحافظة', 'success');
    }).catch(() => {
        // طريقة بديلة للمتصفحات القديمة
        const textarea = document.createElement('textarea');
        textarea.value = text;
        textarea.style.position = 'fixed';
        textarea.style.opacity = '0';
        document.body.appendChild(textarea);
        textarea.select();
        document.execCommand('copy');
        document.body.removeChild(textarea);
        showNotification('تم نسخ النص إلى الحافظة', 'success');
    });
}

// إضافة أنيميشن الاهتزاز للنماذج
const style = document.createElement('style');
style.textContent = `
    @keyframes shake {
        0%, 100% { transform: translateX(0); }
        10%, 30%, 50%, 70%, 90% { transform: translateX(-5px); }
        20%, 40%, 60%, 80% { transform: translateX(5px); }
    }
    
    @keyframes slideIn {
        from {
            opacity: 0;
            transform: translateX(-100px);
        }
        to {
            opacity: 1;
            transform: translateX(0);
        }
    }
    
    .sidebar-toggle {
        display: none;
        background: var(--primary-color);
        color: white;
        border: none;
        padding: 10px 15px;
        border-radius: 8px;
        cursor: pointer;
        font-size: 1.2rem;
    }
    
    @media (max-width: 768px) {
        .sidebar-toggle {
            display: flex;
        }
    }
    
    tr.selected {
        background-color: rgba(26, 115, 232, 0.05) !important;
    }
`;
document.head.appendChild(style);

// تصدير الدوال للاستخدام العام
window.showNotification = showNotification;
window.refreshStats = refreshStats;
window.exportData = exportData;
window.printPage = printPage;
window.copyToClipboard = copyToClipboard;
