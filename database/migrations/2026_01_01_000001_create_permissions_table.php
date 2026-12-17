<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Admin roles: permission JSON per role, {"posts":{"list":"on"}} (config/permissions.php). id 1 = Master Admin.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->nullable();
            $table->json('permissions')->nullable();
            $table->string('status', 20)->nullable()->comment('active,inactive,temp');
            $table->integer('addedby_id')->nullable();
            $table->integer('editedby_id')->nullable();
            $table->timestamps();
        });

        // Master Admin role (config permissions.master_role = 1): every permission of the role form
        if (!DB::table('permissions')->where('id', 1)->exists()) {
            $permissions = [];
            foreach (config('permissions.groups', []) as $modules) {
                foreach ($modules as $module => [, , $actions]) {
                    $permissions[$module] = array_fill_keys(array_keys($actions), 'on');
                }
            }
            DB::table('permissions')->insert([
                'id' => 1,
                'name' => 'Master Admin',
                'permissions' => json_encode($permissions),
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('permissions');
    }
};
