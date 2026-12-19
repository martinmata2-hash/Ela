<?php 
namespace Marve\Ela\Validation;

use Marve\Ela\Validation\Interfaces\RuleInterface;
use Marve\Ela\Validation\Interfaces\ValidationModelInterface;

class EmailRule implements RuleInterface
{

    public function passes(mixed $value, ?ValidationModelInterface $modelo = null): bool
    { 
        return DirectValidator::Email($value) === true;
    }

    public function message(string $atribute, array &$messages = []): array 
    { 
        $messages[$atribute] = "Email mal formado o invalido";
        return $messages;
    }
    
}