<?php

namespace App\Traits;

use App\Http\Helpers\HashIdHelper;
use App\Models\Schema\Department;
use App\Models\Schema\Employee;
use App\Models\Schema\Vacancy;
use function dd;

trait ValidatesSchemaAccess
{

    protected function getOrganizationFromHash($schema)
    {
        return $schema->organization;
    }

    protected function getDepartmentFromHash($schema, $departmentHashId)
    {
        $departmentId = HashIdHelper::decodeAndValidate($departmentHashId);

        return Department::where('id', $departmentId)
            ->where('schema_id', $schema->id)
            ->firstOrFail();
    }

    protected function getEmployeeFromHash($schema, $employeeHashId)
    {
        $employeeId = HashIdHelper::decodeAndValidate($employeeHashId);

        return Employee::where('id', $employeeId)
            ->where('schema_id', $schema->id)
            ->firstOrFail();
    }

    protected function getVacancyFromHash($schema, $vacancyHashId)
    {
        $vacancyId = HashIdHelper::decodeAndValidate($vacancyHashId);

        return Vacancy::where('id', $vacancyId)
            ->where('schema_id', $schema->id)
            ->firstOrFail();
    }

}
