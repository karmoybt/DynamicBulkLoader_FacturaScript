<?php
namespace FacturaScripts\Plugins\DynamicBulkLoader\Lib\Import;

use FacturaScripts\Core\Base\DataBase;
use FacturaScripts\Core\Model\Base\ModelClass;
use FacturaScripts\Core\Tools;

class DynamicBulkLoader
{
    public const MAX_ROWS = 5000;

    private array  $rows      = [];
    private array  $cols      = [];
    private bool   $loading   = false;
    private string $error     = '';
    public  string $modelClass;

    public function __construct(string $modelName)
    {
        $this->modelClass = '\\FacturaScripts\\Dinamic\\Model\\' . $modelName;
        if (!class_exists($this->modelClass)) {
            throw new \RuntimeException("Modelo {$modelName} no encontrado");
        }
    }

    /* ------------------------------------------------------------------
     * Carga completa (para archivos pequeños)
     * ---------------------------------------------------------------- */
    public function loadFile(string $filePath): void
    {
        $this->loading = true;
        $this->error   = '';
        try {
            $this->setData($this->parseCsv($filePath));
        } catch (\Throwable $e) {
            $this->error = $e->getMessage();
        } finally {
            $this->loading = false;
        }
    }

    public function loadFileAndImport(string $filePath): bool
    {
        $this->loadFile($filePath);
        return $this->error === '' ? $this->importToModel() : false;
    }

    /* ------------------------------------------------------------------
     * Procesamiento stream (sin OOM)
     * ---------------------------------------------------------------- */
    public function streamProcess(string $filePath, callable $callback): void
    {
        $fh = fopen($filePath, 'rb');
        if (!$fh) throw new \RuntimeException('No se puede leer archivo');
        $header = fgetcsv($fh, 0, ',', '"', '\\');
        if (!$header) throw new \RuntimeException('Sin cabecera');
        $header = array_map('trim', $header);
        $idx = 0;
        while (($data = fgetcsv($fh, 0, ',', '"', '\\')) !== false) {
            if (++$idx > self::MAX_ROWS) break;
            $row = array_combine($header, $this->padArray($data, count($header)));
            $callback($row, $idx);
        }
        fclose($fh);
    }

    /* ------------------------------------------------------------------
     * Importación con transacción
     * ---------------------------------------------------------------- */
    private function importToModel(): bool
    {
        $db = new DataBase();
        $db->beginTransaction();
        try {
            foreach ($this->rows as $row) {
                $model = new $this->modelClass();
                $this->mapRowToModel($row, $model);
                if (!$model->save()) {
                    throw new \RuntimeException(implode(' | ', $model->getErrors()));
                }
            }
            $db->commit();
            return true;
        } catch (\Throwable $e) {
            $db->rollback();
            $this->error = $e->getMessage();
            Tools::log()->error('DynamicBulkLoader: ' . $e->getMessage());
            return false;
        }
    }

    public function mapRowToModel(array $row, ModelClass $model): void
    {
        $fields = $model->getModelFields();
        foreach ($row as $key => $value) {
            if (array_key_exists($key, $fields)) {
                $model->{$key} = $this->castValue($value, $fields[$key]);
            }
        }
    }

    /* ------------------------------------------------------------------
     * Casting de tipos
     * ---------------------------------------------------------------- */
    private function castValue($value, array $field)
    {
        $type = explode('(', $field['type'] ?? '')[0];
        return match ($type) {
            'tinyint', 'boolean'         => (bool) $value,
            'integer', 'int'             => (int) $value,
            'decimal', 'double', 'float' => (float) $value,
            'date'                       => empty($value) ? null : Tools::date($value),
            'datetime', 'timestamp'      => empty($value) ? null : Tools::dateTime($value),
            default                      => trim((string) $value),
        };
    }

    /* ------------------------------------------------------------------
     * CSV → array
     * ---------------------------------------------------------------- */
    private function parseCsv(string $filePath): array
    {
        if (!is_readable($filePath)) throw new \RuntimeException('Archivo no legible');
        $fh = fopen($filePath, 'rb');
        if (!$fh) throw new \RuntimeException('No se puede abrir');

        $header = fgetcsv($fh, 0, ',', '"', '\\');
        if (!$header) throw new \RuntimeException('CSV vacío o sin cabecera');
        $header = array_map('trim', $header);

        $rows = [];
        $count = 0;
        while (($data = fgetcsv($fh, 0, ',', '"', '\\')) !== false) {
            if (++$count > self::MAX_ROWS) break;
            $rows[] = array_combine($header, $this->padArray($data, count($header)));
        }
        fclose($fh);
        return $rows;
    }

    private function padArray(array $data, int $len): array
    {
        return array_pad($data, $len, '');
    }

    private function setData(array $data): void
    {
        if (empty($data)) {
            $this->error = 'Sin datos';
            return;
        }
        $this->rows = $data;
        $this->cols = $this->extractColumns($data);
    }

    private function extractColumns(array $data): array
    {
        return array_map(fn($k) => ['key' => $k, 'label' => $k], array_keys($data[0] ?? []));
    }

    /* ------------------------------------------------------------------
     * Getters
     * ---------------------------------------------------------------- */
    public function getRows(): array   { return $this->rows; }
    public function getCols(): array   { return $this->cols; }
    public function isLoading(): bool  { return $this->loading; }
    public function getError(): string { return $this->error; }
    public function clear(): void      { $this->rows = []; $this->cols = []; $this->error = ''; }

    /* ------------------------------------------------------------------
     * Utilidades estáticas
     * ---------------------------------------------------------------- */
    public static function getAvailableModels(): array
    {
        $path = \FS_FOLDER . '/Dinamic/Model/';
        $list = [];
        if (!is_dir($path)) return $list;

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
            } catch (\Throwable) {
                // modelo no instanciable
            }
        }
        return $list;
    }
}