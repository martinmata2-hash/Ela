<?php 
namespace Marve\Ela\Validation;

use Marve\Ela\Validation\Interfaces\RuleInterface;
use Marve\Ela\Validation\Interfaces\ValidationModelInterface;

class MinRule implements RuleInterface
{
    protected $min;
    public function __construct(int $min = 0) 
    {
        $this->min = $min;
    }
    public function passes(mixed $value, ?ValidationModelInterface $modelo = null): bool
    { 
        if (is_numeric($value)) {
            return $value >= $this->min;
        }
        if (is_string($value)) {
            return strlen($value) >= $this->min;
        }
        return false;
    }

    public function message(string $atribute, array &$messages = []): array 
    { 
        $messages[$atribute] = "El valor minimo debe ser $this->min";
        return $messages;
    }
}