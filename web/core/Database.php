<?php
// One shared database connection for whole requests.
// Only way to get the connection is Database::getInstance().
class Database
{
    private static $instance = null;
    private $conn;

    private function __construct()
    {
        // Loads $host, $dbname, $user and $pass.
        require '../core/config.php';

        // charset=utf8mb4 allows emojis (funny).
        $this->conn = new PDO(
            "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
            $user,
            $pass
        );

        //SQL errors into exceptions.
        $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        // fetch() and fetchAll() return associative arrays
        // ($row['username']), so no passing PDO::FETCH_ASSOC every time.
        $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    }

    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new Database();
        }
        return self::$instance->conn;
    }
}
