<?php

namespace App\Factories;

use App\Imports\Contracts\SchemaImporterInterface;
use App\Imports\Schema\ExcelSchemaImporter;
use App\Imports\Schema\LdapSchemaImporter;
use InvalidArgumentException;

class SchemaImporterFactory
{
    public static function make(string $source): SchemaImporterInterface
    {
        return match ($source) {
            'excel' => new ExcelSchemaImporter(),
            // 'ldap' => new LdapSchemaImporter(),
            default => throw new InvalidArgumentException("Unknown schema import source: {$source}"),
        };
    }
}
