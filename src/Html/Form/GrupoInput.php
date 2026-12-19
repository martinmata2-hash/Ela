<?php
namespace Marve\Ela\Html\Form;

use InvalidArgumentException;
use Marve\Ela\Html\Interfaces\FormInterface;

class GrupoInput extends Input implements FormInterface
{
    protected $inputs;
    protected $buttons;

    public function __construct(string $type)
    {
        parent::__construct($type);
        $this->buttons = [];
        $this->inputs = [];
    }

    public function button($link, $icono, $id, $onclik = "", $color = "primary", $titulo = "")
    {
        if ($onclik !== "") {
            throw new InvalidArgumentException("Inline onclick handlers are not supported.");
        }

        $this->buttons[] = [
            "link" => $link,
            "icono" => $icono,
            "buttonId" => $id,
            "color" => $color,
            "title" => $titulo,
        ];

        return $this;
    }

    public function input($name, $id, $value, $class, $union = "", $data = "")
    {
        $this->inputs[] = [
            "name" => $name,
            "id" => $id,
            "value" => $value,
            "class" => $class,
            "union" => $union,
            "data" => $data,
        ];

        return $this;
    }

    protected function renderGroupContent(): string
    {
        $html = $this->renderInputElement();

        foreach ($this->inputs as $input) {
            $html .= "<span class=\"input-group-text\">" . $this->escapeHtml($input["union"]) . "</span>"
                . "<input"
                . $this->setArgument("class", "form-control " . $input["class"])
                . $this->setArgument("name", $input["name"])
                . $this->setArgument("id", $input["id"])
                . $this->setArgument("data-id", $input["data"])
                . $this->setArgument("value", $input["value"])
                . ">";
        }

        foreach ($this->buttons as $button) {
            $html .= "<span class=\"input-group-text\"><a"
                . $this->setArgument("class", "btn btn-" . $button["color"] . " box")
                . $this->setArgument("id", $button["buttonId"])
                . $this->setUrlArgument("href", $button["link"])
                . $this->setArgument("title", $button["title"])
                . "><i" . $this->setArgument("class", "fa " . $button["icono"]) . "></i></a></span>";
        }

        return $html;
    }

    public function render()
    {
        return "<div class=\"form-floating mb-3 input-group\">"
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
