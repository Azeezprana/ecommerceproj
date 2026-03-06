<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Rap2hpoutre\FastExcel\FastExcel;
use Maatwebsite\Excel\Facades\Excel;
use Brian2694\Toastr\Facades\Toastr;

use App\Exports\CustomerWisePriceTemplateExport;

use App\Model\Branch;
use App\User;
use App\Model\Product;
use App\Model\CustomerType;
use App\Model\CustomerPriceMaster;
use App\Model\CustomerPriceCustomer;
use App\Model\CustomerPriceDetails;
use App\Model\CustomerIndividualPrice;
use App\CPU\Helpers;

class CustomerWisePriceChangeXLController extends Controller
{
    /* ------------------------------------------------------
        * DECIMAL VALIDATION (REUSABLE)
    ------------------------------------------------------ */
    private function validateDecimal($value, $label, &$errors, $required = true)
    {
        // Optional field (Non-India MRP case)
        if (!$required && ($value === null || $value === '' || trim($value) === '')) {
            return;
        }

        // Required field check
        if ($required && ($value === null || $value === '' || trim($value) === '')) {
            $errors[] = "$label cannot be empty";
            return;
        }

        // Must be numeric
        if (!is_numeric($value)) {
            $errors[] = "$label must be numeric";
            return;
        }

        // Must be > 0
        if ($value <= 0) {
            $errors[] = "$label must be greater than zero";
            return;
        }

        // decimal format 99999.99
        if (!preg_match('/^\d{1,5}(\.\d{1,2})?$/', $value)) {
            $errors[] = "$label must be in format 99999.99";
        }
    }
    
    
    private function validatePrice(
        $value,
        string $label,
        array &$errors,
        bool $required = true
    ) {
        if ($required && ($value === '' || $value === null)) {
            $errors[] = "{$label} is required";
            return;
        }
    
        if ($value === '' || $value === null) {
            return;
        }
    
        // Must be numeric (string-safe)
        if (!is_numeric($value)) {
            $errors[] = "{$label} must be numeric";
            return;
        }
    
        // Max value check
        if ($value > 99999.99) {
            $errors[] = "{$label} cannot exceed 99999.99";
        }
    
        // No negative
        if ($value < 0) {
            $errors[] = "{$label} cannot be negative";
        }
    
        // Decimal precision check (max 2 decimals)
        if (!preg_match('/^\d{1,5}(\.\d{1,2})?$/', (string)$value)) {
            $errors[] = "{$label} must have maximum 2 decimal places";
        }
    }



    /* ------------------------------------------------------
        INDEX PAGE (preview)
    ------------------------------------------------------ */
    public function index(Request $request)
    {
        //$importId = $request->import_id ?? session('import_id');
        $importId = $request->import_id;
        $invalid = [];
        $valid = [];

        if ($importId) {
            $invalidPath = "import_preview/{$importId}_invalid.json";
            $validPath   = "import_preview/{$importId}_valid.json";

            if (Storage::exists($invalidPath)) {
                $invalid = json_decode(Storage::get($invalidPath), true);
            }

            if (Storage::exists($validPath)) {
                $valid = json_decode(Storage::get($validPath), true);
            }
        }else{
            $this->resetPreview($request);
        }

        return view('admin-views.customer-wise-price-change-excel.index',
            compact('invalid', 'valid', 'importId')
        );
    }


    /* ------------------------------------------------------
        EXPORT TEMPLATE
    ------------------------------------------------------ */
    public function exportTemplate()
    {
        return Excel::download(
            new CustomerWisePriceTemplateExport(),
            'Customer_wise_price_change_XL_upload.xlsx'
        );
    }


    /* ------------------------------------------------------
        IMPORT EXCEL & VALIDATE ROWS
    ------------------------------------------------------ */
    // public function importExcel(Request $request)
    // {
    //     $request->validate([
    //         'file' => 'required|mimes:xlsx,xls'
    //     ]);
        
    //     try {
    //         $collections = (new FastExcel)->import($request->file('file'));
    //     } catch (\Exception $e) {
    //         Toastr::error('Invalid file format.');
    //         return back();
    //     }

    //     if ($collections->count() == 0) {
    //         Toastr::error('Excel is empty.');
    //         return back();
    //     }

    //     $maxRows = Helpers::get_business_settings('max_excel_import_rows') ?? 1000;
    //     if ($collections->count() > $maxRows) {
    //         Toastr::error("Maximum {$maxRows} rows allowed");
    //         return back();
    //     }

    //     $country_code = Helpers::get_business_settings('country_code') ?? 'IN';

    //     $rows = Excel::toArray([], $request->file('file'))[0];

    //     $invalid = [];
    //     $valid = [];

    //     $importId = Str::uuid()->toString();
    //     $skuTracker = [];
    //     foreach ($rows as $i => $r) {
    //         if ($i == 0) continue;

    //         /* ------------------------------------------------------
    //             READ COLUMNS
    //         ------------------------------------------------------ */

    //         $branchName      = trim($r[0] ?? '');
    //         $customerType    = trim($r[1] ?? '');
    //         $customerCode    = trim($r[2] ?? '');
    //         $skuCode         = trim($r[3] ?? '');
    //         $productName     = trim($r[4] ?? '');
    //         $costPrice       = trim($r[5] ?? '');
    //         /* India → has MRP column
    //           Non-India → MRP column does NOT exist */
    //         $hasMRP = ($country_code === 'IN');

    //         $colIndex = 6;

    //         $mrp        = $hasMRP ? trim($r[$colIndex++] ?? '') : null;  // India only
    //         $salePrice  = trim($r[$colIndex++] ?? '');
    //         $custSale   = trim($r[$colIndex++] ?? '');
            
    //         //$purchase   = trim($r[$colIndex++] ?? '');

    //         $errors = [];


    //         /* ------------------------------------------------------
    //             MASTER TABLE VALIDATION
    //         ------------------------------------------------------ */

    //         // $branch = Branch::where('name', $branchName)->first();
    //         // if (!$branch) $errors[] = "Invalid Branch Name: $branchName";

    //         // $type = CustomerType::where('customer_type', $customerType)->first();
    //         // if (!$type) $errors[] = "Invalid Customer Type: $customerType";

    //         // $customer = User::where('id', $customerCode)->first();
    //         // if (!$customer) $errors[] = "Invalid Customer Code (User ID): $customerCode";

    //         // $product = Product::where('code', $skuCode)->first();
    //         // if (!$product) {
    //         //     $errors[] = "Invalid SKU Code: $skuCode";
    //         // } else {
    //         //     if (strtolower(trim($product->name)) !== strtolower(trim($productName))) {
    //         //         $errors[] = "Product Name does not match with SKU: $skuCode";
    //         //     }
    //         // }
            
    //         /* ---------------------------------------------
    //           1) BRANCH VALIDATION
    //         --------------------------------------------- */
    //         if (empty($branchName)) {
    //             $errors[] = "Branch Name cannot be empty.";
    //         } else {
    //             $branch = Branch::where('name', trim($branchName))->first();
    //             if (!$branch) {
    //                 $errors[] = "Invalid Branch Name: $branchName";
    //             }
    //         }
            
            
    //         /* ---------------------------------------------
    //           2) CUSTOMER TYPE VALIDATION
    //         --------------------------------------------- */
    //         if (empty($customerType)) {
    //             $errors[] = "Customer Type cannot be empty.";
    //         } else {
    //             $type = CustomerType::where('customer_type', trim($customerType))->first();
    //             if (!$type) {
    //                 $errors[] = "Invalid Customer Type: $customerType";
    //             }
    //         }
            
            
    //         /* ---------------------------------------------
    //           3) CUSTOMER ID VALIDATION
    //         --------------------------------------------- */
    //         if (empty($customerCode)) {
    //             $errors[] = "Customer Code (Customer ID) cannot be empty.";
    //         } else {
    //             $customer = User::where(['id' => $customerCode, 'user_type' => trim($customerType)])->first();
    //             if (!$customer) {
    //                 $errors[] = "Invalid Customer Code (Customer Code): $customerCode";
    //             }
    //         }
            
            
    //         /* ---------------------------------------------
    //           4) PRODUCT VALIDATION
    //         --------------------------------------------- */
    //         if (empty($skuCode) && $skuCode == "") {
                
    //             $errors[] = "SKU Code cannot be empty.";
    //         } else {
                
                
    //             $product = Product::where('code', trim($skuCode))
    //                 ->where('branch_id', $branch->id)
    //                 // ->where('free_product_status', 0)
    //                 // ->active()
    //                 // ->where(function ($q) {
    //                 //     $q->where(function ($q2) {
    //                 //         $q2->whereNull('variation')
    //                 //           ->orWhere('variation', '[]');
    //                 //     })
    //                 //     ->where(function ($q2) {
    //                 //         $q2->whereNull('choice_options')
    //                 //           ->orWhere('choice_options', '[]');
    //                 //     });
    //                 // })
    //                 ->first();
               
            
    //             if (!$product) {
    //                 $errors[] = "Invalid Product Code: $skuCode";
    //             } else {
                    
    //                 if (!empty($skuCode)) {

    //                     if (isset($skuTracker[$skuCode])) {
    //                         $errors[] = "Duplicate SKU Code found in Excel (Previously at row {$skuTracker[$skuCode]})";
    //                     } else {
    //                         $skuTracker[$skuCode] = $i + 1; // store first occurrence row
    //                     }
    //                 }
    //                 /**
    //                  * Step 2: Active check
    //                  */
    //                 if (!$product->status) { // change field if needed
    //                     $errors[] = "{$skuCode} (Product is inactive)";
                       
    //                 }
                    
    //                 /**
    //                  * Step 3: Free product check
    //                  */
    //                 if ($product->free_product_status != 0) {
    //                     $errors[] = "{$skuCode} (Free product not allowed)";
                        
    //                 }
                    
    //                 /**
    //                  * Step 4: Variation check
    //                  */
    //                 if (!empty($product->variation) && $product->variation !== '[]') {
    //                     $errors[] = "{$skuCode} (Variant Product not allowed)";
                        
    //                 }
                    
    //                 // /**
    //                 //  * Step 5: Choice options check
    //                 //  */
    //                 // if (!empty($product->choice_options) && $product->choice_options !== '[]') {
    //                 //     $errors[] = "{$skuCode} (Variant Product not allowed)";
                       
    //                 // }
                    
    //                 /**
    //                  * Step 6: Product name validation
    //                  */
    //                 if (empty(trim($productName))) {
                    
    //                     $errors[] = "Product Name cannot be empty for Product Code: {$skuCode}";
                        
                    
    //                 }
                    
    //                 if (strcasecmp($product->name, trim($productName)) !== 0) {
                    
    //                     $errors[] = "Invalid Product Code: {$skuCode} (Product name mismatch. "
    //                               . "Expected: '{$product->name}', Given: '{$productName}')";
                       
    //                 }
                    
    //                 // Product name validation
    //                 if (empty($productName)) {
    //                     $errors[] = "Product Name cannot be empty for Product Code: $skuCode";
    //                 } else {
    //                     if (strtolower(trim($product->name)) !== strtolower(trim($productName))) {
    //                         $errors[] = "Product Name does not match Product Code ($skuCode). 
    //                                      Expected: '{$product->name}', Given: '$productName'";
    //                     }
    //                 }
    //             }
    //         }
            
    //         /* ---------------------------------------------
    //           5) PRODUCT PRICE CHECK AGAINST PRODUCT TABLE
    //         --------------------------------------------- */
    //         if (!empty($product)) {
            
    //             $productMRP   = $product->mrp_price ?? null;
    //             $productSale  = $product->unit_price ?? null;
    //             $productCost  = $product->purchase_price ?? null;
    //             $productCost2 = $product->cost_price ?? null;   // in case you use updated cost price column
            
    //             // Validate MRP for India
    //             if ($hasMRP && is_numeric($mrp)) {
            
    //                 if ($productMRP !== null && floatval($mrp) != floatval($productMRP)) {
    //                     $errors[] = "MRP mismatch: Excel $mrp ≠ System {$productMRP}";
    //                 }
    //             }
            
    //             // Validate Sale Price (system unit_price)
    //             if (is_numeric($salePrice)) {
            
    //                 if ($productSale !== null && floatval($salePrice) != floatval($productSale)) {
    //                     $errors[] = "Sale Price mismatch: Excel $salePrice ≠ System {$productSale}";
    //                 }
    //             }
            
    //             // Validate Cost Price
    //             if (is_numeric($costPrice)) {
            
    //                 // Check both possible cost columns
    //                 $systemCost = $productCost2 ?? $productCost;
            
    //                 if ($systemCost !== null && floatval($costPrice) != floatval($systemCost)) {
    //                     $errors[] = "Cost Price mismatch: Excel $costPrice ≠ System {$systemCost}";
    //                 }
    //             }
    //         }


    //         /* ------------------------------------------------------
    //             PRICE VALIDATION (COUNTRY BASED)
    //         ------------------------------------------------------ */

    //         // MRP required only for India
    //         $this->validateDecimal($mrp, "MRP", $errors, $hasMRP);

    //         $this->validateDecimal($salePrice, "Sale Price", $errors);
    //         $this->validateDecimal($custSale, "Customer Sale Price", $errors);
    //         $this->validateDecimal($costPrice, "Cost Price", $errors);
    //         //$this->validateDecimal($purchase, "Purchase Price", $errors);


    //         /* ------------------------------------------------------
    //             RELATION VALIDATION
    //         ------------------------------------------------------ */

    //         if ($hasMRP && is_numeric($mrp) && is_numeric($salePrice) && $salePrice > $mrp) {
    //             $errors[] = "Sale Price cannot exceed MRP";
    //         }

    //         if (is_numeric($salePrice) && is_numeric($custSale) && $custSale > $salePrice) {
    //             $errors[] = "Customer Sale Price cannot exceed Sale Price";
    //         }

    //         if (is_numeric($salePrice) && is_numeric($costPrice) && $costPrice > $salePrice) {
    //             $errors[] = "Cost Price cannot exceed Sale Price";
    //         }

    //         // if (is_numeric($costPrice) && is_numeric($purchase) && $purchase > $costPrice) {
    //         //     $errors[] = "Purchase Price cannot exceed Cost Price";
    //         // }


    //         /* ------------------------------------------------------
    //             PUSH INVALID or VALID
    //         ------------------------------------------------------ */

    //         if (!empty($errors)) {

    //             $invalid[] = [
    //                 'Row' => $i + 1,
    //                 'Branch_Name' => $branchName,
    //                 'Customer_Type' => $customerType,
    //                 'Customer_Code' => $customerCode,
    //                 'SKU_Code' => $skuCode,
    //                 'Product_Name' => $productName,
    //                 'MRP' => $hasMRP ? $mrp : 'N/A',
    //                 'Sale_Price' => $salePrice,
    //                 'Customer_Sale_Price' => $custSale,
    //                 'Cost_Price' => $costPrice,
    //                 //'Purchase_Price' => $purchase,
    //                 'Error' => implode(', ', $errors),
    //             ];

    //         } else {

    //             $valid[] = [
    //                 'branch_id' => $branch->id,
    //                 'customer_type_id' => $type->id,
    //                 'customer_id' => $customer->id,
    //                 'product_id' => $product->id,
    //                 'sku_code' => $product->code,
    //                 'product_name' => $product->name,
    //                 'mrp' => $mrp,
    //                 'sale_price' => $salePrice,
    //                 'customer_sale_price' => $custSale,
    //                 'cost_price' => $costPrice,
    //                 //'purchase_price' => $purchase,
    //             ];
    //         }
    //     }


    //     /* ------------------------------------------------------
    //         SAVE PREVIEW JSON
    //     ------------------------------------------------------ */
    //     Storage::put("import_preview/{$importId}_invalid.json", json_encode($invalid));
    //     Storage::put("import_preview/{$importId}_valid.json", json_encode($valid));

    //     session(['import_id' => $importId]);

    //     return redirect()->route('admin.customer.customer-wise-price-change-excel.index', [
    //         'import_id' => $importId
    //     ]);
    // }
    
    public function importExcel(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls'
        ]);
    
        try {
            $collections = (new FastExcel)->import($request->file('file'));
        } catch (\Exception $e) {
            Toastr::error('Invalid file format.');
            return back();
        }
        
        
    
        if ($collections->count() == 0) {
            Toastr::error('Excel is empty.');
            return back();
        }
        $country_code = Helpers::get_business_settings('country_code') ?? 'IN';
        $hasMRP   = ($country_code === 'IN');
        /* ---------------- EXPECTED HEADERS ---------------- */
        $expectedColumns = [
            'Branch Name (*50)',
            'Customer Type (*30)',
            'Customer Code (*50)',
            'Product Code (*15)',
            'Product Name (*50)',
            'Cost Price (*99999.99)',
        ];
    
        if ($hasMRP) {
            $expectedColumns[] = 'MRP (*99999.99)';
        }
    
        $expectedColumns[] = 'Sale Price (*99999.99)';
        $expectedColumns[] = 'Customer Sale Price (*99999.99)';
    
        /* ---------------- READ EXCEL ---------------- */
        $rows = Excel::toArray([], $request->file('file'))[0];
    
        if (empty($rows) || empty($rows[0])) {
            Toastr::error('Excel header row missing.');
            return back();
        }
    
        /* ---------------- HEADER VALIDATION ---------------- */
        $excelHeaders = array_map(fn($h) => trim((string)$h), $rows[0]);
    
        $normalize = fn($v) =>
            strtolower(preg_replace('/\s+/', ' ', trim($v)));
    
        $normalizedExcel    = array_map($normalize, $excelHeaders);
        $normalizedExpected = array_map($normalize, $expectedColumns);
    
        if (count($normalizedExcel) !== count($normalizedExpected)) {
            Toastr::error(
                'Invalid Excel format. Expected '
                . count($expectedColumns)
                . ' columns, found '
                . count($excelHeaders)
            );
            return back();
        }
    
        $headerErrors = [];
        foreach ($normalizedExpected as $i => $expected) {
            if (($normalizedExcel[$i] ?? null) !== $expected) {
                $headerErrors[] =
                    "Column " . ($i + 1)
                    . " mismatch. Expected '{$expectedColumns[$i]}', "
                    . "found '{$excelHeaders[$i]}'";
            }
        }
    
        if (!empty($headerErrors)) {
            Toastr::error(
                "Invalid Excel header format:<br>" . implode('<br>', $headerErrors)
            );
            return back();
        }

    
        $maxRows = Helpers::get_business_settings('max_excel_import_rows') ?? 1000;
        if ($collections->count() > $maxRows) {
            Toastr::error("Maximum {$maxRows} rows allowed");
            return back();
        }
    
        
        $rows = Excel::toArray([], $request->file('file'))[0];
    
        $invalid = [];
        $valid   = [];
    
        $importId   = Str::uuid()->toString();
        $skuTracker = []; // ✅ duplicate SKU tracker
    
        foreach ($rows as $i => $r) {
            if ($i == 0) continue;
    
            /* ---------------- READ COLUMNS ---------------- */
            $branchName   = trim($r[0] ?? '');
            $customerType = trim($r[1] ?? '');
            $customerCode = trim($r[2] ?? '');
            $skuCode      = trim($r[3] ?? '');
            $productName  = trim($r[4] ?? '');
            $costPrice    = trim($r[5] ?? '');
    
            // $hasMRP   = ($country_code === 'IN');
            $colIndex = 6;
    
            $mrp       = $hasMRP ? trim($r[$colIndex++] ?? '') : null;
            $salePrice = trim($r[$colIndex++] ?? '');
            $custSale  = trim($r[$colIndex++] ?? '');
    
            $errors = [];
    
            /* ---------------- BRANCH ---------------- */
            if (empty($branchName)) {
                $errors[] = "Branch Name cannot be empty.";
            } else {
                $branch = Branch::where('name', $branchName)->first();
                if (!$branch) $errors[] = "Invalid Branch Name: {$branchName}";
            }
    
            /* ---------------- CUSTOMER TYPE ---------------- */
            if (empty($customerType)) {
                $errors[] = "Customer Type cannot be empty.";
            } else {
                $type = CustomerType::where('customer_type', $customerType)->first();
                if (!$type) $errors[] = "Invalid Customer Type: {$customerType}";
            }
    
            /* ---------------- CUSTOMER ---------------- */
            if (empty($customerCode)) {
                $errors[] = "Customer Code cannot be empty.";
            } else {
                $customer = User::where([
                    'id'        => $customerCode,
                    'user_type' => $customerType
                ])->first();
    
                if (!$customer) {
                    $errors[] = "Invalid Customer Code: {$customerCode}";
                }
            }
    
            /* ---------------- SKU EMPTY ---------------- */
            if (empty($skuCode)) {
                $errors[] = "SKU Code cannot be empty.";
            }
    
            /* ---------------- DUPLICATE SKU (EXCEL) ---------------- */
            if (!empty($skuCode)) {
                if (isset($skuTracker[$skuCode])) {
                    $errors[] = "Duplicate SKU Code found in Excel (Previously at row {$skuTracker[$skuCode]})";
                } else {
                    $skuTracker[$skuCode] = $i + 1;
                }
            }
    
            /* ---------------- PRODUCT ---------------- */
            if (!empty($skuCode) && isset($branch)) {
    
                $product = Product::where('code', $skuCode)
                    ->where('branch_id', $branch->id)
                    ->first();
    
                if (!$product) {
                    $errors[] = "Invalid Product Code: {$skuCode}";
                } else {
    
                    if (!$product->status) {
                        $errors[] = "{$skuCode} (Product is inactive)";
                    }
    
                    if ($product->free_product_status != 0) {
                        $errors[] = "{$skuCode} (Free product not allowed)";
                    }
    
                    if (!empty($product->variation) && $product->variation !== '[]') {
                        $errors[] = "{$skuCode} (Variant Product not allowed)";
                    }
    
                    if (empty($productName)) {
                        $errors[] = "Product Name cannot be empty for SKU: {$skuCode}";
                    } elseif (strcasecmp($product->name, $productName) !== 0) {
                        $errors[] = "Product name mismatch for SKU {$skuCode} "
                                  . "(Expected: '{$product->name}', Given: '{$productName}')";
                    }
                }
            }
    
            /* ---------------- PRICE VS PRODUCT ---------------- */
            if (!empty($product)) {
    
                if ($hasMRP && is_numeric($mrp) && $product->mrp_price != $mrp) {
                    $errors[] = "MRP mismatch: Excel {$mrp} ≠ System {$product->mrp_price}";
                }
    
                if (is_numeric($salePrice) && $product->unit_price != $salePrice) {
                    $errors[] = "Sale Price mismatch: Excel {$salePrice} ≠ System {$product->unit_price}";
                }
    
                $systemCost = $product->cost_price ?? $product->purchase_price;
                if (is_numeric($costPrice) && $systemCost != $costPrice) {
                    $errors[] = "Cost Price mismatch: Excel {$costPrice} ≠ System {$systemCost}";
                }
            }
            
            
            $lengthRules = [
                'Branch Name'   => [$branchName, 50],
                'Customer Type'=> [$customerType, 30],
                'Customer Code'=> [$customerCode, 50],
                'Product Code' => [$skuCode, 15],
                'Product Name' => [$productName, 50],
            ];
            
            foreach ($lengthRules as $label => [$value, $max]) {
                if (strlen($value) > $max) {
                    $errors[] = "{$label} cannot exceed {$max} characters";
                }
            }
    
            /* ---------------- PRICE RULES ---------------- */
            $this->validatePrice($mrp, "MRP", $errors, $hasMRP);
            $this->validatePrice($salePrice, "Sale Price", $errors);
            $this->validatePrice($custSale, "Customer Sale Price", $errors);
            $this->validatePrice($costPrice, "Cost Price", $errors);
    
            // Sale Price vs MRP
            if ($hasMRP && is_numeric($mrp) && is_numeric($salePrice) && $salePrice > $mrp) {
                $errors[] = "Sale Price cannot exceed MRP";
            }
            
            // Customer Sale Price vs MRP
            if ($hasMRP && is_numeric($mrp) && is_numeric($custSale) && $custSale > $mrp) {
                $errors[] = "Customer Sale Price cannot exceed MRP";
            }
            
            // Customer Sale Price vs Sale Price
            if (is_numeric($custSale) && is_numeric($salePrice) && $custSale > $salePrice) {
                $errors[] = "Customer Sale Price cannot exceed Sale Price";
            }
            
            // Customer Sale Price vs Cost Price
            if (is_numeric($costPrice) && is_numeric($custSale) && $custSale < $costPrice) {
                $errors[] = "Customer Sale Price cannot be less than Cost Price";
            }
            
            // Cost Price vs Sale Price
            if (is_numeric($costPrice) && is_numeric($salePrice) && $costPrice > $salePrice) {
                $errors[] = "Cost Price cannot exceed Sale Price";
            }
            
            if ($mrp < 0 || $salePrice < 0 || $custSale < 0 || $costPrice < 0) {
                $errors[] = "Prices cannot be negative";
            }
            
            if ($salePrice == 0 || $custSale == 0) {
                $errors[] = "Sale Price and Customer Sale Price must be greater than zero";
            }
    
            /* ---------------- PUSH RESULT ---------------- */
            if (!empty($errors)) {
    
                $invalid[] = [
                    'Row' => $i + 1,
                    'Branch_Name' => $branchName,
                    'Customer_Type' => $customerType,
                    'Customer_Code' => $customerCode,
                    'SKU_Code' => $skuCode,
                    'Product_Name' => $productName,
                    'MRP' => $hasMRP ? $mrp : 'N/A',
                    'Sale_Price' => $salePrice,
                    'Customer_Sale_Price' => $custSale,
                    'Cost_Price' => $costPrice,
                    //'Purchase_Price' => $purchase,
                    'Error' => implode(', ', $errors),
                ];
    
            } else {
    
                $valid[] = [
                    'Branch_Name'           => $branchName,
                    'Customer_Type'         => $customerType,
                    'branch_id'             => $branch->id,
                    'customer_type_id'      => $type->id,
                    'customer_id'           => $customer->id,
                    'product_id'            => $product->id,
                    'sku_code'              => $product->code,
                    'product_name'          => $product->name,
                    'mrp'                   => $mrp,
                    'sale_price'            => $salePrice,
                    'customer_sale_price'   => $custSale,
                    'cost_price'            => $costPrice,
                ];
            }
        }
    
        Storage::put("import_preview/{$importId}_invalid.json", json_encode($invalid));
        Storage::put("import_preview/{$importId}_valid.json", json_encode($valid));
    
        session(['import_id' => $importId]);
    
        return redirect()->route(
            'admin.customer.customer-wise-price-change-excel.index',
            ['import_id' => $importId]
        );
    }



    /* ------------------------------------------------------
        CONFIRM UPLOAD & SAVE TO DB
    ------------------------------------------------------ */
    public function confirmUpload(Request $request)
    {
        $importId = $request->import_id;

        $validPath = "import_preview/{$importId}_valid.json";

        if (!Storage::exists($validPath)) {
            return back()->withErrors('No valid records found.');
        }

        $records = json_decode(Storage::get($validPath), true);

        foreach ($records as $r) {

            $master = CustomerPriceMaster::firstOrCreate([
                'branch_id' => $r['branch_id'],
                'customer_type_id' => $r['customer_type_id'],
            ], [
                'status' => 1,
                'created_by' => auth('admin')->id(),
            ]);

            CustomerPriceCustomer::firstOrCreate([
                'master_id' => $master->id,
                'customer_id' => $r['customer_id']
            ]);

            CustomerPriceDetails::updateOrCreate(
                [
                    'master_id' => $master->id,
                    'product_id' => $r['product_id']
                ],
                [
                    'mrp_price' => $r['mrp'],            // Null for non-India
                    'sale_price' => $r['sale_price'],
                    'cost_price' => $r['cost_price'],
                    //'purchase_price' => $r['purchase_price'],
                ]
            );

            CustomerIndividualPrice::updateOrCreate(
                [
                    'master_id' => $master->id,
                    'customer_id' => $r['customer_id'],
                    'product_id' => $r['product_id']
                ],
                [
                    'customer_sale_price' => $r['customer_sale_price'],
                    'is_active' => 1,
                ]
            );
        }
        
        Toastr::success('Valid Data Saved successfully.');
        $this->resetPreview($request);
        return back();
        return redirect()
            ->route('admin.customer.customer-wise-price-change-excel.index')
            ->with('success', 'Customer-wise prices updated successfully!');
    }
    
    public function resetPreview(Request $request)
    {
        $importId = session('import_id');
    
        if ($importId) {
            Storage::delete("import_preview/{$importId}_invalid.json");
            Storage::delete("import_preview/{$importId}_valid.json");
        }
    
        session()->forget('import_id');
    
        return redirect()
            ->route('admin.customer.customer-wise-price-change-excel.index')
            ->with('success', 'Import preview reset successfully');
    }
}
