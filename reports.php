<?php
require_once 'includes/database.php';
require_once 'includes/auth.php';

// التحقق من تسجيل الدخول والصلاحية
requireLogin();
//requireRole(['admin']);

// جلب معلومات المستخدم الحالي
$currentUser = getCurrentUser();

// جلب البيانات للتقارير
$db = getDatabaseConnection();

// إحصائيات عامة
$stmt = $db->prepare("
    SELECT 
        COUNT(*) as total_requests,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_requests,
        SUM(CASE WHEN status = 'pending_ministry' THEN 1 ELSE 0 END) as pending_requests,
        SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as active_requests
    FROM requests
");
$stmt->execute();
$general_stats = $stmt->fetch();

// بيانات الطلبات اليومية (آخر 30 يوم)
$stmt = $db->prepare("
    SELECT 
        DATE(created_at) as date,
        COUNT(*) as count,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed
    FROM requests 
    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
    GROUP BY DATE(created_at)
    ORDER BY date
");
$stmt->execute();
$daily_requests = $stmt->fetchAll();

// توزيع الطلبات حسب نوع الرحلة
$stmt = $db->prepare("
    SELECT 
        trip_type,
        COUNT(*) as count
    FROM requests 
    GROUP BY trip_type
");
$stmt->execute();
$trip_type_distribution = $stmt->fetchAll();

// أكثر المساجد طلباً
$stmt = $db->prepare("
    SELECT 
        l.name AS mosque_name,
        COUNT(r.id) AS request_count
    FROM requests r
    INNER JOIN locations l ON r.mosque_id = l.id
    GROUP BY l.id, l.name
    ORDER BY request_count DESC
    LIMIT 10
");
$stmt->execute();
$top_mosques = $stmt->fetchAll();

// أداء السائقين
$stmt = $db->prepare("
    SELECT 
        u.full_name AS driver_name,
        COUNT(t.id) AS trips_completed,
        SUM(t.distance_km) AS total_distance
    FROM users u
    LEFT JOIN trips t ON t.driver_id = u.id AND t.status = 'completed'
    WHERE u.role = 'driver'
    GROUP BY u.id
    ORDER BY trips_completed DESC
    LIMIT 10
");

$stmt->execute();
$driver_performance = $stmt->fetchAll();

// إحصائيات شهرية (آخر 12 شهر)
$stmt = $db->prepare("
    SELECT 
        DATE_FORMAT(created_at, '%Y-%m') as month,
        COUNT(*) as total_requests,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_requests
    FROM requests 
    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY month
");
$stmt->execute();
$monthly_stats = $stmt->fetchAll();

// معدل الرضا (إذا كان لديك جدول التقييمات)
$stmt = $db->prepare("
    SELECT 
        AVG(rating) as avg_rating,
        COUNT(*) as total_ratings
    FROM trip_ratings
");
$stmt->execute();
$ratings = $stmt->fetch();

if (!$ratings['avg_rating']) {
    $ratings['avg_rating'] = 0;
    $ratings['total_ratings'] = 0;
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>التقارير والإحصائيات - نظام سُبل</title>
    
    <!-- CSS -->
    <link rel="stylesheet" href="assets/css/main.css">
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .general-stats {
  margin-top: 2rem;
}

.stats-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 20px;
}

.stat-card {
  background: var(--neutral-100);
  border-radius: var(--radius-md);
  padding: 1rem;
  box-shadow: var(--shadow-md);
  display: flex;
  align-items: center;
  gap: 1rem;
  transition: var(--transition-normal);
}

.stat-card:hover {
  transform: translateY(-4px);
  box-shadow: var(--shadow-lg);
}

.stat-icon {
  font-size: 2rem;
}

.stat-content {
  display: flex;
  flex-direction: column;
}

.stat-number {
  font-size: 1.5rem;
  font-weight: bold;
  color: var(--primary-700);
}

.stat-label {
  font-size: 0.875rem;
  color: var(--neutral-500);
}

.stat-percentage,
.stat-note {
  font-size: 0.75rem;
  color: var(--neutral-500);
}
</style>
</head>
<body data-user-id="<?php echo $currentUser['id']; ?>" data-user-role="<?php echo $currentUser['role']; ?>">
    <!-- شريط التنقل -->
    <nav class="navbar">
        <div class="container">
            <div class="navbar-brand">
                <a href="dashboard.php" class="nav-link">← العودة</a>
                <span style="font-size: 28px; margin-left: 10px;">📊</span>
                التقارير والإحصائيات
            </div>
            
            <ul class="navbar-nav">
                <li><a href="request-review.php" class="nav-link">مراجعة الطلبات</a></li>
                <li><a href="user-management.php" class="nav-link">إدارة المستخدمين</a></li>
                <li><a href="system-monitoring.php" class="nav-link">مراقبة النظام</a></li>
                <li><a href="dashboard.php?role=admin" class="nav-link">لوحة التحكم</a></li>
                <li><a href="logout.php" class="btn btn-outline">تسجيل الخروج</a></li>
            </ul>
        </div>
    </nav>

    <!-- المحتوى الرئيسي -->
    <main class="main-content">
        <div class="container">
            <!-- رأس الصفحة -->
            <div class="page-header">
                <h1 class="page-title">التقارير والإحصائيات</h1>
                <p class="page-subtitle">تحليل شامل لبيانات ونشاطات النظام</p>
                
                <!-- أزرار التصدير -->
                <div class="export-buttons">
                    <button class="btn btn-outline" onclick="exportChart('dailyChart')">
                        📊 تصدير مخطط الطلبات اليومية
                    </button>
                    <button class="btn btn-outline" onclick="exportChart('monthlyChart')">
                        📈 تصدير مخطط الإحصائيات الشهرية
                    </button>
                    <button class="btn btn-primary" onclick="printReport()">
                        🖨️ طباعة التقرير
                    </button>
                </div>
            </div>

            <!-- الإحصائيات العامة -->
            <div class="general-stats">
                <h2 class="section-title">الإحصائيات العامة</h2>
                <div class="stats-grid">
                    <div class="stat-card large">
                        <div class="stat-icon">📋</div>
                        <div class="stat-content">
                            <h3 class="stat-number"><?php echo number_format($general_stats['total_requests']); ?></h3>
                            <p class="stat-label">إجمالي الطلبات</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">✅</div>
                        <div class="stat-content">
                            <h3 class="stat-number"><?php echo number_format($general_stats['completed_requests']); ?></h3>
                            <p class="stat-label">طلبات مكتملة</p>
                            <small class="stat-percentage">
                                <?php echo $general_stats['total_requests'] > 0 ? 
                                     round(($general_stats['completed_requests'] / $general_stats['total_requests']) * 100, 1) : 0; ?>%
                            </small>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">⏳</div>
                        <div class="stat-content">
                            <h3 class="stat-number"><?php echo number_format($general_stats['pending_requests']); ?></h3>
                            <p class="stat-label">طلبات معلقة</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">🏃‍♂️</div>
                        <div class="stat-content">
                            <h3 class="stat-number"><?php echo number_format($general_stats['active_requests']); ?></h3>
                            <p class="stat-label">رحلات نشطة</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">⭐</div>
                        <div class="stat-content">
                            <h3 class="stat-number"><?php echo number_format($ratings['avg_rating'], 1); ?></h3>
                            <p class="stat-label">متوسط التقييم</p>
                            <small class="stat-note">(<?php echo $ratings['total_ratings']; ?> تقييم)</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- المخططات البيانية -->
            <div class="charts-section">
                <div class="chart-row">
                    <!-- مخطط الطلبات اليومية -->
                    <div class="chart-container">
                        <h3 class="chart-title">الطلبات اليومية (آخر 30 يوم)</h3>
                        <canvas id="dailyChart"></canvas>
                    </div>
                    
                    <!-- مخطط الإحصائيات الشهرية -->
                    <div class="chart-container">
                        <h3 class="chart-title">الإحصائيات الشهرية (آخر 12 شهر)</h3>
                        <canvas id="monthlyChart"></canvas>
                    </div>
                </div>
                
                <div class="chart-row">
                    <!-- مخطط توزيع نوع الرحلة -->
                    <div class="chart-container">
                        <h3 class="chart-title">توزيع الطلبات حسب نوع الرحلة</h3>
                        <canvas id="tripTypeChart"></canvas>
                    </div>
                    
                    <!-- مخطط أداء السائقين -->
                    <div class="chart-container">
                        <h3 class="chart-title">أداء أفضل 10 سائقين</h3>
                        <canvas id="driverPerformanceChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- قوائم البيانات -->
            <div class="data-lists-section">
                <div class="data-list">
                    <h3 class="list-title">أكثر المساجد طلباً</h3>
                    <div class="data-table">
                        <table>
                            <thead>
                                <tr>
                                    <th>المسجد</th>
                                    <th>عدد الطلبات</th>
                                    <th>النسبة المئوية</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $total_requests = $general_stats['total_requests'];
                                foreach ($top_mosques as $mosque): 
                                ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($mosque['mosque_name']); ?></td>
                                    <td><?php echo number_format($mosque['request_count']); ?></td>
                                    <td>
                                        <div class="percentage-bar">
                                            <div class="percentage-fill" style="width: <?php echo $total_requests > 0 ? ($mosque['request_count'] / $total_requests * 100) : 0; ?>%"></div>
                                            <span class="percentage-text">
                                                <?php echo $total_requests > 0 ? round($mosque['request_count'] / $total_requests * 100, 1) : 0; ?>%
                                            </span>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <div class="data-list">
                    <h3 class="list-title">إحصائيات السائقين</h3>
                    <div class="data-table">
                        <table>
                            <thead>
                                <tr>
                                    <th>السائق</th>
                                    <th>الرحلات المكتملة</th>
                                    <th>إجمالي المسافة (كم)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($driver_performance as $driver): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($driver['driver_name']); ?></td>
                                    <td><?php echo number_format($driver['trips_completed']); ?></td>
                                    <td><?php echo number_format($driver['total_distance'] ?? 0, 2); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- ملخص التقرير -->
            <div class="report-summary">
                <h3 class="summary-title">ملخص التقرير</h3>
                <div class="summary-content">
                    <div class="summary-item">
                        <strong>إجمالي الطلبات:</strong> <?php echo number_format($general_stats['total_requests']); ?> طلب
                    </div>
                    <div class="summary-item">
                        <strong>معدل الإنجاز:</strong> 
                        <?php echo $general_stats['total_requests'] > 0 ? 
                             round(($general_stats['completed_requests'] / $general_stats['total_requests']) * 100, 1) : 0; ?>%
                    </div>
                    <div class="summary-item">
                        <strong>الطلبات النشطة:</strong> <?php echo number_format($general_stats['active_requests']); ?> طلب
                    </div>
                    <div class="summary-item">
                        <strong>متوسط التقييم:</strong> <?php echo number_format($ratings['avg_rating'], 1); ?>/5
                    </div>
                </div>
                <div class="summary-footer">
                    <p>تاريخ إنشاء التقرير: <?php echo date('Y-m-d H:i:s'); ?></p>
                    <p>تم إنشاء هذا التقرير بواسطة: <?php echo htmlspecialchars($currentUser['full_name']); ?></p>
                </div>
            </div>
        </div>
    </main>

    <!-- JavaScript -->
    <script src="assets/js/main.js"></script>
    
    <script>
        // بيانات المخططات
        const dailyData = <?php echo json_encode($daily_requests); ?>;
        const monthlyData = <?php echo json_encode($monthly_stats); ?>;
        const tripTypeData = <?php echo json_encode($trip_type_distribution); ?>;
        const driverPerformanceData = <?php echo json_encode($driver_performance); ?>;

        // إعدادات عامة للمخططات
        Chart.defaults.font.family = "'IBM Plex Sans Arabic', Arial, sans-serif";
        Chart.defaults.direction = 'rtl';

        // مخطط الطلبات اليومية
        const dailyCtx = document.getElementById('dailyChart').getContext('2d');
        new Chart(dailyCtx, {
            type: 'line',
            data: {
                labels: dailyData.map(item => item.date),
                datasets: [{
                    label: 'إجمالي الطلبات',
                    data: dailyData.map(item => item.count),
                    borderColor: '#2A9D8F',
                    backgroundColor: 'rgba(42, 157, 143, 0.1)',
                    borderWidth: 2,
                    fill: true
                }, {
                    label: 'طلبات مكتملة',
                    data: dailyData.map(item => item.completed),
                    borderColor: '#198754',
                    backgroundColor: 'rgba(25, 135, 84, 0.1)',
                    borderWidth: 2,
                    fill: false
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                },
                plugins: {
                    legend: {
                        position: 'top'
                    }
                }
            }
        });

        // مخطط الإحصائيات الشهرية
        const monthlyCtx = document.getElementById('monthlyChart').getContext('2d');
        new Chart(monthlyCtx, {
            type: 'bar',
            data: {
                labels: monthlyData.map(item => item.month),
                datasets: [{
                    label: 'إجمالي الطلبات',
                    data: monthlyData.map(item => item.total_requests),
                    backgroundColor: '#2A9D8F'
                }, {
                    label: 'طلبات مكتملة',
                    data: monthlyData.map(item => item.completed_requests),
                    backgroundColor: '#198754'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                }
            }
        });

        // مخطط توزيع نوع الرحلة
        const tripTypeCtx = document.getElementById('tripTypeChart').getContext('2d');
        const tripTypeLabels = tripTypeData.map(item => item.trip_type === 'round_trip' ? 'ذهاب وعودة' : 'ذهاب واحد');
        const tripTypeCounts = tripTypeData.map(item => item.count);
        
        new Chart(tripTypeCtx, {
            type: 'doughnut',
            data: {
                labels: tripTypeLabels,
                datasets: [{
                    data: tripTypeCounts,
                    backgroundColor: ['#2A9D8F', '#198754'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });

       // مخطط أداء السائقين
const driverCtx = document.getElementById('driverPerformanceChart').getContext('2d');
new Chart(driverCtx, {
    type: 'bar', // بدل horizontalBar استخدم bar
    data: {
        labels: driverPerformanceData.map(item => item.driver_name),
        datasets: [{
            label: 'الرحلات المكتملة',
            data: driverPerformanceData.map(item => item.trips_completed),
            backgroundColor: '#2A9D8F'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        indexAxis: 'y', // يجعل الأعمدة أفقية
        scales: {
            x: {
                beginAtZero: true,
                ticks: {
                    stepSize: 1
                }
            }
        },
        plugins: {
            legend: {
                position: 'top'
            }
        }
    }
});


        // وظائف التصدير والطباعة
        function exportChart(chartId) {
            const chart = Chart.getChart(chartId);
            if (chart) {
                const url = chart.toBase64Image();
                const link = document.createElement('a');
                link.download = chartId + '_chart.png';
                link.href = url;
                link.click();
            }
        }

        function printReport() {
            window.print();
        }

        // تحديث تلقائي كل 5 دقائق
        setInterval(function() {
            location.reload();
        }, 300000);
    </script>

    <style>
        @media print {
            .navbar, .export-buttons, .page-header ul {
                display: none !important;
            }
            
            .chart-container {
                page-break-inside: avoid;
                margin-bottom: 20px;
            }
            
            .data-table {
                page-break-inside: avoid;
            }
        }
        
        .percentage-bar {
            position: relative;
            width: 100px;
            height: 20px;
            background: #f0f0f0;
            border-radius: 10px;
            overflow: hidden;
        }
        
        .percentage-fill {
            height: 100%;
            background: #2A9D8F;
            transition: width 0.3s ease;
        }
        
        .percentage-text {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            font-size: 12px;
            font-weight: bold;
            color: #333;
        }
        
        .export-buttons {
            margin-top: 15px;
        }
        
        .export-buttons .btn {
            margin-left: 10px;
        }
        
        .chart-container {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        
        .chart-title {
            text-align: center;
            margin-bottom: 15px;
            color: #2A9D8F;
        }
        
        .chart-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 30px;
        }
        
        @media (max-width: 768px) {
            .chart-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
</body>
</html>