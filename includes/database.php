<?php
/**
 * ملف الاتصال بقاعدة البيانات لنظام سُبل
 */

// تضمين ملف التكوين
require_once __DIR__ . '/../config/config.php';


/**
 * دالة الاتصال بقاعدة البيانات
 * @return PDO
 */
function getDatabaseConnection() {
    static $connection = null;
    
    if ($connection === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            $connection = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]);
        } catch (PDOException $e) {
            error_log("Database connection failed: " . $e->getMessage());
            die("خطأ في الاتصال بقاعدة البيانات");
        }
    }
    
    return $connection;
}

/**
 * دالة تنفيذ الاستعلامات
 * @param string $query
 * @param array $params
 * @return PDOStatement
 */
function executeQuery($query, $params = []) {
    try {
        $db = getDatabaseConnection();
        $stmt = $db->prepare($query);
        $stmt->execute($params);
        return $stmt;
    } catch (PDOException $e) {
        error_log("Query execution failed: " . $e->getMessage());
        throw new Exception("خطأ في تنفيذ الاستعلام");
    }
}

/**
 * دالة جلب صف واحد
 * @param string $query
 * @param array $params
 * @return array|false
 */
function fetchOne($query, $params = []) {
    $stmt = executeQuery($query, $params);
    return $stmt->fetch();
}

/**
 * دالة جلب عدة صفوف
 * @param string $query
 * @param array $params
 * @return array
 */
function fetchAll($query, $params = []) {
    $stmt = executeQuery($query, $params);
    return $stmt->fetchAll();
}

/**
 * دالة إدراج البيانات
 * @param string $table
 * @param array $data
 * @return int|false
 */
function insertData($table, $data) {
    $columns = implode(',', array_keys($data));
    $placeholders = ':' . implode(', :', array_keys($data));
    
    $query = "INSERT INTO $table ($columns) VALUES ($placeholders)";
    
    $stmt = executeQuery($query, $data);
    return $db = getDatabaseConnection()->lastInsertId();
}

/**
 * دالة تحديث البيانات
 * @param string $table
 * @param array $data
 * @param string $where
 * @param array $whereParams
 * @return int
 */
function updateData($table, $data, $where, $whereParams = []) {
    $setClause = [];
    foreach (array_keys($data) as $key) {
        $setClause[] = "$key = :$key";
    }
    $setClause = implode(', ', $setClause);
    
    $query = "UPDATE $table SET $setClause WHERE $where";
    $params = array_merge($data, $whereParams);
    
    $stmt = executeQuery($query, $params);
    return $stmt->rowCount();
}

/**
 * دالة حذف البيانات
 * @param string $table
 * @param string $where
 * @param array $params
 * @return int
 */
function deleteData($table, $where, $params = []) {
    $query = "DELETE FROM $table WHERE $where";
    $stmt = executeQuery($query, $params);
    return $stmt->rowCount();
}
?>