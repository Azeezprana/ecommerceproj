<?php

namespace App\Http\Controllers\Admin;

use App\CPU\BackEndHelper;
use App\CPU\Helpers;
use App\Http\Controllers\Controller;
use App\Model\OrderDetail;
use App\Model\Product;
use App\Model\Seller;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Rap2hpoutre\FastExcel\FastExcel;

class ProductReportController extends Controller
{
    public function all_product(Request $request)
    {
        $branch_id = session()->get('admin_branch_id') ?? 1;
        $search = $request['search'];
        $from = $request['from'];
        $to = $request['to'];
        $seller_id = $request['seller_id'] ?? 'all';
        $date_type = $request['date_type'] ?? 'this_year';

        $query_param = [
            'search' => $search,
            'seller_id' => $seller_id,
            'date_type' => $date_type,
            'from'      => $from,
            'to'        => $to
        ];

        $sellers = Seller::where(['status' => 'approved'])->get();
        $chart_data = self::all_product_chart_filter($request);

        /**
         * MAIN PRODUCT QUERY
         */
        $product_query = Product::with([
            'reviews',
            'order_details' => function ($query) use ($branch_id) {
                $query->select(
                    DB::raw("
                        product_id,
                        SUM(price * qty) AS total_sold_amount,
                        SUM(qty) AS product_quantity
                    ")
                )
                ->where('delivery_status', 'delivered');

                if ($branch_id !== 'all') {
                    $query->where('branch_id', $branch_id);
                }

                $query->groupBy('product_id');
            }
        ])
        ->whereHas('order_details', function ($query) use ($branch_id) {
            $query->where('delivery_status', 'delivered');

            if ($branch_id !== 'all') {
                $query->where('branch_id', $branch_id);
            }
        })
        ->when($seller_id != 'all', function ($query) use ($seller_id) {
            $query->when($seller_id == 'inhouse', function ($q) {
                $q->where(['user_id' => 1, 'added_by' => 'admin']);
            })->when($seller_id != 'inhouse', function ($q) use ($seller_id) {
                $q->where(['user_id' => $seller_id, 'added_by' => 'seller']);
            });
        })
        ->when($search, function ($query) use ($search) {
            $query->where('name', 'like', "%{$search}%");
        });

        $products = self::create_date_wise_common_filter($product_query, $date_type, $from, $to)
            ->latest('created_at')
            ->paginate(Helpers::pagination_limit())
            ->appends($query_param);

        /**
         * TOTAL SALES AVG VALUE
         */
        $total_sales_value = 0;
        foreach ($products as $product) {
            $total_sales_value +=
                (isset($product->order_details[0]->total_sold_amount) ? $product->order_details[0]->total_sold_amount : 0)
                /
                (isset($product->order_details[0]->product_quantity) ? $product->order_details[0]->product_quantity : 1);
        }

        /**
         * OVERALL PRODUCT SALES (SUMMARY NUMBERS)
         */
        $total_product_sale_query = Product::with([
            'order_details' => function ($query) use ($branch_id) {
                $query->select(
                    DB::raw("
                        product_id,
                        SUM(qty * price) as total_sale_amount,
                        SUM(qty) as product_quantity,
                        SUM(discount) as total_discount
                    ")
                )
                ->where('delivery_status', 'delivered');

                if ($branch_id !== 'all') {
                    $query->where('branch_id', $branch_id);
                }

                $query->groupBy('product_id');
            }
        ])
        ->whereHas('order_details', function ($query) use ($branch_id) {
            $query->where('delivery_status', 'delivered');

            if ($branch_id !== 'all') {
                $query->where('branch_id', $branch_id);
            }
        })
        ->when($seller_id != 'all', function ($query) use ($seller_id) {
            $query->when($seller_id == 'inhouse', function ($q) {
                $q->where(['user_id' => 1, 'added_by' => 'admin']);
            })->when($seller_id != 'inhouse', function ($q) use ($seller_id) {
                $q->where(['user_id' => $seller_id, 'added_by' => 'seller']);
            });
        });

        $total_product_sales = self::create_date_wise_common_filter($total_product_sale_query, $date_type, $from, $to)
            ->latest('created_at')
            ->get();

        $total_product_sale = 0;
        $total_product_sale_amount = 0;
        $total_discount_given = 0;

        foreach ($total_product_sales as $sales) {
            foreach ($sales->order_details as $sale) {
                $total_product_sale += $sale->product_quantity ?? 0;
                $total_discount_given += $sale->total_discount ?? 0;
                $total_product_sale_amount += $sale->total_sale_amount ?? 0;
            }
        }

        /**
         * PRODUCT STATUS COUNTS
         */
        $reject_product_count     = self::product_count(Product::where('request_status', 2), $date_type, $from, $to, $seller_id);
        $pending_product_count    = self::product_count(Product::where('request_status', 0), $date_type, $from, $to, $seller_id);
        $active_product_count     = self::product_count(Product::where('request_status', 1), $date_type, $from, $to, $seller_id);

        $product_count = [
            'reject_product_count'  => $reject_product_count,
            'active_product_count'  => $active_product_count,
            'pending_product_count' => $pending_product_count
        ];

        return view(
            'admin-views.report.all-product',
            compact(
                'sellers',
                'products',
                'chart_data',
                'total_sales_value',
                'total_product_sale',
                'total_product_sale_amount',
                'total_discount_given',
                'product_count',
                'search',
                'date_type',
                'from',
                'to',
                'seller_id'
            )
        );
    }

    /**
     * PRODUCT COUNT REUSABLE
     */
    public function product_count($query, $date_type, $from, $to, $seller_id)
    {
        $branch_id = session()->get('admin_branch_id') ?? 1;
    
        // Filter by seller
        $query = $query->when($seller_id != 'all', function ($query) use ($seller_id) {
            $query->when($seller_id == 'inhouse', function ($q) {
                $q->where(['user_id' => 1, 'added_by' => 'admin']);
            })->when($seller_id != 'inhouse', function ($q) use ($seller_id) {
                $q->where(['user_id' => $seller_id, 'added_by' => 'seller']);
            });
        });
    
        // 🔥 ADD THIS: Filter by branch_id
        if ($branch_id !== 'all') {
            $query = $query->where('branch_id', $branch_id);
        }
    
        // Apply date filter
        return self::create_date_wise_common_filter($query, $date_type, $from, $to)->count();
    }

    /**
     * CHART FILTERS
     */
    public function all_product_chart_filter($request)
    {
        $from = $request['from'];
        $to = $request['to'];
        $date_type = $request['date_type'] ?? 'this_year';

        if ($date_type == 'this_year') {
            $number = 12;
            $this_year = self::all_product_same_year($request, date('Y-01-01'), date('Y-12-31'), date('Y'), $number, 1);
            return $this_year;
        }

        if ($date_type == 'this_month') {
            $current_month_start = date('Y-m-01');
            $current_month_end = date('Y-m-t');
            $number = date('d', strtotime($current_month_end));
            return self::all_product_same_month($request, $current_month_start, $current_month_end, date('m'), $number, 1);
        }

        if ($date_type == 'this_week') {
            return self::all_product_this_week($request);
        }

        if ($date_type == 'custom_date' && $from && $to) {
            $start_date = Carbon::parse($from)->startOfDay();
            $end_date   = Carbon::parse($to)->endOfDay();
            $fy = Carbon::parse($from)->year;
            $ty = Carbon::parse($to)->year;
            $fm = Carbon::parse($from)->month;
            $tm = Carbon::parse($to)->month;

            if ($fy != $ty) {
                return self::all_product_different_year($request, $start_date, $end_date, $fy, $ty);
            }

            if ($fm != $tm) {
                return self::all_product_same_year($request, $start_date, $end_date, $fy, $tm, $fm);
            }

            return self::all_product_same_month($request, $start_date, $end_date, $fm, Carbon::parse($to)->day, Carbon::parse($from)->day);
        }
    }

    public function all_product_same_year($request, $start_date, $end_date, $from_year, $number, $default_inc)
    {
        $products = self::all_product_date_common_query($request, $start_date, $end_date)
            ->selectRaw('count(*) as total_product, YEAR(created_at) year, MONTH(created_at) month')
            ->groupBy(DB::raw("MONTH(created_at)"))
            ->get();

        for ($i = $default_inc; $i <= $number; $i++) {
            $monthName = date("F", strtotime("2023-$i-01"));
            $total_product[$monthName . '-' . $from_year] = 0;

            foreach ($products as $row) {
                if ($row->month == $i) {
                    $total_product[$monthName . '-' . $from_year] = $row->total_product;
                }
            }
        }

        return ['total_product' => $total_product];
    }

    public function all_product_same_month($request, $start_date, $end_date, $month_date, $number, $default_inc)
    {
        $yearMonth = date('Y-m', strtotime($start_date));
        $monthName = date("F", strtotime("$yearMonth"));

        $products = self::all_product_date_common_query($request, $start_date, $end_date)
            ->selectRaw('count(*) as total_product, DAY(created_at) day')
            ->groupBy(DB::raw("DAY(created_at)"))
            ->get();

        for ($i = $default_inc; $i <= $number; $i++) {
            $dayLabel = date('jS', strtotime("$yearMonth-$i"));
            $total_product[$dayLabel . '-' . $monthName] = 0;

            foreach ($products as $row) {
                if ($row->day == $i) {
                    $total_product[$dayLabel . '-' . $monthName] = $row->total_product;
                }
            }
        }

        return ['total_product' => $total_product];
    }

    public function all_product_this_week($request)
    {
        $start_date = Carbon::now()->startOfWeek();
        $end_date   = Carbon::now()->endOfWeek();

        $days = CarbonPeriod::create($start_date, $end_date)->toArray();
        $dayNames = array_map(fn($date) => $date->format('l'), $days);

        $products = self::all_product_date_common_query($request, $start_date, $end_date)
            ->selectRaw('count(*) as total_product, DAYNAME(created_at) as day')
            ->groupBy(DB::raw("DAYNAME(created_at)"))
            ->get();

        foreach ($dayNames as $day) {
            $total_product[$day] = 0;

            foreach ($products as $row) {
                if ($row->day === $day) {
                    $total_product[$day] = $row->total_product;
                }
            }
        }

        return ['total_product' => $total_product];
    }

    public function all_product_different_year($request, $start_date, $end_date, $from_year, $to_year)
    {
        $products = self::all_product_date_common_query($request, $start_date, $end_date)
            ->selectRaw('count(*) as total_product, YEAR(created_at) year')
            ->groupBy(DB::raw("YEAR(created_at)"))
            ->get();

        for ($i = $from_year; $i <= $to_year; $i++) {
            $total_product[$i] = 0;

            foreach ($products as $row) {
                if ($row->year == $i) {
                    $total_product[$i] = $row->total_product;
                }
            }
        }

        return ['total_product' => $total_product];
    }

    /**
     * COMMON QUERY FOR DATE
     */
    public function all_product_date_common_query($request, $start_date, $end_date)
    {
        $branch_id = session()->get('admin_branch_id') ?? 1;
        $seller_id = $request['seller_id'] ?? 'all';

        return Product::when($seller_id != 'all', function ($query) use ($seller_id) {
                $query->when($seller_id == 'inhouse', function ($q) {
                    $q->where(['user_id' => 1, 'added_by' => 'admin']);
                })->when($seller_id != 'inhouse', function ($q) use ($seller_id) {
                    $q->where(['user_id' => $seller_id, 'added_by' => 'seller']);
                });
            })
            ->whereBetween('created_at', [$start_date, $end_date]);
    }

    /**
     * EXPORT EXCEL
     */
    public function all_product_export_excel(Request $request)
    {
        $search     = $request['search'];
        $from       = $request['from'];
        $to         = $request['to'];
        $seller_id  = $request['seller_id'] ?? 'all';
        $date_type  = $request['date_type'] ?? 'this_year';

        $product_query = Product::with(['reviews'])
            ->with([
                'order_details' => function ($query) {
                    $query->select(
                        DB::raw("
                            product_id,
                            SUM(price * qty) AS total_sold_amount,
                            SUM(qty) AS product_quantity
                        ")
                    )
                    ->where('delivery_status', 'delivered')
                    ->groupBy('product_id');
                }
            ])
            ->when($seller_id != 'all', function ($query) use ($seller_id) {
                $query->when($seller_id == 'inhouse', function ($q) {
                    $q->where(['user_id' => 1, 'added_by' => 'admin']);
                })->when($seller_id != 'inhouse', function ($q) use ($seller_id) {
                    $q->where(['user_id' => $seller_id, 'added_by' => 'seller']);
                });
            })
            ->when($search, function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%");
            });

        $products = self::create_date_wise_common_filter($product_query, $date_type, $from, $to)
            ->latest('created_at')
            ->get();

        $reportData = [];
        foreach ($products as $key => $product) {
            $rating = $product->rating->count() > 0 ? number_format($product->rating[0]->average, 2) : 0;

            $reportData[$key] = [
                'Product Name'          => $product->name,
                'Product Unit Price'    => BackEndHelper::set_symbol(BackEndHelper::usd_to_currency($product->unit_price)),
                'Total Amount Sold'     => BackEndHelper::set_symbol(BackEndHelper::usd_to_currency($product->order_details[0]->total_sold_amount ?? 0)),
                'Average Product Value' => BackEndHelper::set_symbol(BackEndHelper::usd_to_currency(
                    ($product->order_details[0]->total_sold_amount ?? 0)
                    /
                    ($product->order_details[0]->product_quantity ?? 1)
                )),
                'Current Stock Amount'  => $product->product_type == 'digital'
                    ? ($product->status == 1 ? 'Available' : 'Not Available')
                    : $product->current_stock,
                'Average Ratings'       => $rating . ' (' . $product->reviews->count() . ')',
            ];
        }

        return (new FastExcel($reportData))->download('all_product_report.xlsx');
    }

    /**
     * COMMON FILTER FOR DATES + BRANCH
     */
    public function create_date_wise_common_filter($query, $date_type, $from, $to)
    {
        return $query
            ->when($date_type == 'this_year', function ($q) {
                return $q->whereYear('created_at', date('Y'));
            })
            ->when($date_type == 'this_month', function ($q) {
                return $q->whereMonth('created_at', date('m'))->whereYear('created_at', date('Y'));
            })
            ->when($date_type == 'this_week', function ($q) {
                return $q->whereBetween('created_at', [Carbon::now()->startOfWeek(), Carbon::now()->endOfWeek()]);
            })
            ->when($date_type == 'custom_date' && $from && $to, function ($q) use ($from, $to) {
                return $q->whereBetween('created_at', [$from, $to]);
            });
    }
}
