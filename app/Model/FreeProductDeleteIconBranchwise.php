<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FreeProductDeleteIconBranchwise extends Model
{
    use HasFactory;

    protected $table = 'free_product_delete_icon_branchwise';

    protected $fillable = [
        'free_product_delete_icon',
        'branch_id',
    ]; 
    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }
}
