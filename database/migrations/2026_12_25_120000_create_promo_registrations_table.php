<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    private const PERMISSIONS = ['view_any_promo::registration', 'update_promo::registration'];

    public function up(): void
    {
        Schema::create('promo_registrations', function (Blueprint $table) {
            $table->id();
            $table->string('campaign', 64);
            $table->string('phone', 12);
            $table->char('promo_code', 6)->unique();
            $table->timestamp('consent_at');
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
            $table->unique(['campaign', 'phone']);
        });

        $admin = Role::where('guard_name', 'staff')->where('name', 'super_admin')->first();
        foreach (self::PERMISSIONS as $name) {
            $permission = Permission::findOrCreate($name, 'staff');
            $admin?->givePermissionTo($permission);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::where('guard_name', 'staff')->whereIn('name', self::PERMISSIONS)->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Schema::dropIfExists('promo_registrations');
    }
};
