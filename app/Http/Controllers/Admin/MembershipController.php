<?php

namespace App\Http\Controllers\Admin;

use App\CPU\BackEndHelper;
use App\CPU\Helpers;
use App\CPU\ImageManager;
use App\Http\Controllers\Controller;
use App\Model\Translation;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Model\MembershipBenefit;
use Session;
use App\Model\Branch;
use function App\CPU\translate;
use App\Model\Membership;

class MembershipController extends Controller
{
    public function membership_index()
    {
     
            $branch_id = Session::get('admin_branch_id'); // Get the branch ID from the session
            $memberships = Membership::with(['membership_benefit', 'branch']) // Eager load relationships
            ->when($branch_id != 'all', function ($q) use ($branch_id) {
                $q->where('branch_id', $branch_id); // Filter by branch if not 'all'
            })
            ->latest('id') // Order by latest membership ID
            ->paginate(Helpers::pagination_limit()); // Pagination
  
        
        
        return view('admin-views.membership.index', compact('memberships')); // Pass memberships to the view
    }
    
    
    public function getBenefits($type)
    {
        
        $branch_id = Session::get('admin_branch_id'); 
        $membershipBenefits = MembershipBenefit::where('is_active',1)->where('membership_type', $type)
                                ->when($branch_id!='all', function ($q) use($branch_id){
                                        $q->where(['branch_id'=> $branch_id]);
                                })
                                ->latest('id')->get();
        return response()->json($membershipBenefits);
    }
    
    
    
    
    public function store(Request $request)
    {
        $branch_id = Session::get('admin_branch_id'); 
        // Validate the incoming request
        $validated = $request->validate([
            'membership_type' => 'required|in:basic,premium,gold',
            'plan_type' => 'required|in:1_month,3_months,6_months',
            'price' => 'required|numeric',
            'offer_price' => 'required|numeric|lt:price', // Ensure offer_price is less than price
            'benefit_types' => 'required',
            'from' => 'required|date|after_or_equal:today', // Ensure start date is today or in the future
            'to' => 'required|date|after:from', // Ensure end date is after start date
        ]);
    
        $type = 0; // Initialize the type flag
        try {
            if ($branch_id == 'all') {
                $branches = Branch::all(); // Fetch all branches
                foreach ($branches as $branch) {
                    // Check if the record already exists
                    // $exists = Membership::where('membership_type', $validated['membership_type'])
                    //             ->where('branch_id', $branch->id)
                    //             ->where('plan_type', $validated['plan_type'])
                    //             ->where(function($query) use ($validated) {
                    //                 $query->whereBetween('start_date', [$validated['from'], $validated['to']])
                    //                       ->orWhereBetween('end_date', [$validated['from'], $validated['to']])
                    //                       ->orWhere(function($query) use ($validated) {
                    //                           $query->where('start_date', '<=', $validated['from'])
                    //                                 ->where('end_date', '>=', $validated['to']);
                    //                       });
                    //             })
                    //             ->exists();
                    $exists = Membership::where('membership_type', $validated['membership_type'])
                                ->where('branch_id', $branch->id)
                                ->where('plan_type', $validated['plan_type'])
                                ->where(function ($query) use ($validated) {
                                    $query->where(function ($query) use ($validated) {
                                            // Start date is within an existing plan
                                            $query->whereBetween('start_date', [$validated['from'], $validated['to']]);
                                        })
                                        ->orWhere(function ($query) use ($validated) {
                                            // End date is within an existing plan
                                            $query->whereBetween('end_date', [$validated['from'], $validated['to']]);
                                        })
                                        ->orWhere(function ($query) use ($validated) {
                                            // Existing plan fully encompasses the new plan
                                            $query->where('start_date', '<=', $validated['from'])
                                                  ->where('end_date', '>=', $validated['to']);
                                        });
                                })
                                ->exists();
    
                    if (!$exists) {
                        $type = 1;
                        $membership = new Membership();
                        $membership->seller_id = 0;
                        $membership->branch_id = $branch_id;
                        $membership->membership_type = $validated['membership_type'];
                        $membership->plan_type = $validated['plan_type'];
                        $membership->price = $validated['price'];
                        $membership->offer_price = $validated['offer_price'];
                        $membership->membership_benefit_id	 = implode(',', $validated['benefit_types']);
                        $membership->start_date = $validated['from'];
                        $membership->end_date = $validated['to'];
                        $membership->is_active = 1;
                        $membership->created_at = now();
                        $membership->updated_at = now();
                        $membership->save();
                    }
                }
            } else {
                // Check if the record already exists for the specific branch
                $exists = Membership::where('membership_type', $validated['membership_type'])
                                ->where('branch_id', $branch_id)
                                ->where('plan_type', $validated['plan_type'])
                                // ->where(function($query) use ($validated) {
                                //     $query->whereBetween('start_date', [$validated['from'], $validated['to']])
                                //           ->orWhereBetween('end_date', [$validated['from'], $validated['to']])
                                //           ->orWhere(function($query) use ($validated) {
                                //               $query->where('start_date', '<=', $validated['from'])
                                //                     ->where('end_date', '>=', $validated['to']);
                                //           });
                                // })
                                ->where(function ($query) use ($validated) {
                                    $query->where(function ($query) use ($validated) {
                                            // Start date is within an existing plan
                                            $query->whereBetween('start_date', [$validated['from'], $validated['to']]);
                                        })
                                        ->orWhere(function ($query) use ($validated) {
                                            // End date is within an existing plan
                                            $query->whereBetween('end_date', [$validated['from'], $validated['to']]);
                                        })
                                        ->orWhere(function ($query) use ($validated) {
                                            // Existing plan fully encompasses the new plan
                                            $query->where('start_date', '<=', $validated['from'])
                                                  ->where('end_date', '>=', $validated['to']);
                                        });
                                })
                                ->exists();
    
                if (!$exists) {
                    $type = 1;
                    $membership = new Membership();
                    $membership->seller_id = 0;
                    $membership->branch_id = $branch_id;
                    $membership->membership_type = $validated['membership_type'];
                    $membership->plan_type = $validated['plan_type'];
                    $membership->price = $validated['price'];
                    $membership->offer_price = $validated['offer_price'];
                    $membership->membership_benefit_id	 = implode(',', $validated['benefit_types']);
                    $membership->start_date = $validated['from'];
                    $membership->end_date = $validated['to'];
                    $membership->is_active = 1;
                    $membership->created_at = now();
                    $membership->updated_at = now();
                    $membership->save();
                }
            }
        } catch (\Exception $ex) {
            return response()->json(['error' => $ex->getMessage()], 500); // Return a proper error response
        }
    
        // Check the type flag to show the appropriate message
        if ($type === 1) {
            Toastr::success(translate('Membership successfully created!'));
        } else {
            Toastr::info(translate('A record with the same Membership Type already exists!'));
        }
    
        return redirect()->route('admin.membership.membership-index');
    }
    
    
    
    
    public function membership_edit($id)
    {
        try{
            $type = "edit";
            $branch_id = Session::get('admin_branch_id'); // Get the branch ID from the session
            $memberships = Membership::with(['membership_benefit','branch'])->when($branch_id!='all', function ($q) use($branch_id){
                    $q->where(['branch_id'=> $branch_id]);
            })
            ->latest('id')
            ->paginate(Helpers::pagination_limit());
            $membership_item = Membership::find($id);
            return view('admin-views.membership.index', compact('memberships','membership_item','type'));
        } catch(\Exception $ex){
            return response()->json(['error' => $ex->getMessage()], 500); // Return a proper error response
        }
        
    }
    
    public function membership_delete(Request $request)
    {
        $membership_benefits = Membership::find($request->id);
        $membership_benefits->delete();
        Toastr::success(translate('Membership removed!'));
        return back();
    }
    
    public function membership_status_update(Request $request)
    {
        $membership_benefits = Membership::find($request->id);
        $membership_benefits->is_active = $request->status;
        $membership_benefits->save();
        return response()->json([], 200);
    }
    
    
    
    public function membership_update(Request $request)
    {
        $branch_id = Session::get('admin_branch_id'); // Get the branch ID from the session
    
        $validated = $request->validate([
            'membership_type' => 'required|in:basic,premium,gold',
            'plan_type' => 'required|in:1_month,3_months,6_months',
            'price' => 'required|numeric',
            'offer_price' => 'required|numeric|lt:price', // Ensure offer_price is less than price
            'benefit_types' => 'required',
            'from' => 'required|date|after_or_equal:today', // Ensure start date is today or in the future
            'to' => 'required|date|after:from', // Ensure end date is after start date
        ]);
    
        $membership = Membership::findOrFail($request->id);
        
        $exists = Membership::where('membership_type', $validated['membership_type'])
                                ->where('branch_id', $branch_id)
                                ->where('plan_type', $validated['plan_type'])
                                ->where('id', '!=', $request->id)
                                ->where(function($query) use ($validated) {
                                    $query->whereBetween('start_date', [$validated['from'], $validated['to']])
                                          ->orWhereBetween('end_date', [$validated['from'], $validated['to']])
                                          ->orWhere(function($query) use ($validated) {
                                              $query->where('start_date', '<=', $validated['from'])
                                                    ->where('end_date', '>=', $validated['to']);
                                          });
                                })
                                ->exists();
    
        if ($exists) {
            Toastr::error(translate('A record with the same Membership Type and Benefit Type already exists!'));
            return redirect()->back();
        }
    
        // Update the record
        $membership->membership_type = $validated['membership_type'];
        $membership->plan_type = $validated['plan_type'];
        $membership->price = $validated['price'];
        $membership->offer_price = $validated['offer_price'];
        $membership->membership_benefit_id	 = implode(',', $validated['benefit_types']);
        $membership->start_date = $validated['from'];
        $membership->end_date = $validated['to'];
        $membership->is_active = 1;
        $membership->updated_at = now();
        $membership->save();
    
        Toastr::success(translate('Membership updated successfully!'));
        return redirect()->route('admin.membership.membership-index');
    }
    
    
    
    
    public function benefits_index(){
        $branch_id = Session::get('admin_branch_id'); // Get the branch ID from the session
        $membership_benefits = MembershipBenefit::when($branch_id!='all', function ($q) use($branch_id){
                $q->where(['branch_id'=> $branch_id]);
        })
        ->latest('id')
        ->paginate(Helpers::pagination_limit());
        return view( 'admin-views.membership.benefits',compact('membership_benefits'));
    }
    
    public function benefit_edit($id)
    {
        try{
            $type = "edit";
            $branch_id = Session::get('admin_branch_id'); // Get the branch ID from the session
            $membership_benefits = MembershipBenefit::when($branch_id!='all', function ($q) use($branch_id){
                    $q->where(['branch_id'=> $branch_id]);
            })
            ->latest('id')
            ->paginate(Helpers::pagination_limit());
            $membership_benefy = MembershipBenefit::find($id);
            return view('admin-views.membership.benefits', compact('membership_benefy','membership_benefits','type'));
        } catch(\Exception $ex){
            return response()->json(['error' => $ex->getMessage()], 500); // Return a proper error response
        }
        
        
        
    }
    
    
    public function benefit_delete(Request $request)
    {
        $membership_benefits = MembershipBenefit::find($request->id);
        $membership_benefits->delete();
        Toastr::success(translate('Benefit removed!'));
        return back();
    }
    
    public function benefit_status_update(Request $request)
    {
        $membership_benefits = MembershipBenefit::find($request->id);
        $membership_benefits->is_active = $request->status;
        $membership_benefits->save();
        return response()->json([], 200);
    }
    
    public function benefit_store(Request $request)
    {
        $branchId = Session::get('admin_branch_id'); // Get the branch ID from the session
        
        // Validation rules
        $request->validate([
            'membership_type' => 'required|in:basic,premium,gold',
            'description' => 'required|min:1|max:50',
            'benefit_type' => 'required|in:cashback,delivery_free',
           
        ]);
        
        if($request['benefit_type']=="cashback"){
            $request->validate([
                'cashback_type' => 'required_if:benefit_type,cashback|in:flat,percent',
                 'cashback' => 'required_if:benefit_type,cashback|numeric|min:1|max:100',
            ]);
            
        }
    
        $type = 0; // Initialize the type flag
        try {
            if ($branchId == 'all') {
                $branches = Branch::all(); // Fetch all branches
                foreach ($branches as $branch) {
                    // Check if the record already exists
                    $exists = MembershipBenefit::where('branch_id', $branch->id)
                        ->where('membership_type', $request->membership_type)
                        ->where('benefit_type', $request->benefit_type)
                        ->where('description', $request->description)
                        ->exists();
    
                    if (!$exists) {
                        $type = 1;
                        MembershipBenefit::create([
                            'branch_id' => $branch->id,
                            'seller_id' => 0,
                            'membership_type' => $request->membership_type,
                            'description' => $request->description,
                            'benefit_type' => $request->benefit_type,
                            'cashback_type' => $request->cashback_type,
                            'cashback_amount' => $request->cashback ?? 0,
                            'is_active' => 1,
                        ]);
                    }
                }
            } else {
                // Check if the record already exists for the specific branch
                $exists = MembershipBenefit::where('branch_id', $branchId)
                    ->where('membership_type', $request->membership_type)
                    ->where('description', $request->description)
                    ->where('benefit_type', $request->benefit_type)
                    ->exists();
    
                if (!$exists) {
                    $type = 1;
                    MembershipBenefit::create([
                        'branch_id' => $branchId,
                        'seller_id' => 0,
                        'membership_type' => $request->membership_type,
                        'description' => $request->description,
                        'benefit_type' => $request->benefit_type,
                        'cashback_type' => $request->cashback_type,
                        'cashback_amount' => $request->cashback ?? 0,
                        'is_active' => 1,
                    ]);
                }
            }
        } catch (\Exception $ex) {
            return response()->json(['error' => $ex->getMessage()], 500); // Return a proper error response
        }
    
        // Check the type flag to show the appropriate message
        if ($type === 1) {
            Toastr::success(translate('Benefit added successfully!'));
        } else {
            Toastr::info(translate('A record with the same Membership Type and Benefit Type already exists!'));
        }
    
        return redirect()->route('admin.membership.membership-benefits-index');
    }

    
    
    
    public function benefit_update(Request $request)
    {
        $branchId = Session::get('admin_branch_id'); // Get the branch ID from the session
    
        $request->validate([
            'membership_type' => 'required|in:basic,premium,gold',
            'description' => 'required|min:1|max:50',
            'benefit_type' => 'required|in:cashback,delivery_free',
        ]);
        
        if($request['benefit_type']=="cashback"){
            $request->validate([
                'cashback_type' => 'required_if:benefit_type,cashback|in:flat,percent',
                 'cashback' => 'required_if:benefit_type,cashback|numeric|min:1|max:100',
            ]);
            
        }
    
        $membershipBenefit = MembershipBenefit::findOrFail($request->id);
    
        // Check if the updated values would cause a duplicate entry
        $exists = MembershipBenefit::where('branch_id', $membershipBenefit->branch_id)
            ->where('membership_type', $request->membership_type)
            ->where('description', $request->description)
            ->where('benefit_type', $request->benefit_type)
            ->where('id', '!=', $request->id) // Exclude the current record
            ->exists();
    
        if ($exists) {
            Toastr::error(translate('A record with the same Membership Type and Benefit Type already exists!'));
            return redirect()->back();
        }
    
        // Update the record
        $membershipBenefit->membership_type = $request->membership_type;
        $membershipBenefit->description = $request->description;
        $membershipBenefit->benefit_type = $request->benefit_type;
        $membershipBenefit->cashback_type = $request->cashback_type;
        $membershipBenefit->cashback_amount = $request->cashback ?? 0;
        $membershipBenefit->save();
    
        Toastr::success(translate('Benefit updated successfully!'));
        return redirect()->route('admin.membership.membership-benefits-index');
    }


}
