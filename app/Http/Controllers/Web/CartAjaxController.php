<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Model\Cart;
use App\Model\CartShipping;
use App\Model\TimeSlot;
use App\Services\CartPageService;
use App\CPU\CartManager;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\DB;

class CartAjaxController extends Controller
{
    private function renderCartPartial(array $vm): string
    {
        return View::make('theme-views.layouts.partials.cart_details', $vm)->render();
    }

    public function updateQty(Request $r, CartPageService $service)
    {
        $r->validate([
            'key'      => 'required|integer',
            'quantity' => 'required|integer|min:1',
        ]);

        $cart = Cart::with('product')->find($r->key);
        if (!$cart || $cart->customer_id != auth('customer')->id()) {
            return response()->json(['status'=>0,'message'=>'Item not found'], 404);
        }

        $min = $cart->product->minimum_order_qty ?? 1;
        if ((int)$r->quantity < $min) {
            return response()->json([
                'status'=>0,
                'qty'=>$min,
                'message'=>translate('minimum_order_quantity_cannot_be_less_than_').$min
            ]);
        }

        $cart->quantity = (int)$r->quantity;
        $cart->save();
        CartManager::update_cart_prices(auth('customer')->id());

        $vm = $service->build();
        return response()->json([
            'status' => 1,
            'qty'    => $cart->quantity,
            'html'   => $this->renderCartPartial($vm),
        ]);
    }

    public function remove(Request $r, CartPageService $service)
    {
        $r->validate(['key'=>'required|integer']);

        $cart = Cart::find($r->key);
        if ($cart && $cart->customer_id == auth('customer')->id()) {
            $cart->delete();
        }
        CartManager::update_cart_prices(auth('customer')->id());

        $vm = $service->build();
        return response()->json([
            'data' => $this->renderCartPartial($vm)
        ]);
    }

    public function updateNotes(Request $r)
    {
        $r->validate([
            'cart_id'    => 'required|integer',
            'order_note' => 'nullable|string|max:50',
        ]);

        $cart = Cart::find($r->cart_id);
        if ($cart && $cart->customer_id == auth('customer')->id()) {
            $note = mb_substr(preg_replace('/[^a-zA-Z0-9 ,\.]/u','', $r->order_note ?? ''), 0, 50);
            $cart->order_note = $note;
            $cart->save();
            return response()->json(['success'=>true]);
        }
        return response()->json(['success'=>false], 404);
    }
}
