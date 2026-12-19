<?php
namespace Marve\Ela\Html\Form;

use InvalidArgumentException;
use Marve\Ela\Html\Interfaces\FormInterface;

class GrupoSelect extends Select implements FormInterface
{
    protected $buttons;
    protected $inputs;

    public function __construct()
    {
        parent::__construct();
        $this->buttons = [];
        $this->inputs = [];
    }

    public function button(string $link, string $icono, string $id, string $onlcik = "")
    {
        if ($onlcik !== "") {
            throw new InvalidArgumentException("Inline onclick handlers are not supported.");
        }

        $this->buttons[] = ["link" => $link, "icono" => $icono, "buttonId" => $id];
        return $this;
    }

    public function input(string $name, string $id, string $value, string $class)
    {
        $this->inputs[] = ["name" => $name, "id" => $id, "value" => $value, "class" => $class];
        return $this;
    }

    protected function renderGroupContent(): string
    {
        $html = $this->renderSelectControl();
        foreach ($this->inputs as $input) {
            $html .= "<input"
                . $this->setArgument("class", "form-control " . $input["class"])
                . $this->setArgument("id", $input["id"])
                . $this->setArgument("name", $input["name"])
                . $this->setArgument("value", $input["value"])
                . ">";
        }

        foreach ($this->buttons as $button) {
            $html .= "<span class=\"input-group-text\"><a"
                . $this->setArgument("class", "btn btn-primary box")
                . $this->setArgument("id", $button["buttonId"])
                . $this->setUrlArgument("href", $button["link"])
                . "><i" . $this->setArgument("class", "fa " . $button["icono"]) . "></i></a></span>";
        }

        return $html;
    }

    public function render()
    {
        return "<div class=\"input-group form-floating\">"
            . $this->renderGroupContent()
            . "<label" . $this->setArgument("for", $this->id) . ">"
            . $this->escapeHtml($this->title)
            . "</label></div>";
    }

    public function renderSimple()
    {
        return $this->renderGroupContent();
    }
}
