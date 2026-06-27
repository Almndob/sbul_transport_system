<?php
/**
 * API endpoint for user data operations
 * Handles user profile data, authentication status, and user preferences
 */
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../includes/database.php';
require_once '../includes/auth.php';

try {
    // Check if user is authenticated
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'message' => 'المستخدم غير مصادق عليه',
            'data' => null
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }

    $user_id = $_SESSION['user_id'];
    
    switch ($_SERVER['REQUEST_METHOD']) {
        case 'GET':
            // Get current user data
            $db = getDatabaseConnection();
    $stmt = $db->prepare("
                SELECT 
                    u.id, 
                    u.username, 
                    u.email, 
                    u.full_name, 
                    u.phone, 
                    u.role, 
                    u.status,
                    u.created_at,
                    u.last_login,
                    u.profile_image,
                    CASE 
                        WHEN u.role = 'driver' THEN 
                            (SELECT COUNT(*) FROM trips t WHERE t.driver_id = u.id AND t.status = 'completed')
                        ELSE 0 
                    END as completed_trips,
                    CASE 
                        WHEN u.role = 'driver' THEN 
                            (SELECT COUNT(*) FROM trips t WHERE t.driver_id = u.id AND t.status = 'in_progress')
                        ELSE 0 
                    END as active_trips
                FROM users u 
                WHERE u.id = ? AND u.status = 'active'
            ");
            
            $stmt->execute([$user_id]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$user) {
                http_response_code(404);
                echo json_encode([
                    'success' => false,
                    'message' => 'المستخدم غير موجود',
                    'data' => null
                ], JSON_UNESCAPED_UNICODE);
                exit();
            }
            
            // Update last activity
            $updateStmt = $db->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
            $updateStmt->execute([$user_id]);
            
            // Get additional statistics based on role
            $stats = [];
            
         if ($user['role'] === 'prayer') {
    $statsStmt = $db->prepare("
        SELECT 
            COUNT(*) as total_requests,
            COALESCE(SUM(CASE WHEN r.status = 'completed' THEN 1 ELSE 0 END), 0) as completed_requests,
            COALESCE(SUM(CASE WHEN r.status = 'in_progress' THEN 1 ELSE 0 END), 0) as active_requests
        FROM requests r 
        WHERE r.user_id = ?
    ");
    $statsStmt->execute([$user_id]);
    $stats = $statsStmt->fetch(PDO::FETCH_ASSOC);

    // تحويل النصوص إلى أرقام صحيحة
    $stats['total_requests'] = (int)$stats['total_requests'];
    $stats['completed_requests'] = (int)$stats['completed_requests'];
    $stats['active_requests'] = (int)$stats['active_requests'];

} elseif ($user['role'] === 'driver') {
    $statsStmt = $db->prepare("
        SELECT 
            COUNT(*) as total_trips,
            COALESCE(SUM(CASE WHEN t.status = 'completed' THEN 1 ELSE 0 END), 0) as completed_trips,
            COALESCE(SUM(CASE WHEN t.status = 'in_progress' THEN 1 ELSE 0 END), 0) as active_trips,
            AVG(CASE WHEN t.driver_rating IS NOT NULL THEN t.driver_rating ELSE NULL END) as average_rating,
            COALESCE(SUM(CASE WHEN t.fare IS NOT NULL THEN t.fare ELSE 0 END), 0) as total_earnings
        FROM trips t 
        WHERE t.driver_id = ?
    ");
    $statsStmt->execute([$user_id]);
    $stats = $statsStmt->fetch(PDO::FETCH_ASSOC);

    // تحويل الحقول الرقمية إلى أرقام صحيحة أو عشرية
    $stats['total_trips'] = (int)$stats['total_trips'];
    $stats['completed_trips'] = (int)$stats['completed_trips'];
    $stats['active_trips'] = (int)$stats['active_trips'];
    $stats['average_rating'] = $stats['average_rating'] !== null ? (float)$stats['average_rating'] : 0;
    $stats['total_earnings'] = (float)$stats['total_earnings'];
}

            
            // Prepare response data
            $responseData = array_merge($user, $stats);
            
            echo json_encode([
                'success' => true,
                'message' => 'تم تحميل بيانات المستخدم بنجاح',
                'data' => $responseData
            ], JSON_UNESCAPED_UNICODE);
            break;
            
        case 'POST':
            // Update user profile
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($input['action'])) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => 'نوع العملية مطلوب',
                    'data' => null
                ], JSON_UNESCAPED_UNICODE);
                exit();
            }
            
            switch ($input['action']) {
                case 'update_profile':
                    // Validate required fields
                    $required_fields = ['full_name', 'email', 'phone'];
                    foreach ($required_fields as $field) {
                        if (!isset($input[$field]) || empty(trim($input[$field]))) {
                            http_response_code(400);
                            echo json_encode([
                                'success' => false,
                                'message' => "حقل {$field} مطلوب",
                                'data' => null
                            ], JSON_UNESCAPED_UNICODE);
                            exit();
                        }
                    }
                    
                    // Check if email is unique (excluding current user)
                    $emailCheck = $db->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
                    $emailCheck->execute([$input['email'], $user_id]);
                    if ($emailCheck->fetch()) {
                        http_response_code(400);
                        echo json_encode([
                            'success' => false,
                            'message' => 'البريد الإلكتروني مستخدم بالفعل',
                            'data' => null
                        ], JSON_UNESCAPED_UNICODE);
                        exit();
                    }
                    
                    // Update user profile
                    $updateStmt = $db->prepare("
                        UPDATE users 
                        SET full_name = ?, email = ?, phone = ?, updated_at = NOW() 
                        WHERE id = ?
                    ");
                    
                    $result = $updateStmt->execute([
                        $input['full_name'],
                        $input['email'],
                        $input['phone'],
                        $user_id
                    ]);
                    
                    if ($result) {
                        echo json_encode([
                            'success' => true,
                            'message' => 'تم تحديث الملف الشخصي بنجاح',
                            'data' => null
                        ], JSON_UNESCAPED_UNICODE);
                    } else {
                        http_response_code(500);
                        echo json_encode([
                            'success' => false,
                            'message' => 'خطأ في تحديث البيانات',
                            'data' => null
                        ], JSON_UNESCAPED_UNICODE);
                    }
                    break;
                    
                case 'change_password':
                    // Validate password fields
                    if (!isset($input['current_password']) || !isset($input['new_password'])) {
                        http_response_code(400);
                        echo json_encode([
                            'success' => false,
                            'message' => 'كلمات المرور مطلوبة',
                            'data' => null
                        ], JSON_UNESCAPED_UNICODE);
                        exit();
                    }
                    
                    if (strlen($input['new_password']) < 6) {
                        http_response_code(400);
                        echo json_encode([
                            'success' => false,
                            'message' => 'كلمة المرور الجديدة يجب أن تكون 6 أحرف على الأقل',
                            'data' => null
                        ], JSON_UNESCAPED_UNICODE);
                        exit();
                    }
                    
                    // Verify current password
                    $passwordCheck = $db->prepare("SELECT password FROM users WHERE id = ?");
                    $passwordCheck->execute([$user_id]);
                    $userData = $passwordCheck->fetch(PDO::FETCH_ASSOC);
                    
                    if (!password_verify($input['current_password'], $userData['password'])) {
                        http_response_code(400);
                        echo json_encode([
                            'success' => false,
                            'message' => 'كلمة المرور الحالية غير صحيحة',
                            'data' => null
                        ], JSON_UNESCAPED_UNICODE);
                        exit();
                    }
                    
                    // Update password
                    $newPasswordHash = password_hash($input['new_password'], PASSWORD_DEFAULT);
                    $updateStmt = $db->prepare("
                        UPDATE users 
                        SET password = ?, updated_at = NOW() 
                        WHERE id = ?
                    ");
                    
                    $result = $updateStmt->execute([$newPasswordHash, $user_id]);
                    
                    if ($result) {
                        echo json_encode([
                            'success' => true,
                            'message' => 'تم تغيير كلمة المرور بنجاح',
                            'data' => null
                        ], JSON_UNESCAPED_UNICODE);
                    } else {
                        http_response_code(500);
                        echo json_encode([
                            'success' => false,
                            'message' => 'خطأ في تغيير كلمة المرور',
                            'data' => null
                        ], JSON_UNESCAPED_UNICODE);
                    }
                    break;
                    
                default:
                    http_response_code(400);
                    echo json_encode([
                        'success' => false,
                        'message' => 'عملية غير مدعومة',
                        'data' => null
                    ], JSON_UNESCAPED_UNICODE);
            }
            break;
            
        default:
            http_response_code(405);
            echo json_encode([
                'success' => false,
                'message' => 'طريقة الطلب غير مدعومة',
                'data' => null
            ], JSON_UNESCAPED_UNICODE);
    }
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'خطأ في قاعدة البيانات',
        'error' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'خطأ عام',
        'error' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
?>