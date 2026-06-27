<?php
/**
 * API الطلبات - نظام سُبل
 */
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../includes/database.php';
require_once '../includes/auth.php';

try {
    $method = $_SERVER['REQUEST_METHOD'];
    $input = json_decode(file_get_contents('php://input'), true);
$action = $_POST['action'] ?? $input['action'] ?? '';

    $db = getDatabaseConnection();
    
    // التحقق من تسجيل الدخول
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'يجب تسجيل الدخول']);
        return;
    }
    
    switch ($method) {
        case 'GET':
            handleGetRequests($db);
            break;
            
        case 'POST':
            if ($action === 'ministry_action') {
                handleMinistryAction($db);  // اعتماد/رفض المشرف
            } elseif ($action === 'assign_driver') {
                handleAssignDriver($db);    // تعيين السائق
            } else {
                handleCreateRequest($db);   // إنشاء طلب جديد من المصلي
            }
            break;

            
        case 'PUT':
            handleUpdateRequest($db);
            break;
            
        default:
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Internal server error']);
}
function handleMinistryAction($db) {
    $userRole = $_SESSION['user_role'];
    $userId = $_SESSION['user_id'];

    if ($userRole !== 'admin') {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'غير مصرح لك بهذا الإجراء']);
        return;
    }

    $requestId = $_POST['request_id'] ?? null;
    $status = $_POST['status'] ?? null;
    $notes = $_POST['ministry_notes'] ?? '';

    if (!$requestId || !in_array($status, ['approved', 'rejected'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'الحالة أو معرف الطلب غير صحيح']);
        return;
    }

    $stmt = $db->prepare("UPDATE requests SET status=?, admin_id=?, admin_notes=?, approved_at=NOW() WHERE id=?");
    $result = $stmt->execute([$status, $userId, $notes, $requestId]);

    if ($result) {
        // إرسال إشعار للمصلي
        $stmt = $db->prepare("SELECT user_id FROM requests WHERE id=?");
        $stmt->execute([$requestId]);
        $request = $stmt->fetch();

        sendNotification(
            $request['user_id'],
            'تحديث حالة الطلب',
            $status === 'approved' ? 'تم اعتماد طلبك وسيتم تعيين سائق قريباً' : 'تم رفض طلبك. يرجى المحاولة مرة أخرى',
            $status === 'approved' ? 'success' : 'warning',
            "request-details.php?id=$requestId"
        );

        echo json_encode(['success' => true, 'message' => 'تم اعتماد الطلب بنجاح']);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'فشل في اعتماد الطلب']);
    }
}

/**
 * جلب الطلبات
 */
function handleGetRequests($db) {
    $userId = $_SESSION['user_id'];
    $userRole = $_SESSION['user_role'];
    
    $status = $_GET['status'] ?? null;
    $limit = min($_GET['limit'] ?? 50, 100);
    $offset = $_GET['offset'] ?? 0;
    
    $whereClause = '1=1';
    $params = [];
    
    if ($userRole === 'prayer') {
        $whereClause .= ' AND r.user_id = ?';
        $params[] = $userId;
    } elseif ($userRole === 'driver') {
        // للسائق: جلب الطلبات المخصصة له أو المتاحة
        $whereClause .= ' AND (t.driver_id = ? OR (t.driver_id IS NULL AND r.status = "approved"))';
        $params[] = $userId;
    }
    
    if ($status) {
        $whereClause .= ' AND r.status = ?';
        $params[] = $status;
    }
    
    $query = "
        SELECT r.*, l.name as mosque_name, l.address as mosque_address,
               u.full_name as user_name, u.phone as user_phone,
               t.id as trip_id, t.status as trip_status
        FROM requests r
        LEFT JOIN locations l ON r.mosque_id = l.id
        LEFT JOIN users u ON r.user_id = u.id
        LEFT JOIN trips t ON r.id = t.request_id
        WHERE $whereClause
        ORDER BY r.created_at DESC
        LIMIT ? OFFSET ?
    ";
    
    $params[] = $limit;
    $params[] = $offset;
    
    $stmt = executeQuery($query, $params);
    $requests = $stmt->fetchAll();
    
    echo json_encode([
        'success' => true,
        'data' => $requests
    ], JSON_UNESCAPED_UNICODE);
}

/**
 * إنشاء طلب جديد
 */
function handleCreateRequest($db) {
    $userId = $_SESSION['user_id'];
    $userRole = $_SESSION['user_role'];
    
    if ($userRole !== 'prayer') {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'غير مصرح لك بإنشاء طلبات']);
        return;
    }
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    // التحقق من البيانات المطلوبة
    $requiredFields = ['pickup_address', 'mosque_id', 'trip_type', 'requested_time'];
    foreach ($requiredFields as $field) {
        if (empty($input[$field])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => "الحقل '$field' مطلوب"]);
            return;
        }
    }
    
    // التحقق من صحة المسجد
    $stmt = $db->prepare("SELECT id, name FROM locations WHERE id = ? AND type = 'mosque'");
    $stmt->execute([$input['mosque_id']]);
    $mosque = $stmt->fetch();
    
    if (!$mosque) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'المسجد غير صحيح']);
        return;
    }
    
    // التحقق من عدم وجود طلبات نشطة
    $stmt = $db->prepare("
        SELECT id FROM requests 
        WHERE user_id = ? AND status IN ('pending', 'approved', 'assigned', 'in_progress')
    ");
    $stmt->execute([$userId]);
    
    if ($stmt->fetch()) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'لديك طلب نشط بالفعل']);
        return;
    }
    
    // إنشاء الطلب
    $stmt = $db->prepare("
        INSERT INTO requests (
            user_id, pickup_address, pickup_latitude, pickup_longitude,
            mosque_id, mosque_latitude, mosque_longitude,
            trip_type, requested_time, return_time, passengers_count, special_notes
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    $result = $stmt->execute([
        $userId,
        cleanInput($input['pickup_address']),
        $input['pickup_latitude'] ?? null,
        $input['pickup_longitude'] ?? null,
        $input['mosque_id'],
        $input['mosque_latitude'] ?? null,
        $input['mosque_longitude'] ?? null,
        $input['trip_type'],
        $input['requested_time'],
        $input['return_time'] ?? null,
        $input['passengers_count'] ?? 1,
        cleanInput($input['special_notes'] ?? '')
    ]);
    
    if ($result) {
        $requestId = $db->lastInsertId();
        
        // إرسال إشعار للمسؤول
        $admins = fetchAll("SELECT id FROM users WHERE role = 'admin' AND status = 'active'");
        foreach ($admins as $admin) {
            sendNotification(
                $admin['id'],
                'طلب نقل جديد',
                'تم استلام طلب نقل جديد للمراجعة',
                'info',
                "admin-request-details.php?id=$requestId"
            );
        }
        
        echo json_encode([
            'success' => true,
            'message' => 'تم إرسال الطلب بنجاح',
            'request_id' => $requestId
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'فشل في إنشاء الطلب']);
    }
}

/**
 * تحديث حالة الطلب
 */
function handleUpdateRequest($db) {
    $userId = $_SESSION['user_id'];
    $userRole = $_SESSION['user_role'];
    
    $input = json_decode(file_get_contents('php://input'), true);
    $requestId = $input['request_id'] ?? null;
    $status = $input['status'] ?? null;
    $notes = cleanInput($input['notes'] ?? '');
    
    if (!$requestId || !$status) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'معرف الطلب والحالة مطلوبان']);
        return;
    }
    
    // التحقق من وجود الطلب
    $stmt = $db->prepare("SELECT * FROM requests WHERE id = ?");
    $stmt->execute([$requestId]);
    $request = $stmt->fetch();
    
    if (!$request) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'الطلب غير موجود']);
        return;
    }
    
    // التحقق من الصلاحية
    if ($userRole === 'admin') {
        // المسؤول يمكنه الموافقة/الرفض
        if (!in_array($status, ['approved', 'rejected'])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'حالة غير صحيحة للمسؤول']);
            return;
        }
        
        $stmt = $db->prepare("
            UPDATE requests 
            SET status = ?, admin_id = ?, admin_notes = ?, approved_at = NOW()
            WHERE id = ?
        ");
        $result = $stmt->execute([$status, $userId, $notes, $requestId]);
        
        if ($result) {
            // إرسال إشعار للمصلي
            sendNotification(
                $request['user_id'],
                'تحديث حالة الطلب',
                getStatusUpdateMessage($status),
                $status === 'approved' ? 'success' : 'warning',
                "request-details.php?id=$requestId"
            );
            
            echo json_encode(['success' => true, 'message' => 'تم تحديث حالة الطلب']);
        }
        
    } elseif ($userRole === 'driver') {
        // السائق يمكنه قبول/رفض الطلبات المخصصة له
        $stmt = $db->prepare("
            SELECT t.id as trip_id 
            FROM trips t 
            WHERE t.request_id = ? AND t.driver_id = ? AND t.status = 'assigned'
        ");
        $stmt->execute([$requestId, $userId]);
        $trip = $stmt->fetch();
        
        if (!$trip) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'غير مصرح لك بتحديث هذا الطلب']);
            return;
        }
        
        if ($status === 'accepted') {
            $stmt = $db->prepare("
                UPDATE trips 
                SET status = 'accepted', start_time = NOW()
                WHERE id = ?
            ");
            $result = $stmt->execute([$trip['trip_id']]);
            
            if ($result) {
                // تحديث حالة الطلب
                $stmt = $db->prepare("UPDATE requests SET status = 'assigned' WHERE id = ?");
                $stmt->execute([$requestId]);
                
                // إرسال إشعار للمصلي
                sendNotification(
                    $request['user_id'],
                    'تم قبول طلبك',
                    'السائق بدأ في التحضير للرحلة',
                    'success'
                );
                
                echo json_encode(['success' => true, 'message' => 'تم قبول الطلب']);
            }
        } elseif ($status === 'rejected') {
            $stmt = $db->prepare("
                UPDATE trips 
                SET status = 'cancelled', driver_notes = ?
                WHERE id = ?
            ");
            $result = $stmt->execute([$notes, $trip['trip_id']]);
            
            if ($result) {
                // إعادة تعيين الطلب
                $stmt = $db->prepare("UPDATE requests SET status = 'approved', admin_notes = NULL WHERE id = ?");
                $stmt->execute([$requestId]);
                
                // إرسال إشعار للمصلي
                sendNotification(
                    $request['user_id'],
                    'تم رفض الطلب',
                    'السائق رفض الطلب. سيتم البحث عن سائق آخر',
                    'warning'
                );
                
                echo json_encode(['success' => true, 'message' => 'تم رفض الطلب']);
            }
        }
    } else {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'غير مصرح لك بتحديث الطلبات']);
        return;
    }
    
    if (!isset($result) || !$result) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'فشل في تحديث الطلب']);
    }
}

/**
 * رسائل تحديث الحالة
 */
function getStatusUpdateMessage($status) {
    $messages = [
        'approved' => 'تم قبول طلبك وسيتم تعيين سائق قريباً',
        'rejected' => 'نعتذر، تم رفض طلبك. يرجى المحاولة مرة أخرى'
    ];
    return $messages[$status] ?? 'تم تحديث حالة طلبك';
}
?>