<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Model\BusinessSetting;
use Illuminate\Support\Facades\Validator;
use App\CPU\CustomerManager;
use Brian2694\Toastr\Facades\Toastr;
use App\CPU\Helpers;
use Illuminate\Support\Facades\Mail;
use App\Model\WalletTransaction;
use App\User;

class CustomerWalletController extends Controller
{

    public function add_fund(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'customer_id'=>'exists:users,id',
            'amount'=>'numeric|min:.01|max:10000000',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)]);
        }
        
            $prompt_membership_flag = \App\CPU\Helpers::get_business_settings('prompt_membership_flag') ?? 0;
        
        if($prompt_membership_flag == 1)
        {
            $user = User::find($request->customer_id);
        
            if (!$user) {
                return response()->json(['errors' => [
                    ['message' => 'Customer not found']
                ]]);
            }
            
            $current_balance = (float) ($user->wallet_balance ?? 0);
            $add_amount      = (float) ($request->amount ?? 0);
            
            // $limit = 25000;
            
            // if (($current_balance + $add_amount) > $limit) {
            //     return response()->json([
            //         'errors' => [
            //             [
            //                 'message' => "Wallet balance limit exceeded. Current: {$current_balance}. Adding: {$add_amount}. Max allowed: {$limit}."
            //             ]
            //         ]
            //     ]);
            // }
                
        }
        
        $wallet_transaction = CustomerManager::create_wallet_transaction($request->customer_id, $request->amount, 'add_fund_by_admin',$request->referance);


        if($wallet_transaction)
        {

            try{
                Mail::to($wallet_transaction->user->email)->send(new \App\Mail\AddFundToWallet($wallet_transaction));
            }catch(\Exception $ex)
            {
                info($ex);
            }

            return response()->json([], 200);
        }

        return response()->json(['errors'=>[
            'message'=>\App\CPU\translate('failed_to_create_transaction')
        ]], 200);
    }

    public function report(Request $request)
    {
        $status = $request->query('status', 'all');
        $from = $request->from;
        $to = $request->to;
        $customer_status = BusinessSetting::where('type','wallet_status')->first()->value; //customer disable check

        $data = WalletTransaction::selectRaw('sum(credit) as total_credit, sum(debit) as total_debit')
        ->when(($request->from && $request->to),function($query)use($request){
            $query->whereBetween('created_at', [$request->from.' 00:00:00', $request->to.' 23:59:59']);
        })
        ->when($request->transaction_type, function($query)use($request){
            $query->where('transaction_type',$request->transaction_type);
        })
        ->when($request->customer_id, function($query)use($request){
            $query->where('user_id',$request->customer_id);
        })
        ->get();

        // $transactions = WalletTransaction::
        // when(($request->from && $request->to),function($query)use($request){
        //     $query->whereBetween('created_at', [$request->from.' 00:00:00', $request->to.' 23:59:59']);
        // })
        // ->when($request->transaction_type, function($query)use($request){
        //     $query->where('transaction_type',$request->transaction_type);
        // })
        // ->when($request->customer_id, function($query)use($request){
        //     $query->where('user_id',$request->customer_id);
        // })
        
        //  ->when($status === 'recharge', function ($query) {
        //     $query->whereNotNull('credit')->where('credit', '>', 0);
        // })
        // ->when($status === 'utilize', function ($query) {
        //     $query->whereNotNull('debit')->where('debit', '>', 0);
        // })
        
        // ->latest()
        // ->appends(['status'=>$request->status,'from'=>$request->from,'to'=>$request->to])
        // ->paginate(Helpers::pagination_limit());
        $transactions = WalletTransaction::
            when(($request->from && $request->to), function ($query) use ($request) {
                $query->whereBetween('created_at', [$request->from . ' 00:00:00', $request->to . ' 23:59:59']);
            })
            ->when($request->transaction_type, function ($query) use ($request) {
                $query->where('transaction_type', $request->transaction_type);
            })
            ->when($request->customer_id, function ($query) use ($request) {
                $query->where('user_id', $request->customer_id);
            })
            ->when($status === 'recharge', function ($query) {
                $query->whereNotNull('credit')->where('credit', '>', 0);
            })
            ->when($status === 'utilize', function ($query) {
                $query->whereNotNull('debit')->where('debit', '>', 0);
            })
            ->latest()
            ->paginate(Helpers::pagination_limit()) // ✅ paginate first
            ->appends([                             // ✅ then append query params
                'status' => $request->status,
                'from' => $request->from,
                'to' => $request->to,
                'transaction_type' => $request->transaction_type,
                'customer_id' => $request->customer_id,
            ]);

        return view('admin-views.customer.wallet.report', compact('data','transactions', 'customer_status','from','to','status'));
    }
    
    
      public function wallet_export(Request $request){
        
        try{
            
             $status = $request->query('status','all');
            
           
            $prompt_membership_flag = \App\CPU\Helpers::get_business_settings('prompt_membership_flag') ?? 0;
            

              $customer_status = BusinessSetting::where('type','wallet_status')->first()->value; //customer disable check
             
                   $transactions = WalletTransaction::with('user')->
                    when(($request->from && $request->to),function($query)use($request){
                        $query->whereBetween('created_at', [$request->from.' 00:00:00', $request->to.' 23:59:59']);
                    })
                    ->when($request->transaction_type, function($query)use($request){
                        $query->where('transaction_type',$request->transaction_type);
                    })
                    ->when($request->customer_id, function($query)use($request){
                        $query->where('user_id',$request->customer_id);
                    }) 
                    ->when($status === 'recharge', function ($query) {
                        $query->whereNotNull('credit')->where('credit', '>', 0);
                    })
                    ->when($status === 'utilize', function ($query) {
                        $query->whereNotNull('debit')->where('debit', '>', 0);
                    })
                    
                    ->latest()->get();
                     
              
                
            $data = array();
            
            $slNo = 1;
            
            $data = [];
            
            foreach ($transactions as $transaction) {
                if ($status == 'all') {
                    $data[] = [
                        'Sl No'             => $slNo++,
                        'Transaction ID'    => $transaction->transaction_id,
                        'Customer Name'     => $transaction->user ? $transaction->user->f_name : 'N/A',
                        'Membership ID'      => $transaction->user ? $transaction->user->prompt_membership_id : 'N/A',
                        'Date & Time'       => $transaction->created_at,
                        'Transaction Type'  => $transaction->transaction_type ?? 'N/A',
                        'Recharge'          => $transaction->credit,
                        'Utilize'           => $transaction->debit,
                        'Balance'           => $transaction->balance,
                        'Payment Mode'      => $transaction->reference ?? 'N/A',
                        'Status'            => 'success',
                    ];
                } elseif ($status == 'recharge') {
                    $data[] = [
                        'Sl No'             => $slNo++,
                        'Transaction ID'    => $transaction->transaction_id,
                        'Customer Name'     => $transaction->user ? $transaction->user->f_name : 'N/A',
                        'Membership ID'      => $transaction->user ? $transaction->user->prompt_membership_id : 'N/A',
                        'Date & Time'       => $transaction->created_at,
                        'Transaction Type'  => $transaction->transaction_type ?? 'N/A',
                        'Recharge'          => $transaction->credit, // Only Recharge (Credit)
                        'Utilize'           => $transaction->debit,
                        'Balance'           => $transaction->balance,
                        'Payment Mode'      => $transaction->reference ?? 'N/A',
                        'Status'            => 'success',
                    ];
                } else { // Case: 'utilize'
                    $data[] = [
                        'Sl No'             => $slNo++,
                        'Order ID'          => $transaction->order_id ?? 'N/A',
                        'Order Date & Time' => $transaction->created_at,
                        'Customer Name'     => $transaction->user ? $transaction->user->f_name : 'N/A',
                        'Membership ID'      => $transaction->user ? $transaction->user->prompt_membership_id : 'N/A',
                        'Total Order Amount' => $transaction->total_order_amount ?? 'N/A',
                        'Wallet Amount Used' => $transaction->debit, // Only Utilize (Debit)
                        'Other Payment Mode' => $transaction->reference ?? 'N/A',
                        'Remaining Amount'   => $transaction->remaining_amount ?? 'N/A',
                        'Order Status'       => $transaction->order_status ?? 'N/A',
                    ];
                }
            }

 
            $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
    
            // Prepare the headers
    
            
            if ($status === 'utilize') {
            $headers = ['Sl No','Order ID', 'Order Date & Time', 'Customer Name', 'Membership ID', 'Total Order Amount ', 'Wallet Amount Used ', 'Other Payment Mode', 'Remaining Amount ', 'Order Status'];
            }
            
           else{
               $headers = ['Sl No','Transaction ID', 'Customer Name', 'Membership ID', 'Date & Time', 'Transaction Type', 'Recharge ', 'Utilize', 'Balance', 'Payment Mode', 'Status'];
            
           }
    
        
            $column = 'A';
            foreach ($headers as $header) {
                $sheet->setCellValue($column . '1', $header);
                $sheet->getStyle($column . '1')->getFont()->setBold(true); 
                $sheet->getStyle($column . '1')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID);
                $sheet->getStyle($column . '1')->getFill()->getStartColor()->setARGB('ffea99'); // Set your desired color here
                $column++;
            }
    
            // Add data to the sheet
            $row = 2; // Start from row 5
            foreach ($data as $item) {
                $column = 'A';
                foreach ($item as $value) {
                    $sheet->setCellValue($column . $row, $value);
                    $column++;
                }
                $row++;
            }
    
            // Set header for download
            $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
            $fileName = $prompt_membership_flag == 1
                ? 'creditlimit_list.xlsx'
                : 'wallet_list.xlsx';
    
            // Save to output buffer and return the file
            $response = new \Symfony\Component\HttpFoundation\StreamedResponse(function() use ($writer) {
                $writer->save('php://output');
            });
    
            $response->headers->set('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            $response->headers->set('Content-Disposition', 'attachment;filename="' . $fileName . '"');
            $response->headers->set('Cache-Control', 'max-age=0');
            return $response;
            
            return (new FastExcel($data))->download($fileName);
        } catch(\Exception $ex){
            
        }
        

    }

}
