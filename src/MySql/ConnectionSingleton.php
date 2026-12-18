<?php
namespace Marve\Ela\MySql;

use Marve\Ela\MySql\Single;

abstract class ConnectionSingleton extends Single
{    
    protected $connection;
    protected $data_base;
    public function __construct(string $data_base)
    {
        $this->connection = $this->getConnection(); 
        if(!$this->connection->select_db($data_base))
        {
            $this->createDB($data_base);
            $this->connection->select_db($data_base);
        }
        $this->data_base = $data_base;
    }
    
    /**
     * 
     * @param string $data_base
     * @return bool
     */
    protected function isConected(?string $data_base = null):bool
    {
       if ($data_base !== null) 
        {
            $this->data_base = $data_base;
        }

        try 
        {
            $connected = $this->connection->query('SELECT 1') !== false;
        } 
        catch (\mysqli_sql_exception) 
        {
            $connected = false;
        }

        if (!$connected) 
        {
            $this->connection = $this->getConnection();
        }

        return $this->connection->select_db($this->data_base);
    }
    
    /**
     *
     * @param string $data_base
     * @return bool;
     */
    protected function selectDB(string $data_base):bool
    {
        $this->data_base = $data_base;
        return $this->connection->select_db($data_base);
    }
    
    /**
     * 
     * @param string $name
     * @return bool|\mysqli_result
     */
    protected function createDB(string $name)
    {
        $name = $this->connection->real_escape_string($name);
        $query = "CREATE DATABASE IF NOT EXISTS $name DEFAULT CHARACTER SET utf8 COLLATE utf8_spanish_ci";
        return $this->connection->query($query);
    }

    public function Transaction()
    {
        $this->connection->begin_transaction();
    }
    public function Rollback()
    {
        $this->connection->rollback();
    }

    public function Error()
    {
        return $this->connection->error;
    }
    public function Commit()
    {
        $this->connection->commit();
    }
}
