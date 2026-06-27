<?php
require_once '../includes/database.php';
require_once '../includes/auth.php';
session_start();
// التحقق من تسجيل الدخول
requireLogin();

// إعداد رؤوس الاستجابة
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// معالجة طلبات OPTIONS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

$method = $_SERVER['REQUEST_METHOD'];
$currentUser = getCurrentUser();

try {
    $db = getDatabaseConnection();
    
    if ($method === 'POST') {
        $trip_id = intval($_POST['trip_id'] ?? 0);
        $rating = intval($_POST['rating'] ?? 0);
        $comment = trim($_POST['comment'] ?? '');
        
        // التحقق من صحة البيانات
        if (empty($trip_id) || $rating < 1 || $rating > 5) {
            echo json_encode([
                'success' => false,
                'message' => 'بيانات غير صحيحة'
            ]);
            exit;
        }
        
        // التحقق من أن الرحلة مكتملة وتعود للمستخدم الحالي
        $stmt = $db->prepare("
            SELECT id, driver_id FROM requests 
            WHERE id = ? AND user_id = ? AND status = 'completed'
        ");
        $stmt->execute([$trip_id, $currentUser['id']]);
        $trip_data = $stmt->fetch();
        
        if (!$trip_data) {
            echo json_encode([
                'success' => false,
                'message' => 'لا يمكن تقييم هذه الرحلة'
            ]);
            exit;
        }
        
        // التحقق من عدم وجود تقييم سابق
        $stmt = $db->prepare("
            SELECT id FROM trip_ratings 
            WHERE trip_id = ? AND user_id = ?
        ");
        $stmt->execute([$trip_id, $currentUser['id']]);
        
        if ($stmt->fetch()) {
            echo json_encode([
                'success' => false,
                'message' => 'تم تقييم هذه الرحلة مسبقاً'
            ]);
            exit;
        }
        
        // حفظ التقييم
        $stmt = $db->prepare("
            INSERT INTO trip_ratings (trip_id, user_id, rating, comment, created_at) 
            VALUES (?, ?, ?, ?, NOW())
        ");
        $stmt->execute([
            $trip_id,
            $currentUser['id'],
            $rating,
            $comment
        ]);
        
        // تحديث متوسط تقييم السائق إذا كان موجود
        if (!empty($trip_data['driver_id'])) {
            $stmt = $db->prepare("
                UPDATE users 
                SET driver_rating = (
                    SELECT AVG(rating) 
                    FROM trip_ratings tr
                    LEFT JOIN requests r ON tr.trip_id = r.id
                    WHERE r.driver_id = ?
                ),
                total_ratings = (
                    SELECT COUNT(*) 
                    FROM trip_ratings tr
                    LEFT JOIN requests r ON tr.trip_id = r.id
                    WHERE r.driver_id = ?
                )
                WHERE id = ?
            ");
            $stmt->execute([
                $trip_data['driver_id'],
                $trip_data['driver_id'],
                $trip_data['driver_id']
            ]);
        }
        
        echo json_encode([
            'success' => true,
            'message' => 'تم حفظ التقييم بنجاح'
        ]);
        
    } elseif ($method === 'GET') {
        $action = $_GET['action'] ?? '';
        
        switch ($action) {
            case 'get_driver_ratings':
                $driver_id = intval($_GET['driver_id'] ?? 0);
                
                if (empty($driver_id)) {
                    echo json_encode([
                        'success' => false,
                        'message' => 'معرف السائق مطلوب'
                    ]);
                    exit;
                }
                
                $stmt = $db->prepare("
                    SELECT tr.*, u.full_name as user_name
                    FROM trip_ratings tr
                    LEFT JOIN users u ON tr.user_id = u.id
                    LEFT JOIN requests r ON tr.trip_id = r.id
                    WHERE r.driver_id = ?
                    ORDER BY tr.created_at DESC
                ");
                $stmt->execute([$driver_id]);
                $ratings = $stmt->fetchAll();
                
                // حساب المتوسط
                $stmt = $db->prepare("
                    SELECT AVG(tr.rating) as avg_rating, COUNT(*) as total_ratings
                    FROM trip_ratings tr
                    LEFT JOIN requests r ON tr.trip_id = r.id
                    WHERE r.driver_id = ?
                ");
                $stmt->execute([$driver_id]);
                $stats = $stmt->fetch();
                
                echo json_encode([
                    'success' => true,
                    'ratings' => $ratings,
                    'stats' => [
                        'average' => round($stats['avg_rating'] ?? 0, 2),
                        'total' => $stats['total_ratings'] ?? 0
                    ]
                ]);
                break;
                
            case 'get_request_rating':
                $trip_id = intval($_GET['trip_id'] ?? 0);
                
                if (empty($trip_id)) {
                    echo json_encode([
                        'success' => false,
                        'message' => 'معرف الرحلة مطلوب'
                    ]);
                    exit;
                }
                
                $stmt = $db->prepare("
                    SELECT tr.*, u.full_name as user_name
                    FROM trip_ratings tr
                    LEFT JOIN users u ON tr.user_id = u.id
                    WHERE tr.trip_id = ?
                ");
                $stmt->execute([$trip_id]);
                $rating = $stmt->fetch();
                
                echo json_encode([
                    'success' => true,
                    'rating' => $rating
                ]);
                break;
                
            case 'get_user_ratings':
                // تقييمات المستخدم (إذا كان مصلياً)
                $stmt = $db->prepare("
                    SELECT tr.*, u.full_name as driver_name, req.pickup_address
                    FROM trip_ratings tr
                    LEFT JOIN requests req ON tr.trip_id = req.id
                    LEFT JOIN users u ON req.driver_id = u.id
                    WHERE tr.user_id = ?
                    ORDER BY tr.created_at DESC
                ");
                $stmt->execute([$currentUser['id']]);
                $ratings = $stmt->fetchAll();
                
                echo json_encode([
                    'success' => true,
                    'ratings' => $ratings
                ]);
                break;
                
            default:
                echo json_encode([
                    'success' => false,
                    'message' => 'إجراء غير معروف'
                ]);
        }
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'خطأ في الخادم: ' . $e->getMessage()
    ]);
}
?>
