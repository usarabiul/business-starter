<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Permission extends Model
{
    use HasFactory;

    //Models Information Data
    /********
     * ------------------------
     *  Status==temp, active, inactive
     * ------------------------
     * 
     * Column:
     * 
     * id            =bigint(20):None,
     * name          =varchar(100):null,
     * permissions   =longtext:null, (read/write as ->permission, JSON)
     * status        =varchar(10):null
     * addedby_id    =bigint(20):null
     * editedby_id   =bigint(20)::null
     * created_at    =timestamp:null
     * updated_at    =timestamp:null
     * 
     * 
     * 
     ****/

     public function users(){
    	return $this->hasMany(User::class);
    }

    // DB column is "permissions" but the whole app reads/writes ->permission (JSON string).
    // Array is saved as JSON.
    protected function permission(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->attributes['permissions'] ?? null,
            set: fn ($value) => ['permissions' => is_array($value) ? json_encode($value) : $value],
        );
    }


}
