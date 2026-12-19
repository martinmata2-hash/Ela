<?php
namespace Marve\Ela\Html;

use InvalidArgumentException;

class ElementValidation
{
    protected $clases = "";
    protected $validationType = "";
    protected $validationUnique = false;
    protected $validationModel = "";
    protected $validationRquired = false;
    protected $validationLength = 0;
    protected $valid = "";

    /**
     * Builds client-side validation attributes.
     */
    protected function setValidations()
    {
        $this->valid = "";
        if ($this->validationType !== "") {
            $this->valid .= $this->setArgument("data-type", $this->validationType);
        }
        if ($this->validationUnique) {
            $this->valid .= $this->setArgument("data-unico", "true");
        }
        if ($this->validationModel !== "") {
            $this->valid .= $this->setArgument("data-validar", $this->validationModel);
        }
        if ($this->validationLength > 0) {
            $this->valid .= $this->setArgument("data-length", $this->validationLength);
        }
        if ($this->validationRquired) {
            $this->valid .= " required";
        }

        $classes = preg_split('/\s+/', trim((string) $this->clases), -1, PREG_SPLIT_NO_EMPTY);
        if (!in_array("valida", $classes, true)) {
            $classes[] = "valida";
        }
        $this->clases = implode(" ", $classes);
    }

    protected function escapeHtml($value): string
    {
        if ($value === null) {
            return "";
        }
        if (!is_scalar($value) && !$value instanceof \Stringable) {
            throw new InvalidArgumentException("HTML values must be scalar or stringable.");
        }

        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
    }

    protected function setArgument($name, $value = null): string
    {
        if (!is_string($name) || !preg_match('/^[A-Za-z_:][A-Za-z0-9:._-]*$/D', $name)) {
            throw new InvalidArgumentException("Invalid HTML attribute name.");
        }
        if ($value === null || $value === false || $value === "") {
            return "";
        }

        return " " . $name . "=\"" . $this->escapeHtml($value) . "\"";
    }

    protected function setUrlArgument(string $name, $value, array $allowedSchemes = ["http", "https", "mailto", "tel"]): string
    {
        if ($value === null || $value === "") {
            return "";
        }
        if (!is_string($value) && !is_numeric($value)) {
            throw new InvalidArgumentException("URL attributes must be strings or numbers.");
        }

        $url = (string) $value;
        $parts = parse_url($url);
        if ($parts === false) {
            throw new InvalidArgumentException("Invalid URL attribute.");
        }

        $scheme = $parts["scheme"] ?? null;
        if ($scheme !== null && !in_array(strtolower($scheme), $allowedSchemes, true)) {
            throw new InvalidArgumentException("Unsupported URL scheme.");
        }

        return $this->setArgument($name, $url);
    }
}
