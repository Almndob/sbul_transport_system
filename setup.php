<?php
/**
 * ملف إعداد النظام الأولي - نظام سُبل
 * يجب تشغيل هذا الملف مرة واحدة فقط بعد تثبيت قاعدة البيانات
 */

require_once 'config/config.php';
require_once 'includes/database.php';
require_once 'includes/auth.php';

echo "<h1>إعداد نظام سُبل</h1>";
echo "<style>
body { font-family: Arial, sans-serif; direction: rtl; margin: 40px; }
.success { color: green; background: #d4edda; padding: 10px; border-radius: 5px; margin: 10px 0; }
.error { color: red; background: #f8d7da; padding: 10px; border-radius: 5px; margin: 10px 0; }
.info { color: blue; background: #d1ecf1; padding: 10px; border-radius: 5px; margin: 10px 0; }
pre { background: #f8f9fa; padding: 15px; border-radius: 5px; overflow-x: auto; }
</style>";

try {
    // التحقق من اتصال قاعدة البيانات
    $db = getDatabaseConnection();
    echo "<div class='success'>✅ الاتصال بقاعدة البيانات ناجح</div>";
    
    // التحقق من وجود الجداول
    $tables = ['users', 'locations', 'requests', 'trips', 'location_tracking', 'notifications', 'system_settings'];
    
    foreach ($tables as $table) {
        $stmt = $db->query("SHOW TABLES LIKE '$table'");
        if ($stmt->rowCount() > 0) {
            echo "<div class='success'>✅ جدول '$table' موجود</div>";
        } else {
            echo "<div class='error'>❌ جدول '$table' غير موجود</div>";
        }
    }
    
    // التحقق من وجود البيانات الأولية
    echo "<h2>التحقق من البيانات الأولية</h2>";
    
    // التحقق من المسؤول الافتراضي
    $stmt = $db->prepare("SELECT username, email FROM users WHERE role = 'admin'");
    $stmt->execute();
    $admin = $stmt->fetch();
    
    if ($admin) {
        echo "<div class='success'>✅ حساب المسؤول موجود: " . htmlspecialchars($admin['username']) . "</div>";
    } else {
        echo "<div class='error'>❌ لا يوجد حساب مسؤول</div>";
    }
    
    // التحقق من المواقع النموذجية
    $stmt = $db->query("SELECT COUNT(*) as count FROM locations WHERE type = 'mosque'");
    $mosquesCount = $stmt->fetch()['count'];
    
    if ($mosquesCount > 0) {
        echo "<div class='success'>✅ يوجد $mosquesCount مسجد في النظام</div>";
    } else {
        echo "<div class='error'>❌ لا توجد مساجد في النظام</div>";
    }
    
    // التحقق من الإعدادات
    $stmt = $db->query("SELECT COUNT(*) as count FROM system_settings");
    $settingsCount = $stmt->fetch()['count'];
    
    if ($settingsCount > 0) {
        echo "<div class='success'>✅ يوجد $settingsCount إعداد في النظام</div>";
    } else {
        echo "<div class='error'>❌ لا توجد إعدادات في النظام</div>";
    }
    
    // إنشاء مجلدات مطلوبة
    echo "<h2>إنشاء المجلدات المطلوبة</h2>";
    
    $requiredDirs = [
        'logs',
        'assets/images',
        'assets/uploads'
    ];
    
    foreach ($requiredDirs as $dir) {
        if (!file_exists($dir)) {
            if (mkdir($dir, 0755, true)) {
                echo "<div class='success'>✅ تم إنشاء مجلد '$dir'</div>";
            } else {
                echo "<div class='error'>❌ فشل في إنشاء مجلد '$dir'</div>";
            }
        } else {
            echo "<div class='info'>ℹ️ مجلد '$dir' موجود مسبقاً</div>";
        }
    }
    
    // إنشاء ملف .htaccess للأمان
    echo "<h2>إعداد الحماية</h2>";
    
    $htaccessContent = "# حماية ملفات النظام
Order deny,allow
Deny from all

# السماح للملفات العامة
<Files \"*.css\">
    Order allow,deny
    Allow from all
</Files>

<Files \"*.js\">
    Order allow,deny
    Allow from all
</Files>

<Files \"*.png\">
    Order allow,deny
    Allow from all
</Files>

<Files \"*.jpg\">
    Order allow,deny
    Allow from all
</Files>

<Files \"*.gif\">
    Order allow,deny
    Allow from all
</Files>

<Files \"*.ico\">
    Order allow,deny
    Allow from all
</Files>

# حماية ملفات التكوين
<Files \"config.php\">
    Order deny,allow
    Deny from all
</Files>

<Files \"*.sql\">
    Order deny,allow
    Deny from all
</Files>
";
    
    if (file_put_contents('.htaccess', $htaccessContent)) {
        echo "<div class='success'>✅ تم إنشاء ملف .htaccess للحماية</div>";
    } else {
        echo "<div class='error'>❌ فشل في إنشاء ملف .htaccess</div>";
    }
    
    // إنشاء ملف اختبار الاتصال
    echo "<h2>إنشاء ملف اختبار الاتصال</h2>";
    
    $testContent = '<?php
// ملف اختبار الاتصال
require_once "config/config.php";

echo "<h1>اختبار نظام سُبل</h1>";
echo "<style>body { font-family: Arial; direction: rtl; }</style>";

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    echo "<p style=\"color: green;\">✅ الاتصال بقاعدة البيانات ناجح</p>";
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
    $usersCount = $stmt->fetch()["count"];
    echo "<p>📊 عدد المستخدمين: $usersCount</p>";
    
} catch (Exception $e) {
    echo "<p style=\"color: red;\">❌ خطأ في الاتصال: " . $e->getMessage() . "</p>";
}
?>';
    
    if (file_put_contents('test_connection.php', $testContent)) {
        echo "<div class='success'>✅ تم إنشاء ملف test_connection.php لاختبار الاتصال</div>";
    }
    
    // معلومات الاستخدام
    echo "<h2>معلومات الاستخدام</h2>";
    echo "<div class='info'>";
    echo "<p><strong>🌐 رابط النظام:</strong> <a href='index.php'>http://localhost/سبل-نظام-النقل/</a></p>";
    echo "<p><strong>🔧 لوحة التحكم:</strong> <a href='login.php'>http://localhost/سبل-نظام-النقل/login.php</a></p>";
    echo "<p><strong>🧪 اختبار الاتصال:</strong> <a href='test_connection.php'>http://localhost/سبل-نظام-النقل/test_connection.php</a></p>";
    echo "</div>";
    
    echo "<h2>الحسابات التجريبية</h2>";
    echo "<div class='info'>";
    echo "<p><strong>👤 مصلي:</strong> prayer1 / password123</p>";
    echo "<p><strong>🚗 سائق:</strong> driver1 / password123</p>";
    echo "<p><strong>⚙️ مسؤول:</strong> admin / password123</p>";
    echo "</div>";
    
    echo "<h2>الخطوات التالية</h2>";
    echo "<ol>";
    echo "<li>اختبر الاتصال بقاعدة البيانات باستخدام <a href='test_connection.php'>test_connection.php</a></li>";
    echo "<li>أضف Google Maps API Key إلى ملف config.php (اختياري)</li>";
    echo "<li>ابدأ باستخدام النظام من خلال <a href='index.php'>الصفحة الرئيسية</a></li>";
    echo "<li>احذف ملف setup.php بعد الإعداد</li>";
    echo "</ol>";
    
    // تحذير أمني
    echo "<div class='error'>";
    echo "<p><strong>⚠️ تحذير أمني:</strong></p>";
    echo "<ul>";
    echo "<li>احذف ملف setup.php بعد الانتهاء من الإعداد</li>";
    echo "<li>غير كلمات المرور الافتراضية للحسابات التجريبية</li>";
    echo "<li>تأكد من إعدادات الأمان للخادم في الإنتاج</li>";
    echo "<li>استخدم اتصال آمن (HTTPS) في البيئة الإنتاجية</li>";
    echo "</ul>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div class='error'>❌ خطأ عام: " . htmlspecialchars($e->getMessage()) . "</div>";
}

echo "<hr>";
echo "<p style='text-align: center; color: #666;'>";
echo "نظام سُبل - إعداد بواسطة MiniMax Agent<br>";
echo date('Y-m-d H:i:s');
echo "</p>";
?>