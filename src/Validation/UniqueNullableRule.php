<?php 
namespace Marve\Ela\Validation;

use Marve\Ela\Validation\Interfaces\RuleInterface;
use Marve\Ela\Validation\Interfaces\ValidationModelInterface;

class UniqueNullableRule implements RuleInterface
{

    protected $atribute;
    public function __construct(?string $atribute = null) 
    {
        $this->atribute = $atribute;        
    }

    public function passes(mixed $value, ?ValidationModelInterface $model = null): bool
    { 
        if ($value === null || $value === '') {
            return true;
        }
        if ($model !== null && $this->atribute !== null && $this->atribute !== '' && is_scalar($value)) {
            return $model->exists($this->atribute, (string) $value) === false;
        }
        return false;

    }

    public function message(string $atribute, array &$messages = []): array 
    { 
        $messages[$atribute] = "El campo ya existe o not null";
        return $messages;
    }
    
}