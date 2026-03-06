<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Model\CustomerType;
use Illuminate\Http\Request;
use Brian2694\Toastr\Facades\Toastr;
use function App\CPU\translate;
use App\CPU\Helpers;

class CustomerTypeController extends Controller
{
    public function index()
    {
        $types = CustomerType::latest()->paginate(Helpers::pagination_limit());
        $remove_flag = Helpers::get_business_settings('remove_flag') ?? 0;
        return view('admin-views.customer-type.index', compact('types','remove_flag'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'customer_type' => 'required|unique:customer_types,customer_type'
        ]);

        CustomerType::create([
            'customer_type' => $request->customer_type,
            'status'        => 1,
        ]);

        Toastr::success(translate('Customer Type added successfully'));
        return back();
    }

    public function edit($id)
    {
        $type = CustomerType::findOrFail($id);
        return view('admin-views.customer-type.edit', compact('type'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'customer_type' => 'required|unique:customer_types,customer_type,' . $id
        ]);

        $type = CustomerType::findOrFail($id);
        $type->update([
            'customer_type' => $request->customer_type,
        ]);

        Toastr::success(translate('Customer Type updated successfully'));
        return redirect()->route('admin.customer.customer-type.index');
    }

    public function destroy($id)
    {
        CustomerType::findOrFail($id)->delete();

        Toastr::success(translate('Customer Type deleted successfully'));
        return back();
    }

    public function status($id)
    {
        $type = CustomerType::findOrFail($id);
        $type->status = !$type->status;
        $type->save();

        Toastr::success(translate('Status updated successfully'));
        return back();
    }
}
