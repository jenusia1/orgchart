<?php

namespace App\Imports;

use App\Contracts\EmployeeImporter;
use App\Models\Schema\Employee;
use App\Models\Schema\SchemaChange;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use function dd;

abstract class BaseEmployeeImporter implements EmployeeImporter
{
    protected $schema;
    protected $userId;
    protected $imported = [];
    protected $errors = [];

    public function __construct($schema, $userId)
    {
        $this->schema = $schema;
        $this->userId = $userId;
    }

    abstract protected function parseFile(UploadedFile $file): array;
    abstract protected function mapRowToEmployee(array $row): array;

    public function import(UploadedFile $file, $schemaId): array
    {
        $rows = $this->parseFile($file);

        DB::transaction(function () use ($rows) {
            foreach ($rows as $row) {
                try {
                    $data = $this->mapRowToEmployee($row);
                    if (empty($data['firstname']) && empty($data['lastname'])) continue;

                    $employee = $this->findOrCreateEmployee($data);
                    $this->imported[] = $employee;

                } catch (\Exception $e) {
                    $this->errors[] = $e->getMessage();
                }
            }
        });

        return [
            'imported' => $this->imported,
            'errors' => $this->errors,
            'total' => count($this->imported)
        ];
    }

    protected function findOrCreateEmployee($data)
    {
        $employee = Employee::where('schema_id', $this->schema->id)
            ->where('email', $data['email'] ?? null)
            ->first();

        if ($employee) {
            $this->updateEmployee($employee, $data);
        } else {
            $employee = $this->createEmployee($data);
        }

        return $employee;
    }

    protected function createEmployee($data)
    {
        return Employee::create(array_merge($data, [
            'schema_id' => $this->schema->id,
        ]));
    }

    protected function updateEmployee($employee, $data)
    {
        foreach ($data as $field => $newValue) {
            if ($employee->{$field} != $newValue) {
                SchemaChange::create([
                    'schema_id' => $this->schema->id,
                    'entity_type' => 'employee',
                    'entity_id' => $employee->id,
                    'field' => $field,
                    'old_value' => json_encode($employee->{$field}),
                    'new_value' => json_encode($newValue),
                    'user_id' => $this->userId
                ]);
            }
        }
        $employee->update($data);
        return $employee;
    }

    public function getTemplate(): array
    {
        return [
            'headers' => [
                'ext_id',
                'firstname',
                'lastname',
                'middlename',
                'position',
                'email',
                'phone',
                'department_id',
                'status',
                'tags'
            ],
            'example' => [
                'emp_001',
                'Иван',
                'Иванов',
                'Иванович',
                'Разработчик',
                'ivan@example.com',
                '+7 (999) 123-45-67',
                'dep_001',
                'active',
                'Python, Laravel'
            ]
        ];
    }

}
