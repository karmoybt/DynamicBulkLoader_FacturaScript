<?php
namespace FacturaScripts\Plugins\DynamicBulkLoader\Lib\Import;

use FacturaScripts\Core\Cache;

class ModelCache
{
    private const KEY = 'dynamic_bulk_models';

    public static function get(): array
    {
        return Cache::get(self::KEY) ?? self::build();
    }

    public static function clear(): void
    {
        Cache::delete(self::KEY);
    }

    private static function build(): array
    {
        $path = \FS_FOLDER . '/Dinamic/Model/';
        $list = [];
        foreach (glob($path . '*.php') as $file) {
            $name = basename($file, '.php');
            $class = '\\FacturaScripts\\Dinamic\\Model\\' . $name;
            if (!class_exists($class)) continue;
            try {
                $model = new $class();
                if (!method_exists($model, 'getModelFields')) continue;
                $list[$name] = [
                    'name'   => $name,
                    'fields' => array_keys($model->getModelFields()),
                ];
            } catch (\Throwable) {}
        }
        Cache::set(self::KEY, $list, 3600);
        return $list;
    }
}