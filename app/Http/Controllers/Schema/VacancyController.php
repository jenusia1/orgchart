<?php

namespace App\Http\Controllers\Schema;

use App\Http\Controllers\Controller;
use App\Http\Helpers\HashIdHelper;
use App\Models\Schema\Department;
use App\Models\Schema\Schema;
use App\Models\Schema\SchemaChange;
use App\Models\Schema\Vacancy;
use App\Traits\ValidatesSchemaAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VacancyController extends Controller
{

    use ValidatesSchemaAccess;

    public function store(Request $request, Schema $schema)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'color' => 'required|string|max:20',
            'department_id' => 'required|string'
        ]);

        $departmentId = HashIdHelper::decodeAndValidate($request->department_id);
        $department = Department::where('id', $departmentId)
            ->where('schema_id', $schema->id)
            ->firstOrFail();

        $vacancy = Vacancy::create([
            'name' => $request->name,
            'color' => $request->color,
            'department_id' => $department->id,
            'schema_id' => $schema->id
        ]);

        SchemaChange::create([
            'schema_id' => $schema->id,
            'entity_type' => 'vacancy',
            'entity_id' => $vacancy->id,
            'field' => 'created',
            'old_value' => null,
            'new_value' => json_encode($vacancy->toArray()),
            'user_id' => $request->user()->id
        ]);

        return response()->json([
            'success' => true,
            'vacancy' => [
                'id' => $vacancy->id_hash,
                'name' => $vacancy->name,
                'color' => $vacancy->color,
                'parentId' => $vacancy->department_id_hash,
            ]
        ], 201);
    }

    public function updateField(Request $request, Schema $schema, $vacancyHashId)
    {
        $vacancy = $this->getVacancyFromHash($schema, $vacancyHashId);

        $request->validate([
            'field' => 'required|string|in:name,color,department_id',
            'value' => 'required'
        ]);

        $value = $request->value;
        if ($request->field === 'department_id' && $value) {
            $decodedId = HashIdHelper::decode($value);
            if (!$decodedId) {
                return response()->json(['error' => 'Invalid department id'], 422);
            }

            Department::where('id', $decodedId)
                ->where('schema_id', $schema->id)
                ->firstOrFail();

            $value = $decodedId;
        }

        $oldValue = $vacancy->{$request->field};
        $newValue = $value;

        DB::transaction(function () use ($vacancy, $request, $oldValue, $newValue, $schema) {
            SchemaChange::create([
                'schema_id' => $schema->id,
                'entity_type' => 'vacancy',
                'entity_id' => $vacancy->id,
                'field' => $request->field,
                'old_value' => json_encode($oldValue),
                'new_value' => json_encode($newValue),
                'user_id' => $request->user()->id
            ]);

            $vacancy->update([$request->field => $newValue]);
        });

        return response()->json([
            'success' => true,
            'field' => $request->field,
            'value' => $request->value,
        ]);
    }

    public function destroy(Request $request, Schema $schema, $vacancyHashId)
    {
        $vacancy = $this->getVacancyFromHash($schema, $vacancyHashId);

        DB::transaction(function () use ($vacancy, $schema, $request) {
            SchemaChange::create([
                'schema_id' => $schema->id,
                'entity_type' => 'vacancy',
                'entity_id' => $vacancy->id,
                'field' => 'deleted',
                'old_value' => json_encode($vacancy->toArray()),
                'new_value' => null,
                'user_id' => $request->user()->id
            ]);

            $vacancy->delete();
        });

        return response()->json(['success' => true]);
    }

}
