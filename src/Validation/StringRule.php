<?php 
namespace Marve\Ela\Validation;

use Marve\Ela\Validation\Interfaces\RuleInterface;
use Marve\Ela\Validation\Interfaces\ValidationModelInterface;

class StringRule implements RuleInterface
{

    protected $min;
    public function __construct(int $min = 0) 
    {
        $this->min = $min;
    }
    public function passes(mixed $value, ?ValidationModelInterface $modelo = null): bool
    { 
        return is_string($value) && strlen($value) >= $this->min;
    }

    public function message(string $atribute, array &$messages = []): array 
    { 
        $messages[$atribute] = "El campo debe ser texto de al menos $this->min caracteres";
        return $messages;
    }
    
}