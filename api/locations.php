<?php
/**
 * API المواقع (المساجد والمناطق) - نظام سُبل
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../includes/database.php';

try {
    $method = $_SERVER['REQUEST_METHOD'];
    $db = getDatabaseConnection();
    
    switch ($method) {
        case 'GET':
            handleGetLocations($db);
            break;
            
        case 'POST':
            handleCreateLocation($db);
            break;
            
        default:
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Internal server error']);
}

/**
 * جلب المواقع
 */
function handleGetLocations($db) {
    $action = $_GET['action'] ?? null;
    $type = $_GET['type'] ?? null;
    $search = $_GET['search'] ?? null;
    
    $whereClause = '1=1';
    $params = [];
    
    // إذا كان الطلب getMosques، جلب المساجد فقط
    if ($action === 'getMosques') {
        $whereClause .= ' AND type = ?';
        $params[] = 'mosque';
    } elseif ($type) {
        $whereClause .= ' AND type = ?';
        $params[] = $type;
    }
    
    if ($search) {
        $whereClause .= ' AND name LIKE ?';
        $params[] = "%$search%";
    }
    
    $query = "SELECT id, name, address, latitude as lat, longitude as lng, type FROM locations WHERE $whereClause ORDER BY type, name";
    $stmt = executeQuery($query, $params);
    $locations = $stmt->fetchAll();
    
    // إذا كان الطلب getMosques، إرجاع المصفوفة مباشرة
    if ($action === 'getMosques') {
        echo json_encode($locations, JSON_UNESCAPED_UNICODE);
    } else {
        echo json_encode([
            'success' => true,
            'data' => $locations
        ], JSON_UNESCAPED_UNICODE);
    }
}

/**
 * إنشاء موقع جديد
 */
function handleCreateLocation($db) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    // التحقق من البيانات
    if (empty($input['name']) || empty($input['type'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'البيانات المطلوبة مفقودة']);
        return;
    }
    
    $stmt = $db->prepare("
        INSERT INTO locations (name, type, address, latitude, longitude, capacity) 
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    
    $result = $stmt->execute([
        cleanInput($input['name']),
        $input['type'],
        cleanInput($input['address'] ?? ''),
        $input['latitude'] ?? null,
        $input['longitude'] ?? null,
        $input['capacity'] ?? null
    ]);
    
    if ($result) {
        echo json_encode([
            'success' => true,
            'message' => 'تم إضافة الموقع بنجاح',
            'id' => $db->lastInsertId()
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'فشل في إضافة الموقع']);
    }
}
?>