<?php

namespace App\Http\Controllers\Schema;

use App\Http\Controllers\Controller;
use App\Models\Schema\Department;
use App\Models\Schema\Employee;
use App\Models\Schema\Schema;
use App\Models\Schema\SchemaChange;
use App\Models\Schema\SchemaSnapshot;
use App\Models\Schema\Vacancy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SnapshotController extends Controller
{
    // POST /api/schemas/{schema}/snapshots - создать снепшот
    public function store(Request $request, $schemaId)
    {
        $schema = Schema::where('user_id', $request->user()->id)->findOrFail($schemaId);

        $validated = $request->validate([
            'reason' => 'nullable|string|in:publish,backup,milestone',
            'version' => 'nullable|string'
        ]);

        // Собираем полные данные схемы
        $data = [
            'organization' => [
                'id' => 'company',
                'name' => $schema->name,
                'manager' => $this->getOrganizationManager($schema)
            ],
            'departments' => $schema->departments()->get()->toArray(),
            'employees' => $schema->employees()->get()->toArray(),
            'vacancies' => $schema->vacancies()->get()->toArray()
        ];

        DB::transaction(function () use ($schema, $data, $validated, $request) {
            // Создаем снепшот
            $snapshot = SchemaSnapshot::create([
                'schema_id' => $schema->id,
                'data' => $data,
                'reason' => $validated['reason'] ?? 'manual',
                'version' => $validated['version'] ?? $this->generateVersion($schema),
                'created_at' => now()
            ]);

            // Привязываем последние изменения к этому снепшоту
            SchemaChange::where('schema_id', $schema->id)
                ->whereNull('snapshot_id')
                ->update(['snapshot_id' => $snapshot->id]);
        });

        return response()->json(['message' => 'Снепшот создан']);
    }

    // GET /api/schemas/{schema}/snapshots - список снепшотов
    public function index($schemaId)
    {
        $snapshots = SchemaSnapshot::where('schema_id', $schemaId)
            ->select('id', 'version', 'reason', 'created_at')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($snapshots);
    }

    // POST /api/schemas/{schema}/restore/{snapshot} - откат к снепшоту
    public function restore(Request $request, $schemaId, $snapshotId)
    {
        $schema = Schema::where('user_id', $request->user()->id)->findOrFail($schemaId);
        $snapshot = SchemaSnapshot::where('schema_id', $schemaId)->findOrFail($snapshotId);

        DB::transaction(function () use ($schema, $snapshot, $request) {
            // Сохраняем текущее состояние как изменения перед откатом
            $this->saveCurrentAsChanges($schema, 'restore_to_' . $snapshot->version, $request->user()->id);

            // Очищаем текущие данные
            $schema->departments()->delete();
            $schema->employees()->delete();
            $schema->vacancies()->delete();

            // Восстанавливаем из снепшота
            foreach ($snapshot->data['departments'] ?? [] as $dept) {
                Department::create(array_merge($dept, ['schema_id' => $schema->id]));
            }

            foreach ($snapshot->data['employees'] ?? [] as $emp) {
                Employee::create(array_merge($emp, ['schema_id' => $schema->id]));
            }

            foreach ($snapshot->data['vacancies'] ?? [] as $vac) {
                Vacancy::create(array_merge($vac, ['schema_id' => $schema->id]));
            }
        });

        return response()->json(['message' => 'Схема восстановлена']);
    }

    // GET /api/schemas/{schema}/history - получить историю изменений
    public function history($schemaId)
    {
        $changes = SchemaChange::where('schema_id', $schemaId)
            ->with('user:id,name')
            ->orderBy('created_at', 'desc')
            ->paginate(50);

        return response()->json($changes);
    }

    private function generateVersion($schema)
    {
        $lastSnapshot = SchemaSnapshot::where('schema_id', $schema->id)
            ->orderBy('created_at', 'desc')
            ->first();

        if (!$lastSnapshot) return 'v1.0';

        $version = $lastSnapshot->version;
        preg_match('/v(\d+)\.(\d+)/', $version, $matches);

        return 'v' . $matches[1] . '.' . ($matches[2] + 1);
    }

    private function saveCurrentAsChanges($schema, $reason, $userId)
    {
        // Сохраняем текущее состояние как изменения перед откатом
        SchemaChange::create([
            'schema_id' => $schema->id,
            'entity_type' => 'system',
            'entity_id' => 'restore',
            'field' => 'restore_point',
            'old_value' => null,
            'new_value' => json_encode([
                'reason' => $reason,
                'timestamp' => now()
            ]),
            'user_id' => $userId
        ]);
    }
}
