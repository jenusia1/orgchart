<?php

namespace App\Services\Import;

use App\Factories\SchemaImporterFactory;
use App\Models\Schema\Schema;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use function dd;

class SchemaImportService
{
    private User $user;
    private string $target;
    private string $source;
    private array $params;

    public function __construct(User $user, string $target, string $source, array $params = [])
    {
        $this->user = $user;
        $this->target = $target;
        $this->source = $source;
        $this->params = $params;
    }

    public function import(): Schema
    {
        $tariff = $this->user->tariff;

        if ($this->target === 'draft' && (!$tariff || !$tariff->editable)) {
            throw new \Exception('У вас нет прав на редактирование черновика');
        }

        $importer = SchemaImporterFactory::make($this->source);
        $parsedData = $importer->parse($this->params);
//        dd($parsedData);
        $schema = $this->getTargetSchema($this->target);

        DB::transaction(function () use ($schema, $parsedData) {
            $this->saveImportedData($schema, $parsedData);
        });

        return $schema;
    }

    private function saveImportedData(Schema $schema, array $data): void
    {
        $schema->departments()->delete();
        $schema->employees()->delete();
        $schema->vacancies()->delete();

        $departmentMap = [];

        if (!empty($data['organization'])) {
            $schema->organization->update($data['organization']);
        }

        foreach ($data['departments'] as $dept) {
            $newDept = $schema->departments()->create([
                'name' => $dept['name'],
                'parent_id' => null,
                'phone' => $dept['phone'],
                'color' => $dept['color'],
                'info' => $dept['info'],
                'order' => $dept['order'] ?? 0,
            ]);

            if (isset($dept['id'])) {
                $departmentMap[$dept['id']] = $newDept->id;
            }
        }

        foreach ($data['departments'] as $dept) {
            if (!empty($dept['parent_id']) && isset($departmentMap[$dept['parent_id']])) {
                $childDept = $schema->departments()
                    ->where('id', $departmentMap[$dept['id']])
                    ->first();

                if ($childDept) {
                    $childDept->parent_id = $departmentMap[$dept['parent_id']];
                    $childDept->save();
                }
            }
        }

        foreach ($data['employees'] as $emp) {
            $departmentId = null;
            if (!empty($emp['department_id']) && isset($departmentMap[$emp['department_id']])) {
                $departmentId = $departmentMap[$emp['department_id']];
            }

            $schema->employees()->create([
                'department_id' => $departmentId,
                'firstname' => $emp['firstname'] ?? '',
                'lastname' => $emp['lastname'] ?? '',
                'middlename' => $emp['middlename'],
                'position' => $emp['position'] ?? '',
                'phone' => $emp['phone'],
                'mobile' => $emp['mobile'],
                'email' => $emp['email'],
                'country' => $emp['country'],
                'city' => $emp['city'],
                'post_index' => $emp['post_index'],
                'post_address' => $emp['post_address'],
                'room' => $emp['room'],
                'tags' => $emp['tags'],
                'tasks' => $emp['tasks'] ?? null,
                'hire_date' => $emp['hire_date'] ?? null,
                'dob' => $emp['dob'] ?? null,
                'status' => $emp['status'] ?? '',
                'photo' => $emp['photo'] ?? null,
                'color' => $emp['color'] ?? null,
                'order' => $emp['order'] ?? 0,
                'type' => $emp['type'] ?? null,
            ]);
        }

        foreach ($data['vacancies'] as $vac) {
            $departmentId = null;
            if (!empty($vac['department_id']) && isset($departmentMap[$vac['department_id']])) {
                $departmentId = $departmentMap[$vac['department_id']];
            }

            $schema->vacancies()->create([
                'department_id' => $departmentId,
                'name' => $vac['name'] ?? '',
                'color' => $vac['color'],
                'order' => $emp['order'] ?? 0,
            ]);
        }
    }

    private function getTargetSchema(string $target): Schema
    {
        $schema = Schema::where('user_id', $this->user->id)
            ->where('type', $target)
            ->first();

        if (!$schema) {
            $schema = Schema::create([
                'type' => $target,
                'user_id' => $this->user->id,
                'published_at' => $target === 'published' ? now() : null,
            ]);

            $schema->organization()->default()->create();
        }

        return $schema;
    }
}
