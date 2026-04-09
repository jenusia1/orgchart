<?php

namespace App\Factories;

use App\Contracts\EmployeeImporter;
use App\Imports\ExcelEmployeeImporter;
use InvalidArgumentException;

class EmployeeImporterFactory
{
    public static function make(string $type, $schema, $userId): EmployeeImporter
    {
        return match($type) {
            'excel' => new ExcelEmployeeImporter($schema, $userId),
            // 'ldap' => new LdapEmployeeImporter($schema, $userId), // на будущее
            // 'c1' => new C1EmployeeImporter($schema, $userId), // на будущее
            default => throw new InvalidArgumentException("Unknown importer type: {$type}")
        };
    }
}
