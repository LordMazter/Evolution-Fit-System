<?php
// evofit:index.php

// autoloader de Composer
require_once __DIR__ . '/vendor/autoload.php';

// Delegar el control al enrutador (front-controller)
Evofit\Router::setSession();
Evofit\Router::run();