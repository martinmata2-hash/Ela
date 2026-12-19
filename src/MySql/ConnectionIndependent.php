<?php
namespace Marve\Ela\MySql;

use Marve\Ela\Core\DotEnv;

abstract class ConnectionIndependent
{
    protected $connection;
    protected $data_base;

    public function __construct(string $data_base)
    {
        if ($data_base === "") {
            throw new \InvalidArgumentException('La base de datos no puede estar vacía.');
        }

        $this->connection = $this->openConnection($data_base);
        $this->data_base = $data_base;
    }

    /**
     * Comprueba la conexión y, si está caída, la reemplaza por una nueva.
     * @param string|null $data_base
     * @return bool
     */
    protected function isConected(?string $data_base = null): bool
    {
        $targetDatabase = $data_base ?? $this->data_base;

        if (!$this->connectionIsAlive()) {
            $this->replaceConnection($targetDatabase);
            return true;
        }

        if ($data_base !== null && $data_base !== $this->data_base) {
            return $this->selectDB($data_base);
        }

        return true;
    }

    /**
     * Selecciona la base y actualiza el estado solo si la operación tuvo éxito.
     * @param string $data_base
     * @return bool
     */
    protected function selectDB(string $data_base): bool
    {
        if ($data_base === "") {
            throw new \InvalidArgumentException('La base de datos no puede estar vacía.');
        }

        try {
            if ($this->connection instanceof \mysqli && $this->connection->select_db($data_base)) {
                $this->data_base = $data_base;
                return true;
            }
        } catch (\mysqli_sql_exception) {
            // Una nueva conexión distingue una caída del enlace de un cambio de base.
        }

        $this->replaceConnection($data_base);
        return true;
    }

    /**
     * Crea una base con un identificador citado como identificador SQL.
     * @param string $name
     * @return bool|\mysqli_result
     */
    protected function createDB(string $name)
    {
        if ($name === "" || str_contains($name, "\0")) {
            throw new \InvalidArgumentException('El nombre de la base de datos no es válido.');
        }

        $this->isConected();
        $name = '`' . str_replace('`', '``', $name) . '`';
        $query = "CREATE DATABASE IF NOT EXISTS $name DEFAULT CHARACTER SET utf8 COLLATE utf8_spanish_ci";
        return $this->connection->query($query);
    }

    public function closeConnection(): void
    {
        if ($this->connection instanceof \mysqli) {
            $this->connection->close();
            $this->connection = null;
        }
    }

    private function connectionIsAlive(): bool
    {
        if (!$this->connection instanceof \mysqli) {
            return false;
        }

        try {
            return $this->connection->query('SELECT 1') !== false;
        } catch (\mysqli_sql_exception) {
            return false;
        }
    }

    private function replaceConnection(string $data_base): void
    {
        $connection = $this->openConnection($data_base);
        $previousConnection = $this->connection;
        $this->connection = $connection;
        $this->data_base = $data_base;

        if ($previousConnection instanceof \mysqli) {
            $previousConnection->close();
        }
    }

    private function openConnection(string $data_base): \mysqli
    {
        try {
            $connection = new \mysqli(
                DotEnv::getHost(),
                DotEnv::getUser(),
                DotEnv::getPassword(),
                $data_base
            );
        } catch (\mysqli_sql_exception $exception) {
            throw new \RuntimeException(
                'No se pudo establecer la conexión MySQL.',
                0,
                $exception
            );
        }

        if ($connection->connect_errno !== 0) {
            $connection->close();
            throw new \RuntimeException('No se pudo establecer la conexión MySQL.');
        }

        return $connection;
    }
}
