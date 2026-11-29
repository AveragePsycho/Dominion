<?php
// One shared database connection for the whole request.
// Same singleton as the demo's Database.php: the constructor is private,
// so the only way to get the connection is Database::getInstance().
class Database
{
    private static $instance = null;
    private $conn;

    private function __construct()
    {
        // Loads $host, $dbname, $user and $pass.
        require '../core/config.php';

        // charset=utf8mb4 lets names contain any character, including emoji.
        $this->conn = new PDO(
            "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
            $user,
            $pass
        );

        // Turn SQL errors into exceptions, as in the demo.
        $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        // fetch() and fetchAll() return rows as associative arrays
        // ($row['username']), so we don't have to pass PDO::FETCH_ASSOC every time.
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
