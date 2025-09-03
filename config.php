<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
date_default_timezone_set('Asia/Shanghai');

define('DB_HOST', '172.18.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'flickiri');	//数据库名称
define('DB_USER', 'root');	//用户名
define('DB_PASS', '123456');	//密码
define('DB_CHARSET', 'utf8mb4');

define('SITE_URL', 'www.dkym.cn');
define('SITE_NAME', '定位分销系统');
define('ADMIN_DIR', 'admin');
define('SESSION_NAME', 'location_session');

define('ROOT_PATH', dirname(__FILE__));
define('ADMIN_PATH', ROOT_PATH . '/' . ADMIN_DIR);
define('SALT', 'Lk9$mN#pQ2rS@tU5vW7xY!zA3bC6dE8f');
define('TOKEN_EXPIRE', 3600 * 24);
define('PAGE_SIZE', 20);
define('UPLOAD_PATH', ROOT_PATH . '/uploads');
define('UPLOAD_MAX_SIZE', 5 * 1024 * 1024);

if (!file_exists(UPLOAD_PATH)) {
    mkdir(UPLOAD_PATH, 0777, true);
}

if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

class Database {
    private static $instance = null;
    private $connection;
    
    private function __construct() {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $this->connection = new PDO($dsn, DB_USER, DB_PASS);
            $this->connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->connection->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            $this->connection->exec("SET NAMES " . DB_CHARSET);
            $this->connection->exec("SET time_zone = '+8:00'");
        } catch (PDOException $e) {
            error_log("数据库连接失败: " . $e->getMessage());
            die("数据库连接失败，请检查配置或联系管理员。");
        }
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function getConnection() { return $this->connection; }
    
    public function query($sql, $params = []) {
        $stmt = $this->connection->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }
    
    public function fetchRow($sql, $params = []) { $stmt = $this->query($sql, $params); return $stmt ? $stmt->fetch() : false; }
    public function fetchAll($sql, $params = []) { $stmt = $this->query($sql, $params); return $stmt ? $stmt->fetchAll() : []; }
    
    public function insert($table, $data) {
        $fields = array_keys($data);
        $values = array_map(function($field) { return ':' . $field; }, $fields);
        $sql = "INSERT INTO `$table` (`" . implode('`, `', $fields) . "`) VALUES (" . implode(', ', $values) . ")";
        $this->query($sql, $data);
        return $this->connection->lastInsertId();
    }
    
    public function update($table, $data, $where, $whereParams) {
        $set = [];
        foreach ($data as $field => $value) {
            $set[] = "`$field` = :{$field}";
        }
        
        $params = array_merge($data, $whereParams);
        
        $sql = "UPDATE `$table` SET " . implode(', ', $set) . " WHERE $where";
        
        return $this->query($sql, $params)->rowCount() > 0;
    }
    
    public function delete($table, $where, $params = []) {
        $sql = "DELETE FROM `$table` WHERE $where";
        return $this->query($sql, $params)->rowCount() > 0;
    }
    
    public function beginTransaction() { return $this->connection->beginTransaction(); }
    public function commit() { return $this->connection->commit(); }
    public function rollback() { return $this->connection->rollback(); }
}

function db() {
    return Database::getInstance();
}
?>