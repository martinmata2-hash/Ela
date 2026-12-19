<?php

namespace Marve\Ela\Html\Form;

use InvalidArgumentException;
use Marve\Ela\Core\Session;
use Marve\Ela\Html\Interfaces\FormInterface;
use Marve\Ela\Html\Table\Table;
use RuntimeException;

class Form extends Element implements FormInterface
{
    protected $Elements = [];
    protected $columns;
    protected $vertical;
    protected $metod;
    protected $action;
    protected $target;
    protected $continue;
    protected $submit;
    protected $CSRF;
    protected $enctype;
    protected $submitButton;
    protected $reCaptcha;

    public function __construct(int $columns, bool $vertical = false, bool $continue = false)
    {
        parent::__construct();
        if (!in_array($columns, [1, 2, 3, 4, 6, 12], true)) {
            throw new InvalidArgumentException("Form columns must be a divisor of 12 between 1 and 12.");
        }

        $this->columns = $columns;
        $this->vertical = $vertical;
        $this->action = "";
        $this->target = "_self";
        $this->metod = "post";
        $this->continue = $continue;
        $this->submit = true;
        $this->enctype = false;
        $this->submitButton = "Archivar";
        $this->CSRF = true;
        $this->reCaptcha = "";
    }

    public function fields(string $name, string $id = '', string $title = '', string $clases = '')
    {
        parent::fields($name, $id, $title, $clases);
        return $this;
    }

    public function value($valor = '')
    {
        return $this;
    }

    public function encType()
    {
        $this->enctype = true;
        return $this;
    }

    public function noSubmit(bool $CSRF = true)
    {
        $this->submit = false;
        if ($CSRF === false) {
            $this->CSRF = false;
        }
        return $this;
    }

    public function sumitButtonLabel($label)
    {
        $this->submitButton = $label;
        return $this;
    }

    public function submitButtonLabel($label)
    {
        return $this->sumitButtonLabel($label);
    }

    public function action($action, $target = "_self", $metod = "post")
    {
        if (!is_string($action) || !is_string($target) || !is_string($metod)) {
            throw new InvalidArgumentException("Form action, target and method must be strings.");
        }

        $metod = strtolower($metod);
        if (!in_array($metod, ["get", "post"], true)) {
            throw new InvalidArgumentException("HTML forms support GET or POST methods.");
        }

        $this->action = $action;
        $this->target = $target;
        $this->metod = $metod;
        return $this;
    }

    public function captcha($sitekey)
    {
        if (!is_string($sitekey)) {
            throw new InvalidArgumentException("The CAPTCHA site key must be a string.");
        }

        $this->reCaptcha = $sitekey;
        return $this;
    }

    public function render()
    {
        $columnWidth = intdiv(12, $this->columns);
        $itemsPerColumn = $this->vertical
            ? max(1, (int) ceil(count($this->Elements) / $this->columns))
            : 1;
        $enctype = $this->enctype ? "multipart/form-data" : null;

        $html = "<h3>" . $this->escapeHtml($this->title) . "</h3>"
            . "<form"
            . $this->setArgument("id", $this->id)
            . $this->setArgument("class", $this->clases)
            . $this->setArgument("method", $this->metod)
            . $this->setUrlArgument("action", $this->action, ["http", "https"])
            . $this->setArgument("target", $this->target)
            . $this->setArgument("enctype", $enctype)
            . $this->setArgument("autocomplete", "off")
            . $this->setArgument("aria-autocomplete", "none")
            . ">"
            . "<div" . $this->setArgument("class", "row gx-3 justify-content-center " . $this->clases) . ">";

        if ($this->CSRF && $this->metod === "post") {
            $html .= "<input type=\"hidden\""
                . $this->setArgument("id", "CSRF")
                . $this->setArgument("name", "token")
                . $this->setArgument("value", Session::getCsrf())
                . ">";
        }

        $columnOpen = false;
        $columnItems = 0;
        foreach ($this->Elements as $element) {
            $isStructural = $element instanceof Seccion || $element instanceof Table;
            if ($isStructural && $columnOpen) {
                $html .= "</div>";
                $columnOpen = false;
                $columnItems = 0;
            }

            if (!$this->continue && !$isStructural && !$columnOpen) {
                $html .= "<div" . $this->setArgument("class", "col-md-" . $columnWidth) . ">";
                $columnOpen = true;
            }

            $rendered = $element->render();
            if (!is_string($rendered)) {
                throw new RuntimeException("Form elements must render HTML strings.");
            }
            $html .= $rendered;

            if (!$this->continue && !$isStructural) {
                $columnItems++;
                if ($columnItems >= $itemsPerColumn) {
                    $html .= "</div>";
                    $columnOpen = false;
                    $columnItems = 0;
                }
            }
        }

        if ($columnOpen) {
            $html .= "</div>";
        }

        if ($this->submit) {
            $captcha = "";
            if (strlen($this->reCaptcha) > 10) {
                $captcha = "<div class=\"g-recaptcha justify-content-center\""
                    . $this->setArgument("data-sitekey", $this->reCaptcha)
                    . "></div>";
            }
            $html .= "<div class=\"col-md-12\"><div class=\"col-md-4 mx-auto d-block col-auto button-group text-center\">"
                . $captcha
                . "<button"
                . $this->setArgument("class", "btn btn-primary archivar")
                . $this->setArgument("id", "submit" . $this->name)
                . " type=\"submit\">"
                . $this->escapeHtml($this->submitButton)
                . "</button></div></div>";
        }

        return $html . "</div></form>";
    }

    public function add(FormInterface $elemento)
    {
        $this->Elements[] = $elemento;
        return $this;
    }

    public function renderSimple()
    {
        return $this->render();
    }
}
