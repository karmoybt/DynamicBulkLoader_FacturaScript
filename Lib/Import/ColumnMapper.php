<?php
namespace FacturaScripts\Plugins\DynamicBulkLoader\Lib\Import;

class ColumnMapper
{
    public static function map(array $csvHeader, array $modelFields): array
    {
        // sugerencias automáticas (coincidencia exacta o parecida)
        $map = [];
        foreach ($csvHeader as $col) {
            $map[$col] = $col; // por defecto 1:1
            if (!isset($modelFields[$col])) {
                // buscar parecido
                foreach ($modelFields as $f => $info) {
                    similar_text(strtolower($col), strtolower($f), $pct);
                    if ($pct > 80) { $map[$col] = $f; break; }
                }
            }
        }
        return $map;
    }

    public static function apply(array $row, array $map): array
    {
        $out = [];
        foreach ($row as $csvCol => $value) {
            $modelCol = $map[$csvCol] ?? null;
            if ($modelCol !== null) $out[$modelCol] = $value;
        }
        return $out;
    }
}