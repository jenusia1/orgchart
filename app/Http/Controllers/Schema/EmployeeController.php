<?php

namespace App\Http\Controllers\Schema;

use App\Http\Controllers\Controller;
use App\Http\Helpers\HashIdHelper;
use App\Mail\EmployeeInviteMail;
use App\Models\RBAC\Role;
use App\Models\Schema\Department;
use App\Models\Schema\Employee;
use App\Models\Schema\Schema;
use App\Models\User;
use App\Traits\SchemaHistory;
use App\Traits\ValidatesSchemaAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use function dd;
use function uniqid;

class EmployeeController extends Controller
{
    use ValidatesSchemaAccess, SchemaHistory;

    public function updateField(Request $request, Schema $schema, $employeeHashId)
    {

        $employee = $this->getEmployeeFromHash($schema, $employeeHashId);

        $request->validate([
            'field' => 'required|string|in:firstname,lastname,middlename,color,position,phone,mobile,email,department_id, type',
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

        $oldValue = $employee->{$request->field};
        $newValue = $value;

        DB::transaction(function () use ($employee, $request, $oldValue, $newValue, $schema) {
            $this->history($schema->id, $employee, $request->field, $oldValue, $newValue);
            $employee->update([$request->field => $newValue]);
        });

        return response()->json([
            'success' => true,
            'field' => $request->field,
            'value' => $request->field === 'department_id'
                ? ($newValue ? HashIdHelper::encode($newValue) : null)
                : ($request->field === 'tags' ? implode(', ', $newValue) : $newValue)
        ]);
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
                $employeeId = HashIdHelper::decodeAndValidate($item['id']);

                $employee = Employee::where('id', $employeeId)
                    ->where('schema_id', $schema->id)
                    ->firstOrFail();

                $oldOrder = $employee->order ?? 0;
                $newOrder = $item['order'];

                if ($oldOrder != $newOrder) {
                    $this->history($schema->id, $employee, 'order', $oldOrder, $newOrder, $batchId);
                    $employee->update(['order' => $newOrder]);
                }
            }
        });

        return response()->json(['success' => true]);
    }

    public function uploadPhoto(Request $request, Schema $schema, $employeeHashId)
    {
        $schemaHashId = HashIdHelper::encode($schema->id);

        $employee = $this->getEmployeeFromHash($schema, $employeeHashId);

        $request->validate([
            'photo' => 'required|image|max:5120'
        ]);

        if ($employee->photo) {
            Storage::disk('public')->delete(
                "schemas/{$schemaHashId}/employees/{$employee->photo}"
            );
        }

        $extension = $request->file('photo')->getClientOriginalExtension();
        $filename = uniqid() . '.' . $extension;

        $path = $request->file('photo')->storeAs(
            "schemas/{$schemaHashId}/employees",
            $filename,
            'public'
        );

        DB::transaction(function () use ($employee, $request, $filename, $path, $schema) {
            $this->history($schema->id, $employee, 'photo', $employee->photo, $path);
            $employee->update(['photo' => $filename]);
        });

        return response()->json([
            'success' => true,
            'photo' => Storage::url($path)
        ]);
    }

    public function invite(Request $request, Schema $schema, $employeeHashId)
    {
        $employee = $this->getEmployeeFromHash($schema, $employeeHashId);

        $user = User::where('email', $employee->email)->first();
        if (!$user) {
            $password = Str::random(10);
            $user = User::create([
                'firstname' => $employee->firstname,
                'lastname' => $employee->lastname,
                'middlename' => $employee->middlename,
                'email' => $employee->email,
                'password' => bcrypt($password)
            ]);

            $role = Role::where('name', 'employee')->first();
            $user->roles()->attach($role);

            Mail::to($employee->email)->send(new EmployeeInviteMail($user, $password));
        }

        return response()->json([
            'success' => $user->wasRecentlyCreated,
            'message' => $user->wasRecentlyCreated ? 'Сотрудник приглашен' : 'Сотрудник уже зарегистрирован'
        ]);
    }
}
