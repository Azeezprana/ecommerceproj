<?php

namespace App\Http\Controllers\Admin;

use App\CPU\Helpers;
use App\Http\Controllers\Controller;
use App\Model\DeliveryMan;
use App\Model\DeliveryManTransaction;
use App\Model\DeliverymanWallet;
use App\Traits\CommonTrait;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\Request;
use function App\CPU\translate;
use App\CPU\BackEndHelper;
use Illuminate\Support\Facades\DB;
use Session;
use App\User;
use Rap2hpoutre\FastExcel\FastExcel;

class DeliveryManCashCollectController extends Controller
{
    public function collect_cash($id)
    {
        $delivery_man = DeliveryMan::with('wallet')->find($id);
        $transactions = $delivery_man->transactions()->latest()->paginate(Helpers::pagination_limit());

        return view('admin-views.delivery-man.earning-statement.collect-cash', compact('delivery_man', 'transactions'));
    }

    public function cash_receive(Request $request, $id)
    {
        $request->validate([
            'amount' => 'required|numeric|gt:0',
        ]);

        $wallet = DeliverymanWallet::where('delivery_man_id', $id)->first();

        if (empty($wallet) || BackEndHelper::currency_to_usd($request->input('amount'))  > $wallet->cash_in_hand) {
            Toastr::warning(translate('receive_amount_can_not_be_more_than_cash_in_hand!'));
            return back();
        }

        $wallet->cash_in_hand -= $request->input('amount');
        DeliveryManTransaction::create([
            'delivery_man_id' => $id,
            'user_id'         => 0,
            'user_type'       => 'admin',
            'credit'           => BackEndHelper::currency_to_usd($request->input('amount')),
            'transaction_type' => 'cash_in_hand'
        ]);

        if ($wallet->save()) {
            Toastr::success(translate('Amount_receive_successfully!'));
            return back();
        }
        Toastr::error(translate('Amount_receive_failed!'));
        return back();
    }
    
    
    public function collect_cash_in_hand_report(Request $request)
    {
        try{
            $query_param = [];
            $delivery_man_id=$request['delivery_man__id'];
            $from = $request['from'];
            $to = $request['to'];
            $query_param = [ 'start_date' => $from,'end_date' => $to ];
            
            
            $data = DB::table('delivery_men as dm')
                ->join('delivery_man_transactions as dmt', 'dm.id', '=', 'dmt.delivery_man_id')
                ->select( 'dmt.*')
                ->when(!empty($from) && !empty($to), function($dateQuery) use($from, $to) {
                    $dateQuery->whereDate('dmt.created_at', '>=',$from)
                        ->whereDate('dmt.created_at', '<=',$to);
                })
                ->when($delivery_man_id,function($q) use($delivery_man_id){
                    $q->when($delivery_man_id == 'all', function($q){
                        return $q;
                    })
                        ->when(!empty($delivery_man_id), function($delivery_man_idd) use($delivery_man_id) {
                        $delivery_man_idd->where('dmt.delivery_man_id', '=',$delivery_man_idd);
                        });
                })
                ->paginate(Helpers::pagination_limit())->appends($query_param);
               
            return view('admin-views.report.cash-in-hand-report',compact('delivery_man_id','from','to','data'));
            
        }catch(\Exception $ex){
            Toastr::warning('');
            return back();
        }
        

    }
    
    public function collect_cash_in_hand_report_export(Request $request)
    {
        try{
            $query_param = [];
            $delivery_man_id=$request['delivery_man__id'];
            $from = $request['from'];
            $to = $request['to'];
            $query_param = [ 'start_date' => $from,'end_date' => $to ];
            
            
            $data = DB::table('delivery_men as dm')
                ->join('delivery_man_transactions as dmt', 'dm.id', '=', 'dmt.delivery_man_id')
                ->select( 'dmt.*')
                ->when(!empty($from) && !empty($to), function($dateQuery) use($from, $to) {
                    $dateQuery->whereDate('dmt.created_at', '>=',$from)
                        ->whereDate('dmt.created_at', '<=',$to);
                })
                ->when($delivery_man_id,function($q) use($delivery_man_id){
                    $q->when($delivery_man_id == 'all', function($q){
                        return $q;
                    })
                        ->when(!empty($delivery_man_id), function($delivery_man_idd) use($delivery_man_id) {
                        $delivery_man_idd->where('dmt.delivery_man_id', '=',$delivery_man_idd);
                        });
                })
                ->paginate(Helpers::pagination_limit())->appends($query_param);
                
              $storage = array();
              foreach ($data as $item) {
                  $storage[] = [
                    'Delivery Man Info'=>DeliveryMan::where('id',$item->delivery_man_id)->first()->f_name.' '.DeliveryMan::where('id',$item->delivery_man_id)->first()->l_name,
                    'User Type' => $item->user_type,
                    'Transaction Id' => $item->transaction_id??'',
                    'Debit' => Helpers::set_symbol($item->debit),
                    'Credit'=>Helpers::set_symbol($item->credit),
                    'Transaction Type' =>  $item->transaction_type,
                    'Date' => date('d M Y H:i:s',strtotime($item->created_at)),
                ];
              }
              
            return (new FastExcel($storage))->download('Cash_In_hand_report.xlsx');
            
        }catch(\Exception $ex){
            Toastr::warning('');
            return back();
        }
        

    }
}
