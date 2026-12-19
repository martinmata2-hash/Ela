<?php
/**
 * Clase que ayuda con la paginacion
 */
namespace Marve\Ela\MySql;

use Marve\Ela\Core\DotEnv;
use Marve\Ela\Core\Session;
use Marve\Ela\Html\Table\Table;


/**
 * $OBjeto->Pagination(14, true)  //Numero de records por pagina, bool render en table o en array
 * ->Query("CliNombre as nombre, CliDireccion as domiclio")
 * ->Table("clientes inner join ventas")
 * ->Show(1); //Mostrar numero de pagin
 * @package Marve\Ela\MySql
 */
class Pagination extends QueryHelper
{    
    /**
     * Total de records en resultado
     * @var mixed
     */
    protected $total;
    /**
     * Numero de Paginas en resultado
     * @var int
     */
    protected $totalPages;

    /**
     * Numero de records pro pagina
     * @var int
     */
    protected $pageRecords;
    /**
     * Numero de Pagina actual
     * @var int
     */
    protected $pageNumber;
    
    /**
     * Define si el resultado se regresa en formato table
     * @var bool
     */
    protected $showTable;
    

    protected $title;

    protected $currentPage;

    protected $mensaje;
    public function __construct(string $table = "",string $data_base = "")
    {
        if($data_base == "")
            $data_base = DotEnv::getDB();
        parent::__construct($table,$data_base);        
                
        $this->pageRecords = 14;
        $this->showTable = false;        
        $this->currentPage= "page";
    }

    /**
     * Inicializa los valores para la paginacion
     * @param int $pageRecords 
     * @param bool $showTable 
     * @return $this 
     */
    public function Pagination($pageRecords = 14, $showTable = false)
    {
        $pageRecords = filter_var($pageRecords, FILTER_VALIDATE_INT);
        if ($pageRecords === false || $pageRecords < 1) {
            $pageRecords = 1; //
        }

        $this->pageRecords = $pageRecords;
        $this->showTable = (bool) $showTable;
        return $this;
    }
    
    /**
     * Elimina datos guardados en Session
     * @return void 
     */
    public function RemoveCache()
    {
        Session::remove($this->currentPage);
        Session::remove($this->currentPage."_data");
    }

    public function Title($title)
    {
        $this->title = $title;
        return $this;
    }

    public function Page($currentPage= "page")
    {
        $this->currentPage= $currentPage;
        return $this;
    }
    /**
     * Mostrar el paginado numero x a pantalla o regresa datos en array
     * @param int $pageNumber 
     * @return string|array 
     */
    public function Show(int $pageNumber = 1, $grid = false)
    {
        if ($pageNumber < 1) {
            throw new \InvalidArgumentException('pageNumber debe ser mayor que cero.');
        }

        $this->Count();
        $this->totalPages = (int) ceil($this->total / $this->pageRecords);
        $pageNumber = $this->totalPages > 0
            ? min($pageNumber, $this->totalPages)
            : 1;
        $this->pageNumber = $pageNumber;
        $offset = ($pageNumber - 1) * $this->pageRecords;
        $this->limit = "$offset, $this->pageRecords";
        $pagination = $this->totalPages > 0
            ? $this->Boostrap($pageNumber)
            : "";

        if($this->showTable)
        {
            $TABLE = new Table();
            $data = $this->RenderPageData();
            $title = $this->title ?? $this->table;
            $TABLE->inicio($this->table, "", $title, "table-striped", $grid)
                ->header()->htr();
            foreach ($data as $value) {
                foreach ($value as $key => $cell) {
                    $TABLE->th("", (string) $key);
                }
                break;
            }
            $TABLE->body();
            foreach ($data as $value) {
                $TABLE->tr();
                foreach ($value as $cell) {
                    $TABLE->td((string) ($cell ?? ""));
                }
            }
            return $TABLE->render() . $pagination;
        }

        return [
            "data" => $this->RenderPageData(),
            "totalRecords" => $this->total,
            "pageNumber" => $pageNumber,
            "totalPages" => $this->totalPages,
            "pagination" => $pagination,
        ];
    }

    /**
     * Obtiene el numero de datos en query 
     * @return void 
     */
    private function Count()
    {
        $query = "SELECT COUNT(*) AS total FROM (SELECT " . $this->columns
            . " FROM " . $this->table;
        if ($this->condition != "0") $query .= " WHERE " . $this->condition;
        if ($this->group != "0") $query .= " GROUP BY " . $this->group;
        $query .= ") AS pagination_count";

        $request = $this->queryPreparedRows($query, $this->conditionParams);
        $this->total = isset($request[0]) ? (int) $request[0]->total : 0;
    }

    private function RenderPageData(): array
    {
        $data = parent::Render();
        if (!is_array($data)) {
            $data = [];
        }

        return $data;
    }

    /**
     * Regresa links de paginacion con css boostrap
     * @param int $pageNumber 
     * @return string 
     */
    private function Boostrap($pageNumber)
    {
        $next = min($pageNumber + 1, $this->totalPages);
        $previous = max($pageNumber - 1, 1);
        $html = "
        <nav aria-label='Page navigation'>        
            <ul class='pagination justify-content-center'>
                <li class='page-item'>
                    <a class='page-link' href='#'>
                        <span aria-hidden='true'>Total $this->total </span>
                    </a>
                </li>
                <li class='page-item'>
                    <a class='page-link' href='" . $this->PageUrl($previous) . "' aria-label='Previous'>
                        <span aria-hidden='true'>&laquo;</span>
                        <span class='sr-only'>Previous</span>
                    </a>
                </li>";
            $count = 0;
            if($pageNumber - 3 > 0)
                $inicio = $pageNumber - 3;
            else $inicio = 1;
            for ($i=$inicio; $i <= $this->totalPages; $i++) 
            {                 
                $count++;
                if($pageNumber == $i)
                {
                    $html .= "
                    <li class='page-item active'>
                        <span class='page-link'>$i
                            <span class='sr-only'>(current)</span>
                        </span>
                    </li>";
                }
                else
                    $html .= "<li class='page-item'><a class='page-link' href='" . $this->PageUrl($i) . "'>$i</a></li>";
                if($count == 7)
                    break;
            }
        $html .= "
                <li class='page-item'>
                    <a class='page-link' href='" . $this->PageUrl($next) . "' aria-label='Next'>
                        <span aria-hidden='true'>&raquo;</span>
                        <span class='sr-only'>Next</span>
                    </a>
                </li>
            </ul>
      </nav>";
      return $html;
    }

    private function PageUrl(int $pageNumber): string
    {
        $query = $_GET;
        $query[(string) $this->currentPage] = $pageNumber;
        return "?" . htmlspecialchars(
            http_build_query($query, "", "&", PHP_QUERY_RFC3986),
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );
    }
}