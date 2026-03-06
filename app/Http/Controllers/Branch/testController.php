<?php

namespace App\Http\Controllers\Branch;

use App\Http\Controllers\Controller;

class testController extends Controller
{
    public function login()
    {
        return view('branch-views.admin-design.login');
    }
}
