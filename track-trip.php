<?php
require_once 'includes/database.php';
require_once 'includes/auth.php';

// التحقق من تسجيل الدخول والصلاحية
requireLogin('driver');


// جلب معرف الطلب
$request_id = intval($_GET['id'] ?? 0);

if (empty($request_id)) {
    header('Location: my-trips.php');
    exit();
}

// جلب معلومات المستخدم الحالي
$currentUser = getCurrentUser();

// جلب تفاصيل الطلب والرحلة
$db = getDatabaseConnection();
$stmt = $db->prepare("
    SELECT r.*, l.name as mosque_name, l.address as mosque_address,
           l.latitude as mosque_lat, l.longitude as mosque_lng,
           u.full_name as prayer_name, u.phone as prayer_phone,
           t.id as trip_id, t.status as trip_status, t.start_time, t.distance_km,
           t.driver_location_lat, t.driver_location_lng
    FROM requests r
    LEFT JOIN locations l ON r.mosque_id = l.id
    LEFT JOIN users u ON r.user_id = u.id
    LEFT JOIN trips t ON r.id = t.request_id
    WHERE r.id = ? AND r.user_id = ?
");

$stmt->execute([$request_id, $currentUser['id']]);
$request = $stmt->fetch();

if (!$request) {
    header('Location: my-trips.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تتبع الرحلة #<?php echo $request['id']; ?> - نظام سُبل</title>
    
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
                <a href="my-trips.php" class="nav-link">← العودة</a>
                <span style="font-size: 28px; margin-left: 10px;">📍</span>
                تتبع الرحلة #<?php echo $request['id']; ?>
            </div>
            
            <ul class="navbar-nav">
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
                <h1 class="page-title">تتبع الرحلة الجارية</h1>
                <p class="page-subtitle">
                    <?php echo htmlspecialchars($request['mosque_name']); ?> - 
                    <?php echo date('Y-m-d H:i', strtotime($request['trip_date'] . ' ' . $request['trip_time'])); ?>
                </p>
            </div>

            <div class="tracking-layout">
                <!-- حالة الرحلة -->
                <div class="tracking-status">
                    <div class="status-section">
                        <h3>حالة الرحلة</h3>
                        <div class="status-progress">
                            <?php
                            $status_steps = [
                                'driver_assigned' => 'تم التعيين',
                                'in_progress' => 'جاري التوصيل',
                                'completed' => 'مكتملة'
                            ];
                            
                            $current_step = array_search($request['trip_status'] ?? $request['status'], array_keys($status_steps));
                            
                            foreach ($status_steps as $step_key => $step_label) {
                                $is_completed = array_search($step_key, array_keys($status_steps)) <= $current_step;
                                $is_current = $step_key === ($request['trip_status'] ?? $request['status']);
                                
                                echo '<div class="step ' . ($is_current ? 'current' : ($is_completed ? 'completed' : '')) . '">';
                                echo '<div class="step-indicator">' . ($is_completed ? '✓' : '') . '</div>';
                                echo '<div class="step-label">' . $step_label . '</div>';
                                echo '</div>';
                            }
                            ?>
                        </div>
                    </div>
                    
                    <div class="trip-timer">
                        <h4>موقت الرحلة</h4>
                        <div class="timer-display" id="tripTimer">
                            <span id="timerHours">00</span>:<span id="timerMinutes">00</span>:<span id="timerSeconds">00</span>
                        </div>
                        <?php if ($request['start_time']): ?>
                            <p class="start-time">بدء الرحلة: <?php echo date('H:i', strtotime($request['start_time'])); ?></p>
                        <?php endif; ?>
                    </div>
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
                            <span class="info-label">نوع الرحلة:</span>
                            <span class="info-value">
                                <?php echo $request['trip_type'] === 'round_trip' ? 'ذهاب وعودة' : 'ذهاب واحد'; ?>
                            </span>
                        </div>
                        
                        <?php if (!empty($request['distance_km'])): ?>
                            <div class="info-row">
                                <span class="info-label">المسافة المقطوعة:</span>
                                <span class="info-value"><?php echo number_format($request['distance_km'], 2); ?> كم</span>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="info-card">
                        <h3>معلومات المصلي</h3>
                        
                        <div class="info-row">
                            <span class="info-label">الاسم:</span>
                            <span class="info-value"><?php echo htmlspecialchars($request['prayer_name']); ?></span>
                        </div>
                        
                        <div class="info-row">
                            <span class="info-label">الهاتف:</span>
                            <span class="info-value">
                                <a href="tel:<?php echo htmlspecialchars($request['prayer_phone']); ?>">
                                    <?php echo htmlspecialchars($request['prayer_phone']); ?>
                                </a>
                            </span>
                        </div>
                        
                        <div class="contact-buttons">
                            <a href="tel:<?php echo htmlspecialchars($request['prayer_phone']); ?>" class="btn btn-primary">
                                📞 اتصال
                            </a>
                        </div>
                    </div>
                </div>

                <!-- الخريطة -->
                <div class="map-section">
                    <h3>متابعة الرحلة على الخريطة</h3>
                    <div id="driver-tracking-map" style="height: 500px; border-radius: 8px;"></div>
                    <div class="map-controls">
                        <button class="btn btn-outline" onclick="updateMyLocation()">
                            📍 تحديث موقعي
                        </button>
                        <button class="btn btn-primary" onclick="toggleAutoUpdate()">
                            🔄 تحديث تلقائي
                        </button>
                    </div>
                    <div class="map-legend">
                        <div class="legend-item">
                            <span class="legend-marker user"></span>
                            نقطة الانطلاق
                        </div>
                        <div class="legend-item">
                            <span class="legend-marker mosque"></span>
                            المسجد
                        </div>
                        <div class="legend-item">
                            <span class="legend-marker driver"></span>
                            موقعك الحالي
                        </div>
                    </div>
                </div>

                <!-- معلومات الرحلة المباشرة -->
                <div class="live-trip-info">
                    <div class="info-card">
                        <h3>إحصائيات الرحلة</h3>
                        <div class="live-stats">
                            <div class="stat-item">
                                <span class="stat-label">السرعة الحالية:</span>
                                <span class="stat-value" id="currentSpeed">0 كم/س</span>
                            </div>
                            <div class="stat-item">
                                <span class="stat-label">المسافة المتبقية:</span>
                                <span class="stat-value" id="remainingDistance">-- كم</span>
                            </div>
                            <div class="stat-item">
                                <span class="stat-label">الوقت المتوقع للوصول:</span>
                                <span class="stat-value" id="eta">--</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- أزرار التحكم -->
            <div class="tracking-controls">
                <?php if (($request['trip_status'] ?? $request['status']) === 'in_progress'): ?>
                    <button class="btn btn-warning btn-lg" onclick="completeTrip(<?php echo $request['id']; ?>)">
                        <span class="btn-icon">✅</span>
                        إنهاء الرحلة
                    </button>
                <?php endif; ?>
                
                <button class="btn btn-outline btn-lg" onclick="updateMyLocation()">
                    <span class="btn-icon">📍</span>
                    تحديث موقعي
                </button>
                
                <a href="my-trips.php" class="btn btn-secondary btn-lg">
                    <span class="btn-icon">🏠</span>
                    العودة للرحات
                </a>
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
            status: '<?php echo $request['trip_status'] ?? $request['status']; ?>',
            pickup: {
                lat: <?php echo floatval($request['pickup_lat']); ?>,
                lng: <?php echo floatval($request['pickup_lng']); ?>,
                address: '<?php echo addslashes($request['pickup_address']); ?>'
            },
            mosque: {
                lat: <?php echo floatval($request['mosque_lat'] ?? 0); ?>,
                lng: <?php echo floatval($request['mosque_lng'] ?? 0); ?>,
                name: '<?php echo addslashes($request['mosque_name']); ?>'
            },
            startTime: '<?php echo $request['start_time'] ?? ''; ?>'
        };

        // متغيرات الخريطة والتحكم
        let driverMap = null;
        let markers = {};
        let autoUpdateInterval = null;
        let lastLocation = null;

        // تهيئة الخريطة
        function initDriverMap() {
            driverMap = L.map('driver-tracking-map');
            
            // إضافة طبقة الخريطة
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '© OpenStreetMap contributors',
                maxZoom: 19
            }).addTo(driverMap);
            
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
                }).addTo(driverMap).bindPopup('<b>نقطة الانطلاق</b><br>' + tripData.pickup.address);
                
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
                }).addTo(driverMap).bindPopup('<b>' + tripData.mosque.name + '</b>');
                
                markers.mosque = true;
            }
            
            // تركيز الخريطة
            if (markers.pickup && markers.mosque) {
                const group = L.featureGroup([
                    L.marker([tripData.pickup.lat, tripData.pickup.lng]),
                    L.marker([tripData.mosque.lat, tripData.mosque.lng])
                ]);
                driverMap.fitBounds(group.getBounds().pad(0.1));
            } else if (markers.pickup) {
                driverMap.setView([tripData.pickup.lat, tripData.pickup.lng], 15);
            }
        }

        // تحديث موقع السائق
        async function updateMyLocation() {
            if (!navigator.geolocation) {
                alert('متصفحك لا يدعم تحديد الموقع');
                return;
            }
            
            navigator.geolocation.getCurrentPosition(async function(position) {
                const lat = position.coords.latitude;
                const lng = position.coords.longitude;
                const accuracy = position.coords.accuracy;
                
                try {
                    const response = await fetch('api/tracking.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            action: 'updateLocation',
                            request_id: tripData.requestId,
                            latitude: lat,
                            longitude: lng
                        })
                    });
                    
                    const result = await response.json();
                    
                    if (result.success) {
                        updateDriverMarker(lat, lng);
                        updateTripStats();
                        
                        if (lastLocation) {
                            const distance = calculateDistance(lastLocation, {lat, lng});
                            if (distance > 0.1) { // إذا تحرك أكثر من 100 متر
                                const speed = calculateSpeed(lastLocation, {lat, lng});
                                document.getElementById('currentSpeed').textContent = Math.round(speed) + ' كم/س';
                            }
                        }
                        
                        lastLocation = {lat, lng};
                        
                        // تحديث المسافة المتبقية
                        if (tripData.mosque.lat && tripData.mosque.lng) {
                            const remaining = calculateDistance({lat, lng}, tripData.mosque);
                            document.getElementById('remainingDistance').textContent = remaining.toFixed(2) + ' كم';
                            
                            // حساب الوقت المتوقع للوصول
                            const speed = document.getElementById('currentSpeed').textContent;
                            const speedKmh = parseFloat(speed) || 30; // افتراضي 30 كم/س
                            const etaMinutes = Math.round((remaining / speedKmh) * 60);
                            document.getElementById('eta').textContent = etaMinutes + ' دقيقة';
                        }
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

        // تحديث marker السائق
        function updateDriverMarker(lat, lng) {
            if (markers.driver) {
                markers.driver.setLatLng([lat, lng]);
            } else {
                markers.driver = L.marker([lat, lng], {
                    icon: L.icon({
                        iconUrl: 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(`
                            <svg width="32" height="32" viewBox="0 0 32 32" xmlns="http://www.w3.org/2000/svg">
                                <circle cx="16" cy="16" r="12" fill="#198754" stroke="#ffffff" stroke-width="2"/>
                                <text x="16" y="20" text-anchor="middle" fill="white" font-family="Arial" font-size="16">🚗</text>
                            </svg>
                        `),
                        iconSize: [32, 32],
                        iconAnchor: [16, 32]
                    })
                }).addTo(driverMap).bindPopup('<b>موقعك الحالي</b><br>دقة: ±' + Math.round(navigator.geolocation?.coords?.accuracy || 0) + ' متر');
            }
        }

        // حساب المسافة باستخدام معادلة هيفرساين
        function calculateDistance(point1, point2) {
            const R = 6371; // نصف قطر الأرض بالكيلومتر
            const dLat = toRad(point2.lat - point1.lat);
            const dLng = toRad(point2.lng - point1.lng);
            const a = Math.sin(dLat/2) * Math.sin(dLat/2) +
                     Math.cos(toRad(point1.lat)) * Math.cos(toRad(point2.lat)) *
                     Math.sin(dLng/2) * Math.sin(dLng/2);
            const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
            return R * c;
        }

        function toRad(deg) {
            return deg * Math.PI/180;
        }

        // حساب السرعة
        function calculateSpeed(point1, point2) {
            const distance = calculateDistance(point1, point2) * 1000; // تحويل إلى متر
            const timeDiff = 30; // ثانية (تحديث كل 30 ثانية)
            return (distance / timeDiff) * 3.6; // تحويل إلى كم/ساعة
        }

        // تحديث إحصائيات الرحلة
        function updateTripStats() {
            // يمكن إضافة المزيد من المنطق هنا
        }

        // تبديل التحديث التلقائي
        function toggleAutoUpdate() {
            if (autoUpdateInterval) {
                clearInterval(autoUpdateInterval);
                autoUpdateInterval = null;
                event.target.textContent = '🔄 تحديث تلقائي';
            } else {
                autoUpdateInterval = setInterval(updateMyLocation, 30000); // كل 30 ثانية
                event.target.textContent = '⏸️ إيقاف التحديث';
                updateMyLocation(); // تحديث فوري
            }
        }

        // بدء الموقت
        function startTimer() {
            if (!tripData.startTime) return;
            
            const startTime = new Date(tripData.startTime).getTime();
            
            setInterval(function() {
                const now = new Date().getTime();
                const elapsed = now - startTime;
                
                const hours = Math.floor(elapsed / (1000 * 60 * 60));
                const minutes = Math.floor((elapsed % (1000 * 60 * 60)) / (1000 * 60));
                const seconds = Math.floor((elapsed % (1000 * 60)) / 1000);
                
                document.getElementById('timerHours').textContent = hours.toString().padStart(2, '0');
                document.getElementById('timerMinutes').textContent = minutes.toString().padStart(2, '0');
                document.getElementById('timerSeconds').textContent = seconds.toString().padStart(2, '0');
            }, 1000);
        }

        // إنهاء الرحلة
        async function completeTrip(requestId) {
            if (!confirm('هل تريد إنهاء الرحلة؟')) {
                return;
            }
            
            try {
                const response = await fetch('api/tracking.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        action: 'completeTrip',
                        request_id: requestId
                    })
                });
                
                const result = await response.json();
                
                if (result.success) {
                    alert('تم إنهاء الرحلة بنجاح!');
                    window.location.href = 'my-trips.php';
                } else {
                    alert('خطأ: ' + result.message);
                }
            } catch (error) {
                console.error('Error:', error);
                alert('حدث خطأ في إنهاء الرحلة');
            }
        }

        // تهيئة عند تحميل الصفحة
        document.addEventListener('DOMContentLoaded', function() {
            initDriverMap();
            startTimer();
            
            // تحديث أولي للموقع
            updateMyLocation();
            
            // بدء التحديث التلقائي
            autoUpdateInterval = setInterval(updateMyLocation, 30000);
        });
    </script>
</body>
</html>