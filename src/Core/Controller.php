<?php
namespace Marve\Ela\Core;

define("CONTROLLER_ELIMINADO", 1);
define("CONTROLLER_ACTIVO", 1);
define("CONTROLLER_INACTIVO", 0);
define("CONTROLLER_SUCCESS", 200);
define("CONTROLLER_ERROR", 400);
define("CONTROLLER_DATOS_VALIDOS",20);
define("CONTROLLER_DATOS_INVALIDOS",40);
abstract class Controller
{
    private const INTERNAL_METHODS = ["run", "render", "before", "after"];

    /**
     * Summary of status
     * @var int 
     */
    protected $status;
    /**
     * Summary of request
     * @var mixed 
     */
    protected $request;
    /**
     * Summary of message
     * @var string|array
     */
    protected $message;

    /**
     * Summary of class
     * @var mixed
     */
    protected $class;
        
    protected function render()
    {
        return json_encode(
            ["status" => $this->status, "request" => $this->request, "message" => $this->message],
            JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR
        );
    }
    
    /**
     * Summary of run
     * @param string $metodo
     * @param array $arguments
     * @return void
     */
    public function run($metodo, $arguments) 
    {
        $this->status = null;
        $this->request = null;
        $this->message = null;

        if (!is_string($metodo) || !$this->isActionMethod($metodo)) {
            $this->reject("La petición no puede ser procesada, acción inválida.");
            $this->sendResponse();
            return;
        }

        if (
            !is_array($arguments)
            || !array_key_exists("data", $arguments)
            || !array_key_exists("token", $arguments)
        ) {
            $this->reject("La petición no contiene los datos requeridos.");
            $this->sendResponse();
            return;
        }

        if (is_array($arguments["data"])) {
            $datos = $arguments["data"];
        } elseif (is_string($arguments["data"])) {
            parse_str($arguments["data"], $datos);
        } else {
            $this->reject("El formato de los datos de la petición no es válido.");
            $this->sendResponse();
            return;
        }

        if (
            !is_object($this->class)
            || !array_key_exists("message", get_object_vars($this->class))
        ) {
            $this->reject("El controlador no tiene un modelo válido asignado.");
            $this->sendResponse();
            return;
        }

        if ($this->before($arguments["token"], $datos)) {
            $request = $this->$metodo($datos);
            $this->after($request, $this->class->message);
        }

        $this->sendResponse();
	}
    /**
     * Summary of before
     * @param mixed $token
     * @param mixed $data
     * @return bool
     */
    protected function before($token, &$data)
    {               
        if( isset($this->status) &&  $this->status == CONTROLLER_DATOS_INVALIDOS)
            return false;

        if (session_status() !== PHP_SESSION_ACTIVE) {
            $this->reject("No hay una sesión activa para validar la petición.");
            return false;
        }

        $csrf = Session::getCsrf();
        if (
            is_string($token)
            && $token !== ""
            && is_string($csrf)
            && $csrf !== ""
            && hash_equals($csrf, $token)
        )
        {
            if(isset($data["CSRF"]))
                unset($data["CSRF"]);

            if (!is_iterable($data)) {
                $this->reject("El formato de los datos de la petición no es válido.");
                return false;
            }

            $data = ArraytoObject::convertir($data);
            return true;
        }
        else
        {
            $this->status = CONTROLLER_DATOS_INVALIDOS;
            $this->request = 0;
            $this->message = "La sesión terminó, Presione F5 para continuar";               
            return false;
        }        
    }
    
    /**
     * Summary of after
     * @param mixed $request
     * @param mixed $message
     * @return void
     */
    protected function after($request,$message)
    {
        if(is_array($request))
        {
            if(count($request) > 0)
            {
                $this->status = CONTROLLER_SUCCESS;
                $this->request = $request;
            }
            else 
            {
                $this->status = CONTROLLER_ERROR;
                $this->request = 0;
            }
        }
        elseif($request === 0)
        {
            $this->status = CONTROLLER_ERROR;
            $this->request = 0;
        }
        else
        {
            $this->status = CONTROLLER_SUCCESS;
            $this->request = $request;
        }
        if(is_array($message))
        {
            if(count($message) > 0)
                $this->message = $message;
            else $this->message = 0;
        }
        else
        {
            $this->message = $message;
        }
        
    }

    private function isActionMethod(string $method): bool
    {
        if (
            in_array(strtolower($method), self::INTERNAL_METHODS, true)
            || str_starts_with($method, "__")
            || !method_exists($this, $method)
        ) {
            return false;
        }

        $reflection = new \ReflectionMethod($this, $method);
        return !$reflection->isPrivate()
            && !$reflection->isStatic()
            && $reflection->getDeclaringClass()->getName() !== self::class;
    }

    private function reject(string $message): void
    {
        $this->status = CONTROLLER_DATOS_INVALIDOS;
        $this->request = 0;
        $this->message = $message;
    }

    private function sendResponse(): void
    {
        if (!headers_sent()) {
            header("Content-Type: application/json; charset=utf-8");
        }

        echo $this->render();
    }
}
