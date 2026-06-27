<?php
require_once 'includes/database.php';
require_once 'includes/auth.php';

requireLogin();
$currentUser = getCurrentUser();

if (!isset($_GET['id'])) {
    die('لم يتم تحديد الطلب.');
}

$requestId = intval($_GET['id']);
$db = getDatabaseConnection();

// جلب بيانات الطلب مع المسجد والسائق
$stmt = $db->prepare("
    SELECT r.*, l.name as mosque_name, l.address as mosque_address,
           d.full_name as driver_name, d.phone as driver_phone
    FROM requests r
    LEFT JOIN locations l ON r.mosque_id = l.id
    LEFT JOIN users d ON r.driver_id = d.id
    WHERE r.id = ? AND r.user_id = ?
");
$stmt->execute([$requestId, $currentUser['id']]);
$request = $stmt->fetch();

if (!$request) {
    die('الطلب غير موجود أو لا تملك صلاحية عرضه.');
}

// تحديد ألوان الحالة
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

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تفاصيل الطلب #<?php echo $request['id']; ?></title>
    <link rel="stylesheet" href="assets/css/main.css">
    <style>
        .request-details-card {
            background: var(--neutral-100);
            border-radius: var(--radius-md);
            padding: 20px;
            box-shadow: var(--shadow-md);
            max-width: 800px;
            margin: 30px auto;
        }
        .request-details-card h2 {
            margin-bottom: 10px;
        }
        .request-detail-item {
            margin-bottom: 8px;
            font-size: 1rem;
        }
        .status-badge {
            padding: 4px 12px;
            border-radius: 12px;
            font-weight: 500;
            text-transform: capitalize;
            display: inline-block;
        }
        .status-pending { background: #ffc107; color: #000; }
        .status-approved { background: #17a2b8; color: #fff; }
        .status-progress { background: #007bff; color: #fff; }
        .status-completed { background: #28a745; color: #fff; }
        .status-rejected { background: #dc3545; color: #fff; }
        .status-cancelled { background: #6c757d; color: #fff; }
        .back-link { display: inline-block; margin-top: 20px; text-decoration: none; color: var(--primary-500); }
    </style>
</head>
<body>
    <div class="request-details-card">
        <h2>تفاصيل الطلب #<?php echo $request['id']; ?></h2>
        <div class="request-detail-item"><strong>المسجد:</strong> <?php echo htmlspecialchars($request['mosque_name']); ?></div>
        <div class="request-detail-item"><strong>عنوان الانطلاق:</strong> <?php echo htmlspecialchars($request['pickup_address']); ?></div>
        <div class="request-detail-item"><strong>نوع الرحلة:</strong> <?php echo htmlspecialchars($request['trip_type']); ?></div>
        <div class="request-detail-item"><strong>تاريخ ووقت الرحلة:</strong> <?php echo htmlspecialchars($request['requested_time']); ?></div>
        <div class="request-detail-item"><strong>عدد الركاب:</strong> <?php echo htmlspecialchars($request['passengers_count']); ?></div>
        <div class="request-detail-item"><strong>ملاحظات خاصة:</strong> <?php echo nl2br(htmlspecialchars($request['special_notes'])); ?></div>
        <div class="request-detail-item">
            <strong>حالة الطلب:</strong> 
            <span class="status-badge <?php echo $status_class; ?>">
                <?php echo $status_label; ?>
            </span>
        </div>

        <?php if (!empty($request['driver_name'])): ?>
            <hr>
            <h3>معلومات السائق</h3>
            <div class="request-detail-item"><strong>الاسم:</strong> <?php echo htmlspecialchars($request['driver_name']); ?></div>
            <div class="request-detail-item"><strong>الهاتف:</strong> 
                <a href="tel:<?php echo htmlspecialchars($request['driver_phone']); ?>">
                    <?php echo htmlspecialchars($request['driver_phone']); ?>
                </a>
            </div>
        <?php endif; ?>

        <?php if (!empty($request['ministry_notes'])): ?>
            <hr>
            <h3>ملاحظات الوزارة</h3>
            <div class="request-detail-item"><?php echo nl2br(htmlspecialchars($request['ministry_notes'])); ?></div>
        <?php endif; ?>

        <a href="my-requests.php" class="back-link">← العودة لصفحتي</a>
    </div>
</body>
</html>
