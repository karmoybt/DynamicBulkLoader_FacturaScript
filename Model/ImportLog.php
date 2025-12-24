<?php
namespace FacturaScripts\Plugins\DynamicBulkLoader\Model;

use FacturaScripts\Core\Model\Base\ModelClass;
use FacturaScripts\Core\Model\Base\ModelTrait;

class ImportLog extends ModelClass
{
    use ModelTrait;

    public string $model = '';
    public ?string $row_data = null;
    public ?string $error = null;
    public string $created_at = '';

    public static function tableName(): string
    {
        return 'import_logs';
    }

    public static function primaryColumn(): string
    {
        return 'id';
    }
}