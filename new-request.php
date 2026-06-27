<?php
require_once 'includes/database.php';
require_once 'includes/auth.php';

// التحقق من تسجيل الدخول والصلاحية
requireLogin();
// requireRole(['prayer']);

// جلب معلومات المستخدم الحالي
$currentUser = getCurrentUser();

// جلب قائمة المساجد
$db = getDatabaseConnection();
$stmt = $db->prepare("SELECT * FROM locations WHERE type = 'mosque'  ORDER BY name");
$stmt->execute();
$mosques = $stmt->fetchAll();

// معالجة النموذج عند الإرسال
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pickup_address = trim($_POST['pickup_address'] ?? '');
    $pickup_latitude = floatval($_POST['pickup_latitude'] ?? 0);
    $pickup_longitude = floatval($_POST['pickup_longitude'] ?? 0);
    $mosque_id = intval($_POST['mosque_id'] ?? 0);
    $trip_type = $_POST['trip_type'] ?? 'single';
    $trip_date = $_POST['trip_date'] ?? '';
    $trip_time = $_POST['trip_time'] ?? '';
    $special_notes = trim($_POST['special_notes'] ?? '');
    
    // التحقق من البيانات
    $errors = [];
    
    if (empty($pickup_address)) {
        $errors[] = 'عنوان الانطلاق مطلوب';
    }
    
    if ($pickup_latitude == 0 || $pickup_longitude == 0) {
        $errors[] = 'يرجى تحديد موقع الانطلاق على الخريطة';
    }
    
    if (empty($mosque_id)) {
        $errors[] = 'يرجى اختيار المسجد المقصد';
    }
    
    if (empty($trip_date)) {
        $errors[] = 'تاريخ الرحلة مطلوب';
    }
    
    if (empty($trip_time)) {
        $errors[] = 'وقت الرحلة مطلوب';
    }
    
    // إنشاء الطلب إذا لم توجد أخطاء
    if (empty($errors)) {
        try {
           $stmt = $db->prepare("
             INSERT INTO requests 
            (user_id, pickup_address, pickup_latitude, pickup_longitude, mosque_id, trip_type, requested_time, return_time, special_notes, status, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending_ministry', NOW())
        ");

        // دمج التاريخ والوقت في datetime إذا كان لديك تاريخ + وقت منفصل
        $requestedDateTime = $trip_date . ' ' . $trip_time; // مثال: '2025-11-01 08:00:00'

        // إذا كانت الرحلة ذهاب فقط، اترك return_time كـ NULL
        $returnDateTime = ($trip_type === 'round_trip') ? $return_time : null;

        $stmt->execute([
            $currentUser['id'],
            $pickup_address,
            $pickup_latitude,
            $pickup_longitude,
            $mosque_id,
            $trip_type,
            $requestedDateTime,
            $returnDateTime,
            $special_notes
        ]);

            
            $success_message = 'تم إنشاء طلب النقل بنجاح! سيتم مراجعته من قبل الجهات المختصة.';
            header('Location: dashboard.php?role=prayer&success=' . urlencode($success_message));
            exit();
            
        } catch (Exception $e) {
            $error_message = 'حدث خطأ في إنشاء الطلب: ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>طلب نقل جديد - نظام سُبل</title>
    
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
/* ====== نموذج المستخدم ====== */
.user-form-section {
    margin-top: 2rem;
}

.form-container {
    background: #f9f9f9;
    padding: 1.5rem;
    border-radius: 8px;
    box-shadow: 0 2px 6px rgba(0,0,0,0.1);
}

.form-row {
    display: flex;
    gap: 1rem;
    flex-wrap: wrap;
    margin-bottom: 1rem;
}

.form-group {
    flex: 1;
    min-width: 200px;
    display: flex;
    flex-direction: column;
}

.form-label {
    font-weight: 500;
    margin-bottom: 0.25rem;
}

.form-input, .form-select {
    padding: 0.5rem 0.75rem;
    border-radius: 6px;
    border: 1px solid #ccc;
    font-size: 1rem;
    width: 100%;
}

.form-input:focus, .form-select:focus {
    outline: none;
    border-color: #007bff;
}

.form-actions {
    margin-top: 1rem;
    display: flex;
    gap: 1rem;
}

.btn {
    padding: 0.5rem 1rem;
    border-radius: 6px;
    border: none;
    cursor: pointer;
    font-weight: 500;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
}

.btn-primary {
    background-color: #007bff;
    color: #fff;
}

.btn-outline {
    background: transparent;
    color: #007bff;
    border: 1px solid #007bff;
}

.btn-danger {
    background-color: #dc3545;
    color: #fff;
}

.btn-sm {
    font-size: 0.85rem;
    padding: 0.25rem 0.5rem;
}

.btn-lg {
    font-size: 1.1rem;
    padding: 0.6rem 1.2rem;
}

/* ====== جدول المستخدمين ====== */
.users-table-container {
    margin-top: 2rem;
    overflow-x: auto;
}

.users-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.95rem;
}

.users-table th, .users-table td {
    padding: 0.75rem;
    border: 1px solid #e0e0e0;
    text-align: center;
}

.users-table th {
    background: #f1f1f1;
    font-weight: 600;
}

.current-user-badge {
    background: #17a2b8;
    color: #fff;
    font-size: 0.75rem;
    padding: 0.15rem 0.4rem;
    border-radius: 12px;
    margin-left: 0.25rem;
}

.role-badge {
    padding: 0.2rem 0.5rem;
    border-radius: 12px;
    font-size: 0.75rem;
    color: #fff;
    text-transform: capitalize;
}

.role-admin { background: #007bff; }
.role-driver { background: #28a745; }
.role-prayer { background: #ffc107; }

/* ====== نوافذ المودال ====== */
.modal {
    position: fixed;
    top:0; left:0; right:0; bottom:0;
    background: rgba(0,0,0,0.4);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 1000;
}

.modal-content {
    background: #fff;
    border-radius: 8px;
    width: 90%;
    max-width: 500px;
    padding: 1.5rem;
    position: relative;
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
}

.modal-close {
    background: transparent;
    border: none;
    font-size: 1.5rem;
    cursor: pointer;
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
                طلب نقل جديد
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
            <div class="page-header">
                <h1 class="page-title">طلب نقل جديد</h1>
                <p class="page-subtitle">املأ النموذج أدناه لطلب خدمة نقل للمسجد</p>
            </div>

            <!-- رسائل الخطأ والنجاح -->
            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <h4>يرجى تصحيح الأخطاء التالية:</h4>
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if (isset($error_message)): ?>
                <div class="alert alert-error">
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>

            <!-- نموذج طلب النقل -->
            <div class="form-container">
                <form method="POST" class="request-form" id="requestForm">
                    <!-- تحديد الموقع -->
                    <div class="form-section">
                        <h3 class="section-title">تحديد موقع الانطلاق</h3>
                        
                        <!-- الخريطة -->
                        <div class="map-container">
                            <div id="map" style="height: 400px; border-radius: 8px;" 
                                 data-interactive="true"></div>
                            <small class="map-instruction">
                                انقر على الخريطة لتحديد موقع الانطلاق
                            </small>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="pickup_address" class="form-label">عنوان الانطلاق *</label>
                                <input type="text" id="pickup_address" name="pickup_address" 
                                       class="form-input" value="<?php echo htmlspecialchars($_POST['pickup_address'] ?? ''); ?>" 
                                       placeholder="أدخل عنوان الانطلاق">
                            </div>
                            
                            <div class="form-group">
                                <label for="pickup_latitude" class="form-label">خط العرض *</label>
                                <input type="text" id="pickup_latitude" name="pickup_latitude" 
                                       class="form-input" readonly 
                                       value="<?php echo htmlspecialchars($_POST['pickup_latitude'] ?? ''); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="pickup_longitude" class="form-label">خط الطول *</label>
                                <input type="text" id="pickup_longitude" name="pickup_longitude" 
                                       class="form-input" readonly 
                                       value="<?php echo htmlspecialchars($_POST['pickup_longitude'] ?? ''); ?>">
                            </div>
                        </div>
                    </div>

                    <!-- اختيار المسجد -->
                    <div class="form-section">
                        <h3 class="section-title">اختيار المسجد المقصد</h3>
                        
                        <div class="form-group">
                            <label for="mosque_id" class="form-label">المسجد المقصد *</label>
                            <select id="mosque_id" name="mosque_id" class="form-select" required>
                                <option value="">اختر المسجد...</option>
                                <?php foreach ($mosques as $mosque): ?>
                                    <option value="<?php echo $mosque['id']; ?>" 
                                            <?php echo ($_POST['mosque_id'] ?? '') == $mosque['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($mosque['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <!-- تفاصيل الرحلة -->
                    <div class="form-section">
                        <h3 class="section-title">تفاصيل الرحلة</h3>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="trip_type" class="form-label">نوع الرحلة</label>
                                <select id="trip_type" name="trip_type" class="form-select">
                                    <option value="single" <?php echo ($_POST['trip_type'] ?? 'single') == 'single' ? 'selected' : ''; ?>>ذهاب واحد</option>
                                    <option value="round_trip" <?php echo ($_POST['trip_type'] ?? '') == 'round_trip' ? 'selected' : ''; ?>>ذهاب وعودة</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="trip_date" class="form-label">تاريخ الرحلة *</label>
                                <input type="date" id="trip_date" name="trip_date" 
                                       class="form-input" 
                                       value="<?php echo htmlspecialchars($_POST['trip_date'] ?? ''); ?>" 
                                       min="<?php echo date('Y-m-d'); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="trip_time" class="form-label">وقت الرحلة *</label>
                                <input type="time" id="trip_time" name="trip_time" 
                                       class="form-input" 
                                       value="<?php echo htmlspecialchars($_POST['trip_time'] ?? ''); ?>" required>
                            </div>
                        </div>
                    </div>

                    <!-- ملاحظات إضافية -->
                    <div class="form-section">
                        <h3 class="section-title">ملاحظات إضافية</h3>
                        
                        <div class="form-group">
                            <label for="special_notes" class="form-label">ملاحظات خاصة</label>
                            <textarea id="special_notes" name="special_notes" class="form-textarea" 
                                      rows="4" placeholder="أدخل أي ملاحظات خاصة أو متطلبات إضافية..."><?php echo htmlspecialchars($_POST['special_notes'] ?? ''); ?></textarea>
                        </div>
                    </div>

                    <!-- أزرار الإرسال -->
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <span class="btn-icon">📝</span>
                            تقديم الطلب
                        </button>
                        
                        <a href="dashboard.php?role=prayer" class="btn btn-outline btn-lg">
                            إلغاء
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <!-- JavaScript -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
            integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo="
            crossorigin=""></script>
    <script src="assets/js/main.js"></script>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // تطبيق تقييد التاريخ
            document.getElementById('trip_date').addEventListener('change', function() {
                if (this.value) {
                    // يمكنك إضافة المزيد من المنطق هنا
                }
            });
            
            // التحقق من صحة النموذج
            document.getElementById('requestForm').addEventListener('submit', function(e) {
                const address = document.getElementById('pickup_address').value.trim();
                const lat = document.getElementById('pickup_latitude').value.trim();
                const lng = document.getElementById('pickup_longitude').value.trim();
                const mosque = document.getElementById('mosque_id').value;
                
                if (!address || !lat || !lng || !mosque) {
                    e.preventDefault();
                    alert('يرجى ملء جميع الحقول المطلوبة وتحديد موقع الانطلاق على الخريطة');
                    return false;
                }
            });
        });
    </script>
</body>
</html>