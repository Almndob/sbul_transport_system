<?php
/**
 * API تتبع المواقع (GPS Tracking) - نظام سُبل
 */
// دعم CORS Preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type');
    exit;
}

session_start();
header('Content-Type: application/json; charset=utf-8');
// header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Origin: http://localhost:80'); // رابط الصفحة
header('Access-Control-Allow-Credentials: true');

// header('Access-Control-Allow-Methods: GET, POST');
// header('Access-Control-Allow-Headers: Content-Type');

require_once '../includes/database.php';
require_once '../includes/auth.php';

try {
    $method = $_SERVER['REQUEST_METHOD'];
    $db = getDatabaseConnection();
    
    // التحقق من تسجيل الدخول
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'يجب تسجيل الدخول']);
        return;
    }
    
  switch ($method) {
    case 'GET':
        handleGetTracking($db);
        break;

    case 'POST':
        $input = json_decode(file_get_contents('php://input'), true);
        $action = $input['action'] ?? null;

        if (!$action) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Action غير محدد']);
            exit;
        }

        switch ($action) {
            case 'updateLocation':
                handleUpdateLocation($db);
                break;
            case 'startTrip':
                handleCreateTrip($db);
                break;
            case 'updateTripStatus':
                handleUpdateTripStatus($db);
                break;
            default:
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Action غير معروف']);
                exit;
        }
        break;

    default:
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
        break;
}
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Internal server error']);
}

/**
 * جلب بيانات التتبع
 */
function handleGetTracking($db) {
    $userId = $_SESSION['user_id'];
    $userRole = $_SESSION['user_role'];
    
    $tripId = $_GET['trip_id'] ?? null;
    $userType = $_GET['user_type'] ?? null; // 'driver' or 'prayer'
    
    if (!$tripId || !$userType) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'معرف الرحلة ونوع المستخدم مطلوبان']);
        return;
    }
    
    // التحقق من الصلاحية
    if ($userRole === 'driver') {
        $stmt = $db->prepare("
            SELECT id FROM trips WHERE id = ? AND driver_id = ?
        ");
        $stmt->execute([$tripId, $userId]);
    } elseif ($userRole === 'prayer') {
        $stmt = $db->prepare("
            SELECT t.id FROM trips t
            JOIN requests r ON t.request_id = r.id
            WHERE t.id = ? AND r.user_id = ?
        ");
        $stmt->execute([$tripId, $userId]);
    } elseif ($userRole === 'admin') {
        $stmt = $db->prepare("SELECT id FROM trips WHERE id = ?");
        $stmt->execute([$tripId]);
    } else {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'غير مصرح لك']);
        return;
    }
    
    if (!$stmt->fetch()) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'الرحلة غير موجودة']);
        return;
    }
    
    // جلب آخر موقع
    $stmt = $db->prepare("
        SELECT latitude, longitude, speed, accuracy, timestamp
        FROM location_tracking 
        WHERE trip_id = ? AND user_type = ?
        ORDER BY timestamp DESC 
        LIMIT 1
    ");
    $stmt->execute([$tripId, $userType]);
    $location = $stmt->fetch();
    
    // جلب تاريخ التتبع
    $stmt = $db->prepare("
        SELECT latitude, longitude, timestamp
        FROM location_tracking 
        WHERE trip_id = ? AND user_type = ?
        AND timestamp >= DATE_SUB(NOW(), INTERVAL 2 HOUR)
        ORDER BY timestamp ASC
        LIMIT 50
    ");
    $stmt->execute([$tripId, $userType]);
    $history = $stmt->fetchAll();
    
    echo json_encode([
        'success' => true,
        'data' => [
            'current_location' => $location,
            'history' => $history
        ]
    ], JSON_UNESCAPED_UNICODE);
}

/**
 * تحديث الموقع
 */
// function handleUpdateLocation($db) {
//     $userId = $_SESSION['user_id'];
//     $userRole = $_SESSION['user_role'];
    
//     // فقط السائقين يمكنهم تحديث موقعهم
//     if ($userRole !== 'driver') {
//         http_response_code(403);
//         echo json_encode(['success' => false, 'message' => 'غير مصرح لك بتحديث الموقع']);
//         return;
//     }
    
//     $input = json_decode(file_get_contents('php://input'), true);
    
//     // التحقق من البيانات المطلوبة
//     $requiredFields = ['lat', 'lng'];
//     foreach ($requiredFields as $field) {
//         if (!isset($input[$field]) || !is_numeric($input[$field])) {
//             http_response_code(400);
//             echo json_encode(['success' => false, 'message' => "الإحداثيات مطلوبة"]);
//             return;
//         }
//     }
    
//     $tripId = $input['trip_id'] ?? null;
//     $speed = $input['speed'] ?? 0;
//     $accuracy = $input['accuracy'] ?? 0;
    
//     // إذا لم يتم تحديد trip_id، ابحث عن رحلة نشطة للسائق
//     if (!$tripId) {
//         $stmt = $db->prepare("
//             SELECT id FROM trips 
//             WHERE driver_id = ? AND status IN ('accepted', 'in_progress')
//             ORDER BY start_time DESC 
//             LIMIT 1
//         ");
//         $stmt->execute([$userId]);
//         $trip = $stmt->fetch();
        
//         if (!$trip) {
//             http_response_code(400);
//             echo json_encode(['success' => false, 'message' => 'لا توجد رحلة نشطة']);
//             return;
//         }
        
//         $tripId = $trip['id'];
//     } else {
//         // التحقق من أن السائق owns هذه الرحلة
//         $stmt = $db->prepare("
//             SELECT id FROM trips 
//             WHERE id = ? AND driver_id = ?
//         ");
//         $stmt->execute([$tripId, $userId]);
        
//         if (!$stmt->fetch()) {
//             http_response_code(403);
//             echo json_encode(['success' => false, 'message' => 'غير مصرح لك بتحديث هذه الرحلة']);
//             return;
//         }
//     }
    
//     // حفظ الموقع
//     $stmt = $db->prepare("
//         INSERT INTO location_tracking (
//             trip_id, user_id, user_type, latitude, longitude, speed, accuracy
//         ) VALUES (?, ?, 'driver', ?, ?, ?, ?)
//     ");
    
//     $result = $stmt->execute([
//         $tripId,
//         $userId,
//         $input['lat'],
//         $input['lng'],
//         $speed,
//         $accuracy
//     ]);
    
//     if ($result) {
//         // تحديث موقع السائق في جدول الرحلة
//         $stmt = $db->prepare("
//             UPDATE trips 
//             SET driver_location_lat = ?, driver_location_lng = ?
//             WHERE id = ?
//         ");
//         $stmt->execute([$input['lat'], $input['lng'], $tripId]);
        
//         // تحديث حالة الرحلة إلى "في التنفيذ" إذا بدأت
//         $stmt = $db->prepare("
//             UPDATE trips 
//             SET status = 'in_progress', pickup_time = NOW()
//             WHERE id = ? AND status = 'accepted'
//         ");
//         $stmt->execute([$tripId]);
        
//         echo json_encode([
//             'success' => true,
//             'message' => 'تم تحديث الموقع',
//             'trip_id' => $tripId
//         ]);
//     } else {
//         http_response_code(500);
//         echo json_encode(['success' => false, 'message' => 'فشل في تحديث الموقع']);
//     }
// }
function handleUpdateLocation($db) {
    $userId = $_SESSION['user_id'];
    $userRole = $_SESSION['user_role'];

    // فقط السائقين يمكنهم تحديث موقعهم
    if ($userRole !== 'driver') {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'غير مصرح لك بتحديث الموقع']);
        return;
    }

    // قراءة البيانات من JSON
    $input = json_decode(file_get_contents('php://input'), true);

    if (!$input) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'البيانات غير صالحة']);
        return;
    }

    // التحقق من الإحداثيات
    if (!isset($input['lat']) || !isset($input['lng'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'الإحداثيات مطلوبة']);
        return;
    }

    $lat = floatval($input['lat']);
    $lng = floatval($input['lng']);
    $tripId = $input['trip_id'] ?? null;
    $speed = isset($input['speed']) ? floatval($input['speed']) : 0;
    $accuracy = isset($input['accuracy']) ? floatval($input['accuracy']) : 0;

    // إذا لم يتم توفير trip_id، ابحث عن رحلة نشطة للسائق
    if (!$tripId) {
        $stmt = $db->prepare("
            SELECT id FROM trips 
            WHERE driver_id = ? AND status IN ('accepted', 'in_progress')
            ORDER BY created_at DESC 
            LIMIT 1
        ");
        $stmt->execute([$userId]);
        $activeTrip = $stmt->fetch();
        
        if ($activeTrip) {
            $tripId = $activeTrip['id'];
        } else {
            // لا توجد رحلة نشطة، نرجع نجاح بدون حفظ لتجنب الأخطاء
            echo json_encode(['success' => true, 'message' => 'لا توجد رحلة نشطة', 'trip_id' => null]);
            return;
        }
    } else {
        // تحقق من ملكية السائق للرحلة
        $stmt = $db->prepare("SELECT id FROM trips WHERE id = ? AND driver_id = ?");
        $stmt->execute([$tripId, $userId]);

        if (!$stmt->fetch()) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'غير مصرح لك بتحديث هذه الرحلة']);
            return;
        }
    }

    // إدخال الموقع
    $stmt = $db->prepare("
        INSERT INTO location_tracking (trip_id, user_id, user_type, latitude, longitude, speed, accuracy)
        VALUES (?, ?, 'driver', ?, ?, ?, ?)
    ");

    $result = $stmt->execute([$tripId, $userId, $lat, $lng, $speed, $accuracy]);

    if ($result) {
        echo json_encode(['success' => true, 'message' => 'تم تحديث الموقع', 'trip_id' => $tripId]);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'فشل في تحديث الموقع']);
    }
}

/**
 * إنشاء رحلة جديدة (للمسؤولين)
 */
function handleCreateTrip($db) {
    $userId = $_SESSION['user_id'];
    $userRole = $_SESSION['user_role'];
    
    if ($userRole !== 'admin') {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'غير مصرح لك']);
        return;
    }
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    $requestId = $input['request_id'] ?? null;
    $driverId = $input['driver_id'] ?? null;
    
    if (!$requestId || !$driverId) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'معرف الطلب والسائق مطلوبان']);
        return;
    }
    
    // التحقق من الطلب
    $stmt = $db->prepare("SELECT id FROM requests WHERE id = ? AND status = 'approved'");
    $stmt->execute([$requestId]);
    
    if (!$stmt->fetch()) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'الطلب غير صحيح أو غير مقبول']);
        return;
    }
    
    // التحقق من السائق
    $stmt = $db->prepare("SELECT id FROM users WHERE id = ? AND role = 'driver' AND status = 'active'");
    $stmt->execute([$driverId]);
    
    if (!$stmt->fetch()) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'السائق غير صحيح أو غير نشط']);
        return;
    }
    
    // إنشاء الرحلة
    $stmt = $db->prepare("
        INSERT INTO trips (request_id, driver_id, status)
        VALUES (?, ?, 'assigned')
    ");
    
    $result = $stmt->execute([$requestId, $driverId]);
    
    if ($result) {
        $tripId = $db->lastInsertId();
        
        // تحديث حالة الطلب
        $stmt = $db->prepare("UPDATE requests SET status = 'assigned' WHERE id = ?");
        $stmt->execute([$requestId]);
        
        // إرسال إشعار للسائق
        sendNotification(
            $driverId,
            'رحلة جديدة',
            'تم تعيين رحلة جديدة لك',
            'info',
            "trip-details.php?id=$tripId"
        );
        
        echo json_encode([
            'success' => true,
            'message' => 'تم إنشاء الرحلة بنجاح',
            'trip_id' => $tripId
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'فشل في إنشاء الرحلة']);
    }
}

/**
 * تحديث حالة الرحلة
 */
error_log('DEBUG input: ' . file_get_contents('php://input'));

function handleUpdateTripStatus($db) {
    $userId = $_SESSION['user_id'];
    $userRole = $_SESSION['user_role'];
    
    $input = json_decode(file_get_contents('php://input'), true);
    $tripId = $input['trip_id'] ?? null;
    $status = $input['status'] ?? null;
    
    if (!$tripId || !$status) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'معرف الرحلة والحالة مطلوبان']);
        return;
    }
    
    // التحقق من الرحلة
    $stmt = $db->prepare("
        SELECT t.*, r.user_id as prayer_id
        FROM trips t
        JOIN requests r ON t.request_id = r.id
        WHERE t.id = ?
    ");
    $stmt->execute([$tripId]);
    $trip = $stmt->fetch();
    
    if (!$trip) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'الرحلة غير موجودة']);
        return;
    }
    
    // التحقق من الصلاحية
    $canUpdate = false;
    
    if ($userRole === 'driver' && $trip['driver_id'] == $userId) {
        $canUpdate = true;
    } elseif ($userRole === 'admin') {
        $canUpdate = true;
    }
    
    if (!$canUpdate) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'غير مصرح لك بتحديث هذه الرحلة']);
        return;
    }
    
    // تحديث الحالة
    $updateFields = [];
    $params = [];
    
    if ($status === 'completed') {
        $updateFields[] = 'status = ?';
        $updateFields[] = 'completed_time = NOW()';
        $params[] = $status;
    } else {
        $updateFields[] = 'status = ?';
        $params[] = $status;
    }
    
    $params[] = $tripId;
    
    $stmt = $db->prepare("
        UPDATE trips 
        SET " . implode(', ', $updateFields) . "
        WHERE id = ?
    ");
    
    $result = $stmt->execute($params);
    
    if ($result) {
        // تحديث حالة الطلب إذا تمت الرحلة
        if ($status === 'completed') {
            $stmt = $db->prepare("UPDATE requests SET status = 'completed' WHERE id = ?");
            $stmt->execute([$trip['request_id']]);
        }
        
        // إرسال إشعار للمصلي
        if ($status === 'completed') {
            sendNotification(
                $trip['prayer_id'],
                'تم إكمال الرحلة',
                'تم إكمال رحلة النقل بنجاح. شكراً لاستخدام خدمة سُبل',
                'success'
            );
        }
        
        echo json_encode([
            'success' => true,
            'message' => 'تم تحديث حالة الرحلة'
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'فشل في تحديث الرحلة']);
    }
}
?>