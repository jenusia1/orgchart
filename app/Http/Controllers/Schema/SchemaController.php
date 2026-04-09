<?php

namespace App\Http\Controllers\Schema;

use App\Http\Controllers\Controller;
use App\Http\Helpers\HashIdHelper;
use App\Models\Schema\Organization;
use App\Models\Schema\Schema;
use App\Models\Schema\SchemaChange;
use App\Models\Schema\SchemaSnapshot;
use App\Traits\ManageSchemaFiles;
use App\Traits\SchemaHistory;
use App\Traits\ValidatesSchemaAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use function dd;
use function response;

class SchemaController extends Controller
{
    use ValidatesSchemaAccess, SchemaHistory, ManageSchemaFiles;

    public function show(Request $request, Schema $schema)
    {
        return response()->json($this->formatSchemaData($schema));
    }

    public function getCurrent(Request $request)
    {
        $schema = Schema::with(['organization', 'departments', 'employees', 'vacancies'])
            ->where('user_id', $request->user()->id)
            ->where('type', 'draft')
            ->first();

        if (!$schema) return response()->json([
            'has_schemas' => false
        ]);

        return response()->json([
            'has_schemas' => true,
            'schema' => $this->formatSchemaData($schema)
        ]);
    }

    public function createDefault(Request $request)
    {
        $user = $request->user();

        $schema = Schema::create([
            'type' => 'draft',
            'user_id' => $user->id
        ]);

        $organization = Organization::create([
            'name' => 'Новая организация',
            'color' => '112e68',
            'manager_id' => null,
            'schema_id' => $schema->id
        ]);

        return response()->json([
            'message' => 'Схема создана',
            'schema' => [
                'id' => HashIdHelper::encode($schema->id),
                'organization' => [
                    'id' => HashIdHelper::encode($organization->id),
                    'name' => $organization->name,
                    'color' => $organization->color,
                ],
            ]
        ], 201);
    }

	public function clear(Request $request, Schema $schema)
	{
        if ($schema->type !== 'draft') {
            return response()->json(['error' => 'Можно очистить только черновик'], 422);
        }

        DB::transaction(function () use ($schema, $request) {
            SchemaChange::create([
                'schema_id' => $schema->id,
                'entity_type' => 'system',
                'entity_id' => $schema->id,
                'field' => 'clear',
                'old_value' => json_encode([
                    'departments_count' => $schema->departments()->count(),
                    'employees_count' => $schema->employees()->count(),
                    'vacancies_count' => $schema->vacancies()->count()
                ]),
                'new_value' => json_encode(['action' => 'clear']),
                'user_id' => $request->user()->id
            ]);

            $employees = $schema->employees()->get();
            foreach ($employees as $employee) {
                if ($employee->photo) {
                    Storage::disk('public')->delete("schemas/{$schema->hashid}/employees/{$employee->photo}");
                }
            }

            $this->deleteSchemaFiles($schema->id_hash);

            $schema->departments()->delete();
            $schema->employees()->delete();
            $schema->vacancies()->delete();

            $schema->organization->update([
                'name' => 'Новая организация',
                'logo' => null,
                'color' => '112e68',
                'manager_id' => null
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Схема очищена',
            'schema' => $this->formatSchemaData($schema->fresh())
        ]);
	}

	public function publish(Request $request, Schema $schema)
	{
        $draft = $schema;

        if ($draft->type !== 'draft') {
            return response()->json(['error' => 'Можно опубликовать только черновик'], 422);
        }

        $published = null;
        $snapshot = null;

        DB::transaction(function () use ($draft, $request, &$published, &$snapshot) {
            $published = Schema::where('user_id', $draft->user_id)
                ->where('type', 'published')
                ->first();

            if ($published) {
                $this->updateSchemaData($draft, $published);
                $reason = 'update';
            } else {
                $published = Schema::create([
                    'type' => 'published',
                    'user_id' => $draft->user_id,
                    'published_at' => now(),
                    'published_from_id' => $draft->id
                ]);
                $this->copySchemaData($draft, $published);
                $reason = 'publish';
            }

            $snapshot = SchemaSnapshot::create([
                'schema_id' => $published->id,
                'data' => $this->buildSnapshotData($published),
                'reason' => $reason,
                'version' => $this->nextVersion($published)
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Схема опубликована',
            'published_at' => $published->published_at,
            'version' => $snapshot->version
        ]);
	}

	private function buildSchemaData($schema)
	{
		return [
			'organization' => [
				'id' => 'company',
				'name' => $schema->name,
				'color' => '#112e68', // можно хранить в settings
				'manager' => $this->getOrganizationManager($schema)
			],
			'departments' => $schema->departments->toArray(),
			'employees' => $schema->employees->map(function($emp, $schema) {
				// Скрываем приватные поля согласно настройкам
				return $this->filterEmployeeFields($emp, $schema->settings);
			})->toArray(),
			'vacancies' => $schema->vacancies->toArray()
		];
	}

	private function nextVersion($schema)
	{
		$lastPublished = SchemaSnapshot::where('schema_id', $schema->id)
			->where('reason', 'publish')
			->orderBy('created_at', 'desc')
			->first();

		if (!$lastPublished) return 'v1.0';

		preg_match('/v(\d+)\.(\d+)/', $lastPublished->version, $matches);

		return 'v' . ($matches[1] + 1) . '.0';
	}

    private function buildSnapshotData($schema)
    {
        return [
            'organization' => $schema->organization?->toArray(),
            'departments' => $schema->departments->toArray(),
            'employees' => $schema->employees->toArray(),
            'vacancies' => $schema->vacancies->toArray()
        ];
    }

    private function copySchemaData($from, $to)
    {
        $this->copySchemaFiles($from->id_hash, $to->id_hash);

        $departmentMap = [];
        $employeeMap = [];

        foreach ($from->departments as $dept) {
            $newDept = $dept->replicate();
            $newDept->schema_id = $to->id;
            $newDept->save();

            $departmentMap[$dept->id] = $newDept->id;
        }

        foreach ($from->employees as $emp) {
            $newEmp = $emp->replicate();
            $newEmp->schema_id = $to->id;

            if ($emp->department_id && isset($departmentMap[$emp->department_id])) {
                $newEmp->department_id = $departmentMap[$emp->department_id];
            }

            $employeeMap[$emp->id] = $newEmp->id;

            $newEmp->save();
        }

        foreach ($from->vacancies as $vac) {
            $newVac = $vac->replicate();
            $newVac->schema_id = $to->id;

            if ($vac->department_id && isset($departmentMap[$vac->department_id])) {
                $newVac->department_id = $departmentMap[$vac->department_id];
            }

            $newVac->save();
        }

        foreach ($to->departments as $dept) {
            if ($dept->manager_id && isset($employeeMap[$dept->manager_id])) {
                $dept->manager_id = $employeeMap[$dept->manager_id];
                $dept->save();
            }
        }

        $organization = $from->organization->replicate();
        $organization->schema_id = $to->id;

        if ($organization->manager_id) {
            $organization->manager_id = $employeeMap[$organization->manager_id];
        }

        $organization->save();
    }

    private function updateSchemaData($from, $to)
    {
        $to->organization()->delete();
        $to->departments()->delete();
        $to->employees()->delete();
        $to->vacancies()->delete();

        $this->copySchemaData($from, $to);
    }

	private function filterEmployeeFields($employee, $settings)
	{
		$hiddenFields = $settings['hidden_fields'] ?? ['dob', 'phone', 'post_address'];

		$data = $employee->toArray();

		foreach ($hiddenFields as $field) {
			unset($data[$field]);
		}

		return $data;
	}

	private function getOrganizationManager($schema)
	{
		return optional($schema->employees()
			->where('position', 'LIKE', '%директор%')
			->first())->ext_id;
	}

    public function viewer(Request $request)
    {
        $user = $request->user();

        if ($user->isConstructor()) {
            $schema = Schema::where('user_id', $user->id)
                ->where('type', 'published')
                ->latest('published_at')
                ->first();

            return view('dashboard', ['schemaHashId' => $schema?->id_hash]);
        }

        if ($user->isEmployee()) {
            $schema = Schema::where('type', 'published')
                ->whereHas('employees', function ($query) use ($user) {
                    $query->where('email', $user->email);
                })
                ->first();

            return view('dashboard', ['schemaHashId' => $schema?->id_hash]);
        }

        return view('dashboard', ['schemaHashId' => null]);
    }

    public function editor(Request $request)
    {
        $schema = Schema::where('user_id', $request->user()->id)
            ->where('type', 'draft')
            ->first();

        return view('editor', ['schemaHashId' => $schema?->id_hash]);
    }

    private function formatSchemaData($schema)
    {
        return [
            'id' => HashIdHelper::encode($schema->id),
            'organization' => $schema->organization ? [
                'id' => $schema->organization->id_hash,
                'name' => $schema->organization->name,
                'color' => $schema->organization->color,
                'logo' => $schema->organization->logo_url,
                'managerId' => $schema->organization->manager_id_hash
            ] : null,
            'departments' => $schema->departments->map(fn($d) => [
                'id' => $d->id_hash,
                'parentId' => $d->parent_id_hash,
                'name' => $d->name,
                'phone' => $d->phone,
                'color' => $d->color,
                'managerId' => $d->manager_id_hash,
                'order' => $d->order,
                'info' => $d->info,
            ]),
            'employees' => $schema->employees->map(fn($e) => [
                'id' => $e->id_hash,
                'parentId' => $e->department_id_hash,
                'name' => trim($e->firstname . ' ' . $e->lastname . ' ' . $e->middlename),
                'firstname' => $e->firstname,
                'lastname' => $e->lastname,
                'middlename' => $e->middlename,
                'position' => $e->position,
                'photo' => $e->photo_url,
                'phone' => $e->phone,
                'mobile' => $e->mobile,
                'email' => $e->email,
                'status' => $e->status,
                'tags' => $e->tags_array,
                'tasks' => $e->tasks_array,
                'color' => $e->color,
                'order' => $e->order,
                'type' => $e->type,
            ]),
            'vacancies' => $schema->vacancies->map(fn($v) => [
                'id' => $v->id_hash,
                'name' => $v->name,
                'color' => $v->color,
                'parentId' => $v->department_id_hash,
            ])
        ];
    }

}
