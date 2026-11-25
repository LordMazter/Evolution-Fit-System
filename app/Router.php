<?php
// evofit: app/Router.php

namespace Evofit;

use Evofit\Models\Usuario;
use Evofit\Controllers\Auth as AuthActions;
use Evofit\Controllers\Attend as AttendActions;
use Evofit\Controllers\Clients as ClientActions;
use Evofit\Controllers\Payments as PaymentActions;
use Evofit\Controllers\Plans as PlanActions;
use Evofit\Controllers\Reports as ReportActions;
use Evofit\Controllers\Trainers as TrainerActions;
use Evofit\Controllers\Users as UserActions;

require_once __DIR__ . '/controllers/ControllerAuth.php';
require_once __DIR__ . '/controllers/ControllerAttend.php';
require_once __DIR__ . '/controllers/ControllerClients.php';
require_once __DIR__ . '/controllers/ControllerPayments.php';
require_once __DIR__ . '/controllers/ControllerPlans.php';
require_once __DIR__ . '/controllers/ControllerReports.php';
require_once __DIR__ . '/controllers/ControllerTrainers.php';
require_once __DIR__ . '/controllers/ControllerUser.php';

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
        AuthActions\showHome();
        break;
        
      case "login":
        AuthActions\showLogin();
        break;

      case "login/verify":
        AuthActions\verifyUser();
        break;
        
      case "login/access":
        AuthActions\process();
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
        ClientActions\index();
        break;

      case "clientes/crear":
        ClientActions\crear();
        break;

      case "clientes/editar":
        ClientActions\editar();
        break;

      case "clientes/eliminar":
        ClientActions\eliminar();
        break;
        
      //=============== RUTAS MODULO ASISTENCIAS ==========//
      case "asistencia":
      case "evofit": // Por si entran desde la raíz del proyecto
        AttendActions\index();
        break;
        
      // Procesar el modal de acceso
      case "process-asistencia":
        AttendActions\store();
        break;

      case "asistencia/salida": 
        AttendActions\registrarSalida();
        break;
        
        
      //============== RUTAS MODULO PAGOS ============//
      case "pagos":
        PaymentActions\index();
        break;
        
      case "pagos/registrar":
        PaymentActions\registrar();
        break;
        
      case "pagos/estatus":
        PaymentActions\cambiarEstatus();
        break;
        
      //============== RUTAS MODULO USUARIO ==========//
      case "usuarios":
        UserActions\index();
        break;
        
      case "usuarios/crear":
        UserActions\crear();
        break;

      case "usuarios/verificar-cedula":
        UserActions\verificarCedula();
        break;
        
      case "usuarios/editar":
        UserActions\edit();
        break;
        
      case "usuarios/eliminar":
        UserActions\eliminar();
        break;

      //============== RUTAS MODULO PLANES ===============//
      case "planes":
        PlanActions\index();
        break;
        
      case "planes/nuevo":
        PlanActions\nuevo();
        break;

      case "planes/verificar-nombre":
        PlanActions\verificarNombre();
        break;
        
      case "planes/editar":
        PlanActions\editar();
        break;
        
      case "planes/eliminar":
        PlanActions\eliminar();
        break;
        
      //============== RUTAS MODULO ENTRENADOR ===========//
      case "entrenadores":
      case "entrenadores/bandeja":
        TrainerActions\inbox();
        break;

      case "entrenadores/clientes":
        TrainerActions\clients();
        break;

      case "entrenadores/solicitar":
        TrainerActions\saveRequest();
        break;

      case "entrenadores/aceptar":
        TrainerActions\acceptRequest();
        break;

      case "entrenadores/liberar":
        TrainerActions\releaseAssignment();
        break;

      case "entrenadores/solicitud/cancelar":
        TrainerActions\cancelRequest();
        break;

      case "entrenadores/disponibilidad":
        TrainerActions\saveAvailability();
        break;

      case "entrenadores/rutina/crear":
        TrainerActions\createRoutine();
        break;

      case "entrenadores/rutina/verificar-nombre":
        TrainerActions\verificarNombreRutina();
        break;

      case "entrenadores/rutina/cancelar":
        TrainerActions\deactivateRoutine();
        break;

      case "entrenadores/sesion/agendar":
        TrainerActions\scheduleSession();
        break;

      case "entrenadores/sesion/marcar":
        TrainerActions\markSession();
        break;

      case "entrenadores/asistencia/marcar":
        TrainerActions\markGymAttendance();
        break;
      //============== RUTA MODULO REPORTES ===========//
      case "reportes":
        ReportActions\index();
        break;

      case "reportes/generar":
        ReportActions\generarPdf();
        break;

      case "reportes/asistencias/fpdf":
        ReportActions\asistenciasFPDF();
        break;

      case "reportes/clientes/fpdf":
        ReportActions\clientesFPDF();
        break;

      case "reportes/pagos/fpdf":
        ReportActions\pagosFPDF();
        break;
        
       // Ejemplo en un sistema de rutas personalizado o switch/if:
      case "clientes/verificar-cedula":
        ClientActions\verificarCedula();
    break;

      //========= RUTA POR DEFECTO =========//
      default:
        header("Location: /evofit/home");
        exit();
    }
  }
}
