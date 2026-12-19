<?php
namespace Marve\Ela\Html\Form;

use Marve\Ela\Html\Interfaces\FormInterface;

class Input extends Element implements FormInterface
{
    protected $value = null;
    protected $step = null;
    protected $type;
    protected $auto;

    public function __construct(string $type)
    {
        parent::__construct();
        $this->type = $type;
        $this->auto = false;
    }

    public function fields(string $name, string $id = '', string $title = '', string $clases = '')
    {
        parent::fields($name, $id, $title, $clases);
        return $this;
    }

    public function validation(string $type, bool $unique = false, string $model = '', bool $required = false, $length = 0)
    {
        parent::validation($type, $unique, $model, $required, $length);
        return $this;
    }

    public function hidden(string $name, string $id, string $value = " ", string $class = " ")
    {
        parent::hidden($name, $id, $value, $class);
        return $this;
    }

    public function step($step)
    {
        $this->step = $step;
        return $this;
    }

    public function value($value = '')
    {
        $this->value = $value;
        return $this;
    }

    public function autocomplete()
    {
        $this->auto = true;
        return $this;
    }

    public function data($data)
    {
        $this->data = $data;
        return $this;
    }

    protected function renderInputElement(): string
    {
        $htmlType = $this->type === "readonly" ? "text" : $this->type;
        $class = $this->type === "checkbox"
            ? "form-check-input " . $this->clases
            : "form-control " . $this->clases;
        $html = $this->renderHiddenElements();

        if ($this->type === "textarea") {
            return $html . "<textarea"
                . $this->setArgument("class", $class)
                . $this->setArgument("name", $this->name)
                . $this->setArgument("id", $this->id)
                . $this->setArgument("data-id", $this->data)
                . $this->valid
                . ">" . $this->escapeHtml($this->value) . "</textarea>";
        }

        $html .= "<input"
            . $this->setArgument("type", $htmlType)
            . $this->setArgument("class", $class)
            . $this->setArgument("name", $this->name)
            . $this->setArgument("id", $this->id)
            . $this->setArgument("data-id", $this->data)
            . $this->setArgument("step", in_array($this->type, ["number", "time"], true) ? $this->step : null)
            . ($this->type === "readonly" ? " readonly" : "")
            . ($this->auto ? " autocomplete=\"off\" aria-autocomplete=\"none\"" : "")
            . $this->valid
            . $this->setArgument("value", $this->value)
            . ">";

        return $html;
    }

    public function render()
    {
        $control = $this->renderInputElement();
        if ($this->type === "checkbox") {
            return "<div class=\"form-check\">"
                . $control
                . "<label class=\"form-check-label\""
                . $this->setArgument("for", $this->id)
                . ">" . $this->escapeHtml($this->title) . "</label></div>";
        }

        return "<div class=\"form-floating mb-3\">"
            . $control
            . "<label" . $this->setArgument("for", $this->id) . ">"
            . $this->escapeHtml($this->title)
            . "</label></div>";
    }

    public function renderSimple()
    {
        return $this->renderInputElement();
    }
}
