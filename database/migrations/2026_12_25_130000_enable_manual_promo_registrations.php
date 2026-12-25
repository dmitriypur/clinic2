<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    private const CREATE = 'create_promo::registration';
    private const UPDATE = 'update_promo::registration';
    private const REDEEM = 'redeem_promo::registration';

    public function up(): void
    {
        // MySQL сохраняет тип TIMESTAMP без преобразования через Doctrine DBAL.
        DB::statement('ALTER TABLE promo_registrations MODIFY consent_at TIMESTAMP NULL DEFAULT NULL');
        if (! Schema::hasColumn('promo_registrations', 'created_by')) {
            Schema::table('promo_registrations', function (Blueprint $table) {
                $table->foreignId('created_by')->nullable()->constrained('staff')->nullOnDelete();
            });
        }

        // Ранее право update разрешало только погашение. Сохраняем назначения.
        if (! Permission::where('guard_name', 'staff')->where('name', self::REDEEM)->exists()) {
            Permission::where('guard_name', 'staff')->where('name', self::UPDATE)->update(['name' => self::REDEEM]);
        }
        $admin = Role::where('guard_name', 'staff')->where('name', 'super_admin')->first();
        foreach ([self::CREATE, self::UPDATE, self::REDEEM] as $name) {
            $permission = Permission::findOrCreate($name, 'staff');
            $admin?->givePermissionTo($permission);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::where('guard_name', 'staff')->whereIn('name', [self::CREATE, self::UPDATE])->delete();
        Permission::where('guard_name', 'staff')->where('name', self::REDEEM)->update(['name' => self::UPDATE]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Schema::table('promo_registrations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by');
        });
        if (! DB::table('promo_registrations')->whereNull('consent_at')->exists()) {
            DB::statement('ALTER TABLE promo_registrations MODIFY consent_at TIMESTAMP NOT NULL');
        }
    }
};
