<?php

namespace App\Http\Controllers\api\v1;

use App\Http\Controllers\Controller;
use App\Model\Membership;
use App\Model\MembershipBenefit;
use Illuminate\Http\JsonResponse;
use Carbon\Carbon;

class MemberShipController extends Controller
{
    public function get_memberships($branch_id): JsonResponse
    {
        try {
            // Get today's date
            $today = Carbon::today();  // This will give you today's date in 'YYYY-MM-DD' format
    
            // Initialize the query for memberships
            $query = Membership::where('is_active', 1)
                               ->where('branch_id', $branch_id)
                               ->orderBy('id', 'DESC')
                               ->groupBy('membership_type');
             
            $query->where(function($query) use ($today) {
                $query->whereBetween('start_date', [$today, $today])
                      ->orWhereBetween('end_date', [$today, $today])
                      ->orWhere(function ($query) use ($today) {
                          $query->where('start_date', '<=', $today)
                                ->where('end_date', '>=', $today);
                      });
            });
    
            // Execute the query to get memberships
            $memberships = $query->get();


            $query2 = Membership::where('is_active', 1)
                               ->where('branch_id', $branch_id)
                               ->orderBy('id', 'DESC');
             
            $query2->where(function($query2) use ($today) {
                $query2->whereBetween('start_date', [$today, $today])
                      ->orWhereBetween('end_date', [$today, $today])
                      ->orWhere(function ($query2) use ($today) {
                          $query2->where('start_date', '<=', $today)
                                ->where('end_date', '>=', $today);
                      });
            });
    
            // Execute the query to get memberships
            $memberships_data = $query2->get();
    
            // Get the membership benefits
            $membershipBenefits = MembershipBenefit::where('is_active', 1)
                                                    ->where('branch_id', $branch_id)
                                                    ->orderBy('id', 'DESC')
                                                    ->get();
    
            // Prepare the response data
            $response = [
                'memberships' => $memberships,
                'memberships_data' => $memberships_data,
                'membership_benefits' => $membershipBenefits,
            ];
    
            // Return the successful response
            return response()->json($response, 200);
    
        } catch (\Exception $e) {
            // Return an error response in case of failure
            return response()->json([
                'error' => 'An error occurred while fetching data.',
                'message' => $e->getMessage()
            ], 500);
        }
    }
}
