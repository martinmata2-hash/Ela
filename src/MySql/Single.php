<?php
namespace Marve\Ela\MySql;

use Marve\Ela\Core\DotEnv;
use mysqli;

class Single
{
    private static $instance;
    /**
     * Conexion a bd
     * @var mysqli|null
     */
    private $con;
    private function __construct(){}

    private static function getInstance()
    {
        if(self::$instance == null)
        {            
            self::$instance = new Single();
            self::$instance->con = new mysqli(DotEnv::getHost(), DotEnv::getUser(), DotEnv::getPassword(), DotEnv::getDB());
        }
        return self::$instance;
    }

    private static function initConnection()
    {
        $db = self::getInstance();        
        return $db; 
    }

    public static function getConnection()
    {       
        $db = self::initConnection();
        return $db->con;       
    }

    /**
     * Closes the connection (useful for cleanup, e.g., application shutdown).
     */
    public function closeConnection(): void
    {
        if (self::$instance) {
            $this::$instance->con->close();
            $this::$instance = null;
        }
    }
}