<?php
namespace Marve\Ela\Validation;
use Marve\Ela\Validation\Interfaces\ValidationModelInterface;
use stdClass;

class Validator
{
    protected static $ruleMap = 
    [
        "required" => RequiredRule::class,
        "numeric" => NumberRule::class,
        "min" =>MinRule::class,
        "max" => MaxRule::class,
        "unique" => UniqueRule::class,
        "alphanumeric" =>AlphanumericRule::class,
        "string"=>StringRule::class,
        "email"=>EmailRule::class,
        "uniquenullable"=>UniqueNullableRule::class
    ];

    /**
     * @return true|array<string, string>
     */
    public static function validate(stdClass $data, array $rules = [], ?ValidationModelInterface $model = null): bool|array
    {
        $errors = [];
        foreach ($rules as $field => $ruleSet) {
            $field = (string) $field;
            if (!is_string($ruleSet) || trim($ruleSet) === '') {
                self::addError($errors, $field, 'La configuración de validación del campo no es válida');
                continue;
            }

            $rulesArray = explode("|", $ruleSet);
            foreach ($rulesArray as $rule) {
                $parts = explode(":", trim($rule), 2);
                $ruleName = trim($parts[0]);
                $parameter = isset($parts[1]) ? trim($parts[1]) : null;

                if ($ruleName === '' || !isset(self::$ruleMap[$ruleName])) {
                    self::addError($errors, $field, "Regla de validación desconocida: " . ($ruleName ?: '(vacía)'));
                    continue;
                }

                if (!self::hasValidParameter($ruleName, $parameter)) {
                    self::addError($errors, $field, "Parámetro no válido para la regla: $ruleName");
                    continue;
                }

                $ruleClass = self::$ruleMap[$ruleName];
                $ruleInstance = $parameter !== null
                    ? new $ruleClass($parameter)
                    : new $ruleClass();
                $value = $data->$field ?? null;
                if (!$ruleInstance->passes($value, $model)) {
                    $ruleErrors = [];
                    $ruleInstance->message($field, $ruleErrors);
                    self::addError($errors, $field, $ruleErrors[$field] ?? 'El valor no cumple la regla de validación');
                }
            }
        }
        if (!empty($errors)) {
            return $errors;
        }
        return true;
    }

    private static function hasValidParameter(string $ruleName, ?string $parameter): bool
    {
        if (in_array($ruleName, ['min', 'max', 'string', 'alphanumeric'], true)) {
            if ($parameter === null || filter_var($parameter, FILTER_VALIDATE_INT) === false) {
                return false;
            }
            return (int) $parameter >= 0;
        }

        if (in_array($ruleName, ['unique', 'uniquenullable'], true)) {
            return $parameter !== null && $parameter !== '';
        }

        return $parameter === null;
    }

    private static function addError(array &$errors, string $field, string $message): void
    {
        $errors[$field] = isset($errors[$field])
            ? $errors[$field] . '; ' . $message
            : $message;
    }
}