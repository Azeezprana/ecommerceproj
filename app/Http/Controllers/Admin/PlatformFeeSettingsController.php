<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Model\PlatformFeeSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\DB;
use Brian2694\Toastr\Facades\Toastr;

class PlatformFeeSettingsController extends Controller
{
    public function index()
    {
        $branch_id = Session::get('admin_branch_id') ?? 1;
        if($branch_id == 'all'){
            $branch_id = 1;
        }

        $record = PlatformFeeSettings::where('branch_id', $branch_id)->first();

        $platform_percentage = $record ? $record->platform_percentage : 0;

        return view('admin-views.business-settings.platform-fee', compact('platform_percentage'));
    }

    public function update(Request $request)
    {
        $request->validate([
            'platform_percentage' => [
                'required',
                'regex:/^\d{1,6}(\.\d{1,3})?$/'
            ],
        ]);


        $branch_id = Session::get('admin_branch_id') ?? 1;
        if($branch_id == 'all'){
            $branch_id = 1;
        }

        try {
            DB::beginTransaction();

            PlatformFeeSettings::updateOrCreate(
                ['branch_id' => $branch_id],
                [
                    'platform_percentage' => $request->platform_percentage,
                    'status' => 1
                ]
            );

            DB::commit();
            Toastr::success('Platform Fee updated successfully!');
        } catch (\Exception $e) {
            DB::rollBack();
            Toastr::error('Failed to update Platform Fee: ' . $e->getMessage());
        }

        return back();
    }
}

