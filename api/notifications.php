<?php
header('Content-Type: application/json');

// تضمين ملف الاتصال بقاعدة البيانات
require_once __DIR__ . '/../includes/database.php';

try {
    // جلب آخر 10 إشعارات غير مقروءة
    $notifications = fetchAll("SELECT id, title, message, type FROM notifications WHERE is_read = 0 ORDER BY created_at DESC LIMIT 10");
    
    echo json_encode($notifications);
} catch (Exception $e) {
    // في حالة الخطأ، إرجاع مصفوفة فارغة
    echo json_encode([]);
}
