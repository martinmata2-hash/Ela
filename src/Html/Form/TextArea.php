<?php
namespace Marve\Ela\Html\Form;

use Marve\Ela\Html\Interfaces\FormInterface;

class TextArea extends Element implements FormInterface
{
    protected $textValue = "";

    public function __construct()
    {
        parent::__construct();
    }

    public function fields(string $name, string $id = '', string $title = '', string $clases = '')
    {
        parent::fields($name, $id, $title, $clases);
        return $this;
    }

    public function validation(string $type, bool $unique = false, string $model = '', bool $required = false, int $length = 0)
    {
        parent::validation($type, $unique, $model, $required, $length);
        return $this;
    }

    public function value($textValue = '')
    {
        $this->textValue = $textValue;
        return $this;
    }

    protected function renderControl(): string
    {
        return "<textarea"
            . $this->setArgument("class", "form-control " . $this->clases)
            . $this->setArgument("name", $this->name)
            . $this->setArgument("id", $this->id)
            . " style=\"width: 100%; height: 8rem;\""
            . $this->valid
            . ">" . $this->escapeHtml($this->textValue) . "</textarea>";
    }

    public function render()
    {
        return "<div class=\"form-floating mb-3\">"
            . $this->renderControl()
            . "<label" . $this->setArgument("for", $this->id) . ">"
            . $this->escapeHtml($this->title)
            . "</label></div>";
    }

    public function renderSimple()
    {
        return $this->renderControl();
    }
}
