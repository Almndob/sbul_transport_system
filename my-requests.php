<?php
require_once 'includes/database.php';
require_once 'includes/auth.php';

// التحقق من تسجيل الدخول والصلاحية
requireLogin();
// requireRole(['prayer']);

// جلب معلومات المستخدم الحالي
$currentUser = getCurrentUser();

// جلب جميع طلبات النقل للمستخدم
$db = getDatabaseConnection();
$stmt = $db->prepare("
    SELECT r.*, l.name as mosque_name, l.address as mosque_address,
           d.full_name as driver_name, d.phone as driver_phone,
           t.distance_km, t.status as trip_status
    FROM requests r
    LEFT JOIN locations l ON r.mosque_id = l.id
    LEFT JOIN users d ON r.driver_id = d.id
    LEFT JOIN trips t ON r.id = t.request_id
    WHERE r.user_id = ?
    ORDER BY r.created_at DESC
");
$stmt->execute([$currentUser['id']]);
$requests = $stmt->fetchAll();

// إحصائيات سريعة
$stats = [
    'total' => count($requests),
    'pending' => 0,
    'approved' => 0,
    'in_progress' => 0,
    'completed' => 0,
    'rejected' => 0
];

foreach ($requests as $request) {
    switch ($request['status']) {
        case 'pending':
            $stats['pending']++;
            break;
        case 'approved':
            $stats['approved']++;
            break;
        case 'in_progress':
            $stats['in_progress']++;
            break;
        case 'completed':
            $stats['completed']++;
            break;
        case 'rejected':
        case 'cancelled':
            $stats['rejected']++;
            break;
        default:
            // يمكن إضافة حالة "غير معروف" إذا لزم
            break;
    }
}

?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>طلباتي - نظام سُبل</title>
    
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
  margin-bottom: var(--space-md);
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
/* ===============================
   تصميم نافذة التقييم (Modal)
   =============================== */

.modal {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0,0,0,0.5); /* خلفية شبه شفافة */
    display: none; /* مخفية بشكل افتراضي */
    justify-content: center; /* محاذاة أفقية للوسط */
    align-items: center;     /* محاذاة رأسية للوسط */
    z-index: 1000;           /* أعلى من باقي العناصر */
}

.modal-content {
    background-color: #fff;
    border-radius: 8px;
    padding: 20px;
    width: 90%;
    max-width: 500px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.3);
    position: relative;
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
}

.modal-header h3 {
    margin: 0;
    font-size: 1.2rem;
}

.modal-close {
    background: none;
    border: none;
    font-size: 1.5rem;
    cursor: pointer;
}

.modal-body {
    font-size: 0.9rem;
}

.rating-input {
    margin-bottom: 15px;
}

.star-rating input[type="radio"] {
    display: none;
}

.star-rating label {
    font-size: 1.5rem;
    color: #ccc;
    cursor: pointer;
    transition: color 0.2s;
}

.star-rating input[type="radio"]:checked ~ label,
.star-rating label:hover,
.star-rating label:hover ~ label {
    color: #ffc107;
}

.form-group {
    margin-bottom: 15px;
}

.form-textarea {
    width: 100%;
    padding: 10px;
    border: 1px solid #ccc;
    border-radius: 4px;
    resize: vertical;
}

.modal-actions {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
}

</style>
</head>
<body data-user-id="<?php echo $currentUser['id']; ?>" data-user-role="<?php echo $currentUser['role']; ?>">
    <!-- شريط التنقل -->
    <nav class="navbar">
        <div class="container">
            <div class="navbar-brand">
                <a href="dashboard.php" class="nav-link">← العودة</a>
                <span style="font-size: 28px; margin-left: 10px;">🕌</span>
                طلباتي
            </div>
            
            <ul class="navbar-nav">
                <li><a href="new-request.php" class="btn btn-primary">طلب جديد</a></li>
                <li><a href="dashboard.php?role=prayer" class="nav-link">لوحة التحكم</a></li>
                <li><a href="logout.php" class="btn btn-outline">تسجيل الخروج</a></li>
            </ul>
        </div>
    </nav>

    <!-- المحتوى الرئيسي -->
    <main class="main-content">
        <div class="container">
            <!-- رأس الصفحة -->
            <div class="page-header">
                <h1 class="page-title">طلبات النقل الخاصة بي</h1>
                <p class="page-subtitle">تتبع وإدارة جميع طلبات النقل المقدمة</p>
            </div>

            <!-- إحصائيات سريعة -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">📊</div>
                    <div class="stat-content">
                        <h3 class="stat-number"><?php echo $stats['total']; ?></h3>
                        <p class="stat-label">إجمالي الطلبات</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">⏳</div>
                    <div class="stat-content">
                        <h3 class="stat-number"><?php echo $stats['pending']; ?></h3>
                        <p class="stat-label">قيد المراجعة</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">🚗</div>
                    <div class="stat-content">
                        <h3 class="stat-number"><?php echo $stats['approved']; ?></h3>
                        <p class="stat-label">تم القبول</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">🏃‍♂️</div>
                    <div class="stat-content">
                        <h3 class="stat-number"><?php echo $stats['in_progress']; ?></h3>
                        <p class="stat-label">جاري التوصيل</p>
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
                    <div class="stat-icon">❌</div>
                    <div class="stat-content">
                        <h3 class="stat-number"><?php echo $stats['rejected']; ?></h3>
                        <p class="stat-label">مرفوضة</p>
                    </div>
                </div>
            </div>

            <!-- قائمة الطلبات -->
            <div class="requests-container">
                <?php if (empty($requests)): ?>
                    <div class="empty-state">
                        <div class="empty-icon">📝</div>
                        <h3>لا توجد طلبات حتى الآن</h3>
                        <p>قم بإنشاء طلب نقل جديد للاستفادة من خدمة توصيل المصلين</p>
                        <a href="new-request.php" class="btn btn-primary">
                            <span class="btn-icon">➕</span>
                            إنشاء طلب جديد
                        </a>
                    </div>
                <?php else: ?>
                    <?php foreach ($requests as $request): ?>
                        <div class="request-card">
                            <div class="request-header">
                                <div class="request-info">
                                    <h3 class="request-title">
                                        <?php echo htmlspecialchars($request['mosque_name']); ?>
                                    </h3>
                                    <div class="request-details">
                                        <span class="detail-item">
                                            📅 <?php echo date('Y-m-d H:i', strtotime($request['created_at'])); ?>
                                        </span>
                                        <span class="detail-item">
                                            <span>📅 <?php echo htmlspecialchars(date('Y-m-d', strtotime($request['requested_time']))); ?></span>

                                        </span>
                                        <span class="detail-item">
                                            📍 <?php echo htmlspecialchars($request['pickup_address']); ?>
                                        </span>
                                    </div>
                                </div>
                                
                                <div class="request-status">
                                    <?php
                                    $status_classes = [
                                        'pending_ministry' => 'status-pending',
                                        'approved_ministry' => 'status-pending',
                                        'driver_assigned' => 'status-approved',
                                        'in_progress' => 'status-progress',
                                        'completed' => 'status-completed',
                                        'rejected' => 'status-rejected',
                                        'cancelled' => 'status-cancelled'
                                    ];
                                    
                                    $status_labels = [
                                        'pending_ministry' => 'قيد المراجعة',
                                        'approved_ministry' => 'تم الاعتماد',
                                        'driver_assigned' => 'تم التعيين',
                                        'in_progress' => 'جاري التوصيل',
                                        'completed' => 'مكتمل',
                                        'rejected' => 'مرفوض',
                                        'cancelled' => 'ملغي'
                                    ];
                                    
                                    $status_class = $status_classes[$request['status']] ?? 'status-default';
                                    $status_label = $status_labels[$request['status']] ?? $request['status'];
                                    ?>
                                    <span class="status-badge <?php echo $status_class; ?>">
                                        <?php echo $status_label; ?>
                                    </span>
                                </div>
                            </div>
                            
                            <?php if (!empty($request['ministry_notes'])): ?>
                                <div class="request-notes">
                                    <strong>ملاحظات الوزارة:</strong>
                                    <?php echo nl2br(htmlspecialchars($request['ministry_notes'])); ?>
                                </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($request['driver_name'])): ?>
                                <div class="driver-info">
                                    <h4>معلومات السائق:</h4>
                                    <p><strong>الاسم:</strong> <?php echo htmlspecialchars($request['driver_name']); ?></p>
                                    <p><strong>الهاتف:</strong> 
                                       <a href="tel:<?php echo htmlspecialchars($request['driver_phone']); ?>">
                                           <?php echo htmlspecialchars($request['driver_phone']); ?>
                                       </a>
                                    </p>
                                </div>
                            <?php endif; ?>
                            
                            <div class="request-actions">
                                <?php if (in_array($request['status'], ['driver_assigned', 'in_progress'])): ?>
                                    <a href="track-request.php?id=<?php echo $request['id']; ?>" class="btn btn-primary">
                                        <span class="btn-icon">📍</span>
                                        تتبع الطلب
                                    </a>
                                <?php endif; ?>
                                
                                <?php if ($request['status'] === 'completed'): ?>
                                    <button class="btn btn-success" onclick="showRatingModal(<?php echo $request['id']; ?>)">
                                        <span class="btn-icon">⭐</span>
                                        تقييم الرحلة
                                    </button>
                                <?php endif; ?>
                                
                                <a href="request-details.php?id=<?php echo $request['id']; ?>" class="btn btn-outline">
                                    <span class="btn-icon">👁️</span>
                                    تفاصيل الطلب
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- نافذة تقييم الرحلة -->
    <div id="ratingModal" class="modal" style="display: none;">
        <div class="modal-content">
            <div class="modal-header">
                <h3>تقييم الرحلة</h3>
                <button class="modal-close" onclick="closeRatingModal()">&times;</button>
            </div>
            <div class="modal-body">
                <form id="ratingForm">
                    <div class="rating-input">
                        <label>التقييم العام:</label>
                        <div class="star-rating">
                            <input type="radio" id="star5" name="rating" value="5">
                            <label for="star5">⭐</label>
                            <input type="radio" id="star4" name="rating" value="4">
                            <label for="star4">⭐</label>
                            <input type="radio" id="star3" name="rating" value="3">
                            <label for="star3">⭐</label>
                            <input type="radio" id="star2" name="rating" value="2">
                            <label for="star2">⭐</label>
                            <input type="radio" id="star1" name="rating" value="1">
                            <label for="star1">⭐</label>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="review">التعليق:</label>
                        <textarea id="review" name="review" class="form-textarea" rows="4" 
                                  placeholder="شاركنا رأيك في خدمة النقل..."></textarea>
                    </div>
                    
                    <div class="modal-actions">
                        <button type="submit" class="btn btn-primary">إرسال التقييم</button>
                        <button type="button" class="btn btn-outline" onclick="closeRatingModal()">إلغاء</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- JavaScript -->
    <script src="assets/js/main.js"></script>
    
    <script>
    // المتغير الحالي لتخزين الطلب الذي سيتم تقييمه
    let currentRequestId = null;

    /**
     * فتح نافذة تقييم الرحلة
     * @param {number} requestId - معرف الطلب
     */
    function showRatingModal(requestId) {
        currentRequestId = requestId;
        document.getElementById('ratingModal').style.display = 'flex';
    }

    /**
     * إغلاق نافذة التقييم
     */
    function closeRatingModal() {
        document.getElementById('ratingModal').style.display = 'none';
        currentRequestId = null;
        document.getElementById('ratingForm').reset(); // إعادة ضبط الفورم
    }

    /**
     * إرسال تقييم الرحلة
     */
    document.getElementById('ratingForm').addEventListener('submit', async function(e) {
        e.preventDefault();

        // التحقق من أن معرف الطلب محدد
        if (!currentRequestId) {
            alert('لم يتم تحديد الطلب بشكل صحيح.');
            return;
        }

        const formData = new FormData(this);
        formData.append('trip_id', currentRequestId);

        try {
            const response = await fetch('api/rating.php', {
                method: 'POST',
                body: formData,
                credentials: 'include' // إذا كان السيرفر يستخدم جلسات
            });

            const text = await response.text();

            // محاولة تحويل الرد إلى JSON
            let result;
            try {
                result = JSON.parse(text);
            } catch (err) {
                console.error('Non-JSON response from server:', text);
                alert('حدث خطأ في السيرفر. الرجاء المحاولة لاحقاً.');
                return;
            }

            // التعامل مع نتيجة الـ API
            if (result.success) {
                alert('تم إرسال التقييم بنجاح!');
                closeRatingModal();
                location.reload();
            } else {
                const message = result.message || 'حدث خطأ غير معروف';
                alert('حدث خطأ: ' + message);
            }

        } catch (networkError) {
            console.error('Network error:', networkError);
            alert('تعذر الاتصال بالسيرفر. الرجاء التحقق من الاتصال.');
        }
    });

    /**
     * تحديث الصفحة أو البيانات بشكل دوري كل 30 ثانية
     */
    setInterval(function() {
        // يمكن إضافة أي عملية تحديث تلقائي هنا إذا لزم
        console.log('تحديث دوري (يمكن إضافة طلب API هنا)');
    }, 30000);
</script>

</body>
</html>