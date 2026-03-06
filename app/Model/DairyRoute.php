<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class DairyRoute extends Model
{
    protected $table = 'dairy_routes';
 
    protected $fillable = [
        'route',
        'branch_id',
        'status',
    ];
    protected $casts = [
        'status'     => 'integer',

        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];
    public function scopeActive($query)
    {
        return $query->where('status', '=', 1);
    }
}
