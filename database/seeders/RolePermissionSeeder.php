<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\RBAC\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0');

        DB::table('permission_role')->truncate();
        DB::table('role_user')->truncate();
        DB::table('permissions')->truncate();
        DB::table('roles')->truncate();

        DB::statement('SET FOREIGN_KEY_CHECKS=1');

        $admin = Role::create(['name' => 'admin', 'description' => 'Администратор']);
        $constructor = Role::create(['name' => 'constructor', 'description' => 'Конструктор схем']);
        $employee = Role::create(['name' => 'employee', 'description' => 'Сотрудник']);

        $createSchema = Permission::create(['name' => 'create_schema', 'description' => 'Создавать схемы']);
        $editSchema = Permission::create(['name' => 'edit_schema', 'description' => 'Редактировать схемы']);
        $publishSchema = Permission::create(['name' => 'publish_schema', 'description' => 'Публиковать схемы']);
        $viewSchema = Permission::create(['name' => 'view_schema', 'description' => 'Просматривать схемы']);
        $inviteEmployee = Permission::create(['name' => 'invite_employee', 'description' => 'Приглашать сотрудников']);

        $constructor->permissions()->attach([
            $createSchema->id,
            $editSchema->id,
            $publishSchema->id,
            $viewSchema->id,
            $inviteEmployee->id
        ]);

        $employee->permissions()->attach($viewSchema->id);
    }
}
