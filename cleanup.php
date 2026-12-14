<?php

function deleteDir($dirPath) {
    if (!is_dir($dirPath)) {
        return;
    }
    if (substr($dirPath, strlen($dirPath) - 1, 1) != '/') {
        $dirPath .= '/';
    }
    $files = glob($dirPath . '*', GLOB_MARK);
    foreach ($files as $file) {
        if (is_dir($file)) {
            deleteDir($file);
        } else {
            @unlink($file);
        }
    }
    @rmdir($dirPath);
}

// Borrar archivos
@unlink('app/Filament/Resources/RegistroServiciosResource.php');

// Borrar directorios
deleteDir('app/Filament/Resources/RegistroServiciosResource');
deleteDir('app/Filament/Resources/Flights');
deleteDir('app/Filament/Resources/Routes');
deleteDir('app/Filament/Resources/Tariffs');
deleteDir('app/Filament/Resources/FareClasses');
deleteDir('app/Filament/Resources/FlightOperations');

echo "Limpieza completada de forma exitosa.\n";
