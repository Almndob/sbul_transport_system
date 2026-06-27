<?php
/**
 * صفحة تفاصيل الرحلة - نظام سُبل
 */

require_once 'includes/auth.php';
require_once 'includes/database.php';

requireLogin();

$tripId = $_GET['id'] ?? null;

if (!$tripId) {
    header('Location: dashboard.php');
    exit();
}

$currentUser = getCurrentUser();
$db = getDatabaseConnection();

// جلب تفاصيل الرحلة
$stmt = $db->prepare("
    SELECT 
        t.*,
        r.pickup_address, r.pickup_latitude, r.pickup_longitude,
        r.requested_time, r.return_time,
        l.name as mosque_name, l.address as mosque_address,
        l.latitude as mosque_lat, l.longitude as mosque_lng,
        u.full_name as prayer_name, u.id as prayer_user_id,
        d.full_name as driver_name, d.id as driver_user_id, d.phone as driver_phone
    FROM trips t
    JOIN requests r ON t.request_id = r.id
    LEFT JOIN locations l ON r.mosque_id = l.id
    LEFT JOIN users u ON r.user_id = u.id
    LEFT JOIN users d ON t.driver_id = d.id
    WHERE t.id = ?
");
$stmt->execute([$tripId]);
$trip = $stmt->fetch();

if (!$trip) {
    header('Location: dashboard.php');
    exit();
}

// التحقق من الصلاحية
$canView = false;
if ($currentUser['role'] === 'admin') {
    $canView = true;
} elseif ($currentUser['role'] === 'driver' && $trip['driver_id'] == $currentUser['id']) {
    $canView = true;
} elseif ($currentUser['role'] === 'prayer' && $trip['prayer_user_id'] == $currentUser['id']) {
    $canView = true;
}

if (!$canView) {
    header('Location: dashboard.php');
    exit();
}

// جلب آخر موقع للسائق
$stmt = $db->prepare("
    SELECT latitude, longitude, speed, timestamp
    FROM location_tracking
    WHERE trip_id = ? AND user_type = 'driver'
    ORDER BY timestamp DESC
    LIMIT 1
");
$stmt->execute([$tripId]);
$driverLocation = $stmt->fetch();
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تفاصيل الرحلة #<?php echo $tripId; ?> - نظام سُبل</title>
    
    <!-- CSS -->
    <link rel="stylesheet" href="assets/css/main.css">
    
    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
          integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY="
          crossorigin=""/>
    
    <style>
        .trip-details-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .trip-header {
            background: linear-gradient(135deg, #2A9D8F, #198754);
            color: white;
            padding: 30px;
            border-radius: 12px;
            margin-bottom: 30px;
        }
        
        .trip-header h1 {
            color: white;
            margin-bottom: 10px;
        }
        
        .trip-status {
            display: inline-block;
            padding: 8px 16px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 20px;
            font-size: 14px;
        }
        
        .details-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .detail-card {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .detail-card h3 {
            color: var(--primary-700);
            margin-bottom: 15px;
            font-size: 18px;
        }
        
        .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .detail-row:last-child {
            border-bottom: none;
        }
        
        .detail-label {
            color: #6c757d;
            font-size: 14px;
        }
        
        .detail-value {
            font-weight: 500;
            font-size: 14px;
        }
        
        .map-section {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        #trip-map {
            height: 500px;
            border-radius: 8px;
            margin-top: 15px;
        }
        
        .live-indicator {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            background: #d4edda;
            color: #155724;
            border-radius: 20px;
            font-size: 14px;
            margin-bottom: 15px;
        }
        
        .live-dot {
            width: 8px;
            height: 8px;
            background: #28a745;
            border-radius: 50%;
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }
        
        .action-buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 20px;
        }
        
        .trip-info-badge {
            display: inline-block;
            padding: 6px 12px;
            background: #e9f5f3;
            color: #2A9D8F;
            border-radius: 8px;
            font-size: 13px;
            margin-left: 10px;
        }
    </style>
</head>
<body>
    <!-- شريط التنقل -->
    <nav class="navbar">
        <div class="container">
            <div class="navbar-brand">
                <span style="font-size: 28px; margin-left: 10px;">🕌</span>
                نظام سُبل - تفاصيل الرحلة
            </div>
            
            <ul class="navbar-nav">
                <li><a href="dashboard.php?role=<?php echo $currentUser['role']; ?>" class="nav-link">العودة للوحة التحكم</a></li>
                <li><a href="logout.php" class="btn btn-outline">تسجيل الخروج</a></li>
            </ul>
        </div>
    </nav>

    <!-- المحتوى الرئيسي -->
    <main class="main-content">
        <div class="trip-details-container">
            <!-- رأس الرحلة -->
            <div class="trip-header">
                <h1>🚗 رحلة #<?php echo $tripId; ?></h1>
                <p>
                    <span class="trip-status">
                        <?php 
                        $statusText = [
                            'assigned' => 'تم التعيين',
                            'accepted' => 'تم القبول',
                            'in_progress' => 'جارية',
                            'completed' => 'مكتملة',
                            'cancelled' => 'ملغاة'
                        ];
                        echo $statusText[$trip['status']] ?? $trip['status'];
                        ?>
                    </span>
                    <?php if ($trip['status'] === 'in_progress'): ?>
                        <span class="trip-info-badge">⏱️ وقت الرحلة: <span id="trip-duration">00:00</span></span>
                        <span class="trip-info-badge" id="distance-badge">🚗 المسافة: -- كم</span>
                    <?php endif; ?>
                </p>
            </div>

            <!-- تفاصيل الرحلة -->
            <div class="details-grid">
                <!-- معلومات المصلي -->
                <div class="detail-card">
                    <h3>👤 معلومات المصلي</h3>
                    <div class="detail-row">
                        <span class="detail-label">الاسم:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($trip['prayer_name']); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">نقطة الانطلاق:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($trip['pickup_address']); ?></span>
                    </div>
                </div>

                <!-- معلومات السائق -->
                <div class="detail-card">
                    <h3>🚗 معلومات السائق</h3>
                    <div class="detail-row">
                        <span class="detail-label">الاسم:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($trip['driver_name']); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">رقم الجوال:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($trip['driver_phone']); ?></span>
                    </div>
                    <?php if ($driverLocation): ?>
                    <div class="detail-row">
                        <span class="detail-label">السرعة:</span>
                        <span class="detail-value"><?php echo round($driverLocation['speed']); ?> كم/س</span>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- معلومات المسجد -->
                <div class="detail-card">
                    <h3>🕌 معلومات المسجد</h3>
                    <div class="detail-row">
                        <span class="detail-label">الاسم:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($trip['mosque_name']); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">العنوان:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($trip['mosque_address']); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">وقت الصلاة:</span>
                        <span class="detail-value"><?php echo date('H:i', strtotime($trip['requested_time'])); ?></span>
                    </div>
                </div>

                <!-- توقيتات الرحلة -->
                <div class="detail-card">
                    <h3>⏰ توقيتات الرحلة</h3>
                    <?php if ($trip['pickup_time']): ?>
                    <div class="detail-row">
                        <span class="detail-label">بدء الرحلة:</span>
                        <span class="detail-value"><?php echo date('Y-m-d H:i', strtotime($trip['pickup_time'])); ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if ($trip['completed_time']): ?>
                    <div class="detail-row">
                        <span class="detail-label">إنهاء الرحلة:</span>
                        <span class="detail-value"><?php echo date('Y-m-d H:i', strtotime($trip['completed_time'])); ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if ($trip['return_time']): ?>
                    <div class="detail-row">
                        <span class="detail-label">موعد العودة:</span>
                        <span class="detail-value"><?php echo date('H:i', strtotime($trip['return_time'])); ?></span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- الخريطة -->
            <div class="map-section">
                <h3>📍 تتبع الرحلة</h3>
                <?php if ($trip['status'] === 'in_progress'): ?>
                <div class="live-indicator">
                    <span class="live-dot"></span>
                    <span>تتبع مباشر</span>
                </div>
                <?php endif; ?>
                <div id="trip-map"></div>
            </div>

            <!-- أزرار الإجراءات -->
            <?php if ($currentUser['role'] === 'driver' && $trip['status'] === 'in_progress'): ?>
            <div class="action-buttons">
                <button onclick="completeTrip()" class="btn btn-success">✅ إنهاء الرحلة</button>
                <a href="tel:<?php echo $trip['prayer_name']; ?>" class="btn btn-outline">📞 الاتصال بالمصلي</a>
            </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- JavaScript -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
            integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo="
            crossorigin=""></script>
    <script src="assets/js/main.js"></script>
    
    <script>
        let tripMap = null;
        let driverMarker = null;
        let pickupMarker = null;
        let mosqueMarker = null;
        let routeLine = null;
        let tripStartTime = <?php echo $trip['pickup_time'] ? "new Date('" . $trip['pickup_time'] . "').getTime()" : 'null'; ?>;
        
        // Initialize map
        function initTripMap() {
            tripMap = L.map('trip-map');
            
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '© OpenStreetMap contributors',
                maxZoom: 19
            }).addTo(tripMap);
            
            // Add pickup marker
            <?php if ($trip['pickup_latitude'] && $trip['pickup_longitude']): ?>
            pickupMarker = L.marker([<?php echo $trip['pickup_latitude']; ?>, <?php echo $trip['pickup_longitude']; ?>], {
                icon: L.icon({
                    iconUrl: 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(`
                        <svg width="32" height="32" viewBox="0 0 32 32" xmlns="http://www.w3.org/2000/svg">
                            <circle cx="16" cy="16" r="12" fill="#FFC107" stroke="#ffffff" stroke-width="2"/>
                            <text x="16" y="20" text-anchor="middle" fill="white" font-family="Arial" font-size="16">📍</text>
                        </svg>
                    `),
                    iconSize: [32, 32],
                    iconAnchor: [16, 32],
                    popupAnchor: [0, -32]
                })
            }).addTo(tripMap);
            pickupMarker.bindPopup('<b>نقطة الانطلاق</b><br><?php echo htmlspecialchars($trip['pickup_address']); ?>');
            <?php endif; ?>
            
            // Add mosque marker
            <?php if ($trip['mosque_lat'] && $trip['mosque_lng']): ?>
            mosqueMarker = L.marker([<?php echo $trip['mosque_lat']; ?>, <?php echo $trip['mosque_lng']; ?>], {
                icon: L.icon({
                    iconUrl: 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(`
                        <svg width="32" height="32" viewBox="0 0 32 32" xmlns="http://www.w3.org/2000/svg">
                            <circle cx="16" cy="16" r="12" fill="#2A9D8F" stroke="#ffffff" stroke-width="2"/>
                            <text x="16" y="20" text-anchor="middle" fill="white" font-family="Arial" font-size="16">🕌</text>
                        </svg>
                    `),
                    iconSize: [32, 32],
                    iconAnchor: [16, 32],
                    popupAnchor: [0, -32]
                })
            }).addTo(tripMap);
            mosqueMarker.bindPopup('<b><?php echo htmlspecialchars($trip['mosque_name']); ?></b>');
            <?php endif; ?>
            
            // Add driver marker if available
            <?php if ($driverLocation): ?>
            updateDriverLocation(<?php echo $driverLocation['latitude']; ?>, <?php echo $driverLocation['longitude']; ?>);
            <?php endif; ?>
            
            // Set map view
            <?php if ($trip['pickup_latitude'] && $trip['pickup_longitude']): ?>
            tripMap.setView([<?php echo $trip['pickup_latitude']; ?>, <?php echo $trip['pickup_longitude']; ?>], 13);
            <?php endif; ?>
            
            // Start live tracking if trip is in progress
            <?php if ($trip['status'] === 'in_progress'): ?>
            startLiveTracking();
            updateTripDuration();
            setInterval(updateTripDuration, 1000);
            <?php endif; ?>
        }
        
        // Update driver location
        function updateDriverLocation(lat, lng) {
            if (driverMarker) {
                tripMap.removeLayer(driverMarker);
            }
            
            driverMarker = L.marker([lat, lng], {
                icon: L.icon({
                    iconUrl: 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(`
                        <svg width="32" height="32" viewBox="0 0 32 32" xmlns="http://www.w3.org/2000/svg">
                            <circle cx="16" cy="16" r="12" fill="#198754" stroke="#ffffff" stroke-width="2"/>
                            <text x="16" y="20" text-anchor="middle" fill="white" font-family="Arial" font-size="16">🚗</text>
                        </svg>
                    `),
                    iconSize: [32, 32],
                    iconAnchor: [16, 32],
                    popupAnchor: [0, -32]
                })
            }).addTo(tripMap);
            driverMarker.bindPopup('<b>السائق</b><br>الموقع الحالي');
            
            // Update route line
            if (pickupMarker && routeLine) {
                tripMap.removeLayer(routeLine);
            }
            
            <?php if ($trip['pickup_latitude'] && $trip['pickup_longitude']): ?>
            routeLine = L.polyline([
                [<?php echo $trip['pickup_latitude']; ?>, <?php echo $trip['pickup_longitude']; ?>],
                [lat, lng]
            ], {
                color: '#2A9D8F',
                weight: 3,
                opacity: 0.7
            }).addTo(tripMap);
            
            // Calculate distance
            const distance = calculateDistance(<?php echo $trip['pickup_latitude']; ?>, <?php echo $trip['pickup_longitude']; ?>, lat, lng);
            const distanceBadge = document.getElementById('distance-badge');
            if (distanceBadge) {
                distanceBadge.innerHTML = '🚗 المسافة: ' + distance.toFixed(2) + ' كم';
            }
            <?php endif; ?>
        }
        
        // Calculate distance between two points
        function calculateDistance(lat1, lon1, lat2, lon2) {
            const R = 6371; // km
            const dLat = (lat2 - lat1) * Math.PI / 180;
            const dLon = (lon2 - lon1) * Math.PI / 180;
            const a = Math.sin(dLat/2) * Math.sin(dLat/2) +
                     Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
                     Math.sin(dLon/2) * Math.sin(dLon/2);
            const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
            return R * c;
        }
        
        // Start live tracking
        function startLiveTracking() {
            setInterval(async () => {
                try {
                    const response = await fetch(`api/tracking.php?trip_id=<?php echo $tripId; ?>&user_type=driver`);
                    const data = await response.json();
                    
                    if (data.success && data.data.current_location) {
                        const loc = data.data.current_location;
                        updateDriverLocation(parseFloat(loc.latitude), parseFloat(loc.longitude));
                    }
                } catch (error) {
                    console.error('Error updating location:', error);
                }
            }, 10000); // Update every 10 seconds
        }
        
        // Update trip duration
        function updateTripDuration() {
            if (!tripStartTime) return;
            
            const durationElement = document.getElementById('trip-duration');
            if (!durationElement) return;
            
            const now = new Date().getTime();
            const diff = now - tripStartTime;
            
            const hours = Math.floor(diff / (1000 * 60 * 60));
            const minutes = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
            const seconds = Math.floor((diff % (1000 * 60)) / 1000);
            
            const display = `${hours.toString().padStart(2, '0')}:${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
            durationElement.textContent = display;
        }
        
        // Complete trip
        async function completeTrip() {
            if (!confirm('هل أنت متأكد من إنهاء الرحلة؟')) {
                return;
            }
            
            try {
                const response = await fetch('api/tracking.php', {
                    method: 'POST',
                    credentials: 'include',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        action: 'updateTripStatus',
                        trip_id: <?php echo $tripId; ?>,
                        status: 'completed'
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    App.showNotification('تم إنهاء الرحلة بنجاح', 'success');
                    setTimeout(() => {
                        window.location.href = 'my-trips.php';
                    }, 2000);
                } else {
                    App.showNotification(data.message || 'فشل في إنهاء الرحلة', 'error');
                }
            } catch (error) {
                App.showNotification('حدث خطأ أثناء إنهاء الرحلة', 'error');
            }
        }
        
        // Initialize map on page load
        document.addEventListener('DOMContentLoaded', function() {
            initTripMap();
        });
    </script>
</body>
</html>
