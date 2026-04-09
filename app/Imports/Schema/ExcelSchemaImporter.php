<?php

namespace App\Imports\Schema;

use App\Imports\Contracts\SchemaImporterInterface;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use function dd;
use function is_string;

class ExcelSchemaImporter implements SchemaImporterInterface
{
    private const MAX_TASKS = 6;
    private $spreadsheet;

    public function parse(array $params): array
    {
        $file = $params['file'] ?? null;

        if (!$file) throw new \Exception('Файл не передан');

        $this->spreadsheet = IOFactory::load($file->getPathname());


        return [
            'organization' => $this->parseOrganizationSheet(),
            'departments' => $this->parseDataSheet('Departments', $this->getDepartmentFields()),
            'employees' => $this->parseDataSheet('employees', $this->getEmployeeFields()),
            'vacancies' => $this->parseDataSheet('vacancies', $this->getVacancyFields()),
        ];
    }

    private function parseOrganizationSheet(): array
    {
        $data = $this->parseDataSheet('Organization', $this->getOrganizationFields());
        return array_shift($data);
    }

    private function parseDataSheet(string $sheetName, array $fieldMap): array
    {
        $sheet = $this->getSheet($sheetName);
        if (!$sheet) return [];

        $highestRow = $sheet->getHighestRow();
        if ($highestRow < 3) return [];

        $systemFields = $this->getRowValues($sheet, 2);
        if (empty($systemFields)) return [];

        $result = [];

        $iterator = $sheet->getRowIterator(3);

        foreach ($iterator as $row) {
            $rowIndex = $row->getRowIndex();
            $rowData = $this->getRowValues($sheet, $rowIndex);

            if ($this->isEmptyRow($rowData)) continue;

            $item = [];
            foreach ($fieldMap as $sourceField => $targetField) {
                $nameField = is_string($sourceField) ? $sourceField : $targetField;
                $item[$targetField] = $this->getValueByField($systemFields, $rowData, $nameField);
            }

            if ($sheetName === 'Employees') {
                $item['tasks'] = $this->parseTasks($systemFields, $rowData);
            }

            $result[] = $item;
        }

        return $result;
    }

    private function getRowValues(Worksheet $sheet, int $rowNumber): array
    {
        $highestColumn = $sheet->getHighestColumn();
        $columnIndex = Coordinate::columnIndexFromString($highestColumn);

        $values = [];
        for ($col = 1; $col <= $columnIndex; $col++) {
            $cell = $sheet->getCell([$col, $rowNumber]);
            $value = $cell->getValue();

            if ($value !== null && trim((string)$value) !== '') {
                $values[] = $value;
            }
        }

        return $values;
    }

    private function isEmptyRow(array $row): bool
    {
        foreach ($row as $cell) {
            if ($cell !== null && trim((string)$cell) !== '') {
                return false;
            }
        }
        return true;
    }

    private function parseTasks(array $systemFields, array $row): array
    {
        $tasks = [];
        for ($i = 1; $i <= self::MAX_TASKS; $i++) {
            $headField = "tasks{$i}_head";
            $bodyField = "tasks{$i}_body";

            $headValue = $this->getValueByField($systemFields, $row, $headField);

            if (!empty($headValue)) {
                $tasks[] = [
                    'head' => $headValue,
                    'body' => $this->getValueByField($systemFields, $row, $bodyField) ?? ''
                ];
            }
        }

        return $tasks;
    }

    private function getSheet(string $sheetName): ?Worksheet
    {
        try {
            return $this->spreadsheet->getSheetByName($sheetName);
        } catch (\Exception $e) {
            return null;
        }
    }

    private function getValueByField(array $fields, array $row, string $fieldName)
    {
        $index = array_search($fieldName, $fields);
        if ($index === false || !isset($row[$index])) {
            return null;
        }

        $value = $row[$index];
        return is_string($value) ? trim($value) : $value;
    }

    private function getOrganizationFields(): array
    {
        return [
            'id',
            'name',
            'managerId' => 'manager_id',
            'logo',
            'color',
        ];
    }

    private function getDepartmentFields(): array
    {
        return [
            'id',
            'name',
            'parent_id',
            'phone',
            'color',
            'info',
            'order',
        ];
    }

    private function getEmployeeFields(): array
    {
        return [
            'id',
            'firstname',
            'lastname',
            'middlename',
            'position',
            'department_id',
            'phone',
            'mobile',
            'email',
            'country',
            'city',
            'post_index',
            'post_address',
            'room',
            'tags',
            'status',
            'color',
        ];
    }

    private function getVacancyFields(): array
    {
        return [
            'id',
            'name',
            'department_id',
            'color',
        ];
    }

}
