<?php

namespace Marve\Ela\Core;

use stdClass;

/**
 * @version v2024_1
 * @author Martin Mata
 *
 * Convierte arreglos en objetos stdClass y busca propiedades en colecciones.
 */
class ArraytoObject
{
    public static function convertir(iterable $array, ?stdClass $class = null): stdClass
    {
        $object = $class ?? new stdClass();

        foreach ($array as $key => $value) {
            $property = (string) $key;
            $object->{$property} = is_array($value)
                ? self::convertir($value)
                : $value;
        }

        return $object;
    }

    public static function encuentra(
        iterable $array,
        string $nombre,
        mixed $elemento
    ): int|string {
        foreach ($array as $key => $value) {
            if (is_array($value)) {
                if (!array_key_exists($nombre, $value)) {
                    continue;
                }

                $candidate = $value[$nombre];
            } elseif (is_object($value)) {
                $properties = get_object_vars($value);

                if (!array_key_exists($nombre, $properties)) {
                    continue;
                }

                $candidate = $properties[$nombre];
            } else {
                continue;
            }

            if ($candidate === $elemento) {
                return $key;
            }
        }

        return -1;
    }
}
