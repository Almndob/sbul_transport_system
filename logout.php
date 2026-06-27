<?php
/**
 * ملف تسجيل الخروج - نظام سُبل
 */

require_once 'includes/database.php';
require_once 'includes/auth.php';

// التحقق من وجود مستخدم مسجل دخول
$currentUser = null;
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_SESSION['user_id'])) {
    $currentUser = getCurrentUser();
    
    // تسجيل حدث الخروج في سجل النظام
    try {
        $db = getDatabaseConnection();
        $stmt = $db->prepare("
            INSERT INTO system_logs (user_id, log_level, action, details, created_at) 
            VALUES (?, 'INFO', 'logout', 'User logged out', NOW())
        ");
        $stmt->execute([$_SESSION['user_id']]);
    } catch (Exception $e) {
        // تجاهل الأخطاء في التسجيل
    }
    
    // تحديث آخر نشاط
    try {
        $db = getDatabaseConnection();
        $stmt = $db->prepare("
            UPDATE users SET last_active = NOW() WHERE id = ?
        ");
        $stmt->execute([$_SESSION['user_id']]);
    } catch (Exception $e) {
        // تجاهل الأخطاء في التحديث
    }
}

// تسجيل الخروج
logoutUser();

// رسالة وداع
$farewell_message = "تم تسجيل الخروج بنجاح. نراك قريباً! 🕌";
if ($currentUser) {
    $farewell_message = "شكراً لك " . $currentUser['full_name'] . "، تم تسجيل الخروج بنجاح. نراك قريباً! 🕌";
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل الخروج - نظام سُبل</title>
    
    <!-- CSS -->
    <link rel="stylesheet" href="assets/css/main.css">
</head>
<body class="logout-page">
    <div class="logout-container">
        <div class="logout-card">
            <div class="logout-header">
                <div class="logout-icon">✅</div>
                <h1 class="logout-title">تم تسجيل الخروج</h1>
            </div>
            
            <div class="logout-content">
                <p class="farewell-message"><?php echo htmlspecialchars($farewell_message); ?></p>
                
                <div class="logout-info">
                    <p>لأسباب أمنية، سيتم توجيهك للصفحة الرئيسية خلال 3 ثواني...</p>
                </div>
                
                <div class="logout-actions">
                    <a href="index.php" class="btn btn-primary">
                        <span class="btn-icon">🏠</span>
                        العودة للرئيسية
                    </a>
                    
                    <a href="login.php" class="btn btn-outline">
                        <span class="btn-icon">🔑</span>
                        تسجيل الدخول مرة أخرى
                    </a>
                </div>
            </div>
            
            <div class="logout-footer">
                <p>شكراً لاستخدام نظام سُبل</p>
                <small>نسأل الله أن يبارك فيكم ويبارك لكم ✨</small>
            </div>
        </div>
    </div>
    
    <script>
        // إعادة توجيه تلقائية بعد 3 ثوان
        setTimeout(function() {
            window.location.href = 'index.php';
        }, 3000);
    </script>
    
    <style>
        .logout-page {
            background: linear-gradient(135deg, #2A9D8F, #198754);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'IBM Plex Sans Arabic', sans-serif;
        }
        
        .logout-container {
            padding: 20px;
            width: 100%;
            max-width: 500px;
        }
        
        .logout-card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            overflow: hidden;
            text-align: center;
        }
        
        .logout-header {
            background: linear-gradient(135deg, #2A9D8F, #198754);
            color: white;
            padding: 40px 20px 30px;
        }
        
        .logout-icon {
            font-size: 4rem;
            margin-bottom: 15px;
            animation: bounce 1s infinite;
        }
        
        @keyframes bounce {
            0%, 20%, 50%, 80%, 100% { transform: translateY(0); }
            40% { transform: translateY(-10px); }
            60% { transform: translateY(-5px); }
        }
        
        .logout-title {
            margin: 0;
            font-size: 2rem;
            font-weight: 700;
        }
        
        .logout-content {
            padding: 40px 20px;
        }
        
        .farewell-message {
            font-size: 1.2rem;
            color: #333;
            margin-bottom: 20px;
            line-height: 1.6;
        }
        
        .logout-info {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
            color: #6c757d;
            font-size: 0.9rem;
        }
        
        .logout-actions {
            display: flex;
            gap: 15px;
            justify-content: center;
            flex-wrap: wrap;
            margin-top: 30px;
        }
        
        .logout-actions .btn {
            min-width: 160px;
        }
        
        .logout-footer {
            background: #f8f9fa;
            padding: 20px;
            color: #6c757d;
            font-size: 0.9rem;
        }
        
        .logout-footer p {
            margin: 0 0 5px 0;
            font-weight: 600;
        }
        
        .logout-footer small {
            opacity: 0.8;
        }
        
        @media (max-width: 576px) {
            .logout-actions {
                flex-direction: column;
                align-items: center;
            }
            
            .logout-actions .btn {
                width: 100%;
                max-width: 200px;
            }
        }
    </style>
</body>
</html>