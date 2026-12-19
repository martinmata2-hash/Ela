<?php
namespace Marve\Ela\MySql;

use LogicException;
use Marve\Ela\Core\DotEnv;
use Marve\Ela\MySql\Single;

abstract class ConnectionSingleton extends Single
{    
    protected $connection;
    protected $data_base;
    public function __construct(string $data_base)
    {
        if ($data_base === "") {
            $data_base = DotEnv::getDB();
        }

        $this->data_base = $data_base;
        $this->connection = Single::getConnection($data_base);
    }
    
    /**
     * 
     * @param string $data_base
     * @return bool
     */
    protected function isConected(?string $data_base = null):bool
    {
        if ($data_base !== null && $data_base !== $this->data_base) {
            throw new LogicException('La conexión no puede cambiar de base de datos.');
        }

        $this->connection = Single::getConnection($this->data_base);

        try 
        {
            return $this->connection->query('SELECT 1') !== false;
        } 
        catch (\mysqli_sql_exception) 
        {
            return false;
        }
    }
    
    /**
     *
     * @param string $data_base
     * @return bool;
     */
    protected function selectDB(string $data_base):bool
    {
        if ($data_base !== $this->data_base) {
            throw new LogicException('La conexión no puede cambiar de base de datos.');
        }

        $this->connection = Single::getConnection($this->data_base);
        return true;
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
