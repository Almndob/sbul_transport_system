<?php
require_once 'includes/database.php';
require_once 'includes/auth.php';

// التحقق من تسجيل الدخول والصلاحية
requireLogin();
//requireRole(['driver']);

// جلب معلومات المستخدم الحالي
$currentUser = getCurrentUser();

/// جلب الطلبات المتاحة للسائق
$db = getDatabaseConnection();
$stmt = $db->prepare("
    SELECT r.*, l.name as mosque_name, l.address as mosque_address,
           u.full_name as prayer_name, u.phone as prayer_phone
    FROM requests r
    LEFT JOIN locations l ON r.mosque_id = l.id
    LEFT JOIN users u ON r.user_id = u.id
    WHERE r.status = 'assigned' AND r.admin_id IS NULL
    ORDER BY r.requested_time ASC
");
$stmt->execute();
$available_requests = $stmt->fetchAll();

// جلب الطلبات المخصصة للسائق
$stmt = $db->prepare("
    SELECT r.*, l.name as mosque_name, l.address as mosque_address,
           u.full_name as prayer_name, u.phone as prayer_phone,
           t.status as trip_status, t.start_time, t.distance_km
    FROM requests r
    LEFT JOIN locations l ON r.mosque_id = l.id
    LEFT JOIN users u ON r.user_id = u.id
    LEFT JOIN trips t ON r.id = t.request_id
    WHERE r.user_id = ?
    ORDER BY r.requested_time DESC
");
$stmt->execute([$currentUser['id']]);
$my_requests = $stmt->fetchAll();

// إحصائيات سريعة
$stats = [
    'available' => count($available_requests),
    'assigned' => count(array_filter($my_requests, function($r) { return !empty($r['trip_status']); })),
    'in_progress' => count(array_filter($my_requests, function($r) { return $r['trip_status'] === 'in_progress'; })),
    'completed' => count(array_filter($my_requests, function($r) { return $r['trip_status'] === 'completed'; }))
];
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الطلبات المتاحة - نظام سُبل</title>
    
    <!-- CSS -->
    <link rel="stylesheet" href="assets/css/main.css">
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
                <a href="dashboard.php" class="nav-link">← العودة</a>
                <span style="font-size: 28px; margin-left: 10px;">🚗</span>
                الطلبات المتاحة
            </div>
            
            <ul class="navbar-nav">
                <li><a href="my-trips.php" class="nav-link">رحلاتي</a></li>
                <li><a href="dashboard.php?role=driver" class="nav-link">لوحة التحكم</a></li>
                <li><a href="logout.php" class="btn btn-outline">تسجيل الخروج</a></li>
            </ul>
        </div>
    </nav>

    <!-- المحتوى الرئيسي -->
    <main class="main-content">
        <div class="container">
            <!-- رأس الصفحة -->
            <div class="page-header">
                <h1 class="page-title">طلبات النقل المتاحة</h1>
                <p class="page-subtitle">اختر الطلبات التي تريد تنفيذها</p>
            </div>

            <!-- إحصائيات سريعة -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">📋</div>
                    <div class="stat-content">
                        <h3 class="stat-number"><?php echo $stats['available']; ?></h3>
                        <p class="stat-label">طلبات متاحة</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">📍</div>
                    <div class="stat-content">
                        <h3 class="stat-number"><?php echo $stats['assigned']; ?></h3>
                        <p class="stat-label">تم تعيينها لي</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">🏃‍♂️</div>
                    <div class="stat-content">
                        <h3 class="stat-number"><?php echo $stats['in_progress']; ?></h3>
                        <p class="stat-label">جاري العمل</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">✅</div>
                    <div class="stat-content">
                        <h3 class="stat-number"><?php echo $stats['completed']; ?></h3>
                        <p class="stat-label">مكتملة</p>
                    </div>
                </div>
            </div>

            <!-- الطلبات المخصصة لي -->
            <?php if (!empty($my_requests)): ?>
                <div class="requests-section">
                    <h2 class="section-title">الطلبات المخصصة لك</h2>
                    <div class="requests-container">
                        <?php foreach ($my_requests as $request): ?>
                            <div class="request-card assigned">
                                <div class="request-header">
                                    <div class="request-info">
                                        <h3 class="request-title">
                                            <?php echo htmlspecialchars($request['mosque_name']); ?>
                                        </h3>
                                        <div class="request-details">
                                            <span class="detail-item">
                                                📅 <?php echo date('Y-m-d', strtotime($request['trip_date'])); ?>
                                            </span>
                                            <span class="detail-item">
                                                ⏰ <?php echo htmlspecialchars($request['trip_time']); ?>
                                            </span>
                                            <span class="detail-item">
                                                👤 <?php echo htmlspecialchars($request['prayer_name']); ?>
                                            </span>
                                        </div>
                                    </div>
                                    
                                    <div class="request-status">
                                        <?php
                                        $status_classes = [
                                            'driver_assigned' => 'status-pending',
                                            'in_progress' => 'status-progress',
                                            'completed' => 'status-completed'
                                        ];
                                        
                                        $status_labels = [
                                            'driver_assigned' => 'تم التعيين',
                                            'in_progress' => 'جاري العمل',
                                            'completed' => 'مكتملة'
                                        ];
                                        
                                        $status_class = $status_classes[$request['trip_status'] ?? $request['status']] ?? 'status-default';
                                        $status_label = $status_labels[$request['trip_status'] ?? $request['status']] ?? $request['status'];
                                        ?>
                                        <span class="status-badge <?php echo $status_class; ?>">
                                            <?php echo $status_label; ?>
                                        </span>
                                    </div>
                                </div>
                                
                                <div class="prayer-contact">
                                    <h4>معلومات المصلي:</h4>
                                    <p><strong>الاسم:</strong> <?php echo htmlspecialchars($request['prayer_name']); ?></p>
                                    <p><strong>الهاتف:</strong> 
                                       <a href="tel:<?php echo htmlspecialchars($request['prayer_phone']); ?>">
                                           <?php echo htmlspecialchars($request['prayer_phone']); ?>
                                       </a>
                                    </p>
                                </div>
                                
                                <div class="trip-details">
                                    <p><strong>عنوان الانطلاق:</strong> <?php echo htmlspecialchars($request['pickup_address']); ?></p>
                                    <p><strong>المسجد المقصد:</strong> <?php echo htmlspecialchars($request['mosque_address']); ?></p>
                                </div>
                                
                                <div class="request-actions">
                                    <?php if (($request['trip_status'] ?? $request['status']) === 'driver_assigned'): ?>
                                        <button class="btn btn-primary" onclick="acceptRequest(<?php echo $request['id']; ?>)">
                                            <span class="btn-icon">✅</span>
                                            قبول الطلب
                                        </button>
                                        <button class="btn btn-danger" onclick="rejectRequest(<?php echo $request['id']; ?>)">
                                            <span class="btn-icon">❌</span>
                                            رفض الطلب
                                        </button>
                                    <?php elseif (($request['trip_status'] ?? $request['status']) === 'in_progress'): ?>
                                        <a href="start-tracking.php?id=<?php echo $request['id']; ?>" class="btn btn-success">
                                            <span class="btn-icon">📍</span>
                                            بدء التتبع
                                        </a>
                                        <button class="btn btn-outline" onclick="updateLocation(<?php echo $request['id']; ?>)">
                                            <span class="btn-icon">🗺️</span>
                                            تحديث الموقع
                                        </button>
                                    <?php elseif (($request['trip_status'] ?? $request['status']) === 'completed'): ?>
                                        <div class="completion-info">
                                            <p><strong>وقت البدء:</strong> <?php echo $request['start_time'] ? date('H:i', strtotime($request['start_time'])) : 'غير محدد'; ?></p>
                                            <p><strong>المسافة:</strong> <?php echo $request['distance_km'] ? number_format($request['distance_km'], 2) . ' كم' : 'غير محسوبة'; ?></p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- الطلبات المتاحة للاختيار -->
            <div class="requests-section">
                <h2 class="section-title">الطلبات المتاحة للاختيار</h2>
                
                <?php if (empty($available_requests)): ?>
                    <div class="empty-state">
                        <div class="empty-icon">🚗</div>
                        <h3>لا توجد طلبات متاحة حالياً</h3>
                        <p>سيتم إشعارك عند توفر طلبات جديدة</p>
                    </div>
                <?php else: ?>
                    <div class="requests-container">
                        <?php foreach ($available_requests as $request): ?>
                            <div class="request-card available">
                                <div class="request-header">
                                    <div class="request-info">
                                        <h3 class="request-title">
                                            <?php echo htmlspecialchars($request['mosque_name']); ?>
                                        </h3>
                                        <div class="request-details">
                                            <span class="detail-item">
                                                📅 <?php echo date('Y-m-d', strtotime($request['trip_date'])); ?>
                                            </span>
                                            <span class="detail-item">
                                                ⏰ <?php echo htmlspecialchars($request['trip_time']); ?>
                                            </span>
                                            <span class="detail-item">
                                                👤 <?php echo htmlspecialchars($request['prayer_name']); ?>
                                            </span>
                                        </div>
                                    </div>
                                    
                                    <div class="request-status">
                                        <span class="status-badge status-pending">
                                            متاح للتقديم
                                        </span>
                                    </div>
                                </div>
                                
                                <div class="request-details-full">
                                    <h4>تفاصيل الطلب:</h4>
                                    <div class="details-grid">
                                        <div class="detail-item">
                                            <strong>المسجد:</strong> 
                                            <?php echo htmlspecialchars($request['mosque_name']); ?>
                                        </div>
                                        <div class="detail-item">
                                            <strong>العنوان:</strong> 
                                            <?php echo htmlspecialchars($request['pickup_address']); ?>
                                        </div>
                                        <div class="detail-item">
                                            <strong>نوع الرحلة:</strong> 
                                            <?php echo $request['trip_type'] === 'round_trip' ? 'ذهاب وعودة' : 'ذهاب واحد'; ?>
                                        </div>
                                        <div class="detail-item">
                                            <strong>وقت الإنشاء:</strong> 
                                            <?php echo date('Y-m-d H:i', strtotime($request['created_at'])); ?>
                                        </div>
                                    </div>
                                </div>
                                
                                <?php if (!empty($request['special_notes'])): ?>
                                    <div class="special-notes">
                                        <h4>ملاحظات خاصة:</h4>
                                        <p><?php echo nl2br(htmlspecialchars($request['special_notes'])); ?></p>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="request-actions">
                                    <button class="btn btn-primary btn-lg" onclick="applyForRequest(<?php echo $request['id']; ?>)">
                                        <span class="btn-icon">📝</span>
                                        التقدم لهذا الطلب
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- JavaScript -->
    <script src="assets/js/main.js"></script>
    
    <script>
        async function applyForRequest(requestId) {
            if (!confirm('هل أنت متأكد من رغبتك في التقدم لهذا الطلب؟')) {
                return;
            }
            
            try {
                const response = await fetch('api/requests.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        action: 'driver_apply',
                        request_id: requestId,
                        driver_id: <?php echo $currentUser['id']; ?>
                    })
                });
                
                const result = await response.json();
                
                if (result.success) {
                    alert('تم التقدم للطلب بنجاح!');
                    location.reload();
                } else {
                    alert('خطأ: ' + result.message);
                }
            } catch (error) {
                console.error('Error:', error);
                alert('حدث خطأ في الإرسال');
            }
        }
        
        async function acceptRequest(requestId) {
            if (!confirm('هل تريد قبول هذا الطلب؟')) {
                return;
            }
            
            try {
                const response = await fetch('api/requests.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        action: 'driver_accept',
                        request_id: requestId
                    })
                });
                
                const result = await response.json();
                
                if (result.success) {
                    alert('تم قبول الطلب!');
                    location.reload();
                } else {
                    alert('خطأ: ' + result.message);
                }
            } catch (error) {
                console.error('Error:', error);
                alert('حدث خطأ في الإرسال');
            }
        }
        
        async function rejectRequest(requestId) {
            if (!confirm('هل أنت متأكد من رغبتك في رفض هذا الطلب؟')) {
                return;
            }
            
            try {
                const response = await fetch('api/requests.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        action: 'driver_reject',
                        request_id: requestId
                    })
                });
                
                const result = await response.json();
                
                if (result.success) {
                    alert('تم رفض الطلب!');
                    location.reload();
                } else {
                    alert('خطأ: ' + result.message);
                }
            } catch (error) {
                console.error('Error:', error);
                alert('حدث خطأ في الإرسال');
            }
        }
        
        function updateLocation(requestId) {
            if (!navigator.geolocation) {
                alert('متصفحك لا يدعم تحديد الموقع');
                return;
            }
            
            navigator.geolocation.getCurrentPosition(async function(position) {
                const lat = position.coords.latitude;
                const lng = position.coords.longitude;
                
                try {
                    const response = await fetch('api/tracking.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            action: 'updateLocation',
                            request_id: requestId,
                            latitude: lat,
                            longitude: lng
                        })
                    });
                    
                    const result = await response.json();
                    
                    if (result.success) {
                        alert('تم تحديث الموقع بنجاح!');
                    } else {
                        alert('خطأ في تحديث الموقع: ' + result.message);
                    }
                } catch (error) {
                    console.error('Error:', error);
                    alert('حدث خطأ في تحديث الموقع');
                }
            }, function(error) {
                console.error('Error getting location:', error);
                alert('تعذر الحصول على موقعك');
            });
        }
    </script>
</body>
</html>