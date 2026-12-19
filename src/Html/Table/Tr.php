<?php
namespace Marve\Ela\Html\Table;

use InvalidArgumentException;
use Marve\Ela\Html\ElementValidation;
use Marve\Ela\Html\Interfaces\FormInterface;
use RuntimeException;

class Tr extends ElementValidation
{
    protected $headerTr = false;
    protected $bodyTr = false;
    protected $html = "";
    protected $gridcss = false;

    public function __construct()
    {
        $this->headerTr = false;
        $this->bodyTr = false;
        $this->gridcss = false;
        $this->html = "";
    }

    public function htr(string $id = "")
    {
        $this->headerTr = true;
        $this->html .= "<tr"
            . $this->setArgument("class", $this->gridcss ? "ui-jqgrid-labels" : null)
            . $this->setArgument("id", $id)
            . ">";
        return $this;
    }

    public function th($width, string $txt = "", string $id = "", int $span = 1, ?FormInterface $elemento = null, $class = "")
    {
        if ($this->headerTr) {
            if ($span < 1) {
                throw new InvalidArgumentException("Table header colspan must be greater than zero.");
            }

            $classes = $this->gridcss
                ? "ui-state-default ui-th-column ui-th-ltr " . $class
                : $class;
            $elementos = $elemento === null ? "" : $this->renderElement($elemento);

            $this->html .= "<th"
                . $this->setArgument("class", $classes)
                . $this->setArgument("width", $width)
                . $this->setArgument("id", $id)
                . $this->setArgument("colspan", $span)
                . ">" . $this->escapeHtml($txt) . $elementos . "</th>";
        }

        return $this;
    }

    public function tr(string $id = "", string $class = "")
    {
        if ($this->bodyTr) {
            $this->html .= "</tr>";
        }

        $this->bodyTr = true;
        $this->html .= "<tr"
            . $this->setArgument("id", $id)
            . $this->setArgument("class", $class)
            . ">";

        return $this;
    }

    public function td(string $txt = "", string $id = "", int $span = 1, ?FormInterface $elemento = null, $class = "")
    {
        if ($this->bodyTr) {
            if ($span < 0) {
                throw new InvalidArgumentException("Table cell colspan cannot be negative.");
            }

            $hidden = $span === 0;
            $colspan = $hidden ? 1 : $span;
            $elementos = $elemento === null ? "" : $this->renderElement($elemento);

            $this->html .= "<td"
                . $this->setArgument("id", $id)
                . $this->setArgument("colspan", $colspan)
                . $this->setArgument("style", $hidden ? "display:none;" : null)
                . $this->setArgument("class", $class)
                . ">" . $this->escapeHtml($txt) . $elementos . "</td>";
        }

        return $this;
    }

    protected function renderElement(FormInterface $elemento): string
    {
        $html = $elemento->renderSimple();
        if (!is_string($html)) {
            throw new RuntimeException("Table cell elements must render HTML strings.");
        }

        return $html;
    }

    public function renderSimple()
    {
        return $this->html . ($this->bodyTr ? "</tr>" : "");
    }
}
