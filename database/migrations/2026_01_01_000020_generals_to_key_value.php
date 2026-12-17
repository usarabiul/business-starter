<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Old generals table (one row, one column per setting) => one row per setting (key, value).
// Every saved value is moved; a fresh install already has the new table, so nothing happens there.
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('generals') || Schema::hasColumn('generals', 'key')) {
            return;
        }

        $old = (array) (DB::table('generals')->orderBy('id')->first() ?? []);

        Schema::rename('generals', 'generals_old');
        Schema::create('generals', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->longText('value')->nullable();
        });

        foreach ($old as $key => $value) {
            if (in_array($key, ['id', 'created_at', 'updated_at']) || $value === null) {
                continue;
            }
            DB::table('generals')->insert(['key' => $key, 'value' => (string) $value]);
        }

        Schema::drop('generals_old');
    }

    public function down(): void
    {
        // not turned back into columns: settings keep working as key = value
    }
};
