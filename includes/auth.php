<?php
/**
 * نظام إدارة الجلسات والمصادقة لنظام سُبل
 */

require_once __DIR__ . '/../config/config.php';

/**
 * بدء الجلسة
 */
function startSession() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

/**
 * تسجيل الدخول
 * @param string $username
 * @param string $password
 * @return array
 */
function loginUser($username, $password) {
    $db = getDatabaseConnection();
    
    // البحث عن المستخدم
    $stmt = $db->prepare("SELECT * FROM users WHERE (username = ? OR email = ?) AND status = 'active'");
    $stmt->execute([$username, $username]);
    $user = $stmt->fetch();
    
    if (!$user || !password_verify($password, $user['password'])) {
        return [
            'success' => false,
            'message' => 'اسم المستخدم أو كلمة المرور غير صحيحة'
        ];
    }
    
    // تحديث آخر دخول
    $updateStmt = $db->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
    $updateStmt->execute([$user['id']]);
    
    // حفظ بيانات الجلسة
    startSession();
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['login_time'] = time();
    
    // تسجيل النشاط
    logActivity($user['id'], 'login', 'تسجيل دخول');
    
    return [
        'success' => true,
        'user' => [
            'id' => $user['id'],
            'username' => $user['username'],
            'full_name' => $user['full_name'],
            'role' => $user['role'],
            'email' => $user['email']
        ]
    ];
}

/**
 * تسجيل الخروج
 */
function logoutUser() {
    if (isset($_SESSION['user_id'])) {
        logActivity($_SESSION['user_id'], 'logout', 'تسجيل خروج');
    }
    
    startSession();
    session_destroy();
    session_start();
    
    // إعادة توجيه للصفحة الرئيسية
    header('Location: index.php');
    exit();
}

/**
 * التحقق من وجود المستخدم مسجل
 * @param string $requiredRole
 * @return bool
 */
function requireLogin($requiredRole = null) {
    startSession();
    
    if (!isset($_SESSION['user_id'])) {
        header('Location: ../login.php');
        exit();
    }
    
    // التحقق من انتهاء صلاحية الجلسة
    if (isset($_SESSION['login_time']) && (time() - $_SESSION['login_time'] > SESSION_TIMEOUT)) {
        logoutUser();
    }
    
    // التحقق من الصلاحية
    if ($requiredRole && $_SESSION['user_role'] !== $requiredRole) {
        header('Location: ../dashboard.php?role=' . $_SESSION['user_role']);
        exit();
    }
    
    return true;
}

/**
 * الحصول على بيانات المستخدم الحالي
 * @return array|null
 */
function getCurrentUser() {
    if (!isset($_SESSION['user_id'])) {
        return null;
    }
    
    return [
        'id' => $_SESSION['user_id'],
        'username' => $_SESSION['username'],
        'full_name' => $_SESSION['full_name'],
        'role' => $_SESSION['user_role'],
        'email' => $_SESSION['email']
    ];
}

/**
 * التحقق من صلاحية المستخدم
 * @param string $role
 * @return bool
 */
function hasRole($role) {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === $role;
}

/**
 * التحقق من كون المستخدم مسؤول
 * @return bool
 */
function isAdmin() {
    return hasRole('admin');
}

/**
 * التحقق من كون المستخدم سائق
 * @return bool
 */
function isDriver() {
    return hasRole('driver');
}

/**
 * التحقق من كون المستخدم مصلي
 * @return bool
 */
function isPrayer() {
    return hasRole('prayer');
}

/**
 * إنشاء حساب جديد
 * @param array $userData
 * @return array
 */
function registerUser($userData) {
    $requiredFields = ['username', 'email', 'password', 'full_name', 'role'];
    
    // التحقق من الحقول المطلوبة
    foreach ($requiredFields as $field) {
        if (empty($userData[$field])) {
            return [
                'success' => false,
                'message' => "الحقل '$field' مطلوب"
            ];
        }
    }
    
    // التحقق من كلمة المرور
    if (strlen($userData['password']) < PASSWORD_MIN_LENGTH) {
        return [
            'success' => false,
            'message' => 'كلمة المرور يجب أن تكون أكثر من ' . PASSWORD_MIN_LENGTH . ' أحرف'
        ];
    }
    
    // التحقق من البريد الإلكتروني
    if (!validateEmail($userData['email'])) {
        return [
            'success' => false,
            'message' => 'البريد الإلكتروني غير صحيح'
        ];
    }
    
    // التحقق من عدم تكرار اسم المستخدم
    $db = getDatabaseConnection();
    $checkStmt = $db->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
    $checkStmt->execute([$userData['username'], $userData['email']]);
    
    if ($checkStmt->fetch()) {
        return [
            'success' => false,
            'message' => 'اسم المستخدم أو البريد الإلكتروني مستخدم مسبقاً'
        ];
    }
    
    // إنشاء الحساب
    $hashedPassword = password_hash($userData['password'], PASSWORD_DEFAULT);
    
    $insertStmt = $db->prepare("
        INSERT INTO users (username, email, password, full_name, role, phone, address, status) 
        VALUES (?, ?, ?, ?, ?, ?, ?, 'active')
    ");
    
    try {
        $result = $insertStmt->execute([
            cleanInput($userData['username']),
            cleanInput($userData['email']),
            $hashedPassword,
            cleanInput($userData['full_name']),
            $userData['role'],
            cleanInput($userData['phone'] ?? ''),
            cleanInput($userData['address'] ?? '')
        ]);
        
        if ($result) {
            $userId = $db->lastInsertId();
            logActivity($userId, 'register', 'إنشاء حساب جديد');
            
            return [
                'success' => true,
                'message' => 'تم إنشاء الحساب بنجاح',
                'user_id' => $userId
            ];
        }
    } catch (PDOException $e) {
        error_log("Registration failed: " . $e->getMessage());
        return [
            'success' => false,
            'message' => 'حدث خطأ أثناء إنشاء الحساب'
        ];
    }
}

/**
 * تحديث بيانات المستخدم
 * @param int $userId
 * @param array $userData
 * @return array
 */
function updateUser($userId, $userData) {
    $allowedFields = ['full_name', 'email', 'phone', 'address', 'password'];
    $updateData = [];
    $params = ['id' => $userId];
    
    // تحضير البيانات للتحديث
    foreach ($userData as $field => $value) {
        if (in_array($field, $allowedFields) && !empty($value)) {
            if ($field === 'password') {
                $updateData[] = "password = :password";
                $params['password'] = password_hash($value, PASSWORD_DEFAULT);
            } else {
                $updateData[] = "$field = :$field";
                $params[$field] = cleanInput($value);
            }
        }
    }
    
    if (empty($updateData)) {
        return [
            'success' => false,
            'message' => 'لا توجد بيانات للتحديث'
        ];
    }
    
    $query = "UPDATE users SET " . implode(', ', $updateData) . " WHERE id = :id";
    
    try {
        $stmt = executeQuery($query, $params);
        $affected = $stmt->rowCount();
        
        if ($affected > 0) {
            logActivity($userId, 'profile_update', 'تحديث بيانات الملف الشخصي');
            return [
                'success' => true,
                'message' => 'تم تحديث البيانات بنجاح'
            ];
        } else {
            return [
                'success' => false,
                'message' => 'لم يتم تحديث أي بيانات'
            ];
        }
    } catch (Exception $e) {
        return [
            'success' => false,
            'message' => 'حدث خطأ أثناء التحديث'
        ];
    }
}
?>