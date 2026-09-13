<?php
require_once __DIR__ . '/vendor/autoload.php';

use Evofit\Database\Database;

try {
    $db = Database::getConnection();
    
    // Generamos el hash seguro de PHP para la clave '123'
    $newID  =   123;
    $userId = password_hash($newID, PASSWORD_BCRYPT);
    
    // Actualizamos los dos usuarios de prueba con el hash real
    $stmt = $db->prepare("UPDATE users SET clave_usuario = :id WHERE nombre_usuario");
    $stmt->execute([':id' => $userId]);
    
    echo "¡Base de datos actualizada con hashes seguros con éxito!\n";
    echo "Ya puedes borrar este archivo hash.php";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
