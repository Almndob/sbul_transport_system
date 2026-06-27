<?php
require_once 'includes/database.php';
require_once 'includes/auth.php';

// التحقق من تسجيل الدخول
requireLogin();
$currentUser = getCurrentUser();
$db = getDatabaseConnection();

// طلبات جديدة للمراجعة (pending)
$stmt = $db->prepare("
    SELECT r.*, l.name AS mosque_name, l.address AS mosque_address,
           u.full_name AS prayer_name, u.phone AS prayer_phone, u.address AS prayer_address
    FROM requests r
    LEFT JOIN locations l ON r.mosque_id = l.id
    LEFT JOIN users u ON r.user_id = u.id
    WHERE r.status = 'pending'
    ORDER BY r.created_at ASC
");
$stmt->execute();
$pending_requests = $stmt->fetchAll();

// طلبات معتمدة تحتاج سائق (approved)
$stmt = $db->prepare("
    SELECT r.*, l.name AS mosque_name, l.address AS mosque_address,
           u.full_name AS prayer_name, u.phone AS prayer_phone, u.address AS prayer_address,
           t.driver_id, t.status AS trip_status
    FROM requests r
    LEFT JOIN locations l ON r.mosque_id = l.id
    LEFT JOIN users u ON r.user_id = u.id
    LEFT JOIN trips t ON t.request_id = r.id
    WHERE r.status = 'approved' AND (t.driver_id IS NULL OR t.driver_id = '')
    ORDER BY r.requested_time ASC
");
$stmt->execute();
$approved_requests = $stmt->fetchAll();

// قائمة السائقين
$stmt = $db->prepare("
    SELECT id, full_name, phone FROM users WHERE role = 'driver' ORDER BY full_name
");
$stmt->execute();
$available_drivers = $stmt->fetchAll();

// إحصائيات
$stats = [
    'pending_review' => count($pending_requests),
    'approved_need_driver' => count($approved_requests),
    'total_today' => 0,
    'active_trips' => 0
];

$stmt = $db->prepare("SELECT COUNT(*) AS count FROM requests WHERE DATE(created_at) = CURDATE()");
$stmt->execute();
$stats['total_today'] = $stmt->fetch()['count'];

// الرحلات النشطة
$stmt = $db->prepare("
    SELECT r.*, l.name AS mosque_name, l.address AS mosque_address,
           u.full_name AS prayer_name, u.phone AS prayer_phone,
           t.id AS trip_id, t.status AS trip_status, t.driver_id,
           d.full_name AS driver_name, d.phone AS driver_phone
    FROM requests r
    LEFT JOIN locations l ON r.mosque_id = l.id
    LEFT JOIN users u ON r.user_id = u.id
    LEFT JOIN trips t ON t.request_id = r.id
    LEFT JOIN users d ON t.driver_id = d.id
    WHERE t.status IN ('assigned', 'accepted', 'in_progress')
    ORDER BY r.requested_time ASC
");
$stmt->execute();
$active_trips = $stmt->fetchAll();

$stats['active_trips'] = count($active_trips);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>مراجعة الطلبات - نظام سُبل</title>
<link rel="stylesheet" href="assets/css/main.css">
<style>
:root {
    --primary-500: #0d6efd;
    --primary-700: #0b5ed7;
    --success: #28a745;
    --danger: #dc3545;
    --neutral-100: #f8f9fa;
    --neutral-500: #6c757d;
    --shadow-md: 0 2px 6px rgba(0,0,0,0.1);
    --shadow-lg: 0 4px 12px rgba(0,0,0,0.15);
    --radius-md: 8px;
    --space-sm: 0.5rem;
    --space-md: 1rem;
    --space-xl: 2rem;
    --space-xxl: 3rem;
    --transition-fast: 0.2s ease-in-out;
}

/* === الإحصائيات === */
.stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: var(--space-md); margin-bottom: var(--space-xl); margin-top: var(--space-xl); }
.stat-card { display: flex; align-items: center; background: var(--neutral-100); padding: var(--space-xl); border-radius: var(--radius-md); box-shadow: var(--shadow-md); transition: var(--transition-fast); }
.stat-card:hover { box-shadow: var(--shadow-lg); transform: translateY(-2px); }
.stat-icon { font-size: 2rem; margin-left: var(--space-md); transition: transform 0.2s ease; }
.stat-card:hover .stat-icon { transform: scale(1.1); }
.stat-number { font-size: 1.75rem; font-weight: bold; color: var(--primary-700); margin-bottom: 0.25rem; }
.stat-label { font-size: 0.875rem; color: var(--neutral-500); }

/* === الطلبات === */
.requests-container { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: var(--space-md); margin-bottom: var(--space-xl); }
.request-card { background: var(--neutral-100); border-radius: var(--radius-md); padding: var(--space-md); box-shadow: var(--shadow-md); transition: var(--transition-fast); }
.request-card:hover { box-shadow: var(--shadow-lg); transform: translateY(-2px); }
.request-card.review-required { border-left: 4px solid #23aea3ff; }
.request-card.approved-need-driver { border-left: 4px solid var(--primary-500); }

.request-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: var(--space-sm); }
.request-details { display: flex; flex-wrap: wrap; gap: 0.5rem 1rem; font-size: 0.875rem; color: var(--neutral-500); }
.status-badge { padding: 2px 8px; border-radius: 12px; font-size: 0.75rem; font-weight: 500; text-transform: capitalize; display: inline-block; }
.status-pending { background-color: #23aea3ff; color: #212529; }
.status-approved { background-color: var(--primary-500); color: white; }

/* أزرار */
.btn { padding: 0.4rem 0.8rem; border: none; border-radius: var(--radius-md); cursor: pointer; transition: var(--transition-fast); font-size: 0.875rem; display: inline-flex; align-items: center; gap: 0.25rem; }
.btn-primary { background-color: var(--primary-500); color: white; }
.btn-outline { background: transparent; border: 1px solid var(--primary-500); color: var(--primary-500); }
.btn-success { background-color: var(--success); color: white; }
.btn-danger { background-color: var(--danger); color: white; }
.btn:hover { opacity: 0.85; }

/* تفاصيل إضافية */
.request-details-full, .ministry-notes, .driver-assignment { margin-top: var(--space-sm); display: none; transition: all 0.3s ease; }
.details-grid { display: grid; grid-template-columns: 1fr; gap: var(--space-sm); }
.detail-group p { margin: 0; }

/* Empty State */
.empty-state { text-align: center; padding: var(--space-xl); color: var(--neutral-500); }
.empty-icon { font-size: 3rem; margin-bottom: var(--space-md); }

/* Responsive */
@media (max-width:600px){ .stats-grid,.requests-container{grid-template-columns:1fr;} }
</style>
</head>
<body data-user-id="<?php echo $currentUser['id']; ?>" data-user-role="<?php echo $currentUser['role']; ?>">
<nav class="navbar">
<div class="container">
<div class="navbar-brand">
<a href="dashboard.php" class="nav-link">← العودة</a> <span style="font-size:28px;margin-left:10px;">📋</span> مراجعة الطلبات
</div>
<ul class="navbar-nav">
<li><a href="user-management.php" class="nav-link">إدارة المستخدمين</a></li>
<li><a href="reports.php" class="nav-link">التقارير</a></li>
<li><a href="system-monitoring.php" class="nav-link">مراقبة النظام</a></li>
<li><a href="dashboard.php?role=admin" class="nav-link">لوحة التحكم</a></li>
<li><a href="logout.php" class="btn btn-outline">تسجيل الخروج</a></li>
</ul>
</div>
</nav>

<main class="main-content">
<div class="container">
<!-- إحصائيات -->
<div class="stats-grid">
<div class="stat-card"><div class="stat-icon">⏳</div><div class="stat-content"><h3 class="stat-number"><?php echo $stats['pending_review']; ?></h3><p class="stat-label">قيد المراجعة</p></div></div>
<div class="stat-card"><div class="stat-icon">✅</div><div class="stat-content"><h3 class="stat-number"><?php echo $stats['approved_need_driver']; ?></h3><p class="stat-label">معتمدة تحتاج سائق</p></div></div>
<div class="stat-card"><div class="stat-icon">📅</div><div class="stat-content"><h3 class="stat-number"><?php echo $stats['total_today']; ?></h3><p class="stat-label">طلبات اليوم</p></div></div>
<div class="stat-card"><div class="stat-icon">🏃‍♂️</div><div class="stat-content"><h3 class="stat-number"><?php echo $stats['active_trips']; ?></h3><p class="stat-label">رحلات نشطة</p></div></div>
</div>

<!-- الطلبات المعلقة -->
<?php if(!empty($pending_requests)): ?>
<div class="requests-section">
<h2 class="section-title">طلبات جديدة تحتاج مراجعة</h2>
<div class="requests-container">
<?php foreach($pending_requests as $request): ?>
<div class="request-card review-required">
<div class="request-header">
<div class="request-info">
<h3 class="request-title">طلب نقل رقم #<?php echo $request['id']; ?> - <?php echo htmlspecialchars($request['mosque_name']); ?></h3>
<div class="request-details">
<span>📅 <?php echo date('Y-m-d', strtotime($request['requested_time'])); ?></span>
<span>👤 <?php echo htmlspecialchars($request['prayer_name']); ?></span>
<span>📞 <?php echo htmlspecialchars($request['prayer_phone']); ?></span>
</div>
</div>
<div class="request-status">
<span class="status-badge status-pending">جديد - يحتاج مراجعة</span>
</div>
</div>

<div class="request-details-full">
<div class="details-grid">
<div class="detail-group"><strong>المسجد المقصد:</strong><p><?php echo htmlspecialchars($request['mosque_name']); ?></p><p><?php echo htmlspecialchars($request['mosque_address']); ?></p></div>
<div class="detail-group"><strong>عنوان الانطلاق:</strong><p><?php echo htmlspecialchars($request['pickup_address']); ?></p></div>
<div class="detail-group"><strong>معلومات المصلي:</strong><p>الاسم: <?php echo htmlspecialchars($request['prayer_name']); ?></p><p>الهاتف: <a href="tel:<?php echo htmlspecialchars($request['prayer_phone']); ?>"><?php echo htmlspecialchars($request['prayer_phone']); ?></a></p><p>العنوان: <?php echo htmlspecialchars($request['prayer_address']); ?></p></div>
<div class="detail-group"><strong>نوع الرحلة:</strong><p><?php echo $request['trip_type']==='round_trip'?'ذهاب وعودة':'ذهاب واحد'; ?></p></div>
<div class="detail-group"><strong>تاريخ الإنشاء:</strong><p><?php echo date('Y-m-d H:i', strtotime($request['created_at'])); ?></p></div>
</div>
</div>

<?php if(!empty($request['special_notes'])): ?>
<div class="ministry-notes"><h4>ملاحظات خاصة:</h4><p><?php echo nl2br(htmlspecialchars($request['special_notes'])); ?></p></div>
<?php endif; ?>

<div class="review-actions">
<form method="POST" action="api/requests.php" class="review-form">
<input type="hidden" name="action" value="ministry_action">
<input type="hidden" name="request_id" value="<?php echo $request['id']; ?>">
<div class="form-group">
<label for="ministry_notes_<?php echo $request['id']; ?>">ملاحظات الوزارة:</label>
<textarea id="ministry_notes_<?php echo $request['id']; ?>" name="ministry_notes" rows="3" placeholder="أدخل ملاحظات أو أسباب الاعتماد/الرفض..."></textarea>
</div>
<div class="approval-buttons">
<button type="submit" name="status" value="approved" class="btn btn-success">✅ اعتماد الطلب</button>
<button type="submit" name="status" value="rejected" class="btn btn-danger">❌ رفض الطلب</button>
<button type="button" class="btn btn-outline" onclick="showMoreDetails(<?php echo $request['id']; ?>)">👁️ عرض تفاصيل أكثر</button>
</div>
</form>
</div>
</div>
<?php endforeach; ?>
</div>
</div>
<?php endif; ?>

<!-- طلبات تحتاج سائق -->
<?php if(!empty($approved_requests)): ?>
<div class="requests-section">
<h2 class="section-title">طلبات معتمدة تحتاج تعيين سائق</h2>
<div class="requests-container">
<?php foreach($approved_requests as $request): ?>
<div class="request-card approved-need-driver">
<div class="request-header">
<div class="request-info">
<h3 class="request-title">طلب نقل رقم #<?php echo $request['id']; ?> - <?php echo htmlspecialchars($request['mosque_name']); ?></h3>
<div class="request-details">
<span>📅 <?php echo date('Y-m-d', strtotime($request['requested_time'])); ?></span>
<span>👤 <?php echo htmlspecialchars($request['prayer_name']); ?></span>
</div>
</div>
<div class="request-status"><span class="status-badge status-approved">معتمد - يحتاج سائق</span></div>
</div>

<div class="driver-assignment">
<form method="POST" action="api/requests.php">
<input type="hidden" name="action" value="assign_driver">
<input type="hidden" name="request_id" value="<?php echo $request['id']; ?>">
<div class="form-group">
<label for="driver_id_<?php echo $request['id']; ?>">اختر السائق:</label>
<select id="driver_id_<?php echo $request['id']; ?>" name="driver_id" required>
<option value="">اختر سائق...</option>
<?php foreach($available_drivers as $driver): ?>
<option value="<?php echo $driver['id']; ?>"><?php echo htmlspecialchars($driver['full_name']); ?> (<?php echo htmlspecialchars($driver['phone']); ?>)</option>
<?php endforeach; ?>
</select>
</div>
<div class="form-group">
<label for="assignment_notes_<?php echo $request['id']; ?>">ملاحظات إضافية:</label>
<textarea id="assignment_notes_<?php echo $request['id']; ?>" name="assignment_notes" rows="2" placeholder="تعليمات خاصة للسائق..."></textarea>
</div>
<button type="submit" class="btn btn-primary">🚗 تعيين السائق</button>
</form>
</div>
</div>
<?php endforeach; ?>
</div>
</div>
<?php endif; ?>

<!-- الرحلات النشطة -->
<?php if(!empty($active_trips)): ?>
<div class="requests-section">
<h2 class="section-title">رحلات نشطة جارية</h2>
<div class="requests-container">
<?php foreach($active_trips as $trip): ?>
<div class="request-card" style="border-left: 4px solid #28a745;">
<div class="request-header">
<div class="request-info">
<h3 class="request-title">رحلة #<?php echo $trip['trip_id']; ?> - <?php echo htmlspecialchars($trip['mosque_name']); ?></h3>
<div class="request-details">
<span>📅 <?php echo date('Y-m-d', strtotime($trip['requested_time'])); ?></span>
<span>👤 <?php echo htmlspecialchars($trip['prayer_name']); ?></span>
<span>🚗 <?php echo htmlspecialchars($trip['driver_name']); ?></span>
</div>
</div>
<div class="request-status">
<span class="status-badge" style="background-color: #28a745; color: white;">
<?php 
$statusLabels = [
    'assigned' => 'تم التعيين',
    'accepted' => 'مقبولة',
    'in_progress' => 'جارية'
];
echo $statusLabels[$trip['trip_status']] ?? $trip['trip_status'];
?>
</span>
</div>
</div>

<div class="trip-actions" style="margin-top: 10px; display: flex; gap: 8px;">
<a href="trip-details.php?id=<?php echo $trip['trip_id']; ?>" class="btn btn-primary">
👁️ عرض تفاصيل الرحلة
</a>
<a href="tel:<?php echo htmlspecialchars($trip['driver_phone']); ?>" class="btn btn-outline">
📞 الاتصال بالسائق
</a>
</div>
</div>
<?php endforeach; ?>
</div>
</div>
<?php endif; ?>

<!-- حالة عدم وجود طلبات -->
<?php if(empty($pending_requests) && empty($approved_requests) && empty($active_trips)): ?>
<div class="empty-state">
<div class="empty-icon">✅</div>
<h3>لا توجد طلبات للمراجعة حالياً</h3>
<p>جميع الطلبات محدثة!</p>
</div>
<?php endif; ?>
</div>
</main>

<script>
function showMoreDetails(requestId) {
    const card = document.querySelector(`#ministry_notes_${requestId}`).closest('.request-card');
    if (!card) return;
    const details = card.querySelector('.request-details-full');
    if (!details) return;
    if(details.style.display==='none'||!details.style.display){ details.style.display='block'; } 
    else { details.style.display='none'; }
}

// تحقق من النماذج
document.querySelectorAll('.review-form').forEach(form => {
    let clickedButton = null;

    form.querySelectorAll('button[type="submit"]').forEach(btn => {
        btn.addEventListener('click', () => {
            clickedButton = btn;
        });
    });

    form.addEventListener('submit', function(e) {
        e.preventDefault();

        const formData = new FormData(this);

        if(clickedButton){
            formData.set('status', clickedButton.value); // الآن تعمل بشكل صحيح
        }

        fetch('api/requests.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if(data.success){
                alert(data.message);
                location.reload();
            } else {
                alert('خطأ: ' + data.message);
            }
        })
        .catch(err => console.error(err));
    });
});




// تحديث تلقائي كل دقيقتين
setInterval(()=>location.reload(),120000);
</script>
</body>
</html>
