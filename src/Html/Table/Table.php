<?php
namespace Marve\Ela\Html\Table;

use LogicException;
use Marve\Ela\Html\Interfaces\FormInterface;

class Table extends Tr implements FormInterface
{
    protected $thead = false;
    protected $tbody = false;
    protected $title = "";
    protected $name = "";
    protected $search = false;
    protected $id = "";
    protected $started = false;

    public function __construct()
    {
        parent::__construct();
    }

    public function fields(string $name, string $id = "", string $title = "", string $clases = "")
    {
        return $this->inicio($name, $id, $title, $clases);
    }

    public function value($valor = '')
    {
        return $this;
    }

    public function inicio(string $name, string $id = '', string $title = '', string $clases = '', $grid = false, $search = false)
    {
        $this->name = $name;
        $this->id = $id;
        $this->title = $title;
        $this->search = (bool) $search;
        $this->gridcss = (bool) $grid;
        $this->headerTr = false;
        $this->bodyTr = false;
        $this->thead = false;
        $this->tbody = false;
        $this->started = true;

        $class = $this->gridcss ? "ui-jqgrid-htable table table-hover " . $clases : "table " . $clases;
        $this->html = "<table"
            . $this->setArgument("id", $this->id)
            . $this->setArgument("class", $class)
            . ">";

        return $this;
    }

    public function header(string $id = "")
    {
        $this->assertStarted();
        if ($this->tbody) {
            throw new LogicException("The table header must be created before the body.");
        }

        if (!$this->thead) {
            $this->html .= "<thead" . $this->setArgument("id", $id) . ">";
            $this->thead = true;
        }

        return $this;
    }

    public function htr(string $id = "")
    {
        if ($this->thead) {
            parent::htr($id);
        }

        return $this;
    }

    public function body(string $id = "")
    {
        $this->assertStarted();
        if ($this->thead) {
            if ($this->headerTr) {
                $this->html .= "</tr>";
                $this->headerTr = false;
            }
            $this->html .= "</thead>";
            $this->thead = false;
        }

        if (!$this->tbody) {
            $this->tbody = true;
            $this->html .= "<tbody" . $this->setArgument("id", $id) . ">";
        }

        return $this;
    }

    public function tr(string $id = "", string $clase = "")
    {
        if (!$this->thead && $this->tbody) {
            parent::tr($id, $clase);
        }

        return $this;
    }

    public function th($width, string $txt = "", string $id = "", int $span = 1, ?FormInterface $elemento = null, $class = "")
    {
        if ($this->thead) {
            parent::th($width, $txt, $id, $span, $elemento, $class);
        }

        return $this;
    }

    public function addBody($html)
    {
        if ($this->tbody) {
            if (!is_string($html)) {
                throw new \InvalidArgumentException("Raw table body content must be a string.");
            }
            $this->html .= $html;
        }

        return $this;
    }

    public function render($grid = false)
    {
        $this->assertStarted();
        $tableHtml = $this->html;

        if ($this->headerTr) {
            $tableHtml .= "</tr>";
        }
        if ($this->thead) {
            $tableHtml .= "</thead>";
        }
        if ($this->bodyTr) {
            $tableHtml .= "</tr>";
        }
        if ($this->tbody) {
            $tableHtml .= "</tbody>";
        }
        $tableHtml .= "</table>";

        $showGrid = $this->gridcss || (bool) $grid;
        $title = $this->title === "" ? "" : "<span class=\"ui-jqgrid-title\"><h6>"
            . $this->escapeHtml($this->title)
            . "</h6></span>";
        $search = $this->search
            ? "<span class=\"float-end\"><input placeholder=\"Buscar por nombre\" type=\"text\" class=\"form-control\"></span>"
            : "";

        if ($showGrid) {
            return "<div class=\"ui-jqgrid ui-widget ui-widget-content ui-corner-all ui-jqgrid-resp\">"
                . "<div class=\"ui-jqgrid-titlebar ui-jqgrid-caption ui-widget-header ui-corner-top ui-helper-clearfix table-responsive\">"
                . $title . $search . $tableHtml . "</div></div>";
        }

        return "<div class=\"table-responsive\">" . $title . $search . $tableHtml . "</div>";
    }

    public function renderSimple()
    {
        return $this->render();
    }

    private function assertStarted(): void
    {
        if (!$this->started) {
            throw new LogicException("Call inicio() or fields() before building or rendering the table.");
        }
    }
}
