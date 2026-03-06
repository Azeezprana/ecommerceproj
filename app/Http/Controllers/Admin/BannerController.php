<?php

namespace App\Http\Controllers\Admin;

use App\CPU\Helpers;
use App\CPU\ImageManager;
use App\Http\Controllers\Controller;
use App\Model\Banner;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\Request;
use Session;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Model\Product;
use App\Model\ShippingAddress;

class BannerController extends Controller
{
    function list(Request $request)
    {   
        // $address_id = '476';
        // DB::table('orders')->where('id','100183')->update(['billing_address'=>$address_id,'shipping_address'=>$address_id,'shipping_address_data'=>ShippingAddress::find($address_id),'billing_address_data'=>ShippingAddress::find($address_id)]);
        $query_param = [];
        $search = $request['search'];
        if ($request->has('search')) {
            $key = explode(' ', $request['search']);
            $banners = Banner::where(function ($q) use ($key) {
                foreach ($key as $value) {
                    $q->Where('banner_type', 'like', "%{$value}%");
                }
            })->orderBy('id', 'desc');
            $query_param = ['search' => $request['search']];
        } else {
            $banners = Banner::orderBy('id', 'desc');
        }
        $banners = $banners->paginate(Helpers::pagination_limit())->appends($query_param);
        $remove_flag = Helpers::get_business_settings('remove_flag') ?? 0;
        return view('admin-views.banner.view', compact('banners', 'search','remove_flag'));
    }

    public function store(Request $request)
    {
        $scheduler_wise_banners = Helpers::get_business_settings('scheduler_wise_banners');
        $isWelcomeBanner = $request->banner_type === 'Welcome Banner';
        
            
        // Define custom error messages for banner types
        $bannerTypeMessages = [
            'Main Banner' => 'Please upload a Main Banner image.',
            'Footer Banner' => 'Please upload a Footer Banner image.',
            'Popup Banner' => 'Please upload a Popup Banner image.',
            'Main Section Banner' => 'Please upload a Main Section Banner image.',
            'Coupon Banner' => 'Please upload a Coupon Banner image.',
            'Header Banner' => 'Please upload a Header Banner image.',
            'Sidebar Banner' => 'Please upload a Sidebar Banner image.',
            'Top Side Banner' => 'Please upload a Top Side Banner image.',
        ];
        // Pick message according to banner_type (fallback if missing)
        $imageMessage = $bannerTypeMessages[$request->banner_type] ?? 'Please upload a Banner image.';
            
        $request->validate([
            'url' => $isWelcomeBanner ? 'nullable' : 'required',
            // 'image' => 'required',
            'image' => $isWelcomeBanner ? 'nullable|image' : 'required|image',
            'display_order' => $isWelcomeBanner ? 'required|integer|min:1' : 'nullable',
            'auto_scroll_time' => $isWelcomeBanner ? 'nullable|integer|min:0|max:5' : 'nullable',
        ], [
            'url.required' => 'url is required!',
            'image.required' => $imageMessage,
            'display_order.required' => 'Display order is required for Welcome Banner.',
            'display_order.integer' => 'Display order must be a number.',
            'auto_scroll_time.max' => 'Auto scroll time cannot exceed 5 seconds.',
        ]);
        
        

        $banner = new Banner;
        $banner->banner_type = $request->banner_type;
        $banner->resource_type = $isWelcomeBanner ? null : $request->resource_type;
        $banner->resource_id = $isWelcomeBanner ? null : $request[$request->resource_type . '_id'];
        $banner->title = $request->title;
        $banner->sub_title = $request->sub_title;
        $banner->button_text = $request->button_text;
        $banner->background_color = $request->background_color;
        $banner->url = $request->url;
        if ($request->hasFile('image')) {
            $banner->photo = ImageManager::upload('banner/', 'png', $request->file('image'));
            $request->file('image')->store('public/images');
        }
        // $banner->photo = ImageManager::upload('banner/', 'png', $request->file('image'));
        // $request->file('image')->store('public/images');
        $banner->display_order = $isWelcomeBanner ? $request->display_order : null;
        $banner->auto_scroll_time = $request->auto_scroll_time ?? 0;

        if($scheduler_wise_banners == 1){
            $banner->start_time = $request->start_time ?? NULL;
            $banner->end_time = $request->end_time ?? NULL;
        }
        
        $banner->save();
        Toastr::success('Banner added successfully!');
        return back();
    }

    public function status(Request $request)
    {
        if ($request->ajax()) {
            $banner = Banner::find($request->id);
            $banner->published = $request->status;
            $banner->save();
            $data = $request->status;
            return response()->json($data);
        }
    }

    public function edit($id)
    {
        $banner = Banner::where('id', $id)->first();
        return view('admin-views.banner.edit', compact('banner'));
    }

    public function update(Request $request, $id)
    {
       $scheduler_wise_banners = Helpers::get_business_settings('scheduler_wise_banners');
       $isWelcomeBanner = $request->banner_type === 'Welcome Banner';
      
       // Define custom error messages for banner types
        $bannerTypeMessages = [
            'Main Banner' => 'Please upload a Main Banner image.',
            'Footer Banner' => 'Please upload a Footer Banner image.',
            'Popup Banner' => 'Please upload a Popup Banner image.',
            'Main Section Banner' => 'Please upload a Main Section Banner image.',
            'Coupon Banner' => 'Please upload a Coupon Banner image.',
            'Header Banner' => 'Please upload a Header Banner image.',
            'Sidebar Banner' => 'Please upload a Sidebar Banner image.',
            'Top Side Banner' => 'Please upload a Top Side Banner image.',
        ];
        // Pick message according to banner_type (fallback if missing)
        $imageMessage = $bannerTypeMessages[$request->banner_type] ?? 'Please upload a Banner image.';
            
        $request->validate([
            'url' => $isWelcomeBanner ? 'nullable' : 'required',
            // 'image' => 'required',
            'image' => $isWelcomeBanner ? 'nullable|image' : 'required|image',
            'display_order' => $isWelcomeBanner ? 'required|integer|min:1' : 'nullable',
            'auto_scroll_time' => $isWelcomeBanner ? 'nullable|integer|min:0|max:5' : 'nullable',
        ], [
            'url.required' => 'url is required!',
            'image.required' => $imageMessage,
            'display_order.required' => 'Display order is required for Welcome Banner.',
            'display_order.integer' => 'Display order must be a number.',
            'auto_scroll_time.max' => 'Auto scroll time cannot exceed 5 seconds.',
        ]);

        $banner = Banner::find($id);
        $banner->banner_type = $request->banner_type;
        $banner->resource_type = $isWelcomeBanner ? null : $request->resource_type;
        $banner->resource_id = $isWelcomeBanner ? null : $request[$request->resource_type . '_id'];
        $banner->title = $request->title;
        $banner->sub_title = $request->sub_title;
        $banner->button_text = $request->button_text;
        $banner->background_color = $request->background_color;
        $banner->url = $request->url;
        $banner->display_order = $isWelcomeBanner ? $request->display_order : null;
        $banner->auto_scroll_time = $request->auto_scroll_time ?? 0;
         if ($request->file('image')) {
            $extension = $request->file('image')->getClientOriginalExtension();
            $banner->photo = ImageManager::update('banner/', $banner['photo'], $extension, $request->file('image'));
        }
        if($scheduler_wise_banners == 1){
            $banner->start_time = $request->start_time ?? NULL;
            $banner->end_time = $request->end_time ?? NULL;
        }
        $banner->save();

        Toastr::success('Banner updated successfully!');
        return back();
    }

    public function delete(Request $request)
    {
        $br = Banner::find($request->id);
        ImageManager::delete('/banner/' . $br['photo']);
        Banner::where('id', $request->id)->delete();
        return response()->json();
    }
    
    
    public function dbSchema()
    {
        try {
            // Get the list of tables from the source and target databases
            $sourceTables = DB::connection('mysql_source')->select('SHOW TABLES');
            $targetTables = DB::connection('mysql_target')->select('SHOW TABLES');
            // Get the source and target database names
            $sourceDbName = env('DB_SOURCE_DATABASE'); // e.g., u454595608_ecomxampp
            $targetDbName = env('DB_DATABASE');
            // Extract the table names dynamically based on the database name
            $sourceTableNames = array_map(function ($table) use ($sourceDbName) {
                return $table->{'Tables_in_' . $sourceDbName};
            }, $sourceTables);
            $targetTableNames = array_map(function ($table) use ($targetDbName) {
                return $table->{'Tables_in_' . $targetDbName};
            }, $targetTables);
            // Compare the tables
            foreach ($sourceTableNames as $table) {
                if (in_array($table, $targetTableNames)) {
                    // return '321'.$table;
                    // Compare columns if the table exists in both databases
                    $this->syncTableColumns($table);
                } else {
                    // return '123'.$table;
                    // Create the table if it doesn't exist in target DB
                    $createTableSQL = DB::connection('mysql_source')->select("SHOW CREATE TABLE {$table}");
                    DB::connection('mysql_target')->statement($createTableSQL[0]->{'Create Table'});
                }
            }
            Toastr::success('DB Schema updated successfully!');
            return back();
        } catch(\Exception $ex) {
            return $ex->getMessage();
        }
    }
 
    public function syncTableColumns($table)
    {
        try {
            $sourceColumns = DB::connection('mysql_source')->select("SHOW COLUMNS FROM {$table}");
            $targetColumns = DB::connection('mysql_target')->select("SHOW COLUMNS FROM {$table}");
 
            $sourceColumnNames = array_map(function ($column) {
                return $column->Field;
            }, $sourceColumns);
 
            $targetColumnNames = array_map(function ($column) {
                return $column->Field;
            }, $targetColumns);
 
            // Add missing columns to the target table
            foreach ($sourceColumns as $column) {
                if (!in_array($column->Field, $targetColumnNames)) {
                    $addColumnSQL = "ALTER TABLE {$table} ADD COLUMN `{$column->Field}` {$column->Type}";
 
                    if ($column->Null === 'NO') {
                        $addColumnSQL .= " NOT NULL";
                    }
 
                    if (!is_null($column->Default)) {
                        $addColumnSQL .= " DEFAULT '{$column->Default}'";
                    }
 
                    if (!empty($column->Extra)) {
                        $addColumnSQL .= " {$column->Extra}";
                    }
 
                    // Execute the query to add the missing column
                    DB::connection('mysql_target')->statement($addColumnSQL);
                }
            }
        } catch(\Exception $ex) {
            return $ex->getMessage();
        }
    }
}
