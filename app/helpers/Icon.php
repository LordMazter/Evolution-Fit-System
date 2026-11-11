<?php

namespace EvoFit\Helpers;

class Icon {
    public static function render(string $name, string $class = ''): string {
        if (!preg_match('/^[a-z0-9-]+$/', $name)) {
            return '';
        }

        $path = dirname(__DIR__, 2) . '/public/icons/' . $name . '.svg';
        if (!is_file($path)) {
            return '';
        }

        $svg = file_get_contents($path);
        if ($svg === false) {
            return '';
        }

        $class = htmlspecialchars($class, ENT_QUOTES, 'UTF-8');
        $svg = preg_replace('/<svg\b/', '<svg class="icon ' . $class . '" aria-hidden="true" focusable="false"', $svg, 1);

        return $svg ?: '';
    }
    
}
