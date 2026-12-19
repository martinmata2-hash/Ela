<?php
namespace Marve\Ela\Html\Form;

use InvalidArgumentException;
use Marve\Ela\Html\Interfaces\FormInterface;

/**
 * Diviciones en forma
 */
class Seccion extends Element implements FormInterface
{
    /**
     * 
     * @var string
     */
    protected $valor;
    protected $sectionMode;
       
    /**
     * Agrega diviciones a la forma
     * @param string $base_datos
     */
    public function __construct()
    {
        parent::__construct();       
        $this->valor = "4";
        $this->sectionMode = null;
    }

    /**
     * Summary of fields
     * @param string $name
     * @param string $id
     * @param string $title
     * @param string $clases
     * @return static
     */
    public function fields(string $name, string $id = '', string $title = '', string $clases = '')
    {            
        parent::fields($name,$id,$title,$clases);  
        return $this;
    }

    /**
     * Summary of value
     * @param mixed $value
     * @return static
     */
    public function value($value='')
    {                
        $validInteger = is_int($value)
            || (is_string($value) && preg_match('/^\d+$/D', $value));
        if (!$validInteger || !in_array((int) $value, [1, 2, 3, 4, 6, 12], true)) {
            throw new InvalidArgumentException("Section width must be a divisor of 12 between 1 and 12.");
        }

        $this->valor = (int) $value;
        return $this;
    }

    public function openSection()
    {
        $this->sectionMode = "open";
        return $this;
    }

    public function closeSection()
    {
        $this->sectionMode = "close";
        return $this;
    }

    public function render() 
    { 
        $opensSection = $this->sectionMode === null
            ? $this->name === "inicio"
            : $this->sectionMode === "open";
        if($opensSection)
            return "<div"
                . $this->setArgument("class", "col-md-" . $this->valor . " " . $this->clases)
                . $this->setArgument("id", $this->id)
                . ">"
                . ($this->title !== "" ? "<h3>" . $this->escapeHtml($this->title) . "</h3>" : "");
        else return "</div>";
    }
    
    
    public function renderSimple() 
    { 
        return $this->render();
    }

}