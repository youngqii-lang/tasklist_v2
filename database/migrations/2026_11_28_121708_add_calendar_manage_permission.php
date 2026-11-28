<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Roles that create and manage calendar agendas.
     */
    private const ROLES = ['ADM', 'MGR', 'SPV'];

    /**
     * Add calendar.manage and grant it to Admin, Manager, and Supervisor, so an existing database gets it without
     * running the seeders again.
     */
    public function up(): void
    {
        $permissionId = DB::table('permissions')->where('code', 'calendar.manage')->value('id')
            ?? DB::table('permissions')->insertGetId([
                'code' => 'calendar.manage',
                'description' => 'Membuat, mengubah, dan menghapus agenda kalender.',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

        $rows = DB::table('roles')
            ->whereIn('code_role', self::ROLES)
            ->pluck('id')
            ->map(fn (int|string $roleId) => ['role_id' => $roleId, 'permission_id' => $permissionId])
            ->all();

        DB::table('role_permissions')->insertOrIgnore($rows);
    }

    public function down(): void
    {
        $permissionId = DB::table('permissions')->where('code', 'calendar.manage')->value('id');

        if ($permissionId !== null) {
            DB::table('role_permissions')->where('permission_id', $permissionId)->delete();
            DB::table('permissions')->whereKey($permissionId)->delete();
        }
    }
};
