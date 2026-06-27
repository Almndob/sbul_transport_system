<?php
require_once 'includes/database.php';
require_once 'includes/auth.php';

// بدء الجلسة إذا لم تبدأ بعد
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// إذا كان المستخدم مسجلاً الدخول بالفعل، إعادة التوجيه إلى لوحة التحكم
if (isset($_SESSION['user_id'])) {
    $redirect_url = 'dashboard.php?role=' . $_SESSION['user_role'];
    header("Location: $redirect_url");
    exit();
}

$role = $_GET['role'] ?? 'prayer';
$role_title = [
    'prayer' => 'مصلي',
    'driver' => 'سائق', 
    'admin' => 'مسؤول وزارة'
];

$role_icons = [
    'prayer' => '👤',
    'driver' => '🚗',
    'admin' => '⚙️'
];

$role_colors = [
    'prayer' => '#2A9D8F',
    'driver' => '#198754', 
    'admin' => '#FFC107'
];

$error_message = '';
$success_message = '';

// معالجة نموذج تسجيل الدخول
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['register'])) {
    $username = cleanInput($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $login_role = $_POST['role'] ?? $role;

    if (empty($username) || empty($password)) {
        $error_message = 'يرجى ملء جميع الحقول';
    } else {
        $result = loginUser($username, $password);

        if ($result['success']) {
            // التحقق من الصلاحية
            if ($result['user']['role'] !== $login_role) {
                $error_message = 'هذه الصلاحية غير متاحة لهذا الحساب';
            } else {
                // تسجيل بيانات الجلسة
                $_SESSION['user_id'] = $result['user']['id'];
                $_SESSION['user_role'] = $result['user']['role'];
                $_SESSION['full_name'] = $result['user']['full_name'];

                // إعادة التوجيه
                $redirect_url = 'dashboard.php?role=' . $result['user']['role'];
                header("Location: $redirect_url");
                exit();
            }
        } else {
            $error_message = $result['message'];
        }
    }
}

// معالجة نموذج التسجيل
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    $userData = [
        'username' => cleanInput($_POST['reg_username'] ?? ''),
        'email' => cleanInput($_POST['reg_email'] ?? ''),
        'password' => $_POST['reg_password'] ?? '',
        'full_name' => cleanInput($_POST['reg_full_name'] ?? ''),
        'phone' => cleanInput($_POST['reg_phone'] ?? ''),
        'address' => cleanInput($_POST['reg_address'] ?? ''),
        'role' => $_POST['reg_role'] ?? 'prayer'
    ];

    if ($userData['role'] !== $role) {
        $error_message = 'نوع الحساب غير متطابق';
    } else {
        $result = registerUser($userData);

        if ($result['success']) {
            $success_message = 'تم إنشاء الحساب بنجاح. يمكنك تسجيل الدخول الآن.';
        } else {
            $error_message = $result['message'];
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل الدخول - نظام سُبل</title>
    
    <link rel="stylesheet" href="assets/css/main.css">
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;600;700&family=IBM+Plex+Sans+Arabic:wght@400;500;600&display=swap" rel="stylesheet">
</head>
<body>
    <!-- شريط التنقل المبسط -->
    <nav class="navbar">
        <div class="container">
            <a href="index.php" class="navbar-brand">
                <span style="font-size: 28px; margin-left: 10px;">🕌</span>
                نظام سُبل
            </a>
        </div>
    </nav>

    <!-- المحتوى الرئيسي -->
    <div class="container" style="padding-top: var(--space-xxxl);">
        <div style="max-width: 500px; margin: 0 auto;">
            
            <!-- رأس الصفحة -->
            <div class="text-center mb-lg">
                <div style="font-size: 64px; margin-bottom: 20px;">
                    <?php echo $role_icons[$role]; ?>
                </div>
                <h1 style="color: <?php echo $role_colors[$role]; ?>;">
                    تسجيل دخول <?php echo $role_title[$role]; ?>
                </h1>
                <p>أدخل بياناتك للوصول إلى حسابك</p>
            </div>

            <!-- الرسائل -->
            <?php if ($error_message): ?>
                <div class="alert alert-error">
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>

            <?php if ($success_message): ?>
                <div class="alert alert-success">
                    <?php echo htmlspecialchars($success_message); ?>
                </div>
            <?php endif; ?>

            <!-- بطاقة تسجيل الدخول -->
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title text-center">
                        تسجيل الدخول
                    </h2>
                </div>

                <form method="POST" class="login-form">
                    <input type="hidden" name="role" value="<?php echo htmlspecialchars($role); ?>">
                    
                    <div class="form-group">
                        <label class="form-label">اسم المستخدم أو البريد الإلكتروني</label>
                        <input type="text" 
                               name="username" 
                               class="form-input" 
                               value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>"
                               placeholder="أدخل اسم المستخدم أو البريد الإلكتروني"
                               required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">كلمة المرور</label>
                        <input type="password" 
                               name="password" 
                               class="form-input" 
                               placeholder="أدخل كلمة المرور"
                               required>
                    </div>

                    <button type="submit" class="btn btn-primary w-full mb-md">
                        تسجيل الدخول
                    </button>

                    <div class="text-center">
                        <a href="#" onclick="showRegisterForm()" class="text-muted">
                            ليس لديك حساب؟ إنشاء حساب جديد
                        </a>
                    </div>
                </form>
            </div>

            <!-- بطاقة التسجيل (مخفية افتراضياً) -->
            <div class="card" id="register-card" style="display: none; margin-top: var(--space-lg);">
                <div class="card-header">
                    <h2 class="card-title text-center">
                        إنشاء حساب جديد
                    </h2>
                </div>

                <form method="POST" class="register-form">
                    <input type="hidden" name="register" value="1">
                    <input type="hidden" name="reg_role" value="<?php echo htmlspecialchars($role); ?>">
                    
                    <div class="form-group">
                        <label class="form-label">الاسم الكامل</label>
                        <input type="text" 
                               name="reg_full_name" 
                               class="form-input" 
                               value="<?php echo htmlspecialchars($_POST['reg_full_name'] ?? ''); ?>"
                               placeholder="أدخل اسمك الكامل"
                               required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">اسم المستخدم</label>
                        <input type="text" 
                               name="reg_username" 
                               class="form-input" 
                               value="<?php echo htmlspecialchars($_POST['reg_username'] ?? ''); ?>"
                               placeholder="اختر اسم مستخدم فريد"
                               required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">البريد الإلكتروني</label>
                        <input type="email" 
                               name="reg_email" 
                               class="form-input" 
                               value="<?php echo htmlspecialchars($_POST['reg_email'] ?? ''); ?>"
                               placeholder="أدخل بريدك الإلكتروني"
                               required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">رقم الهاتف</label>
                        <input type="tel" 
                               name="reg_phone" 
                               class="form-input" 
                               value="<?php echo htmlspecialchars($_POST['reg_phone'] ?? ''); ?>"
                               placeholder="05xxxxxxxx"
                               pattern="[0-9]{10}"
                               required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">العنوان</label>
                        <input type="text" 
                               name="reg_address" 
                               class="form-input" 
                               value="<?php echo htmlspecialchars($_POST['reg_address'] ?? ''); ?>"
                               placeholder="أدخل عنوانك"
                               required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">كلمة المرور</label>
                        <input type="password" 
                               name="reg_password" 
                               class="form-input" 
                               placeholder="اختر كلمة مرور قوية"
                               minlength="6"
                               required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">تأكيد كلمة المرور</label>
                        <input type="password" 
                               name="reg_confirm_password" 
                               class="form-input" 
                               placeholder="أعد إدخال كلمة المرور"
                               required>
                    </div>

                    <button type="submit" class="btn btn-primary w-full mb-md">
                        إنشاء الحساب
                    </button>

                    <div class="text-center">
                        <a href="#" onclick="showLoginForm()" class="text-muted">
                            لديك حساب بالفعل؟ تسجيل الدخول
                        </a>
                    </div>
                </form>
            </div>

            <!-- روابط سريعة -->
            <div class="text-center mt-lg">
                <p style="color: var(--neutral-500);">
                    أو استخدم حساب آخر:
                </p>
                
                <div style="display: flex; gap: var(--space-sm); justify-content: center; margin-top: var(--space-sm);">
                    <a href="?role=prayer" 
                       class="btn btn-secondary" 
                       style="padding: var(--space-xs) var(--space-sm); font-size: 14px;">
                        👤 مصلي
                    </a>
                    <a href="?role=driver" 
                       class="btn btn-secondary" 
                       style="padding: var(--space-xs) var(--space-sm); font-size: 14px;">
                        🚗 سائق
                    </a>
                    <a href="?role=admin" 
                       class="btn btn-secondary" 
                       style="padding: var(--space-xs) var(--space-sm); font-size: 14px;">
                        ⚙️ مسؤول
                    </a>
                </div>
            </div>

            <!-- معلومات تجريبية -->
            <div class="card mt-lg" style="background: var(--primary-100); border: none;">
                <div class="card-header">
                    <h3 class="card-title text-center">
                        حسابات تجريبية
                    </h3>
                </div>
                <div style="font-size: 14px; color: var(--neutral-500);">
                    <p><strong>مصلي:</strong> prayer1 / password123</p>
                    <p><strong>سائق:</strong> driver1 / password123</p>
                    <p><strong>مسؤول:</strong> admin / password123</p>
                </div>
            </div>
        </div>
    </div>

    <script>
        function showRegisterForm() {
            document.querySelector('.login-form').parentElement.style.display = 'none';
            document.getElementById('register-card').style.display = 'block';
        }

        function showLoginForm() {
            document.querySelector('.login-form').parentElement.style.display = 'block';
            document.getElementById('register-card').style.display = 'none';
        }

        // التحقق من كلمة المرور
        document.querySelector('form[method="POST"]:has(input[name="register"])').addEventListener('submit', function(e) {
            const password = this.querySelector('input[name="reg_password"]').value;
            const confirmPassword = this.querySelector('input[name="reg_confirm_password"]').value;
            
            if (password !== confirmPassword) {
                e.preventDefault();
                alert('كلمة المرور وتأكيدها غير متطابقين');
                return false;
            }
            
            if (password.length < 6) {
                e.preventDefault();
                alert('كلمة المرور يجب أن تكون 6 أحرف على الأقل');
                return false;
            }
        });

        // تحسين تجربة الهاتف
        if (/Android|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent)) {
            document.body.style.fontSize = '16px'; // منع zoom في iOS
        }
    </script>

    <style>
        .w-full {
            width: 100%;
        }
        
        .text-muted {
            color: var(--neutral-500);
            text-decoration: none;
        }
        
        .text-muted:hover {
            color: var(--primary-700);
        }
        
        .mt-lg {
            margin-top: var(--space-lg);
        }
        
        /* تحسينات للشاشات الصغيرة */
        @media (max-width: 480px) {
            .container {
                padding: 0 var(--space-sm);
            }
            
            .card {
                padding: var(--space-md);
            }
            
            .form-input {
                font-size: 16px; /* منع zoom في iOS */
            }
        }
    </style>
</body>
</html>