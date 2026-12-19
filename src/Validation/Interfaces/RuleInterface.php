<?php 
namespace Marve\Ela\Validation\Interfaces;

interface RuleInterface
{
    public function passes(mixed $value, ?ValidationModelInterface $model = null): bool;
    public function message(string $atribute, array &$messages = []): array;
}