<?php
require_once 'includes/database.php';
require_once 'includes/auth.php';

// التحقق من تسجيل الدخول والصلاحية
requireLogin();
requireRole(['driver']);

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
    SELECT r.*, l.name as mosque_name, l.address as mosque_address, l.lat as mosque_lat, l.lng as mosque_lng,
           u.full_name as prayer_name, u.phone as prayer_phone
    FROM transport_requests r
    LEFT JOIN locations l ON r.mosque_id = l.id
    LEFT JOIN users u ON r.user_id = u.id
    WHERE r.id = ? AND r.driver_id = ?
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
    <title>بدء تتبع الرحلة #<?php echo $request['id']; ?> - نظام سُبل</title>
    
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
                بدء تتبع الرحلة #<?php echo $request['id']; ?>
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
                <h1 class="page-title">بدء تتبع الرحلة</h1>
                <p class="page-subtitle">
                    الرحلة إلى <?php echo htmlspecialchars($request['mosque_name']); ?> - 
                    <?php echo date('Y-m-d', strtotime($request['trip_date'])); ?> 
                    <?php echo htmlspecialchars($request['trip_time']); ?>
                </p>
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
                            📞 اتصال بالمصلي
                        </a>
                    </div>
                </div>
            </div>

            <!-- دليل البدء -->
            <div class="start-guide">
                <h3 class="section-title">دليل بدء الرحلة</h3>
                
                <div class="guide-steps">
                    <div class="step-item">
                        <div class="step-number">1</div>
                        <div class="step-content">
                            <h4>تحديد موقعك</h4>
                            <p>تأكد من تحديد موقعك الحالي على الخريطة أدناه</p>
                            <button class="btn btn-outline" onclick="getCurrentLocation()">
                                📍 تحديد موقعي الحالي
                            </button>
                        </div>
                    </div>
                    
                    <div class="step-item">
                        <div class="step-number">2</div>
                        <div class="step-content">
                            <h4>التحقق من الاتجاهات</h4>
                            <p>راجع المسار على الخريطة واتأكد من الاتجاه الصحيح</p>
                        </div>
                    </div>
                    
                    <div class="step-item">
                        <div class="step-number">3</div>
                        <div class="step-content">
                            <h4>بدء الرحلة</h4>
                            <p>اضغط على "بدء الرحلة" بعد التأكد من جميع التفاصيل</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- الخريطة التوجيهية -->
            <div class="map-section">
                <h3 class="section-title">خريطة التوجيه</h3>
                <div id="start-tracking-map" style="height: 500px; border-radius: 8px;"></div>
                <div class="map-legend">
                    <div class="legend-item">
                        <span class="legend-marker user"></span>
                        موقعك الحالي
                    </div>
                    <div class="legend-item">
                        <span class="legend-marker mosque"></span>
                        المسجد المقصد
                    </div>
                    <div class="legend-item">
                        <span class="legend-marker pickup"></span>
                        نقطة الانطلاق
                    </div>
                </div>
            </div>

            <!-- أزرار التحكم -->
            <div class="tracking-controls">
                <button class="btn btn-warning btn-lg" onclick="startTrip()" id="startTripBtn">
                    <span class="btn-icon">🏃‍♂️</span>
                    بدء الرحلة
                </button>
                
                <a href="my-trips.php" class="btn btn-outline btn-lg">
                    <span class="btn-icon">↩️</span>
                    العودة للرحلات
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
            pickup: {
                lat: <?php echo floatval($request['pickup_lat']); ?>,
                lng: <?php echo floatval($request['pickup_lng']); ?>,
                address: '<?php echo addslashes($request['pickup_address']); ?>'
            },
            mosque: {
                lat: <?php echo floatval($request['mosque_lat'] ?? 0); ?>,
                lng: <?php echo floatval($request['mosque_lng'] ?? 0); ?>,
                name: '<?php echo addslashes($request['mosque_name']); ?>'
            }
        };

        // متغيرات الخريطة
        let startMap = null;
        let markers = {};

        // تهيئة الخريطة
        function initStartMap() {
            startMap = L.map('start-tracking-map');
            
            // إضافة طبقة الخريطة
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '© OpenStreetMap contributors',
                maxZoom: 19
            }).addTo(startMap);
            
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
                }).addTo(startMap).bindPopup('<b>نقطة الانطلاق</b><br>' + tripData.pickup.address);
                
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
                }).addTo(startMap).bindPopup('<b>' + tripData.mosque.name + '</b>');
                
                markers.mosque = true;
            }
            
            // تركيز الخريطة على أفضل عرض
            if (markers.pickup && markers.mosque) {
                const group = L.featureGroup([
                    L.marker([tripData.pickup.lat, tripData.pickup.lng]),
                    L.marker([tripData.mosque.lat, tripData.mosque.lng])
                ]);
                startMap.fitBounds(group.getBounds().pad(0.1));
            } else if (markers.pickup) {
                startMap.setView([tripData.pickup.lat, tripData.pickup.lng], 15);
            }
        }

        // تحديد الموقع الحالي
        function getCurrentLocation() {
            if (!navigator.geolocation) {
                alert('متصفحك لا يدعم تحديد الموقع');
                return;
            }
            
            navigator.geolocation.getCurrentPosition(function(position) {
                const lat = position.coords.latitude;
                const lng = position.coords.longitude;
                
                // إزالة marker موقع السائق إذا كان موجوداً
                if (markers.driver) {
                    startMap.removeLayer(markers.driver);
                }
                
                // إضافة marker موقع السائق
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
                }).addTo(startMap).bindPopup('<b>موقعك الحالي</b><br>دقة: ±' + Math.round(position.coords.accuracy) + ' متر');
                
                // توسيط الخريطة على موقع السائق
                startMap.setView([lat, lng], 15);
                
                alert('تم تحديد موقعك بنجاح!');
            }, function(error) {
                console.error('Error getting location:', error);
                alert('تعذر الحصول على موقعك');
            });
        }

        // بدء الرحلة
        async function startTrip() {
            if (!markers.driver) {
                if (!confirm('لم تحدد موقعك بعد. هل تريد المتابعة بدون تحديد الموقع؟')) {
                    getCurrentLocation();
                    return;
                }
            }
            
            if (!confirm('هل أنت متأكد من رغبتك في بدء الرحلة؟')) {
                return;
            }
            
            try {
                // تحديث موقع السائق أولاً إذا كان محدداً
                if (markers.driver) {
                    const latLng = markers.driver.getLatLng();
                    await fetch('api/tracking.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            action: 'updateLocation',
                            request_id: tripData.requestId,
                            latitude: latLng.lat,
                            longitude: latLng.lng
                        })
                    });
                }
                
                // بدء الرحلة
                const response = await fetch('api/tracking.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        action: 'startTrip',
                        request_id: tripData.requestId
                    })
                });
                
                const result = await response.json();
                
                if (result.success) {
                    alert('تم بدء الرحلة بنجاح!');
                    window.location.href = 'track-trip.php?id=' + tripData.requestId;
                } else {
                    alert('خطأ: ' + result.message);
                }
            } catch (error) {
                console.error('Error:', error);
                alert('حدث خطأ في بدء الرحلة');
            }
        }

        // تهيئة عند تحميل الصفحة
        document.addEventListener('DOMContentLoaded', function() {
            initStartMap();
            
            // تحديد الموقع تلقائياً إذا كان متاحاً
            setTimeout(getCurrentLocation, 1000);
        });
    </script>

    <style>
        .start-guide {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        .guide-steps {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .step-item {
            display: flex;
            align-items: flex-start;
            gap: 15px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 8px;
        }
        
        .step-number {
            width: 40px;
            height: 40px;
            background: var(--primary-500);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 18px;
            flex-shrink: 0;
        }
        
        .step-content h4 {
            color: var(--primary-700);
            margin-bottom: 8px;
        }
        
        .step-content p {
            color: #666;
            margin-bottom: 10px;
            font-size: 14px;
        }
        
        .tracking-controls {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 30px;
        }
        
        .legend-marker.pickup {
            background: #FFC107;
        }
        
        @media (max-width: 768px) {
            .guide-steps {
                grid-template-columns: 1fr;
            }
            
            .tracking-controls {
                flex-direction: column;
                align-items: center;
            }
        }
    </style>
</body>
</html>