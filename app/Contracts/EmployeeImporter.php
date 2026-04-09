<?php

namespace App\Contracts;

use Illuminate\Http\UploadedFile;

interface EmployeeImporter
{

    public function import(UploadedFile $file, $schemaId): array;
    public function getTemplate(): array;

}
