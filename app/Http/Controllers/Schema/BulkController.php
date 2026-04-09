<?php

namespace App\Http\Controllers\Schema;

use App\Http\Controllers\Controller;
use App\Http\Helpers\HashIdHelper;
use App\Models\Schema\Schema;
use App\Models\Schema\SchemaChange;
use App\Traits\ValidatesSchemaAccess;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use function dd;

class BulkController extends Controller
{
    use ValidatesSchemaAccess;

    public function update(Request $request, Schema $schema)
    {
        $request->validate([
            'changes' => 'required|array',
            'changes.*.type' => 'required|in:department,employee,vacancy,organization',
            'changes.*.id' => 'required|string',
            'changes.*.field' => 'required|string|in:department_id,parent_id,manager_id,color,name,phone,position,status,type',
            'changes.*.value' => 'present|nullable'
        ]);

        $batchId = (string) Str::uuid();

        DB::transaction(function () use ($request, $schema, $batchId) {
            foreach ($request->changes as $change) {
                $entityId = HashIdHelper::decodeAndValidate($change['id']);

                $entity = $this->findEntity($schema, $change['type'], $entityId);
                if (!$entity) continue;

                $value = $change['value'];
                if (in_array($change['field'], ['department_id', 'parent_id', 'manager_id']) && $value) {
                    $value = HashIdHelper::decodeAndValidate($value);
                }

                $oldValue = $entity->{$change['field']};
                $newValue = $value;

                SchemaChange::create([
                    'schema_id' => $schema->id,
                    'batch_id' => $batchId,
                    'entity_type' => $change['type'],
                    'entity_id' => $entityId,
                    'field' => $change['field'],
                    'old_value' => json_encode($oldValue, JSON_UNESCAPED_UNICODE),
                    'new_value' => json_encode($newValue, JSON_UNESCAPED_UNICODE),
                    'user_id' => $request->user()->id,
                ]);

                $entity->update([$change['field'] => $newValue]);
            }
        });

        return response()->json([
            'success' => true,
            'batch_id' => $batchId
        ]);
    }

    private function findEntity($schema, $type, $id)
    {
        return match($type) {
            'organization' => $schema->organization,
            'department' => $schema->departments()->where('id', $id)->first(),
            'employee' => $schema->employees()->where('id', $id)->first(),
            'vacancy' => $schema->vacancies()->where('id', $id)->first(),
        };
    }
}
