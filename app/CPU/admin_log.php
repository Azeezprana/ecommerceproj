<?php

use App\Model\AdminActivityLog;
use Illuminate\Support\Facades\Auth;

if (!function_exists('admin_log')) {
    function admin_log($action, $description = null, $module = null)
    {
        AdminActivityLog::create([
            'admin_id' =>
                Auth::guard('admin')->check() ? Auth::guard('admin')->id()
                : (Auth::guard('branch')->check() ? Auth::guard('branch')->id()
                : (Auth::guard('seller')->check() ? Auth::guard('seller')->id()
                : (Auth::guard('customer')->check() ? Auth::guard('customer')->id()
                : null))),
        
            'action' => $action,
        
            'description' =>
                (Auth::guard('admin')->check() ? 'Admin - '
                : (Auth::guard('branch')->check() ? 'Branch - '
                : (Auth::guard('seller')->check() ? 'Seller - '
                : (Auth::guard('customer')->check() ? 'Customer - '
                : '')))) . $description,
        
            'module' => $module,
            'ip_address' => request()->ip(),
        ]);
    }
}