<?php
namespace Marve\Ela\Validation\Interfaces;

interface ValidationModelInterface
{
    public function exists(string $column, string $valor);
}
