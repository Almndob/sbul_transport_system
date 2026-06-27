<?php
/**
 * ملف التكوين الأساسي لنظام سُبل
 * نظام إدارة نقل المصلين للمساجد
 */

// إعدادات قاعدة البيانات
define('DB_HOST', 'localhost');
define('DB_NAME', 'sbul_transport_system');
define('DB_USER', 'root');
define('DB_PASS', '');

// إعدادات الموقع
define('SITE_NAME', 'نظام سُبل');
define('SITE_URL', 'http://localhost/sbul_transport_system');
define('ADMIN_EMAIL', 'admin@sbul.sa');

// إعدادات الأمان
define('SESSION_TIMEOUT', 3600); // ساعة واحدة
define('PASSWORD_MIN_LENGTH', 6);

// إعدادات API
define('GOOGLE_MAPS_API_KEY', ''); // سيتم ملؤها لاحقاً

// إعدادات الملفات
define('UPLOAD_PATH', __DIR__ . '/../assets/images/');
define('UPLOAD_URL', SITE_URL . '/assets/images/');

// إعدادات التتبع
define('TRACKING_UPDATE_INTERVAL', 30); // ثانية
define('MAX_TRACKING_HISTORY_DAYS', 7);

// حالات الطلبات
define('REQUEST_STATUSES', [
    'pending' => 'قيد المراجعة',
    'approved' => 'مقبول',
    'rejected' => 'مرفوض',
    'assigned' => 'تم التعيين',
    'in_progress' => 'جاري التنفيذ',
    'completed' => 'مكتمل',
    'cancelled' => 'ملغي'
]);

// حالات الرحلات
define('TRIP_STATUSES', [
    'assigned' => 'تم التعيين',
    'accepted' => 'مقبول',
    'in_progress' => 'جاري التنفيذ',
    'completed' => 'مكتمل',
    'cancelled' => 'ملغي'
]);

// أنواع المستخدمين
define('USER_ROLES', [
    'prayer' => 'مصلي',
    'driver' => 'سائق',
    'admin' => 'مسؤول'
]);

// أنواع المواقع
define('LOCATION_TYPES', [
    'mosque' => 'مسجد',
    'area' => 'منطقة'
]);

// أنواع الإشعارات
define('NOTIFICATION_TYPES', [
    'info' => 'معلومات',
    'success' => 'نجح',
    'warning' => 'تحذير',
    'error' => 'خطأ'
]);

// وظائف مساعدة
function getStatusLabel($status) {
    return REQUEST_STATUSES[$status] ?? $status;
}

function getRoleLabel($role) {
    return USER_ROLES[$role] ?? $role;
}

function getLocationTypeLabel($type) {
    return LOCATION_TYPES[$type] ?? $type;
}

function getNotificationTypeLabel($type) {
    return NOTIFICATION_TYPES[$type] ?? $type;
}

// دالة تحويل التاريخ العربي
function formatArabicDate($date) {
    $months = [
        1 => 'يناير', 2 => 'فبراير', 3 => 'مارس', 4 => 'أبريل',
        5 => 'مايو', 6 => 'يونيو', 7 => 'يوليو', 8 => 'أغسطس',
        9 => 'سبتمبر', 10 => 'أكتوبر', 11 => 'نوفمبر', 12 => 'ديسمبر'
    ];
    
    $day = date('j', strtotime($date));
    $month = $months[intval(date('n', strtotime($date)))];
    $year = date('Y', strtotime($date));
    $time = date('H:i', strtotime($date));
    
    return "$day $month $year - $time";
}

// دالة تنظيف النصوص
function cleanInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// دالة التحقق من صحة البريد الإلكتروني
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// دالة إنشاء رمز فريد
function generateToken($length = 32) {
    return bin2hex(random_bytes($length));
}

// دالة تحويل الكود إلى JSON آمن
function safeJsonEncode($data) {
    return json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

// دالة تسجيل الأحداث
function logActivity($user_id, $action, $description = '') {
    $log_file = __DIR__ . '/../logs/activity.log';
    $log_entry = date('Y-m-d H:i:s') . " - User: $user_id | Action: $action | Description: $description" . PHP_EOL;
    file_put_contents($log_file, $log_entry, FILE_APPEND | LOCK_EX);
}

// دالة إرسال إشعار
function sendNotification($user_id, $title, $message, $type = 'info', $action_url = '') {
    $db = getDatabaseConnection();
    
    $stmt = $db->prepare("INSERT INTO notifications (user_id, title, message, type, action_url) VALUES (?, ?, ?, ?, ?)");
    $result = $stmt->execute([$user_id, $title, $message, $type, $action_url]);
    
    if ($result) {
        logActivity($user_id, 'notification_sent', "Title: $title");
        return true;
    }
    return false;
}

// دالة حساب المسافة بين نقطتين
function calculateDistance($lat1, $lng1, $lat2, $lng2) {
    $earthRadius = 6371; // km
    
    $lat1 = deg2rad($lat1);
    $lng1 = deg2rad($lng1);
    $lat2 = deg2rad($lat2);
    $lng2 = deg2rad($lng2);
    
    $dLat = $lat2 - $lat1;
    $dLng = $lng2 - $lng1;
    
    $a = sin($dLat/2) * sin($dLat/2) + cos($lat1) * cos($lat2) * sin($dLng/2) * sin($dLng/2);
    $c = 2 * atan2(sqrt($a), sqrt(1-$a));
    
    return $earthRadius * $c;
}

// إنشاء مجلد السجلات إذا لم يكن موجوداً
if (!file_exists(__DIR__ . '/../logs')) {
    mkdir(__DIR__ . '/../logs', 0755, true);
}
?>