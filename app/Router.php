<?php
// evofit: app/Router.php

namespace Evofit;

use Evofit\Models\Usuario;
use Evofit\Controllers\ControllerAuth;
use Evofit\Controllers\ControllerUser;
use Evofit\Controllers\ControllerClients;
use Evofit\Controllers\ControllerAttend;
use Evofit\Controllers\ControllerPlans;
use Evofit\Controllers\ControllerPayments;
use Evofit\Controllers\ControllerTrainers;
use Evofit\Controllers\ControllerReports;

class Router
{
  public static function setSession() {
    // Creamos Session si no existe
    if(session_status() === PHP_SESSION_NONE) {
      $isHttps = !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off";
      session_set_cookie_params([
        "lifetime" => 0,
        "path" => "/evofit/",
        "secure" => $isHttps,
        "httponly" => true,
        "samesite" => "Lax",
      ]);
      session_start();
    }
  }
  
  public static function run()
  {
    // Capturar la acción desde la URL
    $action = isset($_GET["path"]) ? $_GET["path"] : "";

    if (isset($_SESSION["user_id"]) && !in_array($action, ["home", "login", "login/access", "logout"], true)) {
      $sessionRole = Usuario::getRoleName($_SESSION["role_id"] ?? 0);
      if ($sessionRole === null || $sessionRole !== ($_SESSION["rol"] ?? null)) {
        $_SESSION = [];
        session_destroy();
        header("Location: /evofit/login");
        exit();
      }

      if ($sessionRole === 'entrenador' && !in_array($action, [
        "entrenadores",
        "entrenadores/bandeja",
        "entrenadores/clientes",
        "entrenadores/aceptar",
        "entrenadores/liberar",
        "entrenadores/solicitud/cancelar",
        "entrenadores/disponibilidad",
        "entrenadores/rutina/crear",
        "entrenadores/rutina/verificar-nombre",
        "entrenadores/rutina/cancelar",
        "entrenadores/sesion/agendar",
        "entrenadores/sesion/marcar",
        "entrenadores/asistencia/marcar"
      ], true)) {
        header("Location: /evofit/entrenadores/bandeja");
        exit();
      }
    }
    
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

      case "login/verify":
        $controller = new ControllerAuth();
        $controller->verifyUser();
        break;
        
      case "login/access":
        $controller = new ControllerAuth();
        $controller->process();
        break;
        
      case "logout":
        $_SESSION = [];
        if (ini_get("session.use_cookies")) {
          $params = session_get_cookie_params();
          setcookie(session_name(), "", [
            "expires" => time() - 42000,
            "path" => $params["path"],
            "domain" => $params["domain"],
            "secure" => $params["secure"],
            "httponly" => $params["httponly"],
            "samesite" => $params["samesite"] ?? "Lax",
          ]);
        }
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

      case "usuarios/verificar-cedula":
        $controller = new ControllerUser();
        $controller->verificarCedula();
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

      case "planes/verificar-nombre":
        $controller = new ControllerPlans();
        $controller->verificarNombre();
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
      case "entrenadores/bandeja":
        $controller = new ControllerTrainers();
        $controller->inbox();
        break;

      case "entrenadores/clientes":
        $controller = new ControllerTrainers();
        $controller->clients();
        break;

      case "entrenadores/solicitar":
        $controller = new ControllerTrainers();
        $controller->saveRequest();
        break;

      case "entrenadores/aceptar":
        $controller = new ControllerTrainers();
        $controller->acceptRequest();
        break;

      case "entrenadores/liberar":
        $controller = new ControllerTrainers();
        $controller->releaseAssignment();
        break;

      case "entrenadores/solicitud/cancelar":
        $controller = new ControllerTrainers();
        $controller->cancelRequest();
        break;

      case "entrenadores/disponibilidad":
        $controller = new ControllerTrainers();
        $controller->saveAvailability();
        break;

      case "entrenadores/rutina/crear":
        $controller = new ControllerTrainers();
        $controller->createRoutine();
        break;

      case "entrenadores/rutina/verificar-nombre":
        $controller = new ControllerTrainers();
        $controller->verificarNombreRutina();
        break;

      case "entrenadores/rutina/cancelar":
        $controller = new ControllerTrainers();
        $controller->deactivateRoutine();
        break;

      case "entrenadores/sesion/agendar":
        $controller = new ControllerTrainers();
        $controller->scheduleSession();
        break;

      case "entrenadores/sesion/marcar":
        $controller = new ControllerTrainers();
        $controller->markSession();
        break;

      case "entrenadores/asistencia/marcar":
        $controller = new ControllerTrainers();
        $controller->markGymAttendance();
        break;
      //============== RUTA MODULO REPORTES ===========//
      case "reportes":
        $controller = new ControllerReports();
        $controller->index();
        break;

      case "reportes/generar":
        $controller = new ControllerReports();
        $controller->generarPdf();
        break;

      case "reportes/asistencias/fpdf":
        $controller = new ControllerReports();
        $controller->asistenciasFPDF();
        break;

      case "reportes/clientes/fpdf":
        $controller = new ControllerReports();
        $controller->clientesFPDF();
        break;

      case "reportes/pagos/fpdf":
        $controller = new ControllerReports();
        $controller->pagosFPDF();
        break;
        
       // Ejemplo en un sistema de rutas personalizado o switch/if:
      case "clientes/verificar-cedula":
    $controller = new ControllerClients();
    $controller->verificarCedula();
    break;

      //========= RUTA POR DEFECTO =========//
      default:
        header("Location: /evofit/home");
        exit();
    }
  }
}
