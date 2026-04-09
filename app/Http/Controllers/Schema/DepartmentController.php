<?php

namespace App\Http\Controllers\Schema;

use App\Http\Controllers\Controller;
use App\Http\Helpers\HashIdHelper;
use App\Models\Schema\Department;
use App\Models\Schema\Schema;
use App\Traits\SchemaHistory;
use App\Traits\ValidatesSchemaAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use function in_array;
use function json_encode;
use function response;

class DepartmentController extends Controller
{

    use ValidatesSchemaAccess, SchemaHistory;

    public function store(Request $request, Schema $schema)
    {
        $request->validate([
            'parent_id' => 'nullable|string',
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:50',
            'color' => 'required|string|max:20'
        ]);

        $parentId = null;
        if ($request->parent_id) {
            $parentId = HashIdHelper::decode($request->parent_id);
            Department::where('schema_id', $schema->id)
                ->where('id', $parentId)
                ->firstOrFail();
        }

        $department = Department::create([
            'schema_id' => $schema->id,
            'parent_id' => $parentId,
            'name' => $request->name,
            'phone' => $request->phone,
            'color' => $request->color,
            'order' => $this->getNextOrder($schema->id, $parentId)
        ]);

        $this->history($schema->id, $department, 'created', null, $department->toArray());

        return response()->json([
            'success' => true,
            'department' => [
                'id' => $department->id_hash,
                'parentId' => $department->parent_hash,
                'name' => $department->name,
                'color' => $department->color,
                'phone' => $department->phone,
                'order' => $department->order
            ]
        ], 201);
    }

    public function updateField(Request $request, Schema $schema, $departmentHashId)
    {
        $department = $this->getDepartmentFromHash($schema, $departmentHashId);

        $request->validate([
            'field' => 'required|string|in:name,phone,color,info,manager_id,parent_id,order',
            'value' => 'required'
        ]);

        $value = $request->value;
        if (in_array($request->field, ['manager_id', 'parent_id']) && $value) {
            if (!$decodedId = HashIdHelper::decode($value)) {
                return response()->json(['error' => 'Invalid reference id'], 422);
            }
            $value = $decodedId;
        }

        $oldValue = $department->{$request->field};
        $newValue = $value;

        DB::transaction(function () use ($department, $request, $oldValue, $newValue, $schema) {
            $this->history($schema->id, $department, $request->field, $oldValue, $newValue);
            $department->update([$request->field => $newValue]);
        });

        return response()->json([
            'success' => true,
            'field' => $request->field,
            'value' => $request->value,
        ]);
    }

    public function destroy(Request $request, Schema $schema, $departmentHashId)
    {
        $department = $this->getDepartmentFromHash($schema, $departmentHashId);

        DB::transaction(function () use ($department, $schema, $request) {
            $this->history($schema->id, $department, 'deleted', $department->toArray(), null);
            $department->delete();
        });

        return response()->json(['success' => true]);
    }

    public function updateOrder(Request $request, Schema $schema)
    {
        $request->validate([
            'order' => 'required|array',
            'order.*.id' => 'required|string',
            'order.*.order' => 'required|integer|min:0'
        ]);

        $batchId = (string) Str::uuid();

        DB::transaction(function () use ($request, $schema, $batchId) {
            foreach ($request->order as $item) {
                $departmentId = HashIdHelper::decodeAndValidate($item['id']);

                $department = Department::where('id', $departmentId)
                    ->where('schema_id', $schema->id)
                    ->firstOrFail();

                $oldOrder = $department->order;
                $newOrder = $item['order'];

                if ($oldOrder != $newOrder) {
                    $this->history($schema->id, $department, 'order', $oldOrder, $newOrder, $batchId);
                    $department->update(['order' => $newOrder]);
                }
            }
        });

        return response()->json(['success' => true]);
    }

    private function getNextOrder($schemaId, $parentId)
    {
        return Department::where('schema_id', $schemaId)
            ->where('parent_id', $parentId)
            ->count();
    }
}
