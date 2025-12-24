<?php
namespace FacturaScripts\Plugins\DynamicBulkLoader\Lib\Import;

use FacturaScripts\Core\Tools;

class Validator
{
    private static array $rules = [];

    public static function loadRules(string $modelName): void
    {
        $file = \FS_FOLDER . '/Plugins/DynamicBulkLoader/Validation/' . $modelName . '.json';
        self::$rules[$modelName] = is_file($file) ? json_decode(file_get_contents($file), true) : [];
    }

    public static function validateRow(string $modelName, array $row): ?string
    {
        if (!isset(self::$rules[$modelName])) self::loadRules($modelName);
        foreach (self::$rules[$modelName] as $field => $rule) {
            $value = $row[$field] ?? '';
            if (($rule['required'] ?? false) && $value === '') return "Campo $field es obligatorio";
            if (($rule['unique'] ?? false) && !self::isUnique($modelName, $field, $value)) return "$field ya existe";
            if (isset($rule['regex']) && !preg_match($rule['regex'], $value)) return "$field no cumple el formato";
            if (isset($rule['min']) && $value < $rule['min']) return "$field mínimo {$rule['min']}";
            if (isset($rule['max']) && $value > $rule['max']) return "$field máximo {$rule['max']}";
        }
        return null;
    }

    private static function isUnique(string $model, string $field, string $value): bool
    {
        $class = '\\FacturaScripts\\Dinamic\\Model\\' . $model;
        return !(new $class())->loadFromCode($value, [], [], [$field => $value]);
    }
}