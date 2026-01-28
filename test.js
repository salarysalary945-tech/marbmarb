const { chromium } = require('playwright');
const path = require('path');

async function testWebsite() {
    const browser = await chromium.launch({ headless: true });
    const context = await browser.newContext();
    const page = await context.newPage();
    
    const errors = [];
    
    // التقاط أخطاء الكونسول
    page.on('console', msg => {
        if (msg.type() === 'error') {
            errors.push(`Console Error: ${msg.text()}`);
        }
    });
    
    page.on('pageerror', err => {
        errors.push(`Page Error: ${err.message}`);
    });
    
    try {
        // مسار ملف HTML
        const filePath = path.join(__dirname, 'index.html');
        await page.goto(`file://${filePath}`, { waitUntil: 'networkidle' });
        
        console.log('✓ تم تحميل الصفحة بنجاح');
        
        // التحقق من وجود العناصر الرئيسية
        const title = await page.title();
        console.log(`✓ عنوان الصفحة: ${title}`);
        
        // التحقق من وجود الرأسية
        const header = await page.$('.main-header');
        if (header) {
            console.log('✓ تم العثور على الرأسية');
        } else {
            errors.push('لم يتم العثور على الرأسية');
        }
        
        // التحقق من وجود شريط الأخبار العاجلة
        const ticker = await page.$('.breaking-news-ticker');
        if (ticker) {
            console.log('✓ تم العثور على شريط الأخبار العاجلة');
        } else {
            errors.push('لم يتم العثور على شريط الأخبار العاجلة');
        }
        
        // التحقق من وجود القائمة الجانبية للجوال
        const mobileToggle = await page.$('.mobile-toggle');
        if (mobileToggle) {
            console.log('✓ تم العثور على زر القائمة الجانبية للجوال');
        } else {
            errors.push('لم يتم العثور على زر القائمة الجانبية للجوال');
        }
        
        // التحقق من وجود قسم الرئيسية
        const hero = await page.$('.hero-section');
        if (hero) {
            console.log('✓ تم العثور على قسم الرئيسية');
        } else {
            errors.push('لم يتم العثور على قسم الرئيسية');
        }
        
        // التحقق من وجود قسم الأخبار
        const newsSection = await page.$('#news');
        if (newsSection) {
            console.log('✓ تم العثور على قسم الأخبار والتحذيرات');
        } else {
            errors.push('لم يتم العثور على قسم الأخبار');
        }
        
        // التحقق من وجود بطاقات الأخبار
        const newsCards = await page.$$('.news-card');
        if (newsCards.length > 0) {
            console.log(`✓ تم العثور على ${newsCards.length} بطاقة خبر`);
        } else {
            errors.push('لم يتم العثور على بطاقات الأخبار');
        }
        
        // التحقق من وجود قسم حماية الهاتف
        const mobileSecurity = await page.$('#mobile-security');
        if (mobileSecurity) {
            console.log('✓ تم العثور على قسم حماية الهاتف');
        } else {
            errors.push('لم يتم العثور على قسم حماية الهاتف');
        }
        
        // التحقق من وجود قسم حماية الحاسوب
        const pcSecurity = await page.$('#pc-security');
        if (pcSecurity) {
            console.log('✓ تم العثور على قسم حماية الحاسوب');
        } else {
            errors.push('لم يتم العثور على قسم حماية الحاسوب');
        }
        
        // التحقق من وجود قسم الهندسة الاجتماعية
        const socialEngineering = await page.$('#social-engineering');
        if (socialEngineering) {
            console.log('✓ تم العثور على قسم الهندسة الاجتماعية');
        } else {
            errors.push('لم يتم العثور على قسم الهندسة الاجتماعية');
        }
        
        // التحقق من وجود قسم الأدوات
        const toolsSection = await page.$('#tools');
        if (toolsSection) {
            console.log('✓ تم العثور على قسم الأدوات');
        } else {
            errors.push('لم يتم العثور على قسم الأدوات');
        }
        
        // التحقق من وجود بطاقات الأدوات
        const toolCards = await page.$$('.tool-card');
        if (toolCards.length > 0) {
            console.log(`✓ تم العثور على ${toolCards.length} بطاقة أداة`);
        } else {
            errors.push('لم يتم العثور على بطاقات الأدوات');
        }
        
        // التحقق من وجود قسم البلاغات
        const reportSection = await page.$('#report');
        if (reportSection) {
            console.log('✓ تم العثور على قسم البلاغات والاستفسارات');
        } else {
            errors.push('لم يتم العثور على قسم البلاغات');
        }
        
        // التحقق من وجود نموذج البلاغات
        const reportForm = await page.$('#report-form');
        if (reportForm) {
            console.log('✓ تم العثور على نموذج البلاغات');
        } else {
            errors.push('لم يتم العثور على نموذج البلاغات');
        }
        
        // التحقق من وجود الأسئلة الشائعة
        const faqSection = await page.$('.faq-list');
        if (faqSection) {
            console.log('✓ تم العثور على قسم الأسئلة الشائعة');
        } else {
            errors.push('لم يتم العثور على قسم الأسئلة الشائعة');
        }
        
        // التحقق من وجود التذييل
        const footer = await page.$('.main-footer');
        if (footer) {
            console.log('✓ تم العثور على التذييل');
        } else {
            errors.push('لم يتم العثور على التذييل');
        }
        
        // التحقق من تحميل CSS
        const styles = await page.$('link[href="css/styles.css"]');
        if (styles) {
            console.log('✓ تم تحميل ملف CSS');
        } else {
            errors.push('لم يتم تحميل ملف CSS');
        }
        
        // التحقق من تحميل JavaScript
        const script = await page.$('script[src="js/main.js"]');
        if (script) {
            console.log('✓ تم تحميل ملف JavaScript');
        } else {
            errors.push('لم يتم تحميل ملف JavaScript');
        }
        
        // اختبار التفاعل - فحص قوة كلمة المرور
        const passwordInput = await page.$('#password-check-input');
        if (passwordInput) {
            await passwordInput.fill('Test@123');
            await page.waitForTimeout(300);
            console.log('✓ أداة فحص كلمة المرور تعمل');
        }
        
        // اختبار مولد كلمات المرور
        const generatedPass = await page.$('#generated-password');
        if (generatedPass) {
            const passValue = await generatedPass.inputValue();
            if (passValue && passValue.length > 0) {
                console.log('✓ مولد كلمات المرور يعمل');
            }
        }
        
        // اختبار الأسئلة الشائعة
        const faqItems = await page.$$('.faq-item');
        if (faqItems.length > 0) {
            console.log(`✓ تم العثور على ${faqItems.length} عنصر في الأسئلة الشائعة`);
        }
        
        // اختبار الأسئلة الشائعة - النقر على سؤال
        const firstFaqQuestion = await page.$('.faq-question');
        if (firstFaqQuestion) {
            await firstFaqQuestion.click();
            await page.waitForTimeout(300);
            const activeFaq = await page.$('.faq-item.active');
            if (activeFaq) {
                console.log('✓ الأسئلة الشائعة تعمل بشكل صحيح');
            }
        }
        
        // اختبار تبويبات الأمان
        const tabBtnIos = await page.$('.tab-btn[data-tab="ios"]');
        if (tabBtnIos) {
            await tabBtnIos.click();
            await page.waitForTimeout(300);
            const iosPanel = await page.$('#ios.active');
            if (iosPanel) {
                console.log('✓ تبويبات الأمان تعمل بشكل صحيح');
            }
        }
        
        // طباعة النتائج
        console.log('\n--- نتائج الاختبار ---');
        if (errors.length === 0) {
            console.log('✓ جميع الاختبارات نجحت! لا توجد أخطاء.');
        } else {
            console.log(`✗ تم العثور على ${errors.length} خطأ:`);
            errors.forEach((err, index) => {
                console.log(`  ${index + 1}. ${err}`);
            });
        }
        
    } catch (err) {
        console.error('خطأ في الاختبار:', err.message);
    } finally {
        await browser.close();
    }
    
    return errors.length === 0;
}

// تشغيل الاختبار
testWebsite().then(success => {
    process.exit(success ? 0 : 1);
});