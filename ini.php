<?php
namespace FacturaScripts\Plugins\DynamicBulkLoader;

use FacturaScripts\Core\Base\InitClass;

class Init extends InitClass
{
    public function init()
    {
        // Cargar tablas necesarias
        $this->loadTable('import_logs');
        $this->loadTable('import_queue');
        $this->loadTable('permissions');

        // Registrar permisos del plugin
        $this->loadPermissions([
            'DynamicBulkLoader' => [
                'import' => 'Permite importar CSV',
                'config' => 'Accede a la configuración del plugin',
            ]
        ]);

        // Registrar API de chunks
        $this->loadAPI('ImportChunkAPI', 'DynamicBulkLoader/chunk');
    }

    public function update()
    {
        /*
         * Se ejecuta cada vez que se actualiza el plugin.
         * Si en un futuro necesitas alterar tablas o migrar datos, hazlo aquí.
         * Por ahora no hacemos nada.
         */
    }
}