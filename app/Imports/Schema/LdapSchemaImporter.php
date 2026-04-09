<?php

namespace App\Imports\Schema;

use App\Imports\Contracts\SchemaImporterInterface;
use Illuminate\Http\UploadedFile;
use LogicException;

class LdapSchemaImporter implements SchemaImporterInterface
{
    public function parse(UploadedFile $file): array
    {
        throw new LogicException('LDAP schema import is not implemented yet.');
    }
}
