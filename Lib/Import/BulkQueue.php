<?php
namespace FacturaScripts\Plugins\DynamicBulkLoader\Lib\Import;

use FacturaScripts\Core\Base\DataBase;
use FacturaScripts\Core\Tools;
use FacturaScripts\Plugins\DynamicBulkLoader\Model\ImportLog;

class BulkQueue
{
    public const LIMIT_QUEUE = 50000;

    public static function shouldQueue(int $rows): bool
    {
        return $rows > self::LIMIT_QUEUE;
    }

    public static function enqueue(string $model, string $filePath, array $map): void
    {
        $db = new DataBase();
        $db->insert('import_queue', [
            'model'     => $model,
            'file_path' => $filePath,
            'map'       => json_encode($map),
            'status'    => 'pending',
            'created_at' => Tools::dateTime(),
        ]);
    }

    public static function dequeue(): ?array
    {
        $db = new DataBase();
        $sql = 'SELECT * FROM import_queue WHERE status = ? ORDER BY id LIMIT 1';
        $row = $db->select($sql, ['pending']);
        return $row ? $row[0] : null;
    }

    public static function markDone(int $id): void
    {
        $db = new DataBase();
        $db->update('import_queue', ['status' => 'done'], ['id' => $id]);
    }

    public static function logError(string $model, array $rowData, string $error): void
    {
        $log = new ImportLog();
        $log->model = $model;
        $log->row_data = json_encode($rowData);
        $log->error = $error;
        $log->save();
    }
}