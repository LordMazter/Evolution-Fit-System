<?php

namespace Evofit\Interfaces;

interface PlanInterface
{
  public static function getAll();
  public static function create($nombre, $precio, $duracion, $descripcion);
  public static function update($id_plan, $nombre, $precio, $duracion, $descripcion);
  public static function delete($id_plan);
}
