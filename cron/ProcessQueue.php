#!/usr/bin/php
<?php
require_once __DIR__ . '/../vendor/autoload.php';

use FacturaScripts\Core\Base\DataBase;
use FacturaScripts\Plugins\DynamicBulkLoader\Lib\Import\{BulkQueue, DynamicBulkLoader, ColumnMapper, Validator};
use FacturaScripts\Plugins\DynamicBulkLoader\Model\ImportLog;

while ($job = BulkQueue::dequeue()) {
    $model = $job['model'];
    $file  = $job['file_path'];
    $map   = json_decode($job['map'], true);

    $loader = new DynamicBulkLoader($model);
    $loader->streamProcess($file, function($row, $idx) use ($model, $map) {
        $safe = ColumnMapper::apply($row, $map);
        $safe = array_intersect_key($safe, (new $loader->modelClass)->getModelFields());

        if ($err = Validator::validateRow($model, $safe)) {
            BulkQueue::logError($model, $row, $err);
            return;
        }

        $obj = new $loader->modelClass;
        $loader->mapRowToModel($safe, $obj);
        if (!$obj->save()) {
            BulkQueue::logError($model, $row, 'Error al guardar');
        }
    });

    BulkQueue::markDone($job['id']);
    echo "Procesado {$file}\n";
}