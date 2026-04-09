<?php

namespace App\Http\Controllers\Schema;

use App\Http\Controllers\Controller;
use App\Factories\EmployeeImporterFactory;
use App\Models\Schema\Schema;
use App\Traits\ValidatesSchemaAccess;
use Illuminate\Http\Request;

class EmployeeImportController extends Controller
{
    use ValidatesSchemaAccess;

    public function import(Request $request, Schema $schema)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:10240',
            'type' => 'sometimes|string|in:excel' // на будущее добавим ldap, 1c
        ]);

        $type = $request->get('type', 'excel');
        $importer = EmployeeImporterFactory::make($type, $schema, $request->user()->id);

        $result = $importer->import($request->file('file'), $schema->id);

        $employees = $schema->employees()->get();

        $formattedEmployees = $employees->map(fn($e) => [
            'id' => $e->id_hash,
            'department_id' => $e->department_id_hash,
            'name' => $e->full_name,
            'firstname' => $e->firstname,
            'lastname' => $e->lastname,
            'middlename' => $e->middlename,
            'position' => $e->position,
            'photo' => $e->photo_url,
            'phone' => $e->phone,
            'email' => $e->email,
            'status' => $e->status,
            'tags' => $e->tags_array,
            'tasks' => $e->tasks_array,
        ]);

        return response()->json([
            'success' => true,
            'message' => "Импортировано сотрудников: " . count($result['imported']),
            'employees' => $formattedEmployees
        ]);
    }

    public function template(Request $request, Schema $schema)
    {
        $type = $request->get('type', 'excel');
        $importer = EmployeeImporterFactory::make($type, $schema, $request->user()->id);

        return $this->generateExcelTemplate($importer->getTemplate());
    }
}
