<?php
/**
 * واجهة برمجة التطبيقات (API) - لوحة التحكم
 * Yemen Aman Dashboard API
 * 
 * هذه الوحدة تتعامل مع إحصائيات وبيانات لوحة التحكم
 */

require_once '../config/database.php';
require_once '../utils/functions.php';
require_once '../utils/auth_middleware.php';

// تعيين نوع الاستجابة
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// معالجة طلب OPTIONS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    sendResponse(true, 'OK', null, 200);
}

// تحديد طريقة الطلب والإجراء
$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? $_GET['action'] : 'overview';

// التحقق من المصادقة
$isAdmin = checkAdminAuth($pdo);

// التوجيه بناءً على الإجراء المطلوب
switch ($action) {
    case 'overview':
        getDashboardOverview($pdo, $isAdmin);
        break;
    case 'stats':
        getDetailedStats($pdo, $isAdmin);
        break;
    case 'charts':
        getChartsData($pdo, $isAdmin);
        break;
    case 'recent':
        getRecentActivity($pdo, $isAdmin);
        break;
    case 'alerts':
        getSystemAlerts($pdo, $isAdmin);
        break;
    case 'quick-actions':
        getQuickActions($pdo, $isAdmin);
        break;
    case 'health':
        getSystemHealth($pdo, $isAdmin);
        break;
    default:
        sendResponse(false, 'الإجراء غير معروف', null, 400);
}

/**
 * نظرة عامة على لوحة التحكم
 */
function getDashboardOverview($pdo, $isAdmin) {
    try {
        $overview = [];

        // إحصائيات الأخبار
        $overview['news'] = getNewsStats($pdo);

        // إحصائيات البلاغات
        $overview['reports'] = getReportsStats($pdo);

        // إحصائيات الأدلة الإرشادية
        $overview['guides'] = getGuidesStats($pdo);

        // إحصائيات الزوار
        $overview['visitors'] = getVisitorsStats($pdo);

        // البلاغات المعلقة (للإجراء السريع)
        $overview['pending_reports'] = getPendingReportsCount($pdo);

        sendResponse(true, 'تم جلب نظرة عامة على لوحة التحكم', ['overview' => $overview]);
    } catch (Exception $e) {
        logError("Error in dashboard overview: " . $e->getMessage());
        sendResponse(false, 'حدث خطأ أثناء جلب البيانات', null, 500);
    }
}

/**
 * إحصائيات مفصلة
 */
function getDetailedStats($pdo, $isAdmin) {
    try {
        $stats = [];

        // إحصائيات شاملة
        $stats['users'] = getUsersStats($pdo);
        $stats['news'] = getNewsStats($pdo, true);
        $stats['reports'] = getReportsStats($pdo, true);
        $stats['guides'] = getGuidesStats($pdo, true);

        // إحصائيات حسب الفترات الزمنية
        $stats['periods'] = getPeriodStats($pdo);

        // أعلى الفئات
        $stats['top_categories'] = getTopCategories($pdo);

        // مصادر البلاغات
        $stats['report_sources'] = getReportSources($pdo);

        sendResponse(true, 'تم جلب الإحصائيات المفصلة', ['stats' => $stats]);
    } catch (Exception $e) {
        logError("Error in detailed stats: " . $e->getMessage());
        sendResponse(false, 'حدث خطأ أثناء جلب الإحصائيات', null, 500);
    }
}

/**
 * بيانات الرسوم البيانية
 */
function getChartsData($pdo, $isAdmin) {
    try {
        $charts = [];
        $period = isset($_GET['period']) ? $_GET['period'] : 'week';

        // رسم بياني للبلاغات حسب الحالة
        $charts['reports_by_status'] = getReportsByStatusChart($pdo);

        // رسم بياني للبلاغات حسب النوع
        $charts['reports_by_type'] = getReportsByTypeChart($pdo);

        // رسم بياني لحركة الزوار
        $charts['visitors_trend'] = getVisitorsTrendChart($pdo, $period);

        // رسم بياني للأخبار حسب التاريخ
        $charts['news_trend'] = getNewsTrendChart($pdo, $period);

        // رسم بياني لأنواع التهديدات
        $charts['threat_types'] = getThreatTypesChart($pdo);

        sendResponse(true, 'تم جلب بيانات الرسوم البيانية', ['charts' => $charts]);
    } catch (Exception $e) {
        logError("Error in charts data: " . $e->getMessage());
        sendResponse(false, 'حدث خطأ أثناء جلب بيانات الرسوم البيانية', null, 500);
    }
}

/**
 * النشاط الأخير
 */
function getRecentActivity($pdo, $isAdmin) {
    try {
        $limit = isset($_GET['limit']) ? min(50, max(1, (int)$_GET['limit'])) : 10;
        $type = isset($_GET['type']) ? $_GET['type'] : 'all';

        $activities = [];

        // آخر الأخبار المضافة
        if ($type === 'all' || $type === 'news') {
            $newsSql = "SELECT id, title, status, created_at, 'news' as type 
                        FROM news ORDER BY created_at DESC LIMIT ?";
            $stmt = $pdo->prepare($newsSql);
            $stmt->execute([$limit]);
            $news = $stmt->fetchAll();

            foreach ($news as $item) {
                $activities[] = [
                    'type' => 'news',
                    'id' => (int)$item['id'],
                    'title' => $item['title'],
                    'status' => $item['status'],
                    'created_at' => $item['created_at']
                ];
            }
        }

        // آخر البلاغات
        if ($type === 'all' || $type === 'reports') {
            $reportsSql = "SELECT id, report_number, report_type, status, created_at, 'reports' as type 
                           FROM reports ORDER BY created_at DESC LIMIT ?";
            $stmt = $pdo->prepare($reportsSql);
            $stmt->execute([$limit]);
            $reports = $stmt->fetchAll();

            foreach ($reports as $item) {
                $activities[] = [
                    'type' => 'reports',
                    'id' => (int)$item['id'],
                    'title' => 'بلاغ #' . $item['report_number'],
                    'report_type' => $item['report_type'],
                    'status' => $item['status'],
                    'created_at' => $item['created_at']
                ];
            }
        }

        // آخر الأدلة المضافة
        if ($type === 'all' || $type === 'guides') {
            $guidesSql = "SELECT id, title, status, created_at, 'guides' as type 
                          FROM guides ORDER BY created_at DESC LIMIT ?";
            $stmt = $pdo->prepare($guidesSql);
            $stmt->execute([$limit]);
            $guides = $stmt->fetchAll();

            foreach ($guides as $item) {
                $activities[] = [
                    'type' => 'guides',
                    'id' => (int)$item['id'],
                    'title' => $item['title'],
                    'status' => $item['status'],
                    'created_at' => $item['created_at']
                ];
            }
        }

        // سجل管理员登录
        if ($type === 'all' && $isAdmin) {
            $loginSql = "SELECT id, admin_id, action, created_at 
                         FROM activity_logs WHERE action = 'login' 
                         ORDER BY created_at DESC LIMIT ?";
            $stmt = $pdo->prepare($loginSql);
            $stmt->execute([5]);
            $logins = $stmt->fetchAll();

            foreach ($logins as $item) {
                $activities[] = [
                    'type' => 'login',
                    'admin_id' => (int)$item['admin_id'],
                    'action' => $item['action'],
                    'created_at' => $item['created_at']
                ];
            }
        }

        // ترتيب الأنشطة حسب التاريخ
        usort($activities, function($a, $b) {
            return strtotime($b['created_at']) - strtotime($a['created_at']);
        });

        // أخذ الحد المطلوب
        $activities = array_slice($activities, 0, $limit);

        sendResponse(true, 'تم جلب النشاط الأخير', [
            'activities' => $activities,
            'count' => count($activities)
        ]);
    } catch (Exception $e) {
        logError("Error in recent activity: " . $e->getMessage());
        sendResponse(false, 'حدث خطأ أثناء جلب النشاط الأخير', null, 500);
    }
}

/**
 * تنبيهات النظام
 */
function getSystemAlerts($pdo, $isAdmin) {
    try {
        $alerts = [];

        // تنبيهات البلاغات المعلقة
        $pendingCount = getPendingReportsCount($pdo);
        if ($pendingCount > 0) {
            $alerts[] = [
                'type' => 'warning',
                'title' => 'بلاغات معلقة',
                'message' => "يوجد {$pendingCount} بلاغ ينتظر المراجعة",
                'action' => 'review_reports',
                'priority' => 'high'
            ];
        }

        // تنبيهات البلاغات الحرجة
        $criticalCount = getCriticalReportsCount($pdo);
        if ($criticalCount > 0) {
            $alerts[] = [
                'type' => 'danger',
                'title' => 'بلاغات حرجة',
                'message' => "يوجد {$criticalCount} بلاغ يحتاج اهتماماً فورياً",
                'action' => 'review_critical',
                'priority' => 'critical'
            ];
        }

        // تنبيهات الأخبار المعلقة للنشر
        $draftCount = getDraftNewsCount($pdo);
        if ($draftCount > 0) {
            $alerts[] = [
                'type' => 'info',
                'title' => 'أخبار معلقة',
                'message' => "يوجد {$draftCount} خبر كمسودة",
                'action' => 'review_drafts',
                'priority' => 'medium'
            ];
        }

        // تنبيهات نظام
        $systemAlerts = getSystemAlertsInternal($pdo);
        $alerts = array_merge($alerts, $systemAlerts);

        // ترتيب التنبيهات حسب الأولوية
        usort($alerts, function($a, $b) {
            $priorityOrder = ['critical' => 0, 'high' => 1, 'medium' => 2, 'low' => 3];
            return ($priorityOrder[$a['priority']] ?? 3) - ($priorityOrder[$b['priority']] ?? 3);
        });

        sendResponse(true, 'تم جلب تنبيهات النظام', [
            'alerts' => $alerts,
            'count' => count($alerts)
        ]);
    } catch (Exception $e) {
        logError("Error in system alerts: " . $e->getMessage());
        sendResponse(false, 'حدث خطأ أثناء جلب التنبيهات', null, 500);
    }
}

/**
 * الإجراءات السريعة
 */
function getQuickActions($pdo, $isAdmin) {
    $actions = [
        [
            'id' => 'new_report',
            'label' => 'إضافة بلاغ جديد',
            'icon' => 'file-plus',
            'description' => 'إنشاء بلاغ سيبراني جديد',
            'action' => '/admin/reports?action=create'
        ],
        [
            'id' => 'new_news',
            'label' => 'نشر خبر جديد',
            'icon' => 'newspaper',
            'description' => 'إضافة خبر جديد للنظام',
            'action' => '/admin/news?action=create'
        ],
        [
            'id' => 'new_guide',
            'label' => 'إضافة دليل إرشادي',
            'icon' => 'book',
            'description' => 'إنشاء دليل أمان جديد',
            'action' => '/admin/guides?action=create'
        ],
        [
            'id' => 'review_reports',
            'label' => 'مراجعة البلاغات',
            'icon' => 'folder-open',
            'description' => 'مراجعة البلاغات المعلقة',
            'action' => '/admin/reports?status=pending'
        ],
        [
            'id' => 'view_stats',
            'label' => 'عرض الإحصائيات',
            'icon' => 'chart-bar',
            'description' => 'عرض تقارير الإحصائيات',
            'action' => '/admin/stats'
        ],
        [
            'id' => 'settings',
            'label' => 'إعدادات النظام',
            'icon' => 'cog',
            'description' => 'إدارة إعدادات الموقع',
            'action' => '/admin/settings'
        ]
    ];

    sendResponse(true, 'تم جلب الإجراءات السريعة', ['quick_actions' => $actions]);
}

/**
 * صحة النظام
 */
function getSystemHealth($pdo, $isAdmin) {
    try {
        $health = [
            'status' => 'healthy',
            'timestamp' => date('Y-m-d H:i:s'),
            'checks' => []
        ];

        // فحص قاعدة البيانات
        try {
            $stmt = $pdo->query("SELECT 1");
            $health['checks']['database'] = [
                'status' => 'healthy',
                'message' => 'الاتصال بقاعدة البيانات يعمل بشكل طبيعي'
            ];
        } catch (Exception $e) {
            $health['checks']['database'] = [
                'status' => 'unhealthy',
                'message' => 'فشل الاتصال بقاعدة البيانات'
            ];
            $health['status'] = 'critical';
        }

        // فحص مساحة التخزين
        $storageInfo = checkStorageSpace();
        $health['checks']['storage'] = $storageInfo;

        // فحص الذاكرة
        $memoryInfo = checkMemoryUsage();
        $health['checks']['memory'] = $memoryInfo;

        // فحص تحميل الخادم
        $loadInfo = checkServerLoad();
        $health['checks']['server_load'] = $loadInfo;

        // فحص الإعدادات الأمنية
        if ($isAdmin) {
            $securityInfo = checkSecuritySettings($pdo);
            $health['checks']['security'] = $securityInfo;
        }

        // حساب النتيجة الإجمالية
        $checkCount = count($health['checks']);
        $healthyCount = 0;
        foreach ($health['checks'] as $check) {
            if ($check['status'] === 'healthy') {
                $healthyCount++;
            }
        }

        $health['score'] = round(($healthyCount / $checkCount) * 100, 2);

        sendResponse(true, 'تم فحص صحة النظام', ['health' => $health]);
    } catch (Exception $e) {
        logError("Error in system health: " . $e->getMessage());
        sendResponse(false, 'حدث خطأ أثناء فحص النظام', null, 500);
    }
}

// ==================== دوال الإحصائيات ====================

/**
 * إحصائيات الأخبار
 */
function getNewsStats($pdo, $detailed = false) {
    $sql = "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = 'published' THEN 1 ELSE 0 END) as published,
                SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END) as draft,
                SUM(CASE WHEN status = 'archived' THEN 1 ELSE 0 END) as archived
            FROM news";
    $stmt = $pdo->query($sql);
    $stats = $stmt->fetch();

    $result = [
        'total' => (int)$stats['total'],
        'published' => (int)$stats['published'],
        'draft' => (int)$stats['draft'],
        'archived' => (int)$stats['archived']
    ];

    if ($detailed) {
        $result['today'] = getTodayCount($pdo, 'news');
        $result['this_week'] = getThisWeekCount($pdo, 'news');
        $result['this_month'] = getThisMonthCount($pdo, 'news');
    }

    return $result;
}

/**
 * إحصائيات البلاغات
 */
function getReportsStats($pdo, $detailed = false) {
    $sql = "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
                SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved,
                SUM(CASE WHEN status = 'closed' THEN 1 ELSE 0 END) as closed
            FROM reports";
    $stmt = $pdo->query($sql);
    $stats = $stmt->fetch();

    $result = [
        'total' => (int)$stats['total'],
        'pending' => (int)$stats['pending'],
        'in_progress' => (int)$stats['in_progress'],
        'resolved' => (int)$stats['resolved'],
        'closed' => (int)$stats['closed']
    ];

    if ($detailed) {
        $result['today'] = getTodayCount($pdo, 'reports');
        $result['this_week'] = getThisWeekCount($pdo, 'reports');
        $result['this_month'] = getThisMonthCount($pdo, 'reports');
        $result['critical'] = getCriticalReportsCount($pdo);
    }

    return $result;
}

/**
 * إحصائيات الأدلة الإرشادية
 */
function getGuidesStats($pdo, $detailed = false) {
    $sql = "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = 'published' THEN 1 ELSE 0 END) as published,
                SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END) as draft
            FROM guides";
    $stmt = $pdo->query($sql);
    $stats = $stmt->fetch();

    $result = [
        'total' => (int)$stats['total'],
        'published' => (int)$stats['published'],
        'draft' => (int)$stats['draft']
    ];

    if ($detailed) {
        $result['categories_count'] = getCategoriesCount($pdo, 'guides');
        $result['views_count'] = getTotalViews($pdo, 'guides');
    }

    return $result;
}

/**
 * إحصائيات الزوار
 */
function getVisitorsStats($pdo) {
    // إحصائيات وهمية للتطوير (يمكن استبدالها بإحصائيات حقيقية)
    return [
        'today' => rand(50, 200),
        'this_week' => rand(500, 1500),
        'this_month' => rand(2000, 5000),
        'total' => rand(10000, 50000),
        'avg_duration' => rand(120, 300) . ' ثانية'
    ];
}

/**
 * عدد البلاغات المعلقة
 */
function getPendingReportsCount($pdo) {
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM reports WHERE status = 'pending'");
    return (int)$stmt->fetch()['count'];
}

/**
 * عدد البلاغات الحرجة
 */
function getCriticalReportsCount($pdo) {
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM reports WHERE priority = 'high' AND status IN ('pending', 'in_progress')");
    return (int)$stmt->fetch()['count'];
}

/**
 * عدد الأخبار المسودة
 */
function getDraftNewsCount($pdo) {
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM news WHERE status = 'draft'");
    return (int)$stmt->fetch()['count'];
}

/**
 * إحصائيات حسب الفترات الزمنية
 */
function getPeriodStats($pdo) {
    return [
        'today' => [
            'news' => getTodayCount($pdo, 'news'),
            'reports' => getTodayCount($pdo, 'reports'),
            'guides' => getTodayCount($pdo, 'guides')
        ],
        'this_week' => [
            'news' => getThisWeekCount($pdo, 'news'),
            'reports' => getThisWeekCount($pdo, 'reports'),
            'guides' => getThisWeekCount($pdo, 'guides')
        ],
        'this_month' => [
            'news' => getThisMonthCount($pdo, 'news'),
            'reports' => getThisMonthCount($pdo, 'reports'),
            'guides' => getThisMonthCount($pdo, 'guides')
        ]
    ];
}

/**
 * أعلى الفئات نشاطاً
 */
function getTopCategories($pdo) {
    $sql = "SELECT c.name, COUNT(n.id) as news_count 
            FROM categories_news c 
            LEFT JOIN news n ON c.id = n.category_id AND n.status = 'published'
            GROUP BY c.id 
            ORDER BY news_count DESC 
            LIMIT 5";
    $stmt = $pdo->query($sql);
    return $stmt->fetchAll();
}

/**
 * مصادر البلاغات
 */
function getReportSources($pdo) {
    // إحصائيات وهمية (يمكن تطويرها)
    return [
        ['source' => 'website', 'count' => 45],
        ['source' => 'email', 'count' => 30],
        ['source' => 'phone', 'count' => 15],
        ['source' => 'social', 'count' => 10]
    ];
}

// ==================== دوال الرسوم البيانية ====================

/**
 * البلاغات حسب الحالة
 */
function getReportsByStatusChart($pdo) {
    $sql = "SELECT status, COUNT(*) as count FROM reports GROUP BY status";
    $stmt = $pdo->query($sql);
    $results = $stmt->fetchAll();

    $labels = [];
    $data = [];
    $colors = [
        'pending' => '#f39c12',
        'in_progress' => '#3498db',
        'resolved' => '#27ae60',
        'closed' => '#95a5a6'
    ];

    foreach ($results as $row) {
        $labels[] = getStatusLabel($row['status']);
        $data[] = (int)$row['count'];
    }

    return [
        'labels' => $labels,
        'datasets' => [[
            'data' => $data,
            'backgroundColor' => array_map(function($status) use ($colors) {
                return $colors[$status] ?? '#95a5a6';
            }, array_column($results, 'status'))
        ]]
    ];
}

/**
 * البلاغات حسب النوع
 */
function getReportsByTypeChart($pdo) {
    $sql = "SELECT report_type, COUNT(*) as count FROM reports GROUP BY report_type ORDER BY count DESC LIMIT 8";
    $stmt = $pdo->query($sql);
    $results = $stmt->fetchAll();

    $labels = [];
    $data = [];

    foreach ($results as $row) {
        $labels[] = getReportTypeLabel($row['report_type']);
        $data[] = (int)$row['count'];
    }

    return [
        'labels' => $labels,
        'datasets' => [[
            'label' => 'عدد البلاغات',
            'data' => $data,
            'backgroundColor' => '#3498db'
        ]]
    ];
}

/**
 * اتجاه الزوار
 */
function getVisitorsTrendChart($pdo, $period) {
    $data = [];
    $labels = [];

    if ($period === 'week') {
        for ($i = 6; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-{$i} days"));
            $labels[] = formatArabicDate($date);
            $data[] = rand(50, 200);
        }
    } elseif ($period === 'month') {
        for ($i = 29; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-{$i} days"));
            if ($i % 3 === 0) {
                $labels[] = formatArabicDate($date);
            } else {
                $labels[] = '';
            }
            $data[] = rand(50, 300);
        }
    } else {
        for ($i = 11; $i >= 0; $i--) {
            $month = date('Y-m', strtotime("-{$i} months"));
            $labels[] = getArabicMonth($month);
            $data[] = rand(500, 2000);
        }
    }

    return [
        'labels' => $labels,
        'datasets' => [[
            'label' => 'عدد الزوار',
            'data' => $data,
            'borderColor' => '#3498db',
            'backgroundColor' => 'rgba(52, 152, 219, 0.1)',
            'fill' => true,
            'tension' => 0.4
        ]]
    ];
}

/**
 * اتجاه الأخبار
 */
function getNewsTrendChart($pdo, $period) {
    $data = [];
    $labels = [];

    if ($period === 'week') {
        for ($i = 6; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-{$i} days"));
            $labels[] = formatArabicDate($date);
            
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM news WHERE DATE(created_at) = ?");
            $stmt->execute([$date]);
            $data[] = (int)$stmt->fetch()[0];
        }
    } else {
        for ($i = 5; $i >= 0; $i--) {
            $month = date('Y-m', strtotime("-{$i} months"));
            $labels[] = getArabicMonth($month);
            
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM news WHERE DATE_FORMAT(created_at, '%Y-%m') = ?");
            $stmt->execute([$month]);
            $data[] = (int)$stmt->fetch()[0];
        }
    }

    return [
        'labels' => $labels,
        'datasets' => [[
            'label' => 'الأخبار المنشورة',
            'data' => $data,
            'backgroundColor' => '#27ae60'
        ]]
    ];
}

/**
 * أنواع التهديدات
 */
function getThreatTypesChart($pdo) {
    $sql = "SELECT report_type, COUNT(*) as count FROM reports GROUP BY report_type ORDER BY count DESC";
    $stmt = $pdo->query($sql);
    $results = $stmt->fetchAll();

    $labels = [];
    $data = [];

    foreach ($results as $row) {
        $labels[] = getReportTypeLabel($row['report_type']);
        $data[] = (int)$row['count'];
    }

    return [
        'labels' => $labels,
        'datasets' => [[
            'data' => $data,
            'backgroundColor' => [
                '#e74c3c', '#f39c12', '#3498db', '#9b59b6', 
                '#1abc9c', '#e67e22', '#2ecc71', '#34495e'
            ]
        ]]
    ];
}

// ==================== دوال مساعدة ====================

/**
 * جلب عدد العناصر اليوم
 */
function getTodayCount($pdo, $table) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM {$table} WHERE DATE(created_at) = CURDATE()");
    $stmt->execute();
    return (int)$stmt->fetch()[0];
}

/**
 * جلب عدد العناصر هذا الأسبوع
 */
function getThisWeekCount($pdo, $table) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM {$table} WHERE YEARWEEK(created_at) = YEARWEEK(NOW())");
    $stmt->execute();
    return (int)$stmt->fetch()[0];
}

/**
 * جلب عدد العناصر هذا الشهر
 */
function getThisMonthCount($pdo, $table) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM {$table} WHERE MONTH(created_at) = MONTH(NOW()) AND YEAR(created_at) = YEAR(NOW())");
    $stmt->execute();
    return (int)$stmt->fetch()[0];
}

/**
 * جلب عدد الفئات
 */
function getCategoriesCount($pdo, $type) {
    $tables = [
        'news' => 'categories_news',
        'guides' => 'categories_guides',
        'reports' => 'categories_reports'
    ];
    
    $table = $tables[$type] ?? 'categories_news';
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM {$table}");
    return (int)$stmt->fetch()['count'];
}

/**
 * جلب إجمالي المشاهدات
 */
function getTotalViews($pdo, $table) {
    $stmt = $pdo->query("SELECT COALESCE(SUM(view_count), 0) as total FROM {$table}");
    return (int)$stmt->fetch()['total'];
}

/**
 * الحصول على تسمية الحالة
 */
function getStatusLabel($status) {
    $labels = [
        'pending' => 'معلق',
        'in_progress' => 'قيد المعالجة',
        'resolved' => 'تم الحل',
        'closed' => 'مغلق',
        'draft' => 'مسودة',
        'published' => 'منشور',
        'archived' => 'مؤرشف'
    ];
    
    return $labels[$status] ?? $status;
}

/**
 * الحصول على تسمية نوع البلاغ
 */
function getReportTypeLabel($type) {
    $labels = [
        'phishing' => 'تصيد واحتيال',
        'account_hack' => 'اختراق حسابات',
        'financial_fraud' => 'احتيال مالي',
        'harmful_content' => 'محتوى ضار',
        'child_safety' => 'سلامة الأطفال',
        'cyberbullying' => 'التنمر الإلكتروني',
        'malware' => 'برامج خبيثة',
        'unauthorized_access' => 'وصول غير مصرح',
        'data_breach' => 'تسريب بيانات',
        'general_inquiry' => 'استفسار عام'
    ];
    
    return $labels[$type] ?? $type;
}

/**
 * تنسيق التاريخ بالعربية
 */
function formatArabicDate($date) {
    $days = ['الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'];
    $dayOfWeek = date('w', strtotime($date));
    return $days[$dayOfWeek] . ' ' . date('d/m', strtotime($date));
}

/**
 * الحصول على اسم الشهر بالعربية
 */
function getArabicMonth($month) {
    $months = [
        '01' => 'يناير', '02' => 'فبراير', '03' => 'مارس',
        '04' => 'أبريل', '05' => 'مايو', '06' => 'يونيو',
        '07' => 'يوليو', '08' => 'أغسطس', '09' => 'سبتمبر',
        '10' => 'أكتوبر', '11' => 'نوفمبر', '12' => 'ديسمبر'
    ];
    
    $monthNum = date('m', strtotime($month));
    $year = date('Y', strtotime($month));
    return $months[$monthNum] . ' ' . $year;
}

/**
 * الحصول على تنبيهات النظام الداخلية
 */
function getSystemAlertsInternal($pdo) {
    $alerts = [];

    // فحص تحديثات PHP
    $phpVersion = phpversion();
    if (version_compare($phpVersion, '8.0.0', '<')) {
        $alerts[] = [
            'type' => 'warning',
            'title' => 'إصدار PHP قديم',
            'message' => 'يُنصح بتحديث PHP للإصدار 8.0 أو أحدث',
            'priority' => 'medium'
        ];
    }

    // فحص مساحة التخزين
    $storageInfo = checkStorageSpace();
    if ($storageInfo['status'] === 'warning') {
        $alerts[] = [
            'type' => 'warning',
            'title' => 'مساحة التخزين منخفضة',
            'message' => $storageInfo['message'],
            'priority' => 'medium'
        ];
    }

    return $alerts;
}

/**
 * فحص مساحة التخزين
 */
function checkStorageSpace() {
    $totalSpace = disk_total_space('/');
    $freeSpace = disk_free_space('/');
    $usedPercent = round((($totalSpace - $freeSpace) / $totalSpace) * 100, 2);

    if ($usedPercent > 90) {
        return [
            'status' => 'danger',
            'message' => "المساحة المستخدمة: {$usedPercent}%. يرجى تحرير مساحة.",
            'used_percent' => $usedPercent
        ];
    } elseif ($usedPercent > 80) {
        return [
            'status' => 'warning',
            'message' => "المساحة المستخدمة: {$usedPercent}%",
            'used_percent' => $usedPercent
        ];
    }

    return [
        'status' => 'healthy',
        'message' => "المساحة المستخدمة: {$usedPercent}%",
        'used_percent' => $usedPercent
    ];
}

/**
 * فحص استخدام الذاكرة
 */
function checkMemoryUsage() {
    $used = memory_get_usage(true);
    $limit = ini_get('memory_limit');
    $limitBytes = convertToBytes($limit);

    $usedMB = round($used / 1024 / 1024, 2);
    $limitMB = round($limitBytes / 1024 / 1024, 2);
    $usedPercent = round(($used / $limitBytes) * 100, 2);

    if ($usedPercent > 90) {
        return [
            'status' => 'danger',
            'message' => "الذاكرة المستخدمة: {$usedMB}MB من {$limitMB}MB",
            'used_percent' => $usedPercent
        ];
    } elseif ($usedPercent > 70) {
        return [
            'status' => 'warning',
            'message' => "الذاكرة المستخدمة: {$usedMB}MB من {$limitMB}MB",
            'used_percent' => $usedPercent
        ];
    }

    return [
        'status' => 'healthy',
        'message' => "الذاكرة المستخدمة: {$usedMB}MB من {$limitMB}MB",
        'used_percent' => $usedPercent
    ];
}

/**
 * فحص تحميل الخادم
 */
function checkServerLoad() {
    $load = sys_getloadavg();
    
    if ($load[0] > 2) {
        return [
            'status' => 'warning',
            'message' => "تحميل الخادم: {$load[0]} (مرتفع)",
            'load' => $load
        ];
    }

    return [
        'status' => 'healthy',
        'message' => "تحميل الخادم: {$load[0]} (طبيعي)",
        'load' => $load
    ];
}

/**
 * فحص الإعدادات الأمنية
 */
function checkSecuritySettings($pdo) {
    $checks = [];
    $score = 100;

    // التحقق من HTTPS
    if (!isset($_SERVER['HTTPS']) || $_SERVER['HTTPS'] !== 'on') {
        $checks['https'] = [
            'status' => 'warning',
            'message' => 'لم يتم تفعيل HTTPS'
        ];
        $score -= 20;
    } else {
        $checks['https'] = [
            'status' => 'healthy',
            'message' => 'تفعيل HTTPS'
        ];
    }

    // التحقق من تصحيح الأخطاء
    if (ini_get('display_errors')) {
        $checks['debug'] = [
            'status' => 'warning',
            'message' => 'عرض الأخطاء مفعل - يُنصح بتعطيله في الإنتاج'
        ];
        $score -= 15;
    } else {
        $checks['debug'] = [
            'status' => 'healthy',
            'message' => 'عرض الأخطاء معطل'
        ];
    }

    return [
        'status' => $score >= 70 ? 'healthy' : 'warning',
        'score' => $score,
        'checks' => $checks
    ];
}

/**
 * تحويل حجم الذاكرة إلى بايت
 */
function convertToBytes($value) {
    $value = trim($value);
    $last = strtolower($value[strlen($value) - 1]);
    $value = (int)$value;

    switch ($last) {
        case 'g':
            $value *= 1024;
        case 'm':
            $value *= 1024;
        case 'k':
            $value *= 1024;
    }

    return $value;
}

/**
 * إحصائيات المستخدمين
 */
function getUsersStats($pdo) {
    $sql = "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active,
                SUM(CASE WHEN status = 'blocked' THEN 1 ELSE 0 END) as blocked
            FROM users";
    $stmt = $pdo->query($sql);
    $stats = $stmt->fetch();

    return [
        'total' => (int)$stats['total'],
        'active' => (int)$stats['active'],
        'blocked' => (int)$stats['blocked']
    ];
}
