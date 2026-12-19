<?php 
namespace Marve\Ela\Validation;

use Marve\Ela\Validation\Interfaces\RuleInterface;
use Marve\Ela\Validation\Interfaces\ValidationModelInterface;

class MaxRule implements RuleInterface
{
    
    protected $max;
    public function __construct(int $max = 0) 
    {
        $this->max = $max;
    }
    public function passes(mixed $value, ?ValidationModelInterface $model = null): bool
    { 
        if (is_numeric($value)) {
            return $value <= $this->max;
        }
        if (is_string($value)) {
            return strlen($value) <= $this->max;
        }
        return false;
    }

    public function message(string $atribute, array &$messages = []): array 
    { 
        $messages[$atribute] = "El valor maximo debe ser $this->max";
        return $messages;
    }
}