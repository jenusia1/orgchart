<?php

namespace App\Imports\Contracts;

use Illuminate\Http\UploadedFile;

interface SchemaImporterInterface
{
    public function parse(array $params): array;
}
