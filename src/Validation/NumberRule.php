<?php 
namespace Marve\Ela\Validation;

use Marve\Ela\Validation\Interfaces\RuleInterface;
use Marve\Ela\Validation\Interfaces\ValidationModelInterface;

class NumberRule implements RuleInterface
{

    public function passes(mixed $value, ?ValidationModelInterface $modelo = null): bool
    { 
        return is_numeric($value);
    }

    public function message(string $atribute, array &$messages = []): array 
    { 
        $messages[$atribute] = "EL campo debe de ser Numero";
        return $messages;
    }
    
}