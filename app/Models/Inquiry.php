<?php

namespace App\Models;

use App\Support\CustomFields;
use Illuminate\Database\Eloquent\Model;

class Inquiry extends Model
{
    //Models Information Data
    /********
     *
     * type   : config('fields.inquiry.types') 0=Contact, 1=Booking, 2=Quote
     * status : new, contacted, confirmed, closed, spam
     *
     * Column:
     *
     * id          =bigint(20):None,
     * type        =tinyint:0
     * src_id      =bigint(20):null  (posts.id)
     * name        =varchar(200)
     * email       =varchar(200):null
     * mobile      =varchar(30):null
     * subject     =varchar(250):null
     * message     =text:null
     * data        =json:null  (extra form fields)
     * status      =varchar(20):new
     * note        =text:null  (admin note)
     * page_url    =varchar(500):null
     * ip          =varchar(45):null
     * user_id     =bigint(20):null
     * editedby_id =bigint(20):null
     * read_at     =timestamp:null
     * created_at  =timestamp:null
     * updated_at  =timestamp:null
     *
     ****/

    protected $casts = [
        'data' => 'array',
        'read_at' => 'datetime',
    ];

    public function post(){
        return $this->belongsTo(Post::class,'src_id');
    }

    public function user(){
        return $this->belongsTo(User::class);
    }

    public function editedBy(){
        return $this->belongsTo(User::class,'editedby_id');
    }

    public function typeName(){
        return config('fields.inquiry.types.'.$this->type.'.label', 'Inquiry');
    }

    public function statusName(){
        return config('fields.inquiry.statuses.'.$this->status, ucfirst((string)$this->status));
    }

    // [['label'=>'Persons','value'=>'4'], ...] for showing the extra fields
    public function extraFields(){
        $fields = CustomFields::forInquiry($this->type);
        $data = $this->data ?: [];
        $rows = [];
        foreach ($fields as $key => $f) {
            $v = CustomFields::display($f, $data[$key] ?? null);
            if ($v !== null) $rows[] = ['label' => $f['label'], 'value' => $v];
        }
        // keys that are no longer in config are still shown
        foreach (array_diff_key($data, $fields) as $key => $v) {
            if ($v !== null && $v !== '') $rows[] = ['label' => ucwords(str_replace('_', ' ', $key)), 'value' => is_scalar($v) ? $v : json_encode($v)];
        }
        return $rows;
    }

    public static function newCount(){
        return static::where('status','new')->count();
    }
}
