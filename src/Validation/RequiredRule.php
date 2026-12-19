<?php 
namespace Marve\Ela\Validation;

use Marve\Ela\Validation\Interfaces\RuleInterface;
use Marve\Ela\Validation\Interfaces\ValidationModelInterface;

class RequiredRule implements RuleInterface
{

    public function passes(mixed $value, ?ValidationModelInterface $modelo = null): bool
    { 
        if ($value === null || (!is_string($value) && !is_numeric($value) && !is_bool($value))) {
            return false;
        }
        return trim((string) $value) !== "";
    }

    public function message(string $atribute, array &$messages = []): array 
    { 
        $messages[$atribute] = "El campo es requerido";
        return $messages;
    }
    
}