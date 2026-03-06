<?php

namespace App\CPU;

use Illuminate\Support\Facades\DB;

class OrderLogHelper
{
    public static function log($action, $orderId = null, $customerId = null, $data = [])
    {
        DB::table('order_logs')->insert([
            'action'      => $action,
            'order_id'    => $orderId,
            'customer_id' => $customerId,
            'log_data'    => json_encode($data, JSON_PRETTY_PRINT),
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);
    }
}
