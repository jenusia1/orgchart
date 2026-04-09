<?php

namespace App\Imports;

use App\Http\Helpers\HashIdHelper;
use App\Models\Schema\Department;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;
use function dd;

class ExcelEmployeeImporter extends BaseEmployeeImporter
{
    protected $sheetName = 'Employees';

    protected function parseFile(UploadedFile $file): array
    {
        $spreadsheet = IOFactory::load($file->getPathname());

        $sheet = null;
        foreach ($spreadsheet->getAllSheets() as $s) {
            if ($s->getTitle() === $this->sheetName) {
                $sheet = $s;
                break;
            }
        }

        if (!$sheet) throw new \Exception("Лист '{$this->sheetName}' не найден");

        $rows = $sheet->toArray();

        $russianHeaders = array_shift($rows);
        $systemHeaders = array_shift($rows);

        $columnMap = [];
        foreach ($systemHeaders as $index => $field) {
            if ($field && trim($field)) {
                $columnMap[trim($field)] = $index;
            }
        }

        $employees = [];
        foreach ($rows as $row) {
            if (empty(array_filter($row))) continue;

            $employee = [];
            foreach ($columnMap as $field => $index) {
                if (isset($row[$index])) {
                    $employee[$field] = $row[$index];
                }
            }
            $employees[] = $employee;
        }

        return $employees;
    }

    protected function mapRowToEmployee(array $row): array
    {
        $tasks = [];
        for ($i = 1; $i <= 6; $i++) {
            $headKey = "tasks{$i}_head";
            $bodyKey = "tasks{$i}_body";

            if (!empty($row[$headKey]) || !empty($row[$bodyKey])) {
                $tasks[] = [
                    'head' => $row[$headKey] ?? '',
                    'body' => $row[$bodyKey] ?? ''
                ];
            }
        }

        $tags = [];
        if (!empty($row['tags'])) {
            $tags = array_map('trim', explode(',', $row['tags']));
        }

        return [
            'firstname' => $row['firstname'] ?? '',
            'lastname' => $row['lastname'] ?? '',
            'middlename' => $row['middlename'] ?? null,
            'position' => $row['position'] ?? null,
            'phone' => $row['phone'] ?? null,
            'mobile' => $row['mobile'] ?? null,
            'email' => $row['email'] ?? null,
            'country' => $row['country'] ?? null,
            'city' => $row['city'] ?? null,
            'post_index' => $row['postIndex'] ?? null,
            'post_address' => $row['postAddress'] ?? null,
            'room' => $row['room'] ?? null,
            'tags' => $tags ? json_encode($tags, JSON_UNESCAPED_UNICODE) : null,
            'tasks' => $tasks ? json_encode($tasks, JSON_UNESCAPED_UNICODE) : null,
        ];
    }

    public function getTemplate(): array
    {
        return [
            'sheet_name' => 'Employees',
            'headers_row' => [
                'Имя*',
                'Фамилия*',
                'Отчество',
                'Должность*',
                'Рабочий телефон сотрудника',
                'Мобильный телефон',
                'Организация сотрудника',
                'Адрес электронной почты',
                'Страна локации сотрудника',
                'Город локации сотрудника',
                'Индекс локации сотрудника',
                'Почтовый адрес локации сотрудника',
                'Кабинет/помещение',
                'Компетенции сотрудника',
                'Задача 1 - Заголовок',
                'Задача 1 - Описание',
                'Задача 2 - Заголовок',
                'Задача 2 - Описание',
                'Задача 3 - Заголовок',
                'Задача 3 - Описание',
                'Задача 4 - Заголовок',
                'Задача 4 - Описание',
                'Задача 5 - Заголовок',
                'Задача 5 - Описание',
                'Задача 6 - Заголовок',
                'Задача 6 - Описание',
            ],
            'fields_row' => [
                'firstname',
                'lastname',
                'middlename',
                'position',
                'phone',
                'mobile',
                'company',
                'email',
                'country',
                'city',
                'postIndex',
                'postAddress',
                'room',
                'tags',
                'tasks1_head',
                'tasks1_body',
                'tasks2_head',
                'tasks2_body',
                'tasks3_head',
                'tasks3_body',
                'tasks4_head',
                'tasks4_body',
                'tasks5_head',
                'tasks5_body',
                'tasks6_head',
                'tasks6_body',
            ],
            'example' => [
                'Руслан',
                'Потапов',
                'Викторович',
                'Backend разработчик',
                '1101',
                '+7 (916) 452-78-31',
                'IT отдел',
                'ruslan_pot@demoar.ru',
                'Россия',
                'Москва',
                '101000',
                'ул. Тверская, д. 7',
                '315',
                'Python,Django,PostgreSQL',
                'Разработка API',
                'Создание REST API для пользовательского сервиса',
            ]
        ];
    }

}
