<?php
require_once 'includes/database.php';
require_once 'includes/auth.php';

// التحقق من تسجيل الدخول والصلاحية
requireLogin();
// requireRole(['prayer']);

// جلب معرف الطلب
$request_id = intval($_GET['id'] ?? 0);

// if (empty($request_id)) {
//     header('Location: my-requests.php');
//     exit();
// }

// جلب معلومات المستخدم الحالي
$currentUser = getCurrentUser();

// جلب تفاصيل الطلب
$db = getDatabaseConnection();
$stmt = $db->prepare("
    SELECT r.*, l.name as mosque_name, l.address as mosque_address,
           l.latitude as mosque_lat, l.longitude as mosque_lng,
           u.full_name as prayer_name, u.phone as prayer_phone,
           t.id as trip_id, t.status as trip_status, t.start_time, t.distance_km,
           t.driver_location_lat, t.driver_location_lng,
           d.full_name as driver_name, d.phone as driver_phone
    FROM requests r
    LEFT JOIN locations l ON r.mosque_id = l.id
    LEFT JOIN users u ON r.user_id = u.id
    LEFT JOIN trips t ON r.id = t.request_id
    LEFT JOIN users d ON t.driver_id = d.id
    WHERE r.id = ? AND r.user_id = ?
");


$stmt->execute([$request_id, $currentUser['id']]);
$request = $stmt->fetch();

  if (!$request) {
    echo "الطلب غير موجود";
    exit;
}

// جلب معلومات الرحلة إذا كانت موجودة
$stmt = $db->prepare("
    SELECT * FROM trips WHERE request_id = ?
");
$stmt->execute([$request_id]);
$trip = $stmt->fetch();
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تتبع الطلب #<?php echo $request['id']; ?> - نظام سُبل</title>
    
    <!-- CSS -->
    <link rel="stylesheet" href="assets/css/main.css">
    
    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
          integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY="
          crossorigin=""/>
</head>
<body data-user-id="<?php echo $currentUser['id']; ?>" data-user-role="<?php echo $currentUser['role']; ?>">
    <!-- شريط التنقل -->
    <nav class="navbar">
        <div class="container">
            <div class="navbar-brand">
                <a href="my-requests.php" class="nav-link">← العودة</a>
                <span style="font-size: 28px; margin-left: 10px;">📍</span>
                تتبع الطلب #<?php echo $request['id']; ?>
            </div>
            
            <ul class="navbar-nav">
                <li><a href="dashboard.php?role=prayer" class="nav-link">لوحة التحكم</a></li>
                <li><a href="my-requests.php" class="nav-link">طلباتي</a></li>
                <li><a href="logout.php" class="btn btn-outline">تسجيل الخروج</a></li>
            </ul>
        </div>
    </nav>

    <!-- المحتوى الرئيسي -->
    <main class="main-content">
        <div class="container">
            <!-- رأس الصفحة -->
            <div class="page-header">
                <h1 class="page-title">تابع رحلة النقل الخاصة بك</h1>
                <p class="page-subtitle">
                    <?php echo htmlspecialchars($request['mosque_name']); ?> - 
                    <?php echo date('Y-m-d H:i', strtotime($request['created_at'])); ?>
                </p>
            </div>

            <div class="tracking-layout">
                <!-- حالة الرحلة -->
                <div class="tracking-status">
                    <div class="status-section">
                        <h3>حالة الطلب</h3>
                        <div class="status-progress">
                            <?php
                            $status_steps = [
                                'pending' => 'قيد المراجعة',
                                'approved' => 'تم الاعتماد',
                                'assigned' => 'تم تعيين السائق',
                                'in_progress' => 'جارية',
                                'completed' => 'مكتملة'
                            ];
                            
                            $current_status = $request['status'] ?? 'pending';
                            $current_step = array_search($current_status, array_keys($status_steps));
                            
                            // إذا كانت الحالة غير معروفة، استخدم أول خطوة
                            if ($current_step === false) {
                                $current_step = 0;
                            }
                            
                            foreach ($status_steps as $step_key => $step_label) {
                                $step_index = array_search($step_key, array_keys($status_steps));
                                $is_completed = $step_index !== false && $step_index <= $current_step;
                                $is_current = $step_key === $current_status;
                                
                                echo '<div class="step ' . ($is_current ? 'current' : ($is_completed ? 'completed' : '')) . '">';
                                echo '<div class="step-indicator">' . ($is_completed ? '✓' : '') . '</div>';
                                echo '<div class="step-label">' . htmlspecialchars($step_label) . '</div>';
                                echo '</div>';
                            }
                            ?>
                        </div>
                    </div>
                    
                    <?php if (!empty($request['ministry_notes'])): ?>
                        <div class="notes-section">
                            <h4>ملاحظات الوزارة</h4>
                            <div class="notes-content">
                                <?php echo nl2br(htmlspecialchars($request['ministry_notes'])); ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- معلومات الرحلة -->
                <div class="trip-info">
                    <div class="info-card">
                        <h3>تفاصيل الرحلة</h3>
                        
                        <div class="info-row">
                            <span class="info-label">المسجد المقصد:</span>
                            <span class="info-value"><?php echo htmlspecialchars($request['mosque_name']); ?></span>
                        </div>
                        
                        <div class="info-row">
                            <span class="info-label">عنوان الانطلاق:</span>
                            <span class="info-value"><?php echo htmlspecialchars($request['pickup_address']); ?></span>
                        </div>
                        
                        <div class="info-row">
                            <span class="info-label">التاريخ والوقت:</span>
                            <span class="info-value"><?php echo date('Y-m-d H:i', strtotime($request['requested_time'])); ?></span>
                        </div>
                        
                        <div class="info-row">
                            <span class="info-label">نوع الرحلة:</span>
                            <span class="info-value">
                                <?php echo $request['trip_type'] === 'round_trip' ? 'ذهاب وعودة' : 'ذهاب واحد'; ?>
                            </span>
                        </div>
                    </div>
                    
                    <?php if (!empty($request['driver_name'])): ?>
                        <div class="info-card">
                            <h3>معلومات السائق</h3>
                            
                            <div class="info-row">
                                <span class="info-label">الاسم:</span>
                                <span class="info-value"><?php echo htmlspecialchars($request['driver_name']); ?></span>
                            </div>
                            
                            <div class="info-row">
                                <span class="info-label">الهاتف:</span>
                                <span class="info-value">
                                    <a href="tel:<?php echo htmlspecialchars($request['driver_phone']); ?>">
                                        <?php echo htmlspecialchars($request['driver_phone']); ?>
                                    </a>
                                </span>
                            </div>
                            
                            <div class="info-row">
                                <span class="info-label">الحالة:</span>
                                <span class="info-value status-<?php echo $trip && $trip['status'] === 'in_progress' ? 'online' : 'offline'; ?>">
                                    <?php echo $trip && $trip['status'] === 'in_progress' ? 'متصل' : 'غير متصل'; ?>
                                </span>
                            </div>
                            
                            <div class="contact-buttons">
                                <a href="tel:<?php echo htmlspecialchars($request['driver_phone']); ?>" class="btn btn-primary">
                                    📞 اتصال
                                </a>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- الخريطة -->
                <div class="map-section">
                    <h3>متابعة الموقع</h3>
                    <div id="tracking-map" style="height: 500px; border-radius: 8px;"></div>
                    <div class="map-legend">
                        <div class="legend-item">
                            <span class="legend-marker user"></span>
                            موقعك
                        </div>
                        <div class="legend-item">
                            <span class="legend-marker mosque"></span>
                            المسجد
                        </div>
                        <div class="legend-item">
                            <span class="legend-marker driver"></span>
                            السائق
                        </div>
                    </div>
                </div>

                <!-- معلومات الرحلة المباشرة -->
                <?php if ($trip): ?>
                    <div class="live-trip-info">
                        <div class="info-card">
                            <h3>معلومات الرحلة المباشرة</h3>
                            
                            <?php if ($trip['start_time']): ?>
                                <div class="info-row">
                                    <span class="info-label">وقت البدء:</span>
                                    <span class="info-value">
                                        <?php echo date('H:i', strtotime($trip['start_time'])); ?>
                                    </span>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($trip['distance_km']): ?>
                                <div class="info-row">
                                    <span class="info-label">المسافة المقطوعة:</span>
                                    <span class="info-value"><?php echo number_format($trip['distance_km'], 2); ?> كم</span>
                                </div>
                            <?php endif; ?>
                            
                            <div class="info-row">
                                <span class="info-label">حالة الرحلة:</span>
                                <span class="info-value">
                                    <?php
                                    $trip_status_labels = [
                                        'assigned' => 'تم التعيين',
                                        'on_way' => 'في الطريق',
                                        'arrived_pickup' => 'وصل لنقطة الانطلاق',
                                        'departed' => 'تم الانطلاق',
                                        'completed' => 'مكتملة'
                                    ];
                                    echo $trip_status_labels[$trip['status']] ?? $trip['status'];
                                    ?>
                                </span>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- JavaScript -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
            integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo="
            crossorigin=""></script>
    <script src="assets/js/main.js"></script>
    
    <script>
        // بيانات الرحلة
        const tripData = {
            requestId: <?php echo $request['id']; ?>,
            status: '<?php echo $request['status']; ?>',
            pickup: {
                lat: <?php echo floatval($request['pickup_latitude'] ?? 0); ?>,
                lng: <?php echo floatval($request['pickup_longitude'] ?? 0); ?>,
                address: '<?php echo addslashes($request['pickup_address'] ?? ''); ?>'
            },
            mosque: {
                lat: <?php echo floatval($request['mosque_lat'] ?? 0); ?>,
                lng: <?php echo floatval($request['mosque_lng'] ?? 0); ?>,
                name: '<?php echo addslashes($request['mosque_name'] ?? ''); ?>'
            },
            driver: {
                name: '<?php echo addslashes($request['driver_name'] ?? ''); ?>',
                lat: <?php echo $trip && $trip['driver_location_lat'] ? floatval($trip['driver_location_lat']) : 'null'; ?>,
                lng: <?php echo $trip && $trip['driver_location_lng'] ? floatval($trip['driver_location_lng']) : 'null'; ?>
            }
        };

        // تهيئة الخريطة
        let trackingMap = null;
        let markers = {};

        function initTrackingMap() {
            // إنشاء الخريطة
            trackingMap = L.map('tracking-map');
            
            // إضافة طبقة الخريطة
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '© OpenStreetMap contributors',
                maxZoom: 19
            }).addTo(trackingMap);
            
            // إضافة markers
            if (tripData.pickup.lat && tripData.pickup.lng) {
                L.marker([tripData.pickup.lat, tripData.pickup.lng], {
                    icon: L.icon({
                        iconUrl: 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(`
                            <svg width="32" height="32" viewBox="0 0 32 32" xmlns="http://www.w3.org/2000/svg">
                                <circle cx="16" cy="16" r="12" fill="#FFC107" stroke="#ffffff" stroke-width="2"/>
                                <text x="16" y="20" text-anchor="middle" fill="white" font-family="Arial" font-size="16">👤</text>
                            </svg>
                        `),
                        iconSize: [32, 32],
                        iconAnchor: [16, 32]
                    })
                }).addTo(trackingMap).bindPopup('<b>نقطة الانطلاق</b><br>' + tripData.pickup.address);
                
                markers.pickup = true;
            }
            
            if (tripData.mosque.lat && tripData.mosque.lng) {
                L.marker([tripData.mosque.lat, tripData.mosque.lng], {
                    icon: L.icon({
                        iconUrl: 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(`
                            <svg width="32" height="32" viewBox="0 0 32 32" xmlns="http://www.w3.org/2000/svg">
                                <circle cx="16" cy="16" r="12" fill="#2A9D8F" stroke="#ffffff" stroke-width="2"/>
                                <text x="16" y="20" text-anchor="middle" fill="white" font-family="Arial" font-size="16">🕌</text>
                            </svg>
                        `),
                        iconSize: [32, 32],
                        iconAnchor: [16, 32]
                    })
                }).addTo(trackingMap).bindPopup('<b>' + tripData.mosque.name + '</b>');
                
                markers.mosque = true;
            }
            
            // تركيز الخريطة على أفضل عرض
            if (markers.pickup && markers.mosque) {
                const group = L.featureGroup([
                    L.marker([tripData.pickup.lat, tripData.pickup.lng]),
                    L.marker([tripData.mosque.lat, tripData.mosque.lng])
                ]);
                trackingMap.fitBounds(group.getBounds().pad(0.1));
            } else if (markers.pickup) {
                trackingMap.setView([tripData.pickup.lat, tripData.pickup.lng], 15);
            } else if (markers.mosque) {
                trackingMap.setView([tripData.mosque.lat, tripData.mosque.lng], 15);
            }
        }

        // تحديث موقع السائق - معطل مؤقتاً
        // سيتم تفعيله عندما يتم إضافة getTripStatus إلى API
        async function updateDriverLocation() {
            // معطل لتجنب أخطاء 400
            console.log('Driver location update disabled');
        }

        // تهيئة عند تحميل الصفحة
        document.addEventListener('DOMContentLoaded', function() {
            initTrackingMap();
            
            // إخفاء معلومات الرحلة إذا لم توجد
            <?php if (!$trip): ?>
                const liveTripInfo = document.querySelector('.live-trip-info');
                if (liveTripInfo) {
                    liveTripInfo.style.display = 'none';
                }
            <?php endif; ?>
        });
    </script>
</body>
</html>