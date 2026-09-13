<?php
// evofit: app/Router.php

namespace Evofit;

use Evofit\Controllers\ControllerAuth;
use Evofit\Controllers\ControllerUser;
use Evofit\Controllers\ControllerClients;
use Evofit\Controllers\ControllerAttend;
use Evofit\Controllers\ControllerPlans;
use Evofit\Controllers\ControllerPayments;

class Router
{
  public static function setSession() {
    // Creamos Session si no existe
    if(session_status() === PHP_SESSION_NONE) {
      session_start();
    }
  }
  
  public static function run()
  {
    // Capturar la acción desde la URL
    $action = isset($_GET["path"]) ? $_GET["path"] : "";
    
    switch ($action) {
      //=========== RUTAS DE MODULO LOGIN =========//
      case "home":
        // Vista principal de Evolution Fitness
        $controller = new ControllerAuth();
        $controller->showHome();
        break;
        
      case "login":
        $controller = new ControllerAuth();
        $controller->showLogin();
        break;
        
      case "login/access":
        $controller = new ControllerAuth();
        $controller->process();
        break;
        
      case "logout":
        session_destroy();
        header("Location: /evofit/home");
        exit();
        break;
        
      //=========== RUTAS DE MODULO CLIENTES =========//
      case "clientes":
        $controller = new ControllerClients();
        $controller->index();
        break;

      case "clientes/crear":
        $controller = new ControllerClients();
        $controller->crear();
        break;

      case "clientes/editar":
        $controller = new ControllerClients();
        $controller->editar();
        break;

      case "clientes/eliminar":
        $controller = new ControllerClients();
        $controller->eliminar();
        break;
        
      //=============== RUTAS MODULO ASISTENCIAS ==========//
      case "asistencia":
      case "evofit": // Por si entran desde la raíz del proyecto
        $controller = new ControllerAttend();
        $controller->index();
        break;
        
      // Procesar el modal de acceso
      case "process-asistencia":
        $controller = new ControllerAttend();
        $controller->store();
        break;

      case "asistencia/salida": 
        $controller = new ControllerAttend();
        $controller->registrarSalida();
        break;
        
        
      //============== RUTAS MODULO PAGOS ============//
      case "pagos":
        $controller = new ControllerPayments();
        $controller->index();
        break;
        
      case "pagos/registrar":
        $controller = new ControllerPayments();
        $controller->registrar();
        break;
        
      case "pagos/estatus":
        $controller = new ControllerPayments();
        $controller->cambiarEstatus();
        break;
        
      //============== RUTAS MODULO USUARIO ==========//
      case "usuarios":
        $controller = new ControllerUser();
        $controller->index();
        break;
        
      case "usuarios/crear":
        $controller = new ControllerUser();
        $controller->crear();
        break;
        
      case "usuarios/editar":
        $controller = new ControllerUser();
        $controller->edit();
        break;
        
      case "usuarios/eliminar":
        $controller = new ControllerUser();
        $controller->eliminar();
        break;

      //============== RUTAS MODULO PLANES ===============//
      case "planes":
        $controller = new ControllerPlans();
        $controller->index();
        break;
        
      case "planes/nuevo":
        $controller = new ControllerPlans();
        $controller->nuevo();
        break;
        
      case "planes/editar":
        $controller = new ControllerPlans();
        $controller->editar();
        break;
        
      case "planes/eliminar":
        $controller = new ControllerPlans();
        $controller->eliminar();
        break;
        
      //============== RUTAS MODULO ENTRENADOR ===========//
      case "entrenadores":
        if (!isset($_SESSION["user"])) { header("Location: /evofit/login"); exit(); }
        require_once __DIR__ . "/views/entrenadores/index.php";
        break;
        
      //========= RUTA POR DEFECTO =========//
      default:
        header("Location: /evofit/home");
        exit();
    }
  }
}
