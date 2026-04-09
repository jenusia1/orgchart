<?php

namespace App\Http\Controllers\Schema;

use App\Http\Controllers\Controller;
use App\Traits\ValidatesSchemaAccess;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

class ExportController extends Controller
{
    use ValidatesSchemaAccess;

    public function export(Request $request, $schemaHashId)
    {
        $schema = $this->getSchemaFromHash($request, $schemaHashId);

        $spreadsheet = new Spreadsheet();
        $spreadsheet->removeSheetByIndex(0);

        $this->addOrganizationSheet($spreadsheet, $schema);
        $this->addDepartmentsSheet($spreadsheet, $schema);
        $this->addEmployeesSheet($spreadsheet, $schema);
        $this->addVacanciesSheet($spreadsheet, $schema);

        $filename = "schema_{$schema->id_hash}.xlsx";
        $writer = new Xlsx($spreadsheet);

        $tempFile = tempnam(sys_get_temp_dir(), 'xlsx');
        $writer->save($tempFile);

        return response()->download($tempFile, $filename)->deleteFileAfterSend(true);
    }

    private function addOrganizationSheet($spreadsheet, $schema)
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('Organization');

        $headers = [
            'Название организации', 'Цвет', 'Логотип', 'Руководитель'
        ];

        $fields = [
            'name', 'color', 'logo', 'manager_id'
        ];

        $sheet->fromArray($headers, null, 'A1');
        $sheet->fromArray($fields, null, 'A2');

        $org = $schema->organization;
        $row = 3;
        $sheet->fromArray([
            $org?->name,
            $org?->color,
            $org?->logo,
            $org?->manager_id_hash
        ], null, "A{$row}");

        $this->styleSheet($sheet, 3);
    }

    private function addDepartmentsSheet($spreadsheet, $schema)
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('Departments');

        $headers = ['ID', 'Название', 'Родитель', 'Телефон', 'Цвет', 'Информация', 'Руководитель', 'Порядок'];
        $fields = ['id', 'name', 'parent_id', 'phone', 'color', 'info', 'manager_id', 'order'];

        $sheet->fromArray($headers, null, 'A1');
        $sheet->fromArray($fields, null, 'A2');

        $row = 3;
        foreach ($schema->departments as $dept) {
            $sheet->fromArray([
                $dept->hashid,
                $dept->name,
                $dept->parent?->hashid,
                $dept->phone,
                $dept->color,
                strip_tags($dept->info),
                $dept->manager_id_hash,
                $dept->order
            ], null, "A{$row}");
            $row++;
        }

        $this->styleSheet($sheet, $row - 1);
    }

    private function addEmployeesSheet($spreadsheet, $schema)
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('Employees');

        $headers = [
            'ID', 'Имя*', 'Фамилия*', 'Отчество', 'Должность*', 'Рабочий телефон',
            'Мобильный телефон', 'Организация сотрудника', 'Адрес электронной почты',
            'Страна', 'Город', 'Индекс',
            'Почтовый адрес локации сотрудника', 'Кабинет/помещение', 'Компетенции',
            'Дата найма', 'ДР', 'Статус', 'Цвет',
            'Задача 1 - Заголовок', 'Задача 1 - Описание',
            'Задача 2 - Заголовок', 'Задача 2 - Описание',
            'Задача 3 - Заголовок', 'Задача 3 - Описание',
            'Задача 4 - Заголовок', 'Задача 4 - Описание',
            'Задача 5 - Заголовок', 'Задача 5 - Описание',
            'Задача 6 - Заголовок', 'Задача 6 - Описание'
        ];
        $fields = [
            'id', 'firstname', 'lastname', 'middlename', 'position', 'phone', 'mobile', 'company',
            'email', 'country', 'city', 'postIndex', 'postAddress', 'room', 'tags', 'hire_date',
            'dob', 'status', 'color',
            'tasks1_head', 'tasks1_body', 'tasks2_head', 'tasks2_body', 'tasks3_head', 'tasks3_body',
            'tasks4_head', 'tasks4_body', 'tasks5_head', 'tasks5_body', 'tasks6_head', 'tasks6_body'
        ];

        $sheet->fromArray($headers, null, 'A1');
        $sheet->fromArray($fields, null, 'A2');

        $row = 3;
        foreach ($schema->employees as $emp) {
            $tasks = $emp->tasks ?? [];
            $tasksData = [];
            for ($i = 1; $i <= 6; $i++) {
                $task = $tasks[$i - 1] ?? null;
                $tasksData[] = $task['head'] ?? '';
                $tasksData[] = $task['body'] ?? '';
            }

            $sheet->fromArray(array_merge([
                $emp->hashid,
                $emp->firstname,
                $emp->lastname,
                $emp->middlename,
                $emp->position,
                $emp->phone,
                $emp->mobile,
                $emp->department?->hashid,
                $emp->email,
                $emp->country,
                $emp->city,
                $emp->post_index,
                $emp->post_address,
                $emp->room,
                is_array($emp->tags) ? implode(', ', $emp->tags) : $emp->tags,
                $emp->hire_date,
                $emp->dob,
                $emp->status,
                $emp->color
            ], $tasksData), null, "A{$row}");
            $row++;
        }

        $this->styleSheet($sheet, $row - 1);
    }

    private function addVacanciesSheet($spreadsheet, $schema)
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('Vacancies');

        $headers = ['ID', 'Название', 'Отдел', 'Цвет'];
        $fields = ['id', 'name', 'department_name', 'color'];

        $sheet->fromArray($headers, null, 'A1');
        $sheet->fromArray($fields, null, 'A2');

        $row = 3;
        foreach ($schema->vacancies as $vac) {
            $sheet->fromArray([
                $vac->hashid,
                $vac->name,
                $vac->department?->hashid,
                $vac->color
            ], null, "A{$row}");
            $row++;
        }

        $this->styleSheet($sheet, $row - 1);
    }

    private function styleSheet($sheet, $rows)
    {
        $sheet->getStyle('A1:' . $sheet->getHighestColumn() . '1')
            ->getFont()->setBold(true);

        $sheet->getStyle('A2:' . $sheet->getHighestColumn() . '2')
            ->getFont()->setBold(false);

        $highestColumn = $sheet->getHighestColumn();
        $highestColumnIndex = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($highestColumn);

        for ($i = 1; $i <= $highestColumnIndex; $i++) {
            $column = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i);
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }
    }
}
