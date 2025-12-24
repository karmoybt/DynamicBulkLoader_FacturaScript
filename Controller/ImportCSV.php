<?php
namespace FacturaScripts\Plugins\DynamicBulkLoader\Controller;

use FacturaScripts\Core\Base\Controller;
use FacturaScripts\Core\Tools;
use FacturaScripts\Plugins\DynamicBulkLoader\Lib\Import\{
    BulkQueue,
    ColumnMapper,
    DynamicBulkLoader,
    ModelCache,
    Validator
};
use FacturaScripts\Plugins\DynamicBulkLoader\Model\ImportLog;

class ImportCSV extends Controller
{
    public function getPageData(): array
    {
        $data = parent::getPageData();
        $data['title']   = Tools::lang()->trans('csv-import');
        $data['menu']    = 'reports';
        $data['icon']    = 'fas fa-file-csv';
        $data['errors']  = [];
        return $data;
    }

    public function privateCore(&$response, &$user, &$permissions)
    {
        parent::privateCore($response, $user, $permissions);

        if (!$this->user->can('DynamicBulkLoader', 'import')) {
            Tools::log()->error('no-permission');
            return;
        }

        // Descarga de errores
        if ($this->request->query->get('action') === 'download-errors') {
            $this->downloadErrors();
            exit;
        }

        // Procesar archivo subido
        if ($this->request->files->has('csvfile') && $this->request->request->get('model')) {
            $this->handleUpload();
        }
    }

    /* ---------------------------------------------------------------------
     * Manejo de upload y decisión de cola
     * ------------------------------------------------------------------ */
    private function handleUpload(): void
    {
        $modelName = $this->request->request->get('model');
        $file      = $this->request->files->get('csvfile');

        // Validar modelo permitido
        $allowed = array_keys(ModelCache::get());
        if (!in_array($modelName, $allowed, true)) {
            Tools::log()->error('model-not-allowed');
            return;
        }

        $tmpPath = $file->getPathname();
        $rowCount = $this->countRows($tmpPath);

        if ($rowCount > BulkQueue::LIMIT_QUEUE) {
            // Encolar
            $map = ColumnMapper::map(
                $this->readHeader($tmpPath),
                (new \FacturaScripts\Dinamic\Model\Producto())->getModelFields()
            );
            BulkQueue::enqueue($modelName, $tmpPath, $map);
            Tools::log()->notice('import-started');
        } else {
            // Procesar directo
            $loader = new DynamicBulkLoader($modelName);
            $loader->loadFile($tmpPath);
            if ($loader->getError()) {
                Tools::log()->error($loader->getError());
            } else {
                $this->processDirect($loader, $modelName);
            }
        }
    }

    /* ---------------------------------------------------------------------
     * Procesamiento directo (< 50 k)
     * ------------------------------------------------------------------ */
    private function processDirect(DynamicBulkLoader $loader, string $model): void
    {
        $map = ColumnMapper::map(
            array_keys($loader->getRows()[0] ?? []),
            (new \FacturaScripts\Dinamic\Model\Producto())->getModelFields()
        );

        $errors = [];
        foreach ($loader->getRows() as $idx => $raw) {
            $row = ColumnMapper::apply($raw, $map);
            $row = array_intersect_key($row, (new \FacturaScripts\Dinamic\Model\Producto())->getModelFields());

            if ($err = Validator::validateRow($model, $row)) {
                $errors[] = ['row' => $idx + 1, 'error' => $err];
                continue;
            }

            $obj = new \FacturaScripts\Dinamic\Model\Producto();
            $loader->mapRowToModel($row, $obj);
            if (!$obj->save()) {
                $errors[] = ['row' => $idx + 1, 'error' => 'Error al guardar'];
            }
        }

        if ($errors) {
            $this->saveErrors($model, $errors);
            Tools::log()->warning('errors-found', ['%num%' => count($errors)]);
        } else {
            Tools::log()->notice('import-finished', ['%num%' => count($loader->getRows())]);
        }
    }

    /* ---------------------------------------------------------------------
     * Utilidades
     * ------------------------------------------------------------------ */
    private function countRows(string $file): int
    {
        $fh = fopen($file, 'rb');
        $count = 0;
        while (fgets($fh) !== false) $count++;
        fclose($fh);
        return max($count - 1, 0); // restar cabecera
    }

    private function readHeader(string $file): array
    {
        $fh = fopen($file, 'rb');
        $header = fgetcsv($fh, 0, ',', '"', '\\');
        fclose($fh);
        return $header ? array_map('trim', $header) : [];
    }

    private function saveErrors(string $model, array $errors): void
    {
        foreach ($errors as $e) {
            $log = new ImportLog();
            $log->model = $model;
            $log->row_data = json_encode($e['row']);
            $log->error = $e['error'];
            $log->save();
        }
    }

    private function downloadErrors(): void
    {
        $logs = ImportLog::all();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=errores_import.csv');
        $out = fopen('php://output', 'wb');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Fila', 'Error']);
        foreach ($logs as $l) {
            fputcsv($out, [
                $this->escapeCsvCell($l->row_data),
                $this->escapeCsvCell($l->error)
            ]);
        }
        fclose($out);
    }

    private function escapeCsvCell(string $value): string
    {
        if (in_array($value[0] ?? '', ['=', '+', '-', '@'])) {
            return "'" . $value;
        }
        return $value;
    }

    /* ---------------------------------------------------------------------
     * Para Twig
     * ------------------------------------------------------------------ */
    public function getAvailableModels(): array
    {
        return ModelCache::get();
    }

    public function getErrors(): array
    {
        return ImportLog::all();
    }
}