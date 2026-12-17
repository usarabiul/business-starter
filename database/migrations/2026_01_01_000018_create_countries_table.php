<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Countries, divisions, districts, thanas (type, parent_id).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('countries', function (Blueprint $table) {
            $table->id();
            $table->string('name', 200)->nullable();
            $table->string('bn_name', 250)->nullable();
            $table->string('image', 100)->nullable();
            $table->string('nationality', 250)->nullable();
            $table->string('dail_code', 10)->nullable();
            $table->tinyInteger('type')->nullable()->comment('1=country,2=division,3=district,4=thana');
            $table->integer('parent_id')->nullable();
            $table->timestamps();
        });

        // default data: 196 countries + Bangladesh divisions, districts, thanas (ids kept, parent_id points to them).
        // rows: [id, name, bn_name, image, nationality, type, parent_id]
        if (!DB::table('countries')->exists()) {
            $rows = json_decode(file_get_contents(database_path('data/countries.json')), true);
            $now = now();
            $keys = ['id', 'name', 'bn_name', 'image', 'nationality', 'type', 'parent_id'];
            foreach (array_chunk($rows, 200) as $chunk) {
                DB::table('countries')->insert(array_map(
                    fn($row) => array_combine($keys, $row) + ['created_at' => $now, 'updated_at' => $now],
                    $chunk
                ));
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('countries');
    }
};
