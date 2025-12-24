php
namespace FacturaScriptsTestPluginsDynamicBulkLoader;

use PHPUnitFrameworkTestCase;
use FacturaScriptsPluginsDynamicBulkLoaderLibImport{
    BulkQueue,
    ColumnMapper,
    DynamicBulkLoader,
    ModelCache,
    Validator
};
use FacturaScriptsPluginsDynamicBulkLoaderModelImportLog;

class WholeModuleTest extends TestCase
{
    private static string $testCsv = '';

    public static function setUpBeforeClass() void
    {
         Crear CSV de prueba
        self$testCsv = tempnam(sys_get_temp_dir(), 'test');
        file_put_contents(
            self$testCsv,
            referencia,descripcion,precionTEST001,Producto 1,99.99nTEST002,Producto 2,49.50n
        );
    }

    public static function tearDownAfterClass() void
    {
        if (is_file(self$testCsv)) unlink(self$testCsv);
    }

     ------------------------------------------------------------------
      Flujo completo carga + mapeo + validación + guardado
      ---------------------------------------------------------------- 
    public function testLoadAndImport() void
    {
        $loader = new DynamicBulkLoader('Producto');
        $this-assertTrue($loader-loadFileAndImport(self$testCsv));
        $this-assertEmpty($loader-getError());
        $this-assertCount(2, $loader-getRows());
    }

     ------------------------------------------------------------------
      Validación campo obligatorio vacío
      ---------------------------------------------------------------- 
    public function testValidatorError() void
    {
        $row = ['referencia' = '', 'descripcion' = 'Desc', 'precio' = 10];
        $error = ValidatorvalidateRow('Producto', $row);
        $this-assertStringContainsString('obligatorio', $error  '');
    }

     ------------------------------------------------------------------
      Mapeo automático
      ---------------------------------------------------------------- 
    public function testColumnMapper() void
    {
        $csvHeader   = ['ref', 'desc', 'price'];
        $modelFields = ['referencia' = [], 'descripcion' = [], 'precio' = []];
        $map = ColumnMappermap($csvHeader, $modelFields);
        $this-assertEquals('referencia', $map['ref']);
    }

     ------------------------------------------------------------------
      Cache de modelos
      ---------------------------------------------------------------- 
    public function testModelCache() void
    {
        $models = ModelCacheget();
        $this-assertArrayHasKey('Producto', $models);
        $this-assertContains('referencia', $models['Producto']['fields']);
    }

     ------------------------------------------------------------------
      Cola encolar + dequeue
      ---------------------------------------------------------------- 
    public function testBulkQueue() void
    {
        $map = ['ref' = 'referencia'];
        BulkQueueenqueue('Producto', self$testCsv, $map);
        $job = BulkQueuedequeue();
        $this-assertNotEmpty($job);
        $this-assertEquals('Producto', $job['model']);
        $this-assertEquals(json_encode($map), $job['map']);
        BulkQueuemarkDone($job['id']);
    }

     ------------------------------------------------------------------
      Log de errores
      ---------------------------------------------------------------- 
    public function testImportLog() void
    {
        $log = new ImportLog();
        $log-model = 'Producto';
        $log-row_data = json_encode(['ref' = 'BAD']);
        $log-error = 'Fila inválida';
        $this-assertTrue($log-save());
        $this-assertGreaterThan(0, $log-id);
        $log-delete();
    }

     ------------------------------------------------------------------
      Stream sin OOM
      ---------------------------------------------------------------- 
    public function testStreamProcess() void
    {
        $loader = new DynamicBulkLoader('Producto');
        $count  = 0;
        $loader-streamProcess(self$testCsv, function ($row, $idx) use (&$count) {
            $count++;
            $this-assertArrayHasKey('referencia', $row);
        });
        $this-assertEquals(2, $count);
    }
}