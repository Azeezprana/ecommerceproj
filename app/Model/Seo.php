<?php
namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class Seo extends Model
{
    protected $table = 'seo';

    protected $fillable = [
        'meta_type',
        'meta_title',
        'meta_description',
    ];
}
