<?php
require_once 'includes/database.php';
require_once 'includes/auth.php';

// التحقق من تسجيل الدخول والصلاحية
requireLogin();
//requireRole(['admin']);

// جلب معلومات المستخدم الحالي
$currentUser = getCurrentUser();

// معالجة الإجراءات
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    try {
        $db = getDatabaseConnection();
        
        switch ($action) {
            case 'add_user':
                $username = trim($_POST['username'] ?? '');
                $password = $_POST['password'] ?? '';
                $full_name = trim($_POST['full_name'] ?? '');
                $email = trim($_POST['email'] ?? '');
                $phone = trim($_POST['phone'] ?? '');
                $role = $_POST['role'] ?? '';
                
                if (empty($username) || empty($password) || empty($full_name) || empty($role)) {
                    $error = 'جميع الحقول مطلوبة';
                    break;
                }
                
                // التحقق من عدم وجود اسم مستخدم مكرر
                $stmt = $db->prepare("SELECT id FROM users WHERE username = ?");
                $stmt->execute([$username]);
                if ($stmt->fetch()) {
                    $error = 'اسم المستخدم موجود مسبقاً';
                    break;
                }
                
                // إضافة المستخدم
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $db->prepare("
                    INSERT INTO users (username, password, full_name, email, phone, role, created_at) 
                    VALUES (?, ?, ?, ?, ?, ?, NOW())
                ");
                $stmt->execute([$username, $hashed_password, $full_name, $email, $phone, $role]);
                
                $success = 'تم إضافة المستخدم بنجاح';
                break;
                
            case 'edit_user':
                $user_id = intval($_POST['user_id'] ?? 0);
                $full_name = trim($_POST['full_name'] ?? '');
                $email = trim($_POST['email'] ?? '');
                $phone = trim($_POST['phone'] ?? '');
                $password = $_POST['password'] ?? '';
                
                if (empty($user_id) || empty($full_name)) {
                    $error = 'معرف المستخدم والاسم مطلوبان';
                    break;
                }
                
                if (!empty($password)) {
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $db->prepare("
                        UPDATE users SET full_name = ?, email = ?, phone = ?, password = ? 
                        WHERE id = ?
                    ");
                    $stmt->execute([$full_name, $email, $phone, $hashed_password, $user_id]);
                } else {
                    $stmt = $db->prepare("
                        UPDATE users SET full_name = ?, email = ?, phone = ? 
                        WHERE id = ?
                    ");
                    $stmt->execute([$full_name, $email, $phone, $user_id]);
                }

                
                $success = 'تم تحديث المستخدم بنجاح';
                break;
                
            case 'delete_user':
                $user_id = intval($_POST['user_id'] ?? 0);
                
                if (empty($user_id) || $user_id == $currentUser['id']) {
                    $error = 'لا يمكن حذف حسابك الخاص';
                    break;
                }
                
                // التحقق من عدم وجود طلبات مرتبطة
                $stmt = $db->prepare("SELECT id FROM transport_requests WHERE user_id = ? LIMIT 1");
                $stmt->execute([$user_id]);
                if ($stmt->fetch()) {
                    $error = 'لا يمكن حذف مستخدم لديه طلبات مرتبطة بالنظام';
                    break;
                }
                
                $stmt = $db->prepare("DELETE FROM users WHERE id = ? AND id != ?");
                $stmt->execute([$user_id, $currentUser['id']]);
                
                $success = 'تم حذف المستخدم بنجاح';
                break;
        }
    } catch (Exception $e) {
        $error = 'حدث خطأ: ' . $e->getMessage();
    }
}

// جلب جميع المستخدمين
$db = getDatabaseConnection();
$stmt = $db->prepare("
    SELECT id, username, full_name, email, phone, role, created_at, last_login
    FROM users 
    ORDER BY role DESC, full_name ASC
");
$stmt->execute();
$users = $stmt->fetchAll();

// إحصائيات المستخدمين
$stats = [
    'total' => count($users),
    'admins' => 0,
    'drivers' => 0,
    'prayers' => 0,
    'active_today' => 0
];

$today = date('Y-m-d');
foreach ($users as $user) {
    switch ($user['role']) {
        case 'admin':
            $stats['admins']++;
            break;
        case 'driver':
            $stats['drivers']++;
            break;
        case 'prayer':
            $stats['prayers']++;
            break;
    }
    
    if ($user['last_login'] && date('Y-m-d', strtotime($user['last_login'])) === $today) {
        $stats['active_today']++;
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة المستخدمين - نظام سُبل</title>
    
    <!-- CSS -->
    <link rel="stylesheet" href="assets/css/main.css">
           <style>/* ===============================
   الإحصائيات العامة والصفحات
   =============================== */

/* القسم الرئيسي للإحصائيات */
.stats-section,
.general-stats {
  margin-bottom: var(--space-xxl);
}

.stats-section .section-title,
.general-stats .section-title {
  font-size: 1.5rem;
  font-weight: 600;
  color: var(--primary-700);
  margin-bottom: var(--space-md);
}

/* شبكة الإحصائيات */
.stats-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
  gap: var(--space-md);
}

/* بطاقات الإحصائيات */
.stat-card {
  display: flex;
  align-items: center;
  background: var(--neutral-100);
  border-radius: var(--radius-md);
  padding: var(--space-md);
  box-shadow: var(--shadow-md);
  transition: var(--transition-fast);
}

.stat-card.large {
  grid-column: span 2;
}

.stat-card:hover {
  box-shadow: var(--shadow-lg);
  transform: translateY(-4px);
}

/* أيقونة البطاقة */
.stat-icon {
  font-size: 2rem;
  margin-left: var(--space-md);
}

/* محتوى البطاقة */
.stat-content {
  flex: 1;
}

.stat-number {
  font-size: 1.75rem;
  font-weight: bold;
  color: var(--primary-700);
  margin-bottom: 0.25rem;
}

.stat-label {
  font-size: 0.875rem;
  color: var(--neutral-500);
}

.stat-percentage,
.stat-note {
  font-size: 0.75rem;
  color: var(--neutral-500);
}

/* ===============================
   بطاقات الطلبات والرحلات
   =============================== */

.request-card,
.trip-card {
  background: var(--neutral-100);
  border-radius: var(--radius-md);
  padding: var(--space-md);
  box-shadow: var(--shadow-md);
  margin-bottom: var(--space-md);
  transition: var(--transition-fast);
}

.request-card.review-required {
  border-left: 4px solid #40ca91ff;
}

.request-card.assigned {
  border-left: 4px solid #17a2b8;
}

.request-card.available {
  border-left: 4px solid var(--primary-500);
}

.request-card:hover,
.trip-card:hover {
  box-shadow: var(--shadow-lg);
  transform: translateY(-2px);
}

/* رأس البطاقة */
.request-header,
.trip-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: var(--space-sm);
}

.status-badge {
  padding: 2px 8px;
  border-radius: 12px;
  font-size: 0.75rem;
  font-weight: 500;
  text-transform: capitalize;
  display: inline-block;
}

/* تفاصيل البطاقة */
.request-details,
.trip-details {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem 1rem;
  font-size: 0.875rem;
  color: var(--neutral-500);
  margin-bottom: var(--space-sm);
}

/* أزرار البطاقة */
.request-actions,
.trip-actions {
  display: flex;
  gap: var(--space-sm);
  flex-wrap: wrap;
}

/* زر رئيسي */
.btn-primary {
  background-color: var(--primary-500);
  color: white;
}

.btn-outline {
  background: transparent;
  border: 1px solid var(--primary-500);
  color: var(--primary-500);
}

/* ===============================
   قسم الرحلات والإحصائيات للوحة القيادة
   =============================== */

.trips-section,
.recent-section,
.admin-section {
  margin-top: var(--space-xl);
}

/* تخطيط الشبكة للقسم */
.requests-container,
.trips-container {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
  gap: var(--space-md);
}

/* ===============================
   أيقونات وحركات صغيرة
   =============================== */

.stat-card .stat-icon,
.request-card .status-badge,
.trip-card .status-badge {
  transition: transform 0.2s ease;
}

.stat-card:hover .stat-icon {
  transform: scale(1.1);
}
/* ====== نموذج المستخدم ====== */
.user-form-section {
    margin-top: 2rem;
}

.form-container {
    background: #f9f9f9;
    padding: 1.5rem;
    border-radius: 8px;
    box-shadow: 0 2px 6px rgba(0,0,0,0.1);
}

.form-row {
    display: flex;
    gap: 1rem;
    flex-wrap: wrap;
    margin-bottom: 1rem;
}

.form-group {
    flex: 1;
    min-width: 200px;
    display: flex;
    flex-direction: column;
}

.form-label {
    font-weight: 500;
    margin-bottom: 0.25rem;
}

.form-input, .form-select {
    padding: 0.5rem 0.75rem;
    border-radius: 6px;
    border: 1px solid #ccc;
    font-size: 1rem;
    width: 100%;
}

.form-input:focus, .form-select:focus {
    outline: none;
    border-color: #007bff;
}

.form-actions {
    margin-top: 1rem;
    display: flex;
    gap: 1rem;
}

.btn {
    padding: 0.5rem 1rem;
    border-radius: 6px;
    border: none;
    cursor: pointer;
    font-weight: 500;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
}

.btn-primary {
    background-color: #007bff;
    color: #fff;
}

.btn-outline {
    background: transparent;
    color: #007bff;
    border: 1px solid #007bff;
}

.btn-danger {
    background-color: #dc3545;
    color: #fff;
}

.btn-sm {
    font-size: 0.85rem;
    padding: 0.25rem 0.5rem;
}

.btn-lg {
    font-size: 1.1rem;
    padding: 0.6rem 1.2rem;
}

/* ====== جدول المستخدمين ====== */
.users-table-container {
    margin-top: 2rem;
    overflow-x: auto;
}

.users-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.95rem;
}

.users-table th, .users-table td {
    padding: 0.75rem;
    border: 1px solid #e0e0e0;
    text-align: center;
}

.users-table th {
    background: #f1f1f1;
    font-weight: 600;
}

.current-user-badge {
    background: #17a2b8;
    color: #fff;
    font-size: 0.75rem;
    padding: 0.15rem 0.4rem;
    border-radius: 12px;
    margin-left: 0.25rem;
}

.role-badge {
    padding: 0.2rem 0.5rem;
    border-radius: 12px;
    font-size: 0.75rem;
    color: #fff;
    text-transform: capitalize;
}

.role-admin { background: #007bff; }
.role-driver { background: #28a745; }
.role-prayer { background: #43e97aff; }

/* ====== نوافذ المودال ====== */
.modal {
    position: fixed;
    top:0; left:0; right:0; bottom:0;
    background: rgba(0,0,0,0.4);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 1000;
}

.modal-content {
    background: #fff;
    border-radius: 8px;
    width: 90%;
    max-width: 500px;
    padding: 1.5rem;
    position: relative;
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
}

.modal-close {
    background: transparent;
    border: none;
    font-size: 1.5rem;
    cursor: pointer;
}
    
</style>
</head>
<body data-user-id="<?php echo $currentUser['id']; ?>" data-user-role="<?php echo $currentUser['role']; ?>">
    <!-- شريط التنقل -->
    <nav class="navbar">
        <div class="container">
            <div class="navbar-brand">
                <a href="dashboard.php" class="nav-link">← العودة</a>
                <span style="font-size: 28px; margin-left: 10px;">👥</span>
                إدارة المستخدمين
            </div>
            
            <ul class="navbar-nav">
                <li><a href="request-review.php" class="nav-link">مراجعة الطلبات</a></li>
                <li><a href="reports.php" class="nav-link">التقارير</a></li>
                <li><a href="system-monitoring.php" class="nav-link">مراقبة النظام</a></li>
                <li><a href="dashboard.php?role=admin" class="nav-link">لوحة التحكم</a></li>
                <li><a href="logout.php" class="btn btn-outline">تسجيل الخروج</a></li>
            </ul>
        </div>
    </nav>

    <!-- المحتوى الرئيسي -->
    <main class="main-content">
        <div class="container">
            <!-- رأس الصفحة -->
            <div class="page-header">
                <h1 class="page-title">إدارة المستخدمين</h1>
                <p class="page-subtitle">إضافة وتعديل وإدارة حسابات المستخدمين في النظام</p>
            </div>

            <!-- رسائل النجاح والخطأ -->
            <?php if (isset($success)): ?>
                <div class="alert alert-success">
                    <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>

            <?php if (isset($error)): ?>
                <div class="alert alert-error">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <!-- إحصائيات سريعة -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">👥</div>
                    <div class="stat-content">
                        <h3 class="stat-number"><?php echo $stats['total']; ?></h3>
                        <p class="stat-label">إجمالي المستخدمين</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">👑</div>
                    <div class="stat-content">
                        <h3 class="stat-number"><?php echo $stats['admins']; ?></h3>
                        <p class="stat-label">مشرفين</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">🚗</div>
                    <div class="stat-content">
                        <h3 class="stat-number"><?php echo $stats['drivers']; ?></h3>
                        <p class="stat-label">سائقين</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">🕌</div>
                    <div class="stat-content">
                        <h3 class="stat-number"><?php echo $stats['prayers']; ?></h3>
                        <p class="stat-label">مصلين</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">🔄</div>
                    <div class="stat-content">
                        <h3 class="stat-number"><?php echo $stats['active_today']; ?></h3>
                        <p class="stat-label">نشطين اليوم</p>
                    </div>
                </div>
            </div>

            <!-- نموذج إضافة مستخدم جديد -->
            <div class="user-form-section">
                <h2 class="section-title">إضافة مستخدم جديد</h2>
                <div class="form-container">
                    <form method="POST" class="user-form">
                        <input type="hidden" name="action" value="add_user">
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="username" class="form-label">اسم المستخدم *</label>
                                <input type="text" id="username" name="username" class="form-input" 
                                       placeholder="أدخل اسم المستخدم" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="password" class="form-label">كلمة المرور *</label>
                                <input type="password" id="password" name="password" class="form-input" 
                                       placeholder="أدخل كلمة المرور" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="role" class="form-label">الدور *</label>
                                <select id="role" name="role" class="form-select" required>
                                    <option value="">اختر الدور...</option>
                                    <option value="prayer">مصلي</option>
                                    <option value="driver">سائق</option>
                                    <option value="admin">مشرف</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="full_name" class="form-label">الاسم الكامل *</label>
                                <input type="text" id="full_name" name="full_name" class="form-input" 
                                       placeholder="أدخل الاسم الكامل" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="email" class="form-label">البريد الإلكتروني</label>
                                <input type="email" id="email" name="email" class="form-input" 
                                       placeholder="أدخل البريد الإلكتروني">
                            </div>
                            
                            <div class="form-group">
                                <label for="phone" class="form-label">رقم الهاتف</label>
                                <input type="tel" id="phone" name="phone" class="form-input" 
                                       placeholder="أدخل رقم الهاتف">
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <span class="btn-icon">➕</span>
                                إضافة المستخدم
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- قائمة المستخدمين -->
            <div class="users-section">
                <h2 class="section-title">جميع المستخدمين</h2>
                <div class="users-table-container">
                    <table class="users-table">
                        <thead>
                            <tr>
                                <th>اسم المستخدم</th>
                                <th>الاسم الكامل</th>
                                <th>الدور</th>
                                <th>الهاتف</th>
                                <th>تاريخ الإنشاء</th>
                                <th>آخر نشاط</th>
                                <th>الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                                <tr class="user-row role-<?php echo $user['role']; ?>">
                                    <td>
                                        <span class="username"><?php echo htmlspecialchars($user['username']); ?></span>
                                        <?php if ($user['id'] == $currentUser['id']): ?>
                                            <span class="current-user-badge">أنت</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                                    <td>
                                        <span class="role-badge role-<?php echo $user['role']; ?>">
                                            <?php
                                            $role_labels = [
                                                'admin' => 'مشرف',
                                                'driver' => 'سائق',
                                                'prayer' => 'مصلي'
                                            ];
                                            echo $role_labels[$user['role']] ?? $user['role'];
                                            ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if (!empty($user['phone'])): ?>
                                            <a href="tel:<?php echo htmlspecialchars($user['phone']); ?>">
                                                <?php echo htmlspecialchars($user['phone']); ?>
                                            </a>
                                        <?php else: ?>
                                            <span class="text-muted">غير محدد</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo date('Y-m-d', strtotime($user['created_at'])); ?></td>
                                    <td>
                                        <?php if (!empty($user['last_active'])): ?>
                                            <?php 
                                            $last_active = strtotime($user['last_active']);
                                            $time_diff = time() - $last_active;
                                            
                                            if ($time_diff < 3600) { // أقل من ساعة
                                                echo 'منذ ' . ceil($time_diff / 60) . ' دقيقة';
                                            } elseif ($time_diff < 86400) { // أقل من يوم
                                                echo 'منذ ' . ceil($time_diff / 3600) . ' ساعة';
                                            } else {
                                                echo date('Y-m-d', $last_active);
                                            }
                                            ?>
                                        <?php else: ?>
                                            <span class="text-muted">لم يدخل بعد</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <?php if ($user['id'] != $currentUser['id']): ?>
                                                <button class="btn btn-outline btn-sm" 
                                                        onclick="editUser(<?php echo htmlspecialchars(json_encode($user)); ?>)">
                                                    ✏️ تعديل
                                                </button>
                                                
                                                <button class="btn btn-danger btn-sm" 
                                                        onclick="deleteUser(<?php echo $user['id']; ?>, '<?php echo addslashes($user['full_name']); ?>')">
                                                    🗑️ حذف
                                                </button>
                                            <?php else: ?>
                                                <span class="text-muted">إجراءات غير متاحة</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <!-- نافذة تعديل المستخدم -->
    <div id="editUserModal" class="modal" style="display: none;">
        <div class="modal-content">
            <div class="modal-header">
                <h3>تعديل المستخدم</h3>
                <button class="modal-close" onclick="closeEditUserModal()">&times;</button>
            </div>
            <div class="modal-body">
                <form method="POST" id="editUserForm">
                    <input type="hidden" name="action" value="edit_user">
                    <input type="hidden" name="user_id" id="edit_user_id">
                    
                    <div class="form-group">
                        <label for="edit_username" class="form-label">اسم المستخدم</label>
                        <input type="text" id="edit_username" class="form-input" readonly>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_full_name" class="form-label">الاسم الكامل *</label>
                        <input type="text" id="edit_full_name" name="full_name" class="form-input" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_email" class="form-label">البريد الإلكتروني</label>
                        <input type="email" id="edit_email" name="email" class="form-input">
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_phone" class="form-label">رقم الهاتف</label>
                        <input type="tel" id="edit_phone" name="phone" class="form-input">
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_password" class="form-label">كلمة المرور الجديدة</label>
                        <input type="password" id="edit_password" name="password" class="form-input" 
                               placeholder="اتركها فارغة للاحتفاظ الحالية">
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">حفظ التعديلات</button>
                        <button type="button" class="btn btn-outline" onclick="closeEditUserModal()">إلغاء</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- JavaScript -->
    <script src="assets/js/main.js"></script>
    
    <script>
        function editUser(user) {
            document.getElementById('edit_user_id').value = user.id;
            document.getElementById('edit_username').value = user.username;
            document.getElementById('edit_full_name').value = user.full_name;
            document.getElementById('edit_email').value = user.email || '';
            document.getElementById('edit_phone').value = user.phone || '';
            document.getElementById('edit_password').value = '';
            
            document.getElementById('editUserModal').style.display = 'flex';
        }
        
        function closeEditUserModal() {
            document.getElementById('editUserModal').style.display = 'none';
        }
        
        function deleteUser(userId, userName) {
            if (confirm('هل أنت متأكد من رغبتك في حذف المستخدم "' + userName + '"؟\n\nهذا الإجراء لا يمكن التراجع عنه.')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete_user">
                    <input type="hidden" name="user_id" value="${userId}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        // إغلاق النوافذ المنبثقة عند النقر خارجها
        window.onclick = function(event) {
            const modal = document.getElementById('editUserModal');
            if (event.target === modal) {
                closeEditUserModal();
            }
        }
    </script>
</body>
</html>