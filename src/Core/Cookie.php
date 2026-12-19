<?php
namespace Marve\Ela\Core;

class Cookie
{
    const ADay = 86400;
    const AWeek = 604800;
    const AMonth = 2592000;
    const AYear = 31536000;

    static public function Day($amount = 1)
    {
        return self::duration(self::ADay, $amount);
    }

    static public function Week($amount = 1)
    {
        return self::duration(self::AWeek, $amount);
    }

    static public function Month($amount = 1)
    {
        return self::duration(self::AMonth, $amount);
    }

    static public function Year($amount = 1)
    {
        return self::duration(self::AYear, $amount);
    }

    static public function Exists($cookie)
    {
        self::validateName($cookie);
        return isset($_COOKIE[$cookie]);
    }

    static public function IsEmpty($cookie)
    {
        return !self::Exists($cookie) || $_COOKIE[$cookie] === '';
    }

    static public function Get($cookie, $def_value = '')
    {
        return self::Exists($cookie) ? $_COOKIE[$cookie] : $def_value;
    }

    static public function Set($cookie, $value, $options = array())
    {
        self::validateName($cookie);
        if (!is_string($value) && !is_int($value) && !is_float($value) && !is_bool($value)) {
            throw new \InvalidArgumentException('El valor de la cookie debe ser escalar.');
        }

        if (headers_sent()) {
            return false;
        }

        $options = self::normalizeOptions($options, true);
        $cookieOptions = [
            'expires' => self::resolveExpiry($options['expiry']),
            'path' => $options['path'],
            'domain' => self::resolveDomain($options['domain']),
            'secure' => $options['secure'],
            'httponly' => $options['httponly'],
            'samesite' => $options['samesite']
        ];

        $cookie_set = setcookie($cookie, (string) $value, $cookieOptions);
        if ($cookie_set) {
            $_COOKIE[$cookie] = (string) $value;
        }

        return $cookie_set;
    }

    static public function Remove($cookie, $options = array())
    {
        self::validateName($cookie);
        if (headers_sent()) {
            return false;
        }

        $options = self::normalizeOptions($options, false);
        if (!is_bool($options['globalremove'])) {
            throw new \InvalidArgumentException('La opción globalremove debe ser booleana.');
        }

        $cookieOptions = [
            'expires' => time() - 3600,
            'path' => $options['path'],
            'domain' => self::resolveDomain($options['domain']),
            'secure' => $options['secure'],
            'httponly' => $options['httponly'],
            'samesite' => $options['samesite']
        ];

        $return = setcookie($cookie, '', $cookieOptions);
        if ($return && $options['globalremove']) {
            unset($_COOKIE[$cookie]);
        }

        return $return;
    }

    private static function duration(int $secondsPerUnit, $amount): int
    {
        if (!is_int($amount) || $amount < 0 || $amount > 200) {
            throw new \InvalidArgumentException('La duración debe ser un entero entre 0 y 200.');
        }

        return $secondsPerUnit * $amount;
    }

    private static function normalizeOptions($options, bool $includeExpiry): array
    {
        if (!is_array($options)) {
            throw new \InvalidArgumentException('Las opciones de cookie deben ser un arreglo.');
        }

        $defaults = [
            'path' => '/',
            'domain' => '',
            'secure' => self::isSecureRequest(),
            'httponly' => true,
            'samesite' => 'Lax'
        ];
        if ($includeExpiry) {
            $defaults['expiry'] = self::AWeek;
        } else {
            $defaults['globalremove'] = true;
        }

        $options = array_replace($defaults, $options);

        if (!is_string($options['path']) || $options['path'] === '' || $options['path'][0] !== '/') {
            throw new \InvalidArgumentException('La ruta de la cookie debe comenzar con "/".');
        }
        if (!is_bool($options['secure']) || !is_bool($options['httponly'])) {
            throw new \InvalidArgumentException('Las opciones secure y httponly deben ser booleanas.');
        }
        if (!is_string($options['samesite'])) {
            throw new \InvalidArgumentException('La opción samesite debe ser Lax, Strict o None.');
        }

        $sameSite = strtolower($options['samesite']);
        if (!in_array($sameSite, ['lax', 'strict', 'none'], true)) {
            throw new \InvalidArgumentException('La opción samesite debe ser Lax, Strict o None.');
        }
        $options['samesite'] = ucfirst($sameSite);

        if ($options['samesite'] === 'None' && !$options['secure']) {
            throw new \InvalidArgumentException('SameSite=None requiere secure=true.');
        }

        return $options;
    }

    private static function resolveExpiry($expiry): int
    {
        if ($expiry === null) {
            return 0;
        }

        if (is_int($expiry) || is_float($expiry) || (is_string($expiry) && is_numeric($expiry))) {
            if (!is_finite((float) $expiry) || (float) $expiry < 0) {
                throw new \InvalidArgumentException('La duración de la cookie debe ser un número no negativo.');
            }

            return time() + (int) $expiry;
        }

        if (!is_string($expiry)) {
            throw new \InvalidArgumentException('expiry debe ser una duración, una fecha válida o null.');
        }

        $timestamp = strtotime($expiry);
        if ($timestamp === false) {
            throw new \InvalidArgumentException('La fecha de expiración de la cookie no es válida.');
        }

        return $timestamp;
    }

    private static function resolveDomain($domain): string
    {
        if ($domain === null || $domain === false || $domain === '') {
            return '';
        }

        if ($domain === true) {
            $host = $_SERVER['HTTP_HOST'] ?? '';
            $domain = parse_url('http://' . $host, PHP_URL_HOST);
            if (!is_string($domain) || $domain === '') {
                throw new \InvalidArgumentException('No se pudo determinar el host para la cookie.');
            }
        }

        if (!is_string($domain) || preg_match('/[\x00-\x20\x7f,;\/]/', $domain)) {
            throw new \InvalidArgumentException('El dominio de la cookie no es válido.');
        }

        return ltrim($domain, '.');
    }

    private static function validateName($cookie): void
    {
        if (!is_string($cookie) || $cookie === '' || !preg_match('/^[!#$%&\'*+\-.^_`|~0-9A-Za-z]+$/D', $cookie)) {
            throw new \InvalidArgumentException('El nombre de la cookie no es válido.');
        }
    }

    private static function isSecureRequest(): bool
    {
        return isset($_SERVER['HTTPS'])
            && $_SERVER['HTTPS'] !== ''
            && strtolower((string) $_SERVER['HTTPS']) !== 'off';
    }
}
