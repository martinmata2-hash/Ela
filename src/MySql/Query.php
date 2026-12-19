<?php
namespace Marve\Ela\MySql;

use stdClass;

abstract class Query extends ConnectionSingleton
{

    protected $error;
    public $data_base;

    function __construct(string $data_base)
    {
        $this->error = new Error();
        parent::__construct($data_base);
        if ($this->connection->select_db($data_base))
        {
            if ($resultado = $this->connection->query("SHOW TABLES LIKE 'eliminados'"))
            {
                if ($resultado->num_rows == 0) $this->connection->query($this->sqlTable());
            }
        }
        $this->data_base = $data_base;
    }
   
    /**
     * Summary of insert
     * @param string $table
     * @param stdClass $data
     * @param string $user
     * @return int
     */
    protected function insert(string $table, stdClass $data, string $user = "0"): int
    {
        $columns = [];
        $params = [];
        foreach ($data as $key => $value) {
            $columns[] = $this->quoteIdentifier($key);
            $params[] = $value;
        }

        if ($columns === []) {
            $this->error->report(get_class($this) . __METHOD__, 'No hay campos para insertar.', $user);
            return 0;
        }

        $query = "INSERT INTO " . $this->quoteIdentifierPath($table)
            . " (" . implode(", ", $columns) . ") VALUES ("
            . implode(", ", array_fill(0, count($columns), "?")) . ")";

        if (!$this->executePrepared($query, $params, $user)) {
            return 0;
        }

        return $this->connection->insert_id;
    }

    /**
     *
     * @param string $table
     * @param stdClass $data
     * @param string $user
     * @return int
     */
    protected function replace(string $table, stdClass $data, string $user = "0"): int
    {
        $columns = [];
        $params = [];
        foreach ($data as $key => $value) {
            $columns[] = $this->quoteIdentifier($key);
            $params[] = $value;
        }

        if ($columns === []) {
            $this->error->report(get_class($this) . __METHOD__, 'No hay campos para reemplazar.', $user);
            return 0;
        }

        $query = "REPLACE INTO " . $this->quoteIdentifierPath($table)
            . " (" . implode(", ", $columns) . ") VALUES ("
            . implode(", ", array_fill(0, count($columns), "?")) . ")";

        if (!$this->executePrepared($query, $params, $user)) {
            return 0;
        }

        return $this->connection->insert_id;
    }

    /**
     *
     * @param string $table
     * @param stdClass $data
     * @param string $id
     * @param string $column
     * @param string $user
     * @return int
     */
    protected function update(string $table, stdClass $data, string $id, string $column, string $user = "0"):int
    {
        $assignments = [];
        $params = [];
        foreach ($data as $key => $value) {
            $assignments[] = $this->quoteIdentifier($key) . " = ?";
            $params[] = $value;
        }

        if ($assignments === []) {
            $this->error->report(get_class($this) . __METHOD__, 'No hay campos para actualizar.', $user);
            return 0;
        }

        $params[] = $id;
        $query = "UPDATE " . $this->quoteIdentifierPath($table)
            . " SET " . implode(", ", $assignments)
            . " WHERE " . $this->quoteIdentifierPath($column) . " = ?";

        if (!$this->executePrepared($query, $params, $user)) {
            return 0;
        }

        return is_numeric($id) ? (int) $id : 1;
    }

    /**
     *
     * @param string $table
     * @param string $id
     * @param string $column
     * @param string $user
     * @return int
     */
    protected function delete(string $table, string $id, string $column, $user = "0"): int
    {
        $query = "DELETE FROM " . $this->quoteIdentifierPath($table)
            . " WHERE " . $this->quoteIdentifierPath($column) . " = ?";

        if (!$this->executePrepared($query, [$id], $user)) {
            return 0;
        }

        $data = new stdClass();
        $data->EliTabla = $table;
        $data->EliCampoID = $id;
        $data->EliCampoNombre = $column;
        $this->insert("eliminados", $data, $user);

        return 1;
    }

    /**
     *
     * @param string $table
     * @param string $condition
     * @param string $user
     * @return int
     */
    protected function deleteEspecial(string $table, string $condition, string $user = "0"): int
    {
        if ($this->selectDB($this->data_base))
        {
            try
            {
                $query = "DELETE FROM $table WHERE $condition";
                $result = $this->connection->query($query);
                if ($result !== FALSE)
                {
                    return 1;
                }
                else
                {
                    $this->error->report(get_class($this) . __METHOD__, $query . "  " . $this->connection->error, $user);
                }
            }
            catch (\Exception $e)
            {
                $this->error->report(get_class($this) . __METHOD__, $query . "  " . $e->getMessage() . $user);
            }
        }
        else
        {
            return 0;
        }
        return 0;
    }

    /**
     * 
     * @param string $columns
     * @param string $table
     * @param string $column_selected
     * @param string $column_value
     * @param string $where
     * @param string $orderby
     * @param string $limit
     * @return number|string
     */
    protected function options(string $columns, string $table, string $column_selected, string $column_value = "0", string $where = "0", string $orderby = "0", string $limit = "0")
    {
        $options = "";
        if ($this->selectDB($this->data_base))//estaConectado($this->data_base))
        {
            try
            {
                $query = "SELECT $columns FROM " . $table;
                if ($where != "0") $query .= " WHERE " . $where;
                if ($orderby != "0") $query .= " ORDER BY " . $orderby;
                if ($limit != 0) $query .= " Limit " . $limit;
                $result = $this->connection->query($query);
                //$this->error->report("optons", $query , 1);
                while ($fila = $result->fetch_object())
                {
                    $sltd = "";
                    if ($column_value == $fila->$column_selected) $sltd = " selected ";

                    $value = htmlspecialchars((string) $fila->id, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
                    $label = htmlspecialchars((string) $fila->name, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
                    $options .= "<option value=\"" . $value . "\" " . $sltd . ">" . $label . "</option>";
                }

                return (strlen($options) > 0) ? $options : 0;
            }
            catch (\Exception $e)
            {
                $this->error->report(get_class($this) . __METHOD__, $query . "  " . $e->getMessage(), "admin");
            }
        }
        else
            return 0;
        return 0;
    }
    
    /**
     * 
     * @param string $columns
     * @param string $table
     * @param string $where
     * @param string $orderby
     * @param string $groupby
     * @param string $limit
     * @param string $user
     * @return array|number
     */
    protected function query(string $columns, string $table, string $where = "0", string $orderby = "0", string $groupby = "0", string $limit = "0", string $user = "0")
    {
        $data = array();
        if ($this->selectDB($this->data_base))
        {
            try
            {
                $query = "SELECT " . $columns . " FROM " .$table;
                if ($where != "0") $query .= " WHERE " . $where;
                if ($groupby != "0") $query .= " GROUP BY " .$groupby;
                if ($orderby != "0") $query .= " ORDER BY " . $orderby;
                if ($limit != "0") $query .= " Limit " . $limit;
                //$this->error->report("aqui", $query);
                $result = $this->connection->query($query);
                while ($fila = $result->fetch_object())
                {
                    $data[] = $fila;
                }
                return $data;
            }
            catch (\Exception $e)
            {
                $this->error->report(get_class($this) . __METHOD__, $query . "  " . $e->getMessage(), $user);
            }
        }
        else
            return 0;
        return 0;
    }

    /**
     * Ejecuta una consulta preparada y devuelve sus filas como objetos.
     * @param string $query
     * @param array $params
     * @return array
     */
    protected function queryPreparedRows(string $query, array $params = []): array
    {
        $statement = null;

        try {
            $statement = $this->prepareStatement($query, $params);

            if (!$statement->execute()) {
                throw new \RuntimeException('No se pudo ejecutar la consulta MySQL: ' . $statement->error);
            }

            $metadata = $statement->result_metadata();
            if ($metadata === false) {
                return [];
            }

            $row = [];
            $resultReferences = [];
            foreach ($metadata->fetch_fields() as $field) {
                $row[$field->name] = null;
                $resultReferences[] = &$row[$field->name];
            }
            $metadata->free();

            if (!$statement->bind_result(...$resultReferences)) {
                throw new \RuntimeException('No se pudieron enlazar los resultados MySQL: ' . $statement->error);
            }

            $data = [];
            while (true) {
                $fetched = $statement->fetch();
                if ($fetched === null) {
                    break;
                }
                if ($fetched === false) {
                    throw new \RuntimeException('No se pudieron leer los resultados MySQL: ' . $statement->error);
                }

                $record = [];
                foreach ($row as $name => $value) {
                    $record[$name] = $value;
                }
                $data[] = (object) $record;
            }

            return $data;
        } catch (\RuntimeException $exception) {
            $this->error->report(
                get_class($this) . __METHOD__,
                $query . " " . $exception->getMessage()
            );
            throw $exception;
        } finally {
            if ($statement instanceof \mysqli_stmt) {
                $statement->close();
            }
        }
    }

    protected function executePrepared(string $query, array $params = [], string $user = "0"): bool
    {
        $statement = null;

        try {
            $statement = $this->prepareStatement($query, $params);
            if (!$statement->execute()) {
                throw new \RuntimeException('No se pudo ejecutar la consulta MySQL: ' . $statement->error);
            }

            return true;
        } catch (\RuntimeException $exception) {
            $this->error->report(
                get_class($this) . __METHOD__,
                $query . " " . $exception->getMessage(),
                $user
            );
            return false;
        } finally {
            if ($statement instanceof \mysqli_stmt) {
                $statement->close();
            }
        }
    }

    protected function quoteIdentifier(string $identifier): string
    {
        if ($identifier === "" || str_contains($identifier, "\0")) {
            throw new \InvalidArgumentException('El identificador SQL no es válido.');
        }

        return '`' . str_replace('`', '``', $identifier) . '`';
    }

    protected function quoteIdentifierPath(string $identifier): string
    {
        $parts = explode('.', $identifier);
        $quotedParts = [];

        foreach ($parts as $part) {
            if ($part === "") {
                throw new \InvalidArgumentException('La ruta del identificador SQL no es válida.');
            }
            $quotedParts[] = $this->quoteIdentifier($part);
        }

        return implode('.', $quotedParts);
    }

    private function prepareStatement(string $query, array $params): \mysqli_stmt
    {
        $this->selectDB($this->data_base);
        $statement = $this->connection->prepare($query);

        if ($statement === false) {
            throw new \RuntimeException('No se pudo preparar la consulta MySQL: ' . $this->connection->error);
        }

        try {
            $this->bindPreparedParameters($statement, $params);
        } catch (\Throwable $exception) {
            $statement->close();
            throw $exception;
        }

        return $statement;
    }

    private function bindPreparedParameters(\mysqli_stmt $statement, array $params): void
    {
        if ($params === []) {
            return;
        }

        $types = '';
        $values = array_values($params);
        foreach ($values as $value) {
            if (is_int($value) || is_bool($value)) {
                $types .= 'i';
            } elseif (is_float($value)) {
                $types .= 'd';
            } elseif (is_string($value) || $value === null) {
                $types .= 's';
            } else {
                throw new \InvalidArgumentException('Los parámetros SQL deben ser valores escalares o null.');
            }
        }

        $references = [];
        foreach ($values as $index => &$value) {
            $references[$index] = &$value;
        }
        unset($value);

        if (!$statement->bind_param($types, ...$references)) {
            throw new \RuntimeException('No se pudieron enlazar los parámetros MySQL: ' . $statement->error);
        }
    }

    /**
     * 
     * @param string $table
     * @param stdClass $data
     * @param string $where
     * @param string $user
     * @return int
     */
    protected function updateEspecial(string $table, stdClass $data, string $where, string $user = "0"): int
    {
        if ($this->selectDB($this->data_base))
        {
            $queryelements = "";
            $query = "Update " . $table . " SET ";
            foreach ($data as $key => $value)
            {
                $queryelements .= "$key = $value,";
            }
            $queryelements = rtrim($queryelements, ',');
            $query .= $queryelements;
            if ($where != "0") $query .= " WHERE " . $where;
            //$this->error->reporte ( get_class ( $this ) . __METHOD__, $query . " ", $user );
            try
            {
                $result = $this->connection->query($query);
                if ($result !== FALSE)
                {
                    return 1;
                }
                else
                {
                    $this->error->report(get_class($this) . __METHOD__, $query . "  " . $this->connection->error, $user);
                }
            }
            catch (\Exception $e)
            {
                $this->error->report(get_class($this) . __METHOD__, $query . "  " . $e->getMessage(), $user);
                
            }
        }
        else
            return 0;
        return 0;
    }
    
    /**
     * 
     * @param string $table
     * @param string $id
     * @param string $condition
     * @return array|number
     */
    protected function lastRecord(string $table, string $id, string $condition = "0")
    {
        $data = array();
        if ($this->selectDB($this->data_base))
        {
            try
            {
                $query = "SELECT MAX($id) as ultimo FROM $table";
                if($condition != 0)
                    $query .= " where $condition";
                //$this->error->reporte("aqui", $query);
                $result = $this->connection->query($query);
                while ($fila = $result->fetch_object())
                {
                    $data[] = $fila;
                }
                return $data;
            }
            catch (\Exception $e)
            {
                $this->error->report(get_class($this) . __METHOD__, $query . "  " . $e->getMessage());
            }
        }
        else
            return 0;
        return 0;
    }

    public function openQuery($query)
    {
        $this->selectDB($this->data_base);
        return $this->connection->query($query);
    }
    
    public function escape(string $string)
    {
        return $this->connection->real_escape_string($string);
    }

    /**
     *
     * @return string Estructura para base de datos mysql
     */
    private function sqlTable()
    {
        $mysql = "
            
			CREATE TABLE IF NOT EXISTS `eliminados` (
			  `EliID` int(11) NOT NULL AUTO_INCREMENT,
			  `EliTabla` varchar(40) NOT NULL,
			  `EliCampoID` int(11) NOT NULL ,
			  `EliCampoNombre` varchar(40) NOT NULL,
			  `updated` tinyint(1) NOT NULL,
			  PRIMARY KEY (`EliID`)
			) ENGINE=InnoDB  DEFAULT CHARSET=latin1 AUTO_INCREMENT=1 ;";
        return $mysql;
    }
}
