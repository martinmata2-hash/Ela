<?php
namespace Marve\Ela\Html\Form;

use Marve\Ela\Core\Generic;
use Marve\Ela\Html\Interfaces\FormInterface;

class Select extends Element implements FormInterface
{
    protected $Multiple;
    protected $selected = 0;

    public function __construct()
    {
        parent::__construct();
        $this->Multiple = false;
        $this->list = "";
    }

    public function options(array $array = [], $selected = null)
    {
        if ($selected !== null) {
            $this->selected = $selected;
        }

        if ($array === []) {
            return $this;
        }

        foreach ($array as $key => $value) {
            $selectedText = (string) $key === (string) $this->selected ? " selected" : "";
            $this->list .= "<option"
                . $this->setArgument("value", $key)
                . $selectedText
                . ">" . $this->escapeHtml($value) . "</option>";
        }

        return $this;
    }

    public function hidden(string $name, string $id, string $value = " ", string $class = " ")
    {
        parent::hidden($name, $id, $value, $class);
        return $this;
    }

    public function fields(string $name, string $id = '', string $title = '', string $clases = '')
    {
        parent::fields($name, $id, $title, $clases);
        return $this;
    }

    public function fromDB($data_base, $table, string $name, string $id, string $selected = "0", string $condition = "0", string $ordered = "0")
    {
        $this->selected = $selected;
        $options = (new Generic($data_base, $table))
            ->list($name, $id, $selected, $condition, $ordered);
        $this->list = is_string($options) ? $options : "";

        return $this;
    }

    public function value($valor = '')
    {
        $this->selected = $valor;
        return $this;
    }

    public function validation(string $type, bool $unique = false, string $model = '', bool $required = false, int $length = 0)
    {
        parent::validation($type, $unique, $model, $required, $length);
        return $this;
    }

    public function multiple()
    {
        $this->Multiple = true;
        return $this;
    }

    protected function renderSelectControl(): string
    {
        $multiple = $this->Multiple ? " multiple size=\"4\" aria-label=\"multiple\" style=\"height:150px !important\"" : "";

        return $this->renderHiddenElements()
            . "<select"
            . $this->setArgument("class", "form-select " . $this->clases)
            . $this->setArgument("name", $this->name)
            . $this->setArgument("id", $this->id)
            . $multiple
            . $this->valid
            . "><option value=\"0\">Selecciona</option>"
            . $this->list
            . "</select>";
    }

    public function render()
    {
        return "<div class=\"form-floating mb-3\">"
            . $this->renderSelectControl()
            . "<label" . $this->setArgument("for", $this->id) . ">"
            . $this->escapeHtml($this->title)
            . "</label></div>";
    }

    public function renderSimple()
    {
        return $this->renderSelectControl();
    }
}
