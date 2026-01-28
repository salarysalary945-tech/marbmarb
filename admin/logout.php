<?php
/**
 * صفحة تسجيل الخروج
 * تقوم بإتلاف الجلسة وتحويل المستخدم لصفحة تسجيل الدخول
 */

// بدء الجلسة
session_start();

// حذف جميع متغيرات الجلسة
$_SESSION = array();

// حذف ملف الجلسة إذا كان موجوداً
if (session_status() === PHP_SESSION_ACTIVE) {
    session_destroy();
}

// تحويل المستخدم لصفحة تسجيل الدخول
header('Location: login.php');
exit;
