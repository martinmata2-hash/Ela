<?php

/**
 * @version 2024_1
 * 2017
 * @author Martin Mata
 */
namespace Marve\Ela\Core;

use DateTimeImmutable;
use DateTimeZone;

class DateCalendar
{
    private const WEEK_DAYS = ["Domingo", "Lunes", "Martes", "Miércoles", "Jueves", "Viernes", "Sábado"];
    private const MONTHS = ["", "Enero", "Febrero", "Marzo", "Abril", "Mayo", "Junio", "Julio", "Agosto", "Septiembre", "Octubre", "Noviembre", "Diciembre"];

    /**
     * Convierte una fecha válida a una etiqueta en español.
     * @param string $date
     * @return string
     */
    static function toWords($date)
    {
        $date = self::parseDate($date);
        $weekDay = (int) $date->format("w");
        $month = (int) $date->format("n");

        return self::WEEK_DAYS[$weekDay]
            . ", " . $date->format("j")
            . " de " . self::MONTHS[$month]
            . " de " . $date->format("Y");
    }

    /**
     * Agrega minutos transcurridos y devuelve fecha y hora.
     */
    static function addMinutes($hora, $add)
    {
        $date = self::parseDate($hora);
        $minutes = self::integerValue($add, "minutos");

        if ($minutes > intdiv(PHP_INT_MAX, 60) || $minutes < intdiv(PHP_INT_MIN, 60)) {
            throw new \InvalidArgumentException("La cantidad de minutos está fuera del rango permitido.");
        }

        $seconds = $minutes * 60;
        $timestamp = $date->getTimestamp();
        if (
            ($seconds > 0 && $timestamp > PHP_INT_MAX - $seconds)
            || ($seconds < 0 && $timestamp < PHP_INT_MIN - $seconds)
        ) {
            throw new \InvalidArgumentException("La fecha resultante está fuera del rango permitido.");
        }

        return $date->setTimestamp($timestamp + $seconds)->format("Y-m-d H:i:s");
    }

    /**
     * Agrega días de calendario y devuelve la fecha.
     */
    static function addDays($date, $add)
    {
        $date = self::parseDate($date);
        $days = self::integerValue($add, "días");
        $date = self::modify($date, sprintf("%+d days", $days));

        return $date->format("Y-m-d");
    }

    /**
     * Agrega meses de calendario, limitando el día al último del mes destino.
     */
    static function addMonths($date, $add)
    {
        $date = self::parseDate($date);
        $months = self::integerValue($add, "meses");
        $day = (int) $date->format("j");
        $monthStart = self::modify($date, "first day of this month");
        $targetMonth = self::modify($monthStart, sprintf("%+d months", $months));
        $targetDay = min($day, (int) $targetMonth->format("t"));

        return $targetMonth
            ->setDate(
                (int) $targetMonth->format("Y"),
                (int) $targetMonth->format("n"),
                $targetDay
            )
            ->format("Y-m-d");
    }

    /**
     * Devuelve el nombre de un mes, validando el rango 1..12.
     */
    static function monthName($month)
    {
        $month = self::integerValue($month, "mes");
        if ($month < 1 || $month > 12) {
            throw new \InvalidArgumentException("El mes debe estar entre 1 y 12.");
        }

        return self::MONTHS[$month];
    }

    /**
     * Devuelve el nombre del mes de una fecha válida.
     */
    static function month($date)
    {
        return self::monthName((int) self::parseDate($date)->format("n"));
    }

    /**
     * Devuelve el año de una fecha válida.
     */
    static function year($date)
    {
        return self::parseDate($date)->format("Y");
    }

    /**
     * Diferencia con signo en días de calendario; se ignora la hora.
     */
    static function diffDays($date1, $date2)
    {
        $first = self::parseDate($date1)->setTime(0, 0);
        $second = self::parseDate($date2)->setTime(0, 0);
        $interval = $second->diff($first);

        if (!is_int($interval->days)) {
            throw new \RuntimeException("No se pudo calcular la diferencia entre las fechas.");
        }

        return $interval->invert ? -$interval->days : $interval->days;
    }

    /**
     * Diferencia absoluta en horas completas transcurridas.
     */
    static function diffHours($date1, $date2)
    {
        $first = self::parseDate($date1);
        $second = self::parseDate($date2);
        $seconds = abs($first->getTimestamp() - $second->getTimestamp());

        return intdiv($seconds, 3600);
    }

    /**
     * Devuelve la fecha y hora actuales en la zona horaria configurada en PHP.
     */
    static function now()
    {
        return (new DateTimeImmutable())->format("Y-m-d H:i:s");
    }

    /**
     * Devuelve la hora actual, opcionalmente sin segundos.
     */
    static function time(bool $nosegundos = false)
    {
        return (new DateTimeImmutable())->format($nosegundos ? "H:i" : "H:i:s");
    }

    private static function parseDate($date): DateTimeImmutable
    {
        if (!is_string($date) || trim($date) === "") {
            throw new \InvalidArgumentException("La fecha debe ser una cadena no vacía.");
        }

        try {
            $parsed = new DateTimeImmutable($date);
        } catch (\Exception $exception) {
            throw new \InvalidArgumentException("La fecha no es válida.", 0, $exception);
        }

        $errors = DateTimeImmutable::getLastErrors();
        if (
            is_array($errors)
            && ($errors["warning_count"] > 0 || $errors["error_count"] > 0)
        ) {
            throw new \InvalidArgumentException("La fecha no es válida.");
        }

        return $parsed->setTimezone(new DateTimeZone(date_default_timezone_get()));
    }

    private static function integerValue($value, string $label): int
    {
        if (is_int($value)) {
            return $value;
        }

        if (is_string($value)) {
            $integer = filter_var($value, FILTER_VALIDATE_INT);
            if ($integer !== false) {
                return $integer;
            }
        }

        throw new \InvalidArgumentException("El valor de $label debe ser un entero.");
    }

    private static function modify(DateTimeImmutable $date, string $modifier): DateTimeImmutable
    {
        try {
            $modified = $date->modify($modifier);
        } catch (\Exception $exception) {
            throw new \InvalidArgumentException("No se pudo aplicar el ajuste de fecha.", 0, $exception);
        }

        if ($modified === false) {
            throw new \InvalidArgumentException("No se pudo aplicar el ajuste de fecha.");
        }

        return $modified;
    }
}
