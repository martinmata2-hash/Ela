<?php
namespace Marve\Ela\MySql;

use Marve\Ela\Core\DotEnv;
use mysqli;
use RuntimeException;

class Single
{
    /** @var array<string, mysqli> */
    private static array $connections = [];
    private function __construct(){}

    public static function getConnection(?string $data_base = null): mysqli
    {
        $data_base = ($data_base === null || $data_base === "")
            ? DotEnv::getDB()
            : $data_base;

        $host = DotEnv::getHost();
        $user = DotEnv::getUser();
        $password = DotEnv::getPassword();
        $key = hash('sha256', implode("\0", [$host, $user, $data_base, $password]));

        if (isset(self::$connections[$key])) {
            return self::$connections[$key];
        }

        try {
            $connection = new mysqli($host, $user, $password, $data_base);
        } catch (\mysqli_sql_exception $exception) {
            throw new RuntimeException(
                'No se pudo establecer la conexión MySQL.',
                0,
                $exception
            );
        }

        if ($connection->connect_errno !== 0) {
            $connection->close();
            throw new RuntimeException('No se pudo establecer la conexión MySQL.');
        }

        self::$connections[$key] = $connection;
        return $connection;
    }

    /**
     * Cierra las conexiones compartidas.
     */
    public function closeConnection(): void
    {
        foreach (self::$connections as $connection) {
            $connection->close();
        }
        self::$connections = [];
    }
}