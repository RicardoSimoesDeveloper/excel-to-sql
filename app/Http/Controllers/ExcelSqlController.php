<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use League\Csv\Reader;

class ExcelSqlController extends Controller
{
    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv',
            'table' => 'required|string',
            'scriptType' => 'sometimes|string|in:INSERT,UPDATE,DELETE',
            'columns' => 'sometimes|string', // JSON array de colunas selecionadas
            'where' => 'sometimes|string',   // JSON array de condições
            'sheet' => 'sometimes|integer',
            'rows' => 'sometimes|string'     // JSON array de linhas selecionadas
        ]);

        $table = $request->input('table');
        $scriptType = $request->input('scriptType', 'INSERT');
        $selectedColumns = $request->input('columns') ? json_decode($request->input('columns')) : [];
        $whereConditions = $request->input('where') ? json_decode($request->input('where'), true) : [];
        $sheetIndex = $request->input('sheet', 0);
        $file = $request->file('file');
        $extension = $file->getClientOriginalExtension();

        $data = [];

        // Leitura do arquivo
        if (in_array($extension, ['xlsx', 'xls'])) {
            $sheets = Excel::toArray([], $file);
            if (!isset($sheets[$sheetIndex])) {
                return response()->json(['error' => 'Aba não encontrada'], 400);
            }
            $data = $sheets[$sheetIndex];
        } elseif ($extension === 'csv') {
            $csv = Reader::createFromPath($file->getRealPath(), 'r');
            $csv->setHeaderOffset(0);
            $data[] = array_values($csv->getHeader());
            foreach ($csv as $record) {
                $data[] = array_values($record);
            }
        }

        if (empty($data)) {
            return response()->json(['error' => 'Arquivo vazio'], 400);
        }

        // Colunas e linhas
        $columns = $data[0];
        $allValues = array_slice($data, 1);

        // Filtra colunas selecionadas
        if (!empty($selectedColumns)) {
            $columnsIndexes = array_map(fn($c) => array_search($c, $columns), $selectedColumns);
        } else {
            $columnsIndexes = range(0, count($columns) - 1);
            $selectedColumns = $columns;
        }

        // Filtra linhas selecionadas
        if ($request->input('rows')) {
            $rowsSelected = json_decode($request->input('rows'));
        } else {
            $rowsSelected = $allValues;
        }

        $sql = '';

        foreach ($rowsSelected as $row) {
            // Cria array associativo colunas -> valores
            $rowData = [];
            foreach ($columnsIndexes as $i => $colIdx) {
                $rowData[$selectedColumns[$i]] = $row[$i] ?? null;
            }

            switch ($scriptType) {
                case 'INSERT':
                    $cols = implode(',', array_keys($rowData));
                    $vals = implode(',', array_map(fn($v) => is_numeric($v) ? $v : "'" . addslashes($v) . "'", $rowData));
                    $sql .= "INSERT INTO $table ($cols) VALUES ($vals);\n";
                    break;

                case 'UPDATE':
                    $set = [];
                    foreach ($rowData as $col => $val) {
                        $set[] = "$col=" . (is_numeric($val) ? $val : "'" . addslashes($val) . "'");
                    }
                    $where = $this->buildWhere($whereConditions, $rowData);
                    $sql .= "UPDATE $table SET " . implode(',', $set) . ($where ? " WHERE $where" : '') . ";\n";
                    break;

                case 'DELETE':
                    $where = $this->buildWhere($whereConditions, $rowData);
                    $sql .= "DELETE FROM $table" . ($where ? " WHERE $where" : '') . ";\n";
                    break;
            }
        }

        return response()->streamDownload(function() use ($sql) {
            echo $sql;
        }, 'export.sql');
    }

    /**
     * Constrói a string WHERE a partir das condições e linha
     */
    private function buildWhere(array $conditions, array $rowData): string
    {
        $parts = [];
        foreach ($conditions as $cond) {
            $col = $cond['column'] ?? null;
            $op = strtoupper($cond['operator'] ?? '=');
            $val = $cond['value'] ?? null;

            if (!$col || !array_key_exists($col, $rowData)) continue;

            switch ($op) {
                case 'IN':
                case 'NOT IN':
                    $vals = array_map(fn($v) => is_numeric($v) ? $v : "'" . addslashes($v) . "'", explode(',', $val));
                    $parts[] = "$col $op (" . implode(',', $vals) . ")";
                    break;
                case 'IS NULL':
                case 'IS NOT NULL':
                    $parts[] = "$col $op";
                    break;
                case 'LIKE':
                case 'NOT LIKE':
                case '=':
                case '!=':
                case '<':
                case '<=':
                case '>':
                case '>=':
                    $v = is_numeric($val) ? $val : "'" . addslashes($val) . "'";
                    $parts[] = "$col $op $v";
                    break;
            }
        }
        return implode(' AND ', $parts);
    }
}