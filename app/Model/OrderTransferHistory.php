<?php
namespace App\Model;
use Illuminate\Database\Eloquent\Model;

use \App\Model\CancellationReason;

class OrderTransferHistory extends Model
{
    protected $table = 'order_transfer_histories';

    public function reason()
    {
        return $this->belongsTo(
            CancellationReason::class,
            'reason_id'
        );
    }

    public function fromBranch()
    {
        return $this->belongsTo(Branch::class, 'from_branch_id');
    }

    public function toBranch()
    {
        return $this->belongsTo(Branch::class, 'to_branch_id');
    }
}