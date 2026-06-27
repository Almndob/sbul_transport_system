<?php
require_once 'includes/database.php';
require_once 'includes/auth.php';

// التحقق من تسجيل الدخول والصلاحية
requireLogin();
//requireRole(['driver']);

// جلب معلومات المستخدم الحالي
$currentUser = getCurrentUser();

// جلب جميع رحلات السائق
// جلب جميع رحلات السائق
$db = getDatabaseConnection();
$stmt = $db->prepare("
    SELECT r.*, l.name AS mosque_name, l.address AS mosque_address,
           u.full_name AS prayer_name, u.phone AS prayer_phone,
           t.id AS trip_id, t.status AS trip_status, t.start_time, t.completed_time,
           t.distance_km, t.duration_minutes,
           t.driver_location_lat, t.driver_location_lng
    FROM trips t
    LEFT JOIN requests r ON r.id = t.request_id
    LEFT JOIN locations l ON r.mosque_id = l.id
    LEFT JOIN users u ON r.user_id = u.id
    WHERE t.driver_id = ?
    ORDER BY t.start_time DESC
");
$stmt->execute([$currentUser['id']]);
$trips = $stmt->fetchAll();

// إحصائيات سريعة
$stats = [
    'total' => count($trips),
    'active' => 0,
    'completed' => 0,
    'cancelled' => 0,
    'total_distance' => 0
];

foreach ($trips as $trip) {
    switch ($trip['trip_status'] ?? $trip['status']) {
        case 'driver_assigned':
        case 'in_progress':
            $stats['active']++;
            break;
        case 'completed':
            $stats['completed']++;
            $stats['total_distance'] += floatval($trip['distance_km'] ?? 0);
            break;
        case 'cancelled':
        case 'rejected':
            $stats['cancelled']++;
            break;
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>رحلاتي - نظام سُبل</title>
    
    <!-- CSS -->
    <link rel="stylesheet" href="assets/css/main.css">
          <style>/* ===============================
   الإحصائيات العامة والصفحات
   =============================== */

/* القسم الرئيسي للإحصائيات */
.stats-section,
.general-stats {
  margin-bottom: 20px;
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
  margin-bottom: var(--space-lg);   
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
                رحلاتي
            </div>
            
            <ul class="navbar-nav">
                <li><a href="available-requests.php" class="nav-link">الطلبات المتاحة</a></li>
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
                <h1 class="page-title">رحلاتي</h1>
                <p class="page-subtitle">تتبع وإدارة جميع الرحلات المخصصة لك</p>
            </div>

            <!-- إحصائيات سريعة -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">📊</div>
                    <div class="stat-content">
                        <h3 class="stat-number"><?php echo $stats['total']; ?></h3>
                        <p class="stat-label">إجمالي الرحلات</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">🏃‍♂️</div>
                    <div class="stat-content">
                        <h3 class="stat-number"><?php echo $stats['active']; ?></h3>
                        <p class="stat-label">رحلة نشطة</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">✅</div>
                    <div class="stat-content">
                        <h3 class="stat-number"><?php echo $stats['completed']; ?></h3>
                        <p class="stat-label">مكتملة</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">🚗</div>
                    <div class="stat-content">
                        <h3 class="stat-number"><?php echo number_format($stats['total_distance'], 1); ?></h3>
                        <p class="stat-label">كم إجمالي</p>
                    </div>
                </div>
            </div>

            <!-- قائمة الرحلات -->
            <div class="trips-container">
                <?php if (empty($trips)): ?>
                    <div class="empty-state">
                        <div class="empty-icon">🚗</div>
                        <h3>لا توجد رحلات حتى الآن</h3>
                        <p>يمكنك التقدم لطلب النقل من خلال صفحة الطلبات المتاحة</p>
                        <a href="available-requests.php" class="btn btn-primary">
                            <span class="btn-icon">📋</span>
                            عرض الطلبات المتاحة
                        </a>
                    </div>
                <?php else: ?>
                   <div class="trips-list">
    <?php foreach ($trips as $trip): ?>
        <div class="trip-card">
            <div class="trip-header">
                <div class="trip-info">
                    <h3 class="trip-title">
                        <?php echo htmlspecialchars($trip['mosque_name']); ?>
                    </h3>
                    <div class="trip-details">
                        <span class="detail-item">
                            📅 <?php 
                                $trip_datetime = $trip['start_time'] ?? $trip['requested_time'];
                                echo $trip_datetime ? date('Y-m-d', strtotime($trip_datetime)) : '-';
                            ?>
                        </span>
                        <span class="detail-item">
                            ⏰ <?php 
                                echo $trip_datetime ? date('H:i', strtotime($trip_datetime)) : '-';
                            ?>
                        </span>
                        <span class="detail-item">
                            👤 <?php echo htmlspecialchars($trip['prayer_name']); ?>
                        </span>
                    </div>
                </div>
                
                <div class="trip-status">
                    <?php
                    $trip_status = $trip['trip_status'] ?? $trip['status'];
                    $status_classes = [
                        'assigned' => 'status-pending',
                        'accepted' => 'status-progress',
                        'in_progress' => 'status-progress',
                        'completed' => 'status-completed',
                        'cancelled' => 'status-cancelled',
                        'rejected' => 'status-rejected'
                    ];
                    
                    $status_labels = [
                        'assigned' => 'تم التعيين',
                        'accepted' => 'مقبولة',
                        'in_progress' => 'جاري العمل',
                        'completed' => 'مكتملة',
                        'cancelled' => 'ملغية',
                        'rejected' => 'مرفوضة'
                    ];
                    
                    $status_class = $status_classes[$trip_status] ?? 'status-default';
                    $status_label = $status_labels[$trip_status] ?? $trip_status;
                    ?>
                    <span class="status-badge <?php echo $status_class; ?>">
                        <?php echo $status_label; ?>
                    </span>
                </div>
            </div>
            
            <div class="trip-details-full">
                <div class="details-grid">
                    <div class="detail-group">
                        <h4>نقطة الانطلاق:</h4>
                        <p><?php echo htmlspecialchars($trip['pickup_address']); ?></p>
                    </div>
                    
                    <div class="detail-group">
                        <h4>المسجد المقصد:</h4>
                        <p><?php echo htmlspecialchars($trip['mosque_address']); ?></p>
                    </div>
                    
                    <div class="detail-group">
                        <h4>نوع الرحلة:</h4>
                        <p><?php echo $trip['trip_type'] === 'round_trip' ? 'ذهاب وعودة' : 'ذهاب واحد'; ?></p>
                    </div>
                    
                    <div class="detail-group">
                        <h4>معلومات المصلي:</h4>
                        <p><?php echo htmlspecialchars($trip['prayer_name']); ?></p>
                        <p><a href="tel:<?php echo htmlspecialchars($trip['prayer_phone']); ?>">
                            <?php echo htmlspecialchars($trip['prayer_phone']); ?>
                        </a></p>
                    </div>
                </div>
            </div>
            
            <?php if (!empty($trip['trip_id'])): ?>
                <div class="live-info">
                    <h4>معلومات الرحلة:</h4>
                    <div class="live-details">
                        <?php if ($trip['start_time']): ?>
                            <div class="live-item">
                                <strong>وقت البدء:</strong> 
                                <?php echo date('H:i', strtotime($trip['start_time'])); ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($trip['completed_time']): ?>
                            <div class="live-item">
                                <strong>وقت الانتهاء:</strong> 
                                <?php echo date('H:i', strtotime($trip['completed_time'])); ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($trip['distance_km']): ?>
                            <div class="live-item">
                                <strong>المسافة المقطوعة:</strong> 
                                <?php echo number_format($trip['distance_km'], 2); ?> كم
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
            
            <div class="trip-actions">
                <?php if ($trip_status === 'assigned'): ?>
                    <button class="btn btn-success" onclick="startTrip(<?php echo $trip['id']; ?>)">
                        <span class="btn-icon">🏃‍♂️</span>
                        بدء الرحلة
                    </button>
                    <button class="btn btn-outline" onclick="updateLocation(<?php echo $trip['id']; ?>)">
                        <span class="btn-icon">📍</span>
                        تحديث الموقع
                    </button>
                    
                <?php elseif ($trip_status === 'in_progress'): ?>
                    <a href="track-trip.php?id=<?php echo $trip['id']; ?>" class="btn btn-primary">
                        <span class="btn-icon">🗺️</span>
                        تتبع الرحلة
                    </a>
                    <button class="btn btn-warning" onclick="completeTrip(<?php echo $trip['id']; ?>)">
                        <span class="btn-icon">✅</span>
                        إنهاء الرحلة
                    </button>
                    <button class="btn btn-outline" onclick="updateLocation(<?php echo $trip['id']; ?>)">
                        <span class="btn-icon">📍</span>
                        تحديث الموقع
                    </button>
                    
                <?php elseif ($trip_status === 'completed'): ?>
                    <div class="completion-summary">
                        <div class="completion-stats">
                            <span class="stat-item">⏱️ وقت الرحلة: 
                                <?php 
                                if ($trip['start_time'] && $trip['completed_time']) {
                                    $duration = strtotime($trip['completed_time']) - strtotime($trip['start_time']);
                                    echo gmdate('H:i', $duration);
                                } else {
                                    echo 'غير محدد';
                                }
                                ?>
                            </span>
                            <span class="stat-item">🚗 المسافة: 
                                <?php echo number_format($trip['distance_km'] ?? 0, 2); ?> كم
                            </span>
                        </div>
                    </div>
                <?php endif; ?>
                
                <a href="trip-details.php?id=<?php echo $trip['id']; ?>" class="btn btn-outline">
                    <span class="btn-icon">👁️</span>
                    تفاصيل الرحلة
                </a>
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
            async function startTrip(requestId) {
                if (!confirm('هل تريد بدء الرحلة؟')) {
                    return;
                }
                
                try {
                    const response = await fetch('api/tracking.php', {
                        method: 'POST',
                        credentials: 'include', // مهم جداً
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            action: 'startTrip',
                            request_id: requestId
                        })
                    });
                    
                    const result = await response.json();
                    
                    if (result.success) {
                        alert('تم بدء الرحلة بنجاح!');
                        location.reload();
                    } else {
                        alert('خطأ: ' + result.message);
                    }
                } catch (error) {
                    console.error('Error:', error);
                    alert('حدث خطأ في بدء الرحلة');
                }
            }
            
            // async function completeTrip(requestId) {
            //     if (!confirm('هل تريد إنهاء الرحلة؟')) {
            //         return;
            //     }
                
            //     try {
            //         const response = await fetch('api/tracking.php', {
            //             method: 'POST',
            //              credentials: 'include', // مهم جداً
            //             headers: {
            //                 'Content-Type': 'application/json',
            //             },
            //             body: JSON.stringify({
            //                 action: 'completeTrip',
            //                 request_id: requestId
            //             })
            //         });
                    
            //         const result = await response.json();
                    
            //         if (result.success) {
            //             alert('تم إنهاء الرحلة بنجاح!');
            //             location.reload();
            //         } else {
            //             alert('خطأ: ' + result.message);
            //         }
            //     } catch (error) {
            //         console.error('Error:', error);
            //         alert('حدث خطأ في إنهاء الرحلة');
            //     }
            // }
    //         async function completeTrip(tripId) {
    //     if (!confirm('هل تريد إنهاء الرحلة؟')) {
    //         return;
    //     }
        
    //     try {
    //         const response = await fetch('api/tracking.php', {
    //             method: 'POST',
    //             credentials: 'include',
    //             headers: {
    //                 'Content-Type': 'application/json',
    //             },
    //             body: JSON.stringify({
    //                 action: 'updateTripStatus',  // مهم: اسم الفعل كما في API
    //                 trip_id: tripId,             // يجب أن يكون trip_id وليس request_id
    //                 status: 'completed'          // الحالة المطلوبة لإكمال الرحلة
    //             })
    //         });
            
    //         const result = await response.json();
            
    //         if (result.success) {
    //             alert('تم إنهاء الرحلة بنجاح!');
    //             location.reload();
    //         } else {
    //             alert('خطأ: ' + result.message);
    //         }
    //     } catch (error) {
    //         console.error('Error:', error);
    //         alert('حدث خطأ في إنهاء الرحلة');
    //     }
    // }
            async function completeTrip(tripId) {
                console.log('DEBUG tripId:', tripId);
                if (!confirm('هل تريد إنهاء الرحلة؟')) return;

                try {
                    const response = await fetch('api/tracking.php', {
                        method: 'POST',
                        credentials: 'include',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            action: 'updateTripStatus',
                            trip_id: tripId,
                            status: 'completed'
                        })
                    });

                    const result = await response.json();

                    if (result.success) {
                        alert('تم إنهاء الرحلة بنجاح!');
                        location.reload();
                    } else {
                        alert('خطأ: ' + result.message);
                    }
                } catch (error) {
                    console.error('Error:', error);
                    alert('حدث خطأ في إنهاء الرحلة');
                }
            }

        function updateLocation(tripId) {
        if (!navigator.geolocation) {
            alert('متصفحك لا يدعم تحديد الموقع');
            return;
        }

        navigator.geolocation.getCurrentPosition(async function(position) {
            const lat = position.coords.latitude;
            const lng = position.coords.longitude;
            console.log('lat:', lat, 'lng:', lng, 'trip_id:', tripId);

            if (!lat || !lng) {
                alert('تعذر الحصول على إحداثيات صالحة');
                return;
            }

            try {
                const response = await fetch('api/tracking.php', {
                    method: 'POST',
                    credentials: 'include',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        action: 'updateLocation', // ← هذا يحل المشكلة
                        trip_id: tripId,
                        lat: lat,
                        lng: lng,
                        speed: position.coords.speed || 0,
                        accuracy: position.coords.accuracy || 0
                    })
                });

                const result = await response.json();
                console.log(result);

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

            
            // تحديث دوري كل 30 ثانية
            setInterval(function() {
                // يمكن إضافة تحديث تلقائي هنا
            }, 30000);
        </script>
    </body>
    </html>