<?php

namespace App\Http\Controllers\Branch;

use App\CPU\Helpers;
use App\CPU\ImageManager;
use App\Http\Controllers\Controller;
use App\Model\Branch;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\Request;

class ProfileController extends Controller
{

    public function view()
    {
        $data = Branch::where('id', auth('branch')->id())->first();
        return view('branch-views.profile.view', compact('data'));
    }

    public function edit($id)
    {
        $data = Branch::where('id', $id)->first();
        $shop_banner = Helpers::get_business_settings('shop_banner');
        return view('branch-views.profile.edit', compact('data', 'shop_banner'));
    }

    public function update(Request $request, $id)
    {
        $branch = Branch::find($id);
        $branch->name = $request->name;
        $branch->phone = $request->phone;
        $branch->email = $request->email;
        if ($request->image) {
            $branch->image = ImageManager::update('branch/', $branch->image, 'png', $request->file('image'));
        }
        $branch->save();
        Toastr::info('Profile updated successfully!');
        return back();
    }

    public function settings_password_update(Request $request)
    {
        $request->validate([
            'password' => 'required|same:confirm_password|min:8',
            'confirm_password' => 'required',
        ]);

        $branch = Branch::find(auth('branch')->id());
        $branch->password = bcrypt($request['password']);
        $branch->decrypt_password = $request['password'];
        $branch->save();
        Toastr::success('Branch password updated successfully!');
        return back();
    }

}
