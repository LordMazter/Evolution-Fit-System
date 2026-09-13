<?php
// app/helpers/verifySession.php

namespace EvoFit\Helpers;

class Global {
  
    public static function verfySession() {
        // Asegurar que la sesión está iniciada
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        // Si ya está logueado, redirigir según rol
        if (isset($_SESSION["user"])) {
            $sessionRol = $_SESSION["rol"] ?? 'default';
            
            // Usar match (PHP 8+) para más claridad
            $redirect = match($sessionRol) {
                'manager' => '/pagos',
                'atc'     => '/asistencia',
                default   => '/asistencia'
            };
            
            header("Location: $redirect");
            exit();  // Siempre después de header
        }
    }
    
    // Método adicional: verificar si está logueado sin redirigir
    public static function isLoggedIn() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        return isset($_SESSION["user"]);
    }
}