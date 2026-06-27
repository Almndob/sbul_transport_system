<?php
require_once 'includes/database.php';
require_once 'includes/auth.php';

// بدء الجلسة والتحقق من الدخول
requireLogin();

// جلب معلومات المستخدم الحالي
$currentUser = getCurrentUser();
$userRole = $currentUser['role'];

// التحقق من الصلاحية المطلوبة
$requiredRole = $_GET['role'] ?? null;
if ($requiredRole && $userRole !== $requiredRole) {
    header('Location: dashboard.php?role=' . $userRole);
    exit();
}

// جلب الإحصائيات حسب نوع المستخدم
$db = getDatabaseConnection();

if ($userRole === 'prayer') {
    // إحصائيات المصلي
    $stmt = $db->prepare("
        SELECT 
            COUNT(*) as total_requests,
            SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_trips,
            SUM(CASE WHEN status IN ('pending_ministry', 'approved_ministry') THEN 1 ELSE 0 END) as pending_requests,
            SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as active_trips
        FROM requests WHERE user_id = ?
    ");
    $stmt->execute([$currentUser['id']]);
    $stats = $stmt->fetch();
    
    // آخر الطلبات
    $stmt = $db->prepare("
        SELECT r.*, l.name as mosque_name 
        FROM requests r 
        LEFT JOIN locations l ON r.mosque_id = l.id 
        WHERE r.user_id = ? 
        ORDER BY r.created_at DESC 
        LIMIT 5
    ");
    $stmt->execute([$currentUser['id']]);
    $recentRequests = $stmt->fetchAll();
    
} elseif ($userRole === 'driver') {
    // إحصائيات السائق
    $stmt = $db->prepare("
        SELECT 
            COUNT(r.id) as total_requests,
            SUM(CASE WHEN r.status = 'completed' THEN 1 ELSE 0 END) as completed_trips,
            SUM(CASE WHEN r.status = 'in_progress' THEN 1 ELSE 0 END) as active_trips,
            COUNT(CASE WHEN t.status = 'in_progress' THEN 1 END) as current_trips
        FROM requests r
        LEFT JOIN trips t ON r.id = t.request_id
        WHERE r.user_id = ?
    ");
    $stmt->execute([$currentUser['id']]);
    $stats = $stmt->fetch();
    
    // الرحلات النشطة
 $stmt = $db->prepare("
    SELECT r.*, l.name as mosque_name, u.full_name as prayer_name, t.status as trip_status
    FROM requests r
    LEFT JOIN locations l ON r.mosque_id = l.id
    LEFT JOIN users u ON r.user_id = u.id
    LEFT JOIN trips t ON r.id = t.request_id
    WHERE r.user_id = ? AND r.status IN ('assigned', 'in_progress')
    ORDER BY r.requested_time, r.return_time
    LIMIT 5
");
    $stmt->execute([$currentUser['id']]);
    $activeTrips = $stmt->fetchAll();
    
} elseif ($userRole === 'admin') {
    // إحصائيات المشرف
    $stmt = $db->prepare("
        SELECT 
            (SELECT COUNT(*) FROM requests WHERE status = 'pending_ministry') as pending_review,
            (SELECT COUNT(*) FROM requests WHERE DATE(created_at) = CURDATE()) as today_requests,
            (SELECT COUNT(*) FROM users WHERE role = 'driver') as total_drivers,
            (SELECT COUNT(*) FROM requests WHERE DATE(created_at) >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)) as monthly_requests,
            (SELECT COUNT(*) FROM requests WHERE status = 'in_progress') as active_trips
    ");
    $stmt->execute();
    $stats = $stmt->fetch();
    
    // الطلبات المعلقة للمراجعة
    $stmt = $db->prepare("
        SELECT r.*, u.full_name as user_name, l.name as mosque_name
        FROM requests r
        LEFT JOIN users u ON r.user_id = u.id
        LEFT JOIN locations l ON r.mosque_id = l.id
        WHERE r.status = 'pending_ministry'
        ORDER BY r.created_at ASC
        LIMIT 10
    ");
    $stmt->execute();
    $pendingRequests = $stmt->fetchAll();
}

// وظائف المساعدة
function getStatusBadge($status) {
    $badges = [
        'pending_ministry' => 'status-pending',
        'approved_ministry' => 'status-pending',
        'driver_assigned' => 'status-approved',
        'in_progress' => 'status-progress',
        'completed' => 'status-completed',
        'rejected' => 'status-rejected',
        'cancelled' => 'status-rejected'
    ];
    return $badges[$status] ?? 'status-default';
}

function getStatusText($status) {
    $texts = [
        'pending_ministry' => 'قيد المراجعة',
        'approved_ministry' => 'تم الاعتماد',
        'driver_assigned' => 'تم التعيين',
        'in_progress' => 'جاري التوصيل',
        'completed' => 'مكتمل',
        'rejected' => 'مرفوض',
        'cancelled' => 'ملغي'
    ];
    return $texts[$status] ?? $status;
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة التحكم - نظام سُبل</title>
    
    <!-- CSS -->
    <link rel="stylesheet" href="assets/css/main.css">
    
    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
          integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY="
          crossorigin=""/>
          <style>/* ===============================
   الإحصائيات العامة والصفحات
   =============================== */

/* القسم الرئيسي للإحصائيات */
.stats-section,
.general-stats {
  margin-bottom: var(--space-xxl);
}

.stats-section .section-title,
.general-stats .section-title {
  font-size: 1.5rem;
  font-weight: 600;
  color: var(--primary-700);
  margin-bottom: var(--space-md);
}

/* شبكة الإحصائيات */
.stats-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
  gap: var(--space-md);
}

/* بطاقات الإحصائيات */
.stat-card {
  display: flex;
  align-items: center;
  background: var(--neutral-100);
  border-radius: var(--radius-md);
  padding: var(--space-md);
  box-shadow: var(--shadow-md);
  transition: var(--transition-fast);
}

.stat-card.large {
  grid-column: span 2;
}

.stat-card:hover {
  box-shadow: var(--shadow-lg);
  transform: translateY(-4px);
}

/* أيقونة البطاقة */
.stat-icon {
  font-size: 2rem;
  margin-left: var(--space-md);
}

/* محتوى البطاقة */
.stat-content {
  flex: 1;
}

.stat-number {
  font-size: 1.75rem;
  font-weight: bold;
  color: var(--primary-700);
  margin-bottom: 0.25rem;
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

/* ===============================
   بطاقات الطلبات والرحلات
   =============================== */

.request-card,
.trip-card {
  background: var(--neutral-100);
  border-radius: var(--radius-md);
  padding: var(--space-md);
  box-shadow: var(--shadow-md);
  margin-bottom: var(--space-md);
  transition: var(--transition-fast);
}

.request-card.review-required {
  border-left: 4px solid #ffc107;
}

.request-card.assigned {
  border-left: 4px solid #17a2b8;
}

.request-card.available {
  border-left: 4px solid var(--primary-500);
}

.request-card:hover,
.trip-card:hover {
  box-shadow: var(--shadow-lg);
  transform: translateY(-2px);
}

/* رأس البطاقة */
.request-header,
.trip-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: var(--space-sm);
}

.status-badge {
  padding: 2px 8px;
  border-radius: 12px;
  font-size: 0.75rem;
  font-weight: 500;
  text-transform: capitalize;
  display: inline-block;
}

/* تفاصيل البطاقة */
.request-details,
.trip-details {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem 1rem;
  font-size: 0.875rem;
  color: var(--neutral-500);
  margin-bottom: var(--space-sm);
}

/* أزرار البطاقة */
.request-actions,
.trip-actions {
  display: flex;
  gap: var(--space-sm);
  flex-wrap: wrap;
}

/* زر رئيسي */
.btn-primary {
  background-color: var(--primary-500);
  color: white;
}

.btn-outline {
  background: transparent;
  border: 1px solid var(--primary-500);
  color: var(--primary-500);
}

/* ===============================
   قسم الرحلات والإحصائيات للوحة القيادة
   =============================== */

.trips-section,
.recent-section,
.admin-section {
  margin-top: var(--space-xl);
}

/* تخطيط الشبكة للقسم */
.requests-container,
.trips-container {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
  gap: var(--space-md);
}

/* ===============================
   أيقونات وحركات صغيرة
   =============================== */

.stat-card .stat-icon,
.request-card .status-badge,
.trip-card .status-badge {
  transition: transform 0.2s ease;
}

.stat-card:hover .stat-icon {
  transform: scale(1.1);
}
</style>
</head>
<body data-user-id="<?php echo $currentUser['id']; ?>" data-user-role="<?php echo $currentUser['role']; ?>">
    <!-- شريط التنقل -->
    <nav class="navbar">
        <div class="container">
            <div class="navbar-brand">
                <span style="font-size: 28px; margin-left: 10px;">🕌</span>
                نظام سُبل - لوحة التحكم
                <?php if ($userRole === 'prayer'): ?>
                    (مصلي)
                <?php elseif ($userRole === 'driver'): ?>
                    (سائق)
                <?php elseif ($userRole === 'admin'): ?>
                    (مشرف)
                <?php endif; ?>
            </div>
            
            <ul class="navbar-nav">
                <?php if ($userRole === 'prayer'): ?>
                    <li><a href="new-request.php" class="btn btn-primary">طلب جديد</a></li>
                    <li><a href="my-requests.php" class="nav-link">طلباتي</a></li>
                <?php elseif ($userRole === 'driver'): ?>
                    <li><a href="available-requests.php" class="nav-link">الطلبات المتاحة</a></li>
                    <li><a href="my-trips.php" class="nav-link">رحلاتي</a></li>
                <?php elseif ($userRole === 'admin'): ?>
                    <li><a href="request-review.php" class="nav-link">مراجعة الطلبات</a></li>
                    <li><a href="user-management.php" class="nav-link">إدارة المستخدمين</a></li>
                    <li><a href="reports.php" class="nav-link">التقارير</a></li>
                    
                <?php endif; ?>
                
                <li><a href="logout.php" class="btn btn-outline">تسجيل الخروج</a></li>
            </ul>
        </div>
    </nav>

    <!-- المحتوى الرئيسي -->
    <main class="main-content">
        <div class="container">
            <!-- رأس الصفحة -->
            <div class="page-header">
                <h1 class="page-title">مرحباً، <?php echo htmlspecialchars($currentUser['full_name']); ?></h1>
                <p class="page-subtitle">نظرة عامة على نشاطك وأعمالك في النظام</p>
            </div>

            <!-- رسالة الترحيب -->
            <div class="welcome-banner">
                <div class="welcome-content">
                    <div class="welcome-text">
                        <h2>
                            <?php if ($userRole === 'prayer'): ?>
                                🌟 مرحباً بك في نظام سُبل
                            <?php elseif ($userRole === 'driver'): ?>
                                🚗 أهلاً بك سائقنا الكريم
                            <?php elseif ($userRole === 'admin'): ?>
                                👑 مرحباً مدير النظام
                            <?php endif; ?>
                        </h2>
                        <p>
                            <?php if ($userRole === 'prayer'): ?>
                                يمكنك طلب خدمة نقل للمساجد و متابعة رحلة التوصيل
                            <?php elseif ($userRole === 'driver'): ?>
                                يمكنك استقبال طلبات النقل وإدارتها
                            <?php elseif ($userRole === 'admin'): ?>
                                يمكنك مراقبة النظام وإدارة جميع الطلبات
                            <?php endif; ?>
                        </p>
                    </div>
                    <div class="welcome-actions">
                        <?php if ($userRole === 'prayer'): ?>
                            <a href="new-request.php" class="btn btn-primary btn-lg">
                                <span class="btn-icon">➕</span>
                                طلب نقل جديد
                            </a>
                        <?php elseif ($userRole === 'driver'): ?>
                            <a href="available-requests.php" class="btn btn-primary btn-lg">
                                <span class="btn-icon">📋</span>
                                عرض الطلبات المتاحة
                            </a>
                        <?php elseif ($userRole === 'admin'): ?>
                            <a href="request-review.php" class="btn btn-primary btn-lg">
                                <span class="btn-icon">📋</span>
                                مراجعة الطلبات
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- الإحصائيات -->
            <div class="stats-section">
                <h2 class="section-title">الإحصائيات</h2>
                <div class="stats-grid">
                    <?php if ($userRole === 'prayer'): ?>
                        <div class="stat-card">
                            <div class="stat-icon">📊</div>
                            <div class="stat-content">
                                <h3 class="stat-number"><?php echo number_format($stats['total_requests']); ?></h3>
                                <p class="stat-label">إجمالي الطلبات</p>
                            </div>
                        </div>
                        
                        <div class="stat-card">
                            <div class="stat-icon">✅</div>
                            <div class="stat-content">
                                <h3 class="stat-number"><?php echo number_format($stats['completed_trips']); ?></h3>
                                <p class="stat-label">رحلات مكتملة</p>
                            </div>
                        </div>
                        
                        <div class="stat-card">
                            <div class="stat-icon">⏳</div>
                            <div class="stat-content">
                                <h3 class="stat-number"><?php echo number_format($stats['pending_requests']); ?></h3>
                                <p class="stat-label">طلبات معلقة</p>
                            </div>
                        </div>
                        
                        <div class="stat-card">
                            <div class="stat-icon">🏃‍♂️</div>
                            <div class="stat-content">
                                <h3 class="stat-number"><?php echo number_format($stats['active_trips']); ?></h3>
                                <p class="stat-label">رحلة نشطة</p>
                            </div>
                        </div>
                        
                    <?php elseif ($userRole === 'driver'): ?>
                        <div class="stat-card">
                            <div class="stat-icon">📋</div>
                            <div class="stat-content">
                                <h3 class="stat-number"><?php echo number_format($stats['total_requests']); ?></h3>
                                <p class="stat-label">إجمالي الطلبات</p>
                            </div>
                        </div>
                        
                        <div class="stat-card">
                            <div class="stat-icon">✅</div>
                            <div class="stat-content">
                                <h3 class="stat-number"><?php echo number_format($stats['completed_trips']); ?></h3>
                                <p class="stat-label">رحلات مكتملة</p>
                            </div>
                        </div>
                        
                        <div class="stat-card">
                            <div class="stat-icon">🏃‍♂️</div>
                            <div class="stat-content">
                                <h3 class="stat-number"><?php echo number_format($stats['active_trips']); ?></h3>
                                <p class="stat-label">رحلة نشطة</p>
                            </div>
                        </div>
                        
                        <div class="stat-card">
                            <div class="stat-icon">🚗</div>
                            <div class="stat-content">
                                <h3 class="stat-number"><?php echo number_format($stats['current_trips']); ?></h3>
                                <p class="stat-label">مهام حالية</p>
                            </div>
                        </div>
                        
                    <?php elseif ($userRole === 'admin'): ?>
                        <div class="stat-card">
                            <div class="stat-icon">⏳</div>
                            <div class="stat-content">
                                <h3 class="stat-number"><?php echo number_format($stats['pending_review']); ?></h3>
                                <p class="stat-label">قيد المراجعة</p>
                            </div>
                        </div>
                        
                        <div class="stat-card">
                            <div class="stat-icon">📅</div>
                            <div class="stat-content">
                                <h3 class="stat-number"><?php echo number_format($stats['today_requests']); ?></h3>
                                <p class="stat-label">طلبات اليوم</p>
                            </div>
                        </div>
                        
                        <div class="stat-card">
                            <div class="stat-icon">🚗</div>
                            <div class="stat-content">
                                <h3 class="stat-number"><?php echo number_format($stats['total_drivers']); ?></h3>
                                <p class="stat-label">سائقين نشطين</p>
                            </div>
                        </div>
                        
                        <div class="stat-card">
                            <div class="stat-icon">🏃‍♂️</div>
                            <div class="stat-content">
                                <h3 class="stat-number"><?php echo number_format($stats['active_trips']); ?></h3>
                                <p class="stat-label">رحلات نشطة</p>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- المحتوى حسب الدور -->
            <?php if ($userRole === 'prayer' && !empty($recentRequests)): ?>
                <div class="recent-section">
                    <h2 class="section-title">آخر طلباتك</h2>
                    <div class="requests-container">
                        <?php foreach ($recentRequests as $request): ?>
                            <div class="request-card">
                                <div class="request-header">
                                    <h3><?php echo htmlspecialchars($request['mosque_name']); ?></h3>
                                    <span class="status-badge <?php echo getStatusBadge($request['status']); ?>">
                                        <?php echo getStatusText($request['status']); ?>
                                    </span>
                                </div>
                                <div class="request-details">
                                    <span>📅 <?php echo htmlspecialchars(date('Y-m-d', strtotime($request['requested_time']))); ?></span>
<span>⏰ <?php echo htmlspecialchars(date('H:i', strtotime($request['requested_time']))); ?></span>

                                    <span>📍 <?php echo htmlspecialchars($request['pickup_address']); ?></span>
                                </div>
                                <div class="request-actions">
                                    <?php if ($request['status'] === 'in_progress'): ?>
                                        <a href="track-request.php?id=<?php echo $request['id']; ?>" class="btn btn-primary">
                                            📍 تتبع الطلب
                                        </a>
                                    <?php endif; ?>
                                    <a href="my-requests.php" class="btn btn-outline">عرض الكل</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

            <?php elseif ($userRole === 'driver' && !empty($activeTrips)): ?>
                <div class="trips-section">
                    <h2 class="section-title">رحلاتك النشطة</h2>
                    <div class="trips-container">
                        <?php foreach ($activeTrips as $trip): ?>
                            <div class="trip-card">
                                <div class="trip-header">
                                    <h3><?php echo htmlspecialchars($trip['mosque_name']); ?></h3>
                                    <span class="status-badge <?php echo getStatusBadge($trip['status']); ?>">
                                        <?php echo getStatusText($trip['status']); ?>
                                    </span>
                                </div>
                                <div class="trip-details">
                                    <span>📅 <?php echo htmlspecialchars($trip['trip_date']); ?></span>
                                    <span>⏰ <?php echo htmlspecialchars($trip['trip_time']); ?></span>
                                    <span>👤 <?php echo htmlspecialchars($trip['prayer_name']); ?></span>
                                    <span>📍 <?php echo htmlspecialchars($trip['pickup_address']); ?></span>
                                </div>
                                <div class="trip-actions">
                                    <?php if ($trip['status'] === 'in_progress'): ?>
                                        <a href="track-trip.php?id=<?php echo $trip['id']; ?>" class="btn btn-primary">
                                            📍 تتبع الرحلة
                                        </a>
                                    <?php endif; ?>
                                    <a href="my-trips.php" class="btn btn-outline">عرض الكل</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

            <?php elseif ($userRole === 'admin' && !empty($pendingRequests)): ?>
                <div class="admin-section">
                    <h2 class="section-title">الطلبات المعلقة للمراجعة</h2>
                    <div class="requests-container">
                        <?php foreach ($pendingRequests as $request): ?>
                            <div class="request-card review-required">
                                <div class="request-header">
                                    <h3>طلب #<?php echo $request['id']; ?> - <?php echo htmlspecialchars($request['mosque_name']); ?></h3>
                                    <span class="status-badge <?php echo getStatusBadge($request['status']); ?>">
                                        <?php echo getStatusText($request['status']); ?>
                                    </span>
                                </div>
                                <div class="request-details">
                                    <span>👤 <?php echo htmlspecialchars($request['user_name']); ?></span>
                                    <span>📅 <?php echo htmlspecialchars($request['trip_date']); ?></span>
                                    <span>⏰ <?php echo htmlspecialchars($request['trip_time']); ?></span>
                                    <span>📍 <?php echo htmlspecialchars($request['pickup_address']); ?></span>
                                </div>
                                <div class="request-actions">
                                    <a href="request-review.php" class="btn btn-primary">
                                        📋 مراجعة الطلب
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

            <?php endif; ?>

            <!-- الخريطة التفاعلية -->
            <div class="map-section">
                <h2 class="section-title">خريطة النظام</h2>
                <div id="dashboard-map" style="height: 400px; border-radius: 8px;"></div>
            </div>

            <!-- إجراءات سريعة -->
            <div class="quick-actions">
                <h2 class="section-title">إجراءات سريعة</h2>
                <div class="actions-grid">
                    <?php if ($userRole === 'prayer'): ?>
                        <a href="new-request.php" class="action-card">
                            <div class="action-icon">➕</div>
                            <h3>طلب نقل جديد</h3>
                            <p>طلب خدمة نقل للمسجد</p>
                        </a>
                        <a href="my-requests.php" class="action-card">
                            <div class="action-icon">📋</div>
                            <h3>طلباتي</h3>
                            <p>متابعة جميع طلباتك</p>
                        </a>
                        
                    <?php elseif ($userRole === 'driver'): ?>
                        <a href="available-requests.php" class="action-card">
                            <div class="action-icon">📋</div>
                            <h3>الطلبات المتاحة</h3>
                            <p>استعراض طلبات النقل</p>
                        </a>
                        <a href="my-trips.php" class="action-card">
                            <div class="action-icon">🚗</div>
                            <h3>رحلاتي</h3>
                            <p>متابعة رحلاتك النشطة</p>
                        </a>
                        
                    <?php elseif ($userRole === 'admin'): ?>
                        <a href="request-review.php" class="action-card">
                            <div class="action-icon">📋</div>
                            <h3>مراجعة الطلبات</h3>
                            <p>اعتماد الطلبات وتعيين السائقين</p>
                        </a>
                        <a href="user-management.php" class="action-card">
                            <div class="action-icon">👥</div>
                            <h3>إدارة المستخدمين</h3>
                            <p>إضافة وتعديل المستخدمين</p>
                        </a>
                        <a href="reports.php" class="action-card">
                            <div class="action-icon">📊</div>
                            <h3>التقارير</h3>
                            <p>عرض الإحصائيات والمخططات</p>
                        </a>
                        <a href="system-monitoring.php" class="action-card">
                            <div class="action-icon">🔍</div>
                            <h3>مراقبة النظام</h3>
                            <p>متابعة حالة النظام المباشرة</p>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <!-- JavaScript -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
            integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo="
            crossorigin=""></script>
    <script src="assets/js/main.js"></script>
    
    <script>
        // تهيئة خريطة لوحة التحكم
        let dashboardMap = null;

        function initDashboardMap() {
            dashboardMap = L.map('dashboard-map');
            
            // إضافة طبقة الخريطة
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '© OpenStreetMap contributors',
                maxZoom: 19
            }).addTo(dashboardMap);
            
            // تركيز الخريطة على الرياض
            dashboardMap.setView([24.7136, 46.6753], 11);
            
            // يمكن إضافة markers للمساجد هنا
            loadMapMarkers();
        }

        async function loadMapMarkers() {
            try {
                const response = await fetch('api/locations.php?action=getMosques');
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                const mosques = await response.json();
                
                // التحقق من أن النتيجة مصفوفة
                if (!Array.isArray(mosques)) {
                    console.error('Expected array but got:', mosques);
                    return;
                }
                
                mosques.forEach(mosque => {
                    if (mosque.lat && mosque.lng) {
                        L.marker([parseFloat(mosque.lat), parseFloat(mosque.lng)])
                         .addTo(dashboardMap)
                         .bindPopup(`<b>${mosque.name}</b><br>${mosque.address || ''}`);
                    }
                });
            } catch (error) {
                console.error('Error loading mosques:', error);
            }
        }

        // تهيئة عند تحميل الصفحة
        document.addEventListener('DOMContentLoaded', function() {
            initDashboardMap();
        });
    </script>

    <style>
        .welcome-banner {
            background: linear-gradient(135deg, #2A9D8F, #198754);
            color: white;
            padding: 30px;
            border-radius: 12px;
            margin-bottom: 30px;
        }
        
        .welcome-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
        }
        
        .welcome-text h2 {
            margin-bottom: 10px;
            font-size: 24px;
        }
        
        .welcome-text p {
            font-size: 16px;
            opacity: 0.9;
        }
        
        .actions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .action-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            text-decoration: none;
            color: inherit;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .action-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }
        
        .action-icon {
            font-size: 36px;
            margin-bottom: 15px;
            display: block;
        }
        
        .action-card h3 {
            margin-bottom: 8px;
            color: #2A9D8F;
        }
        
        .action-card p {
            color: #666;
            font-size: 14px;
        }
        
        @media (max-width: 768px) {
            .welcome-content {
                flex-direction: column;
                text-align: center;
            }
            
            .actions-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</body>
</html>