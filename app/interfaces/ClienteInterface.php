<?php

namespace Evofit\Interfaces;

interface ClienteInterface
{
  public static function findByCedula($cedula);
  public static function existeCedula(string $cedula): bool;
  public static function getAll();
  public static function create($cedula, $id_usuario_atc, $nombre, $apellido, $telefono, $correo, $fecha_nacimiento, $id_coach = null);
  public static function update($id_cliente, $cedula, $nombre, $apellido, $telefono, $correo, $fecha_nacimiento);
  public static function delete($id_cliente);
}
