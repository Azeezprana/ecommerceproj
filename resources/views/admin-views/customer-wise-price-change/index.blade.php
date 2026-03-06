@extends('layouts.back-end.app')

@section('title', \App\CPU\translate('Customer_wise_price_change'))

@push('css_or_js')
<meta name="csrf-token" content="{{ csrf_token() }}">
<style>
    /* Modal Backdrop Blur */
    .modal-backdrop.show {
        opacity: 1 !important;
        background-color: rgba(255,255,255,0.4) !important;
        backdrop-filter: blur(6px);
        -webkit-backdrop-filter: blur(6px);
    }

    /* Hover Effects */
    .branchRow:hover,
    .customerTypeRow:hover,
    .customerRow:hover {
        background-color: #f1faff;
        cursor: pointer;
    }
</style>
<style>
.switch {
    position: relative;
    display: inline-block;
    width: 38px;
    height: 20px;
}

.switch input {display:none;}

.slider {
    position: absolute;
    cursor: pointer;
    top: 0; left: 0;
    right: 0; bottom: 0;
    background-color: #ccc;
    transition: .3s;
    border-radius: 20px;
}

.slider:before {
    position: absolute;
    content: "";
    height: 14px; width: 14px;
    left: 3px; bottom: 3px;
    background-color: white;
    transition: .3s;
    border-radius: 50%;
}

input:checked + .slider {
    background-color: #42b72a;
}

input:checked + .slider:before {
    transform: translateX(18px);
}
</style>

@endpush


@section('content')
<div class="content container-fluid">

    <!-- PAGE HEADER -->
    <div class="mb-3 d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center gap-2">
            <img width="24" src="{{ asset('/public/assets/back-end/img/customer.png') }}" alt="">
            <h2 class="h1 mb-0">{{ \App\CPU\translate('customer_wise_price_change') }}</h2>
        </div>

        <a href="javascript:history.back()" class="btn btn--primary">
            <i class="tio-arrow-left-circle-outlined"></i> {{ \App\CPU\translate('back') }}
        </a>
    </div>

    <!-- MAIN CARD -->
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">{{ \App\CPU\translate('customer_wise_price_change') }}</h5>
        </div>

        <div class="card-body">

            <div class="row g-3">
                
                <!-- Branch Selector -->
                @include('admin-views.customer-wise-price-change.partials.branch-selector')

                <!-- Customer Type Selector -->
                @include('admin-views.customer-wise-price-change.partials.customer-type-selector')

                <!-- Customer Selector -->
                @include('admin-views.customer-wise-price-change.partials.customer-selector')
                
                <!-- Product Selector -->
                @include('admin-views.customer-wise-price-change.partials.product-selector')
                
            </div> <!-- row -->
            
            <!-- ACTION BUTTONS -->
            @include('admin-views.customer-wise-price-change.partials.action-buttons')
        </div>
    </div>

    @include('admin-views.customer-wise-price-change.partials.customer-sale-price-grid-layout')

</div>

<!-- ================= Modals ================= -->
@include('admin-views.customer-wise-price-change.modals.branch-modal')
@include('admin-views.customer-wise-price-change.modals.customer-type-modal')
@include('admin-views.customer-wise-price-change.modals.customer-modal')
@include('admin-views.customer-wise-price-change.modals.product-modal')



@endsection



@push('script')
<script>

function showLoader() {
    $("#globalLoader").removeClass("d-none");
    $("button, a.btn").prop("disabled", true);
}

function hideLoader() {
    $("#globalLoader").addClass("d-none");
    $("button, a.btn").prop("disabled", false);
}

/* ========== Utility Search Function ========== */
function filterTable(input, rows) {
    let value = $(input).val().toLowerCase();
    $(rows).filter(function () {
        $(this).toggle($(this).text().toLowerCase().includes(value));
    });
}


/* ===================== BRANCH LOGIC ===================== */
$("#openBranchPopup").click(() => $("#branchModal").modal("show"));
$("#branchSearch").on("keyup", () => filterTable("#branchSearch", "#branchTableBody tr"));

$(document).on("click", ".branchRow", function () {
    $("#cwp_branch_id").val($(this).data("id"));
    $("#cwp_branch_name").val($(this).data("name"));
    $("#branchModal").modal("hide");
    // Remove validation errors
    $("#cwp_branch_name").removeClass("is-invalid");
    $("#branchError").addClass("d-none");
});


/* ===================== CUSTOMER TYPE LOGIC ===================== */
$("#openCustomerTypePopup").click(() => $("#customerTypeModal").modal("show"));
$("#customerTypeSearch").on("keyup", () => filterTable("#customerTypeSearch", "#customerTypeTableBody tr"));

$(document).on("click", ".customerTypeRow", function () {
    $("#cwp_customer_type_id").val($(this).data("id"));
    $("#cwp_customer_type_name").val($(this).data("name"));
    $("#customerTypeModal").modal("hide");
    // Remove validation errors
    $("#cwp_customer_type_name").removeClass("is-invalid");
    $("#customerTypeError").addClass("d-none");
});


/* ===================== CUSTOMER AJAX LOADING ===================== */
$("#openCustomerPopup").click(function () {

    let type = $("#cwp_customer_type_name").val();

    if (!type) {
        Swal.fire("Select Customer", "❗ Please select Customer Type first.", "warning");
        // alert("❗ Please select Customer Type first.");
        return;
    }

    $.ajax({
        url: "{{ route('admin.customer.customer-wise-price-change.get-users') }}",
        type: "GET",
        data: { cwp_customer_type_name: type },

        success: function (data) {

            if (!data || data.length === 0) {
                Swal.fire("Customer", "⚠ No customers found for this type.", "warning");
                //alert("⚠ No customers found for this type.");
                return;
            }

            let rows = "";

            data.forEach(u => {
                rows += `
                    <tr class="customerRow">
                        <td><input type="checkbox" class="customerCheck" data-id="${u.id}" data-name="${u.f_name}"></td>
                        <td>${u.id}</td>
                        <td>${u.f_name}</td>
                        <td>${u.phone ?? ''}</td>
                    </tr>`;
            });

            $("#customerTableBody").html(rows);
            $("#customerModal").modal("show");
        },

        error: function (xhr) {
            console.error(xhr);

            let msg = "❌ An unexpected error occurred.";

            if (xhr.responseJSON && xhr.responseJSON.message) {
                msg = "❌ " + xhr.responseJSON.message;
            } 
            else if (xhr.status === 404) {
                msg = "❌ API route not found.";
            }
            Swal.fire("Error", msg, "warning");
            //alert(msg);
        }
    });
});



/* ===================== CUSTOMER SEARCH ===================== */
$("#customerSearch").on("keyup", () => filterTable("#customerSearch", "#customerTableBody tr"));


/* ===================== SELECT ALL ===================== */
$("#selectAllCustomers").on("change", function () {
    $(".customerCheck").prop("checked", this.checked);
});


/* ===================== SAVE SELECTED CUSTOMERS ===================== */

$("#saveCustomerSelection").click(function () {

    let names = [];
    let ids = [];

    $(".customerCheck:checked").each(function () {
        names.push($(this).data("name"));
        ids.push($(this).data("id"));
    });

    if (ids.length === 0) {
        Swal.fire("Customer", "Please select at least one customer.", "warning");
        // alert("Please select at least one customer.");
        return;
    }

    // SET VALUES IN INPUT FIELDS
    $("#cwp_customer_name").val(names.join(", "));
    $("#cwp_customer_id").val(ids.join(","));

    // CLOSE MODAL
    $("#customerModal").modal("hide");
    
    // Remove validation errors
    $("#cwp_customer_name").removeClass("is-invalid");
    $("#customerError").addClass("d-none");

    // (IMPORTANT) — DO NOT SHOW ANY TABLE NOW
    // You said table must show only after product selection.
});




</script>
<script>
    /* ===================== PRODUCT AJAX LOADING ===================== */
let selectedProductIDs = [];

function loadProducts(page = 1, search = "") {
    debugger;
    
    let branchId = document.getElementById('cwp_branch_id').value;
    
    if (!branchId) {
        Swal.fire("Select Branch", "Please select a branch first!", "warning");
        return false;
    }
    
    $.ajax({
        url: "{{ route('admin.customer.customer-wise-price-change.get-products') }}",
        type: "GET",
        data: { page: page, search: search, branch_id: branchId },

        success: function(res) {

            let rows = "";
            res.data.forEach(p => {
                let checked = selectedProductIDs.includes(p.id) ? "checked" : "";

                rows += `
                    <tr>
                        <td>
                            <input type="checkbox" class="productCheck"
                                   data-id="${p.id}" ${checked}>
                        </td>
                        <td>${p.id}</td>
                        <td>${p.code}</td>
                        <td>${p.name}</td>
                    </tr>`;
            });

            $("#productTableBody").html(rows);

            // Pagination buttons
            let pag = `
                <div class="d-flex justify-content-between mt-3">
                    <button class="btn btn-secondary" 
                        ${res.prev_page_url ? "" : "disabled"} 
                        onclick="loadProducts(${res.current_page - 1}, $('#productSearch').val())">Prev</button>

                    <button class="btn btn-secondary"
                        ${res.next_page_url ? "" : "disabled"}
                        onclick="loadProducts(${res.current_page + 1}, $('#productSearch').val())">Next</button>
                </div>
            `;

            $("#productTableBody").append(`<tr><td colspan="4">${pag}</td></tr>`);
        }
    });
}

// Open modal
$("#openProductPopup").click(function () {
    
    let branchId = document.getElementById('cwp_branch_id').value;

    if (!branchId) {
        Swal.fire("Select Branch", "Please select a branch first!", "warning");
        return false;
    }
    
    loadProducts();
    $("#productModal").modal("show");
});

// Search
$("#productSearch").keyup(function () {
    loadProducts(1, $(this).val());
});

// Select / Unselect
// $(document).on("change", ".productCheck", function () {
//     const id = $(this).data("id");

//     if ($(this).is(":checked")) {
//         if (!selectedProductIDs.includes(id)) {
//             selectedProductIDs.push(id);
//         }
//     } else {
//         selectedProductIDs = selectedProductIDs.filter(x => x !== id);
//     }
// });

$(document).on("change", ".productCheck", function () {
    const id = $(this).data("id");

    if (this.checked) {
        if (!selectedProductIDs.includes(id)) {
            selectedProductIDs.push(id);
        }
    } else {
        selectedProductIDs = selectedProductIDs.filter(x => x !== id);
    }
});

// Select All on Current Page Only
$("#selectAllproducts").change(function () {
    $(".productCheck").prop("checked", $(this).is(":checked")).trigger("change");
});

// Save Products

// $("#saveProductSelection").click(function () {
//     debugger;
    

//     $(".productCheck:checked").each(function () {
//         selectedProductIDs.push($(this).data("id"));
//     });

//     if (selectedProductIDs.length == 0) {
//         Swal.fire("Select Product", "Please select at least one product.", "warning");
//         // alert("Please select at least one product.");
//         return;
//     }

//     // Show IDs in input text
//     $("#cwp_product_name").val(selectedProductIDs.join(", "));

//     // Also store in hidden field
//     $("#cwp_product_id").val(selectedProductIDs.join(","));

//     $("#productModal").modal("hide");
    
//     // Remove validation errors
//     $("#cwp_product_name").removeClass("is-invalid");
//     $("#productError").addClass("d-none");
// });

$("#saveProductSelection").click(function () {

    if (selectedProductIDs.length === 0) {
        Swal.fire("Select Product", "Please select at least one product.", "warning");
        return;
    }

    $("#cwp_product_name").val(selectedProductIDs.join(", "));
    $("#cwp_product_id").val(selectedProductIDs.join(", "));

    $("#productModal").modal("hide");

    $("#cwp_product_name").removeClass("is-invalid");
    $("#productError").addClass("d-none");
});


function resetAllSelectors() {

    // Clear inputs
    $("#cwp_branch_name, #cwp_branch_id").val("");
    $("#cwp_customer_type_name, #cwp_customer_type_id").val("");
    $("#cwp_customer_name, #cwp_customer_id").val("");
    $("#cwp_product_name, #cwp_product_id").val("");

    // Clear selections
    selectedProductIDs = [];

    // Clear tables
    $("#finalGridTable tbody").html("");
    $("#finalGridSection").addClass("d-none");

    // Clear validation
    $(".form-control").removeClass("is-invalid");
    $("small.text-danger").addClass("d-none");
}


</script>

<script>
    
function validateSelectors() {

    let isValid = true;

    // Reset errors
    $(".form-control").removeClass("is-invalid");
    $("small.text-danger").addClass("d-none");

    // Branch
    if (!$("#cwp_branch_id").val()) {
        $("#cwp_branch_name").addClass("is-invalid");
        $("#branchError").removeClass("d-none");
        isValid = false;
    }

    // Customer Type
    if (!$("#cwp_customer_type_id").val()) {
        $("#cwp_customer_type_name").addClass("is-invalid");
        $("#customerTypeError").removeClass("d-none");
        isValid = false;
    }

    // Customer
    if (!$("#cwp_customer_id").val()) {
        $("#cwp_customer_name").addClass("is-invalid");
        $("#customerError").removeClass("d-none");
        isValid = false;
    }

    // Product
    if (!$("#cwp_product_id").val()) {
        $("#cwp_product_name").addClass("is-invalid");
        $("#productError").removeClass("d-none");
        isValid = false;
    }

    return isValid;
}


document.addEventListener("DOMContentLoaded", function () {

    // SUBMIT
    // $("#submitBtn").click(function () {
    //     debugger;
    //     if (!validateSelectors()) {
    //         alert("Please fill all required fields.");
    //         return;
    //     }
        
    //     let branchId = $("#cwp_branch_id").val();
    //     let branchName = $("#cwp_branch_name").val();
    //     let customerTypeId = $("#cwp_customer_type_id").val();
    //     let customerTypeName = $("#cwp_customer_type_name").val();
    
    //     // CLEAN CUSTOMER NAMES
    //     let customers = $("#cwp_customer_name").val()
    //                         .split(",")
    //                         .map(c => c.trim())
    //                         .join(", ");
                            
    //     let customerIDs = $("#cwp_customer_id").val().split(",");
    
    //     let productIDs = $("#cwp_product_id").val().split(",");
        
    //     $.ajax({
    //         url: "{{ route('admin.customer.customer-wise-price-change.get-products-details') }}",
    //         type: "GET",
    //         data: { ids: productIDs },
        
    //         success: function (res) {
        
    //             if (res.status !== "success") {
    //                 alert(res.message || "Error fetching product details.");
    //                 return;
    //             }
        
    //             res.products.forEach(p => {
        
    //                 let rowCount = $("#finalGridTable tbody tr").length + 1;
        
    //                 let row = `
    //                     <tr data-mrp="${p.mrp_price}"
    //                         data-cost="${p.purchase_price}"
    //                         data-sale="${p.unit_price}">
                            
    //                         <td>${rowCount}</td>
    //                         <td hidden>${branchId}</td>
    //                         <td>${branchName}</td>
    //                         <td hidden>${customerTypeId}</td>
    //                         <td>${customerTypeName}</td>
    //                         <td hidden>${customerIDs}</td>
    //                         <td>${customers}</td>
    //                         <td>${p.id}</td>
    //                         <td>${p.code}</td>
    //                         <td>${p.name}</td>
    //                         <td>${p.mrp_price}</td>
    //                         <td>${p.purchase_price}</td>
    //                         <td>${p.unit_price}</td>
                    
    //                         <td>
    //                             <input type="number"
    //                               class="form-control customer-sale-price"
    //                               inputmode="decimal"
    //                               autocomplete="off"
    //                               data-max-digits="6"
    //                               data-max-decimals="3"
    //                               value="0">
    //                         </td>
                    
    //                         <td>
    //                             <label class="switch">
    //                                 <input type="checkbox" checked>
    //                                 <span class="slider"></span>
    //                             </label>
    //                         </td>
    //                     </tr>
    //                 `;

        
    //                 $("#finalGridTable tbody").append(row);
    //             });
        
    //             $("#finalGridSection").removeClass("d-none");
        
    //             alert("✔ Added to list!");
    //         },
        
    //         error: function(xhr){
    //             console.error(xhr);
    //             alert("❌ Server error loading product details.");
    //         }
    //     });

    //     alert("Form submitted successfully!");
    // });
    
    if (COUNTRY !== "IN") {
        // Hide the header (MRP column)
        $("#finalGridTable thead th:nth-child(11)").hide();

        // Hide all MRP column cells
        $("#finalGridTable tbody td:nth-child(11)").hide();
    }
    
    $("#submitBtn").click(function () {
        debugger;
    
        /* ---------------------------------------------------------
           1) Validate selectors
        --------------------------------------------------------- */
        if (!validateSelectors()) {
            Swal.fire("Missing Data", "Please fill all required fields.", "error");
            return;
        }
    
        /* ---------------------------------------------------------
           2) If grid already has rows → Ask confirmation
        --------------------------------------------------------- */
        if ($("#finalGridTable tbody tr").length > 0) {
    
            Swal.fire({
                title: "Replace Existing Grid?",
                text: "You already added products. Do you want to clear the grid and load new products?",
                icon: "warning",
                showCancelButton: true,
                confirmButtonText: "Yes, Replace",
                cancelButtonText: "No"
            }).then(res => {
                if (res.value) {
                    $("#finalGridTable tbody").html("");     // Clear old grid
                    $("#finalGridSection").addClass("d-none");
                    loadProductGrid();                       // Load new grid
                }
            });
    
            return;
        }
    
        // Fresh load
        loadProductGrid();
    });

    // RESET
    $("#resetBtn").click(function () {
        $("#cwp_branch_name").val("");
        $("#cwp_branch_id").val("");
        $("#cwp_customer_type_name").val("");
        $("#cwp_customer_type_id").val("");
        $("#cwp_customer_name").val("");
        $("#cwp_customer_id").val("");
        $("#cwp_product_name").val("");
        $("#cwp_product_id").val("");

        $("#selectedCustomerSection").addClass("d-none");
        $("#selectedCustomerTable tbody").html("");
        Swal.fire("Form Cleared", "Form reset!", "warning");
        // alert("Form reset!");
    });

    // CANCEL
    $("#cancelBtn").click(function () {
        if (confirm("Are you sure you want to cancel?")) {
            window.location.reload();
        }
    });

});






// =============== GLOBAL ===============
const COUNTRY = "{{ $country_code }}";   // "IN" or "SA" or "AE"

/* ============================================================
   FUNCTION: Load Product Grid
============================================================ */
function loadProductGrid() {

    showLoader(); // START LOADER

    let branchId         = $("#cwp_branch_id").val();
    let branchName       = $("#cwp_branch_name").val();
    let customerTypeId   = $("#cwp_customer_type_id").val();
    let customerTypeName = $("#cwp_customer_type_name").val();

    let customers = $("#cwp_customer_name").val()
                        .split(",")
                        .map(c => c.trim())
                        .join(", ");

    let customerIDs = $("#cwp_customer_id").val().split(",");
    let productIDs  = $("#cwp_product_id").val().split(",");


    /* ---------------------------------------------------------
       AJAX CALL — GET PRODUCT DETAILS
    --------------------------------------------------------- */
    $.ajax({
        url: "{{ route('admin.customer.customer-wise-price-change.get-products-details') }}",
        type: "GET",
        data: { ids: productIDs },

        success: function (res) {

            hideLoader(); // STOP LOADER

            if (res.status !== "success") {
                Swal.fire("Error", res.message || "Error fetching product details.", "error");
                return;
            }

            res.products.forEach(p => {

                let rowCount = $("#finalGridTable tbody tr").length + 1;

                let row = `
                    <tr data-mrp="${p.mrp_price}"
                        data-cost="${p.purchase_price}"
                        data-sale="${p.unit_price}">
                        
                        <td>${rowCount}</td>
                        <td hidden>${branchId}</td>
                        <td>${branchName}</td>
                        <td hidden>${customerTypeId}</td>
                        <td>${customerTypeName}</td>
                        <td hidden>${customerIDs}</td>
                        <td>${customers}</td>
                        <td>${p.id}</td>
                        <td>${p.code}</td>
                        <td>${p.name}</td>
                        <td>${p.mrp_price}</td>
                        <td>${p.purchase_price}</td>
                        <td>${p.unit_price}</td>
                
                        <td>
                            <input type="number"
                                class="form-control customer-sale-price"
                                inputmode="decimal"
                                autocomplete="off"
                                data-max-digits="6"
                                data-max-decimals="3"
                                value="0">
                        </td>
                
                        <td>
                            <label class="switch">
                                <input type="checkbox" checked>
                                <span class="slider"></span>
                            </label>
                        </td>
                    </tr>
                `;

                $("#finalGridTable tbody").append(row);
                if (COUNTRY !== "IN") {
                    $("#finalGridTable td:nth-child(11)").hide();
                }
            });


            // /* ------------------------------------------------------
            //   CLEAR THE SELECTORS AFTER ROWS ADDED
            // ------------------------------------------------------ */
            // $("#cwp_branch_name").val("");
            // $("#cwp_branch_id").val("");
            // $("#cwp_customer_type_name").val("");
            // $("#cwp_customer_type_id").val("");
            // $("#cwp_customer_name").val("");
            // $("#cwp_customer_id").val("");
            // $("#cwp_product_name").val("");
            // $("#cwp_product_id").val("");

            // $("#selectedCustomerSection").addClass("d-none");
            // $("#selectedCustomerTable tbody").html("");

            $("#finalGridSection").removeClass("d-none");

            Swal.fire("Success", "✔ Products added to grid!", "success");
        },

        error: function (xhr) {
            hideLoader();
            console.error(xhr);
            Swal.fire("Error", "Server error loading product details.", "error");
        }
    });
}

// Helper: clean number format live
function sanitizePrice(raw, maxDigits, maxDecimals) {
    if (!raw) return "";
    raw = raw.replace(/[^\d.]/g, ""); // keep only digits and dot

    // Remove multiple dots
    const firstDot = raw.indexOf(".");
    if (firstDot !== -1) {
        raw = raw.substring(0, firstDot + 1) + raw.substring(firstDot + 1).replace(/\./g, "");
    }

    let [intPart, decPart = ""] = raw.split(".");

    // Remove leading zeros unless number is 0
    intPart = intPart.replace(/^0+(?=\d)/, "");

    // Enforce integer length
    if (intPart.length > maxDigits) intPart = intPart.substring(0, maxDigits);

    // Enforce decimal length
    if (decPart.length > maxDecimals) decPart = decPart.substring(0, maxDecimals);

    return decPart ? `${intPart}.${decPart}` : intPart;
}

// Clamp a number between min and max
function clamp(n, min, max) {
    if (isNaN(n)) return min;
    if (max !== null && n > max) return max;
    if (min !== null && n < min) return min;
    return n;
}

// Show common error message
function showPriceError(msg) {
    if (!msg) {
        $("#priceErrorBox").addClass("d-none").html("");
    } else {
        $("#priceErrorBox").removeClass("d-none").html(msg);
    }
}

// =============== REAL-TIME INPUT VALIDATION ===============
$(document).on("input", ".customer-sale-price", function () {
    const $inp = $(this);
    const maxDigits = +$inp.data("max-digits") || 6;
    const maxDecimals = +$inp.data("max-decimals") || 3;

    // Sanitize as user types
    const val = sanitizePrice($inp.val(), maxDigits, maxDecimals);
    if (val !== $inp.val()) $inp.val(val);

    // Clear red border while typing
    $inp.removeClass("is-invalid");
    showPriceError(null);
});

// =============== FINAL VALIDATION ON BLUR ===============
// $(document).on("blur", ".customer-sale-price", function () {
//     const $inp = $(this);
//     const $row = $inp.closest("tr");

//     const maxDigits = +$inp.data("max-digits") || 6;
//     const maxDecimals = +$inp.data("max-decimals") || 3;

//     let value = sanitizePrice($inp.val(), maxDigits, maxDecimals);
//     if (!value) value = "0";

//     let price = parseFloat(value);

//     // Get row values
//     const MRP  = parseFloat($row.data("mrp")) || 0;
//     const COST = parseFloat($row.data("cost")) || 0;

//     let error = null;

//     // ----- COUNTRY RULES -----
//     if (COUNTRY === "IN") {
//         if (price > MRP) {
//             error = "Customer Sale Price cannot exceed MRP.";
//         }
//         if (price < COST) {
//             error = "Customer Sale Price cannot be less than Cost Price.";
//         }
//     } else {
//         if (price < COST) {
//             error = "Customer Sale Price cannot be less than Cost Price.";
//         }
//     }

//     if (error) {
//         // Invalid
//         $inp.addClass("is-invalid");
//         showPriceError(error);

//         // Clamp price automatically
//         price = clamp(price, COST, COUNTRY === "IN" ? MRP : null);
//     } else {
//         // Valid
//         $inp.removeClass("is-invalid");
//         showPriceError(null);
//     }

//     // Final formatting
//     $inp.val(Number(price).toFixed(maxDecimals).replace(/\.?0+$/, ""));
// });

$(document).on("blur", ".customer-sale-price", function () {
    const $inp = $(this);
    const $row = $inp.closest("tr");

    const maxDigits = +$inp.data("max-digits") || 6;
    const maxDecimals = +$inp.data("max-decimals") || 3;

    let value = sanitizePrice($inp.val(), maxDigits, maxDecimals);
    if (!value || value === ".") value = "0";

    let price = parseFloat(value);

    const MRP  = parseFloat($row.data("mrp"))  || 0;
    const COST = parseFloat($row.data("cost")) || 0;

    let errorMessage = null;

    // -------- COUNTRY RULES --------
    if (COUNTRY === "IN") {
        if (price > MRP) {
            errorMessage = `Customer Sale Price cannot exceed MRP (${MRP}).`;
        }
        if (price < COST) {
            errorMessage = `Customer Sale Price cannot be less than Cost Price (${COST}).`;
        }
    } else {
        if (price < COST) {
            errorMessage = `Customer Sale Price cannot be less than Cost Price (${COST}).`;
        }
    }

    if (errorMessage) {
        // ❌ Mark field invalid
        $inp.addClass("is-invalid");

        // ❌ SweetAlert error message
        Swal.fire({
            icon: "error",
            title: "Invalid Price",
            text: errorMessage,
            confirmButtonColor: "#d33",
            confirmButtonText: "OK"
        }).then(() => {
            // Return focus to input field
            $inp.focus();
        });

        // Auto-correct price to valid range (clamp)
        price = clamp(price, COST, COUNTRY === "IN" ? MRP : null);
    } else {
        // Valid
        $inp.removeClass("is-invalid");
    }

    // Final format: up to 3 decimals, removing trailing zeros
    $inp.val(Number(price).toFixed(maxDecimals).replace(/\.?0+$/, ""));
});





</script>
<script>
    //SAve GRID LOGIC
document.addEventListener("DOMContentLoaded", function () {

    /* ------------------------------
       SAVE BUTTON
    ------------------------------- */
    $("#gridSubmitBtn").click(function () {
        debugger;
        showLoader(); // 🔵 START LOADER
        /* ----------------------------------
           1) VALIDATE SELECTORS
        ---------------------------------- */
        if (!validateSelectors()) {
            hideLoader();
            Swal.fire("Missing Data", "Please fill all required selectors.", "error");
            return;
        }
    
        /* ----------------------------------
           2) VALIDATE PRICE FIELDS (Improved)
        ---------------------------------- */
        let invalid = false;
    
        $(".customer-sale-price").each(function () {
    
            let raw = $(this).val().trim();
            let num = parseFloat(raw);
    
            // Empty OR not numeric
            if (raw === "" || isNaN(num)) {
                $(this).addClass("is-invalid");
                invalid = true;
                return;
            }
    
            // Zero or negative not allowed
            if (num <= 0) {
                $(this).addClass("is-invalid");
                invalid = true;
                return;
            }
    
            // Format rule: max 6 digits + max 3 decimals
            let regex = /^\d{1,6}(\.\d{1,3})?$/;
            if (!regex.test(raw)) {
                $(this).addClass("is-invalid");
                invalid = true;
                return;
            }
    
            $(this).removeClass("is-invalid");
        });
    
        if (invalid) {
            hideLoader();
            Swal.fire("Invalid Price", "Customer Sale Price cannot be empty, zero, non-numeric or invalid format.", "error");
            return;
        }
    
        /* ----------------------------------
           3) BUILD PAYLOAD FOR BACKEND
        ---------------------------------- */
        let payload = {
            branch_id: $("#cwp_branch_id").val(),
            customer_type_id: $("#cwp_customer_type_id").val(),
            customers: $("#cwp_customer_id").val().split(","),
            products: []
        };
    
        // Collect grid rows
        $("#finalGridTable tbody tr").each(function () {
            payload.products.push({
                product_id: $(this).find("td:eq(7)").text(),
                mrp_price: $(this).data("mrp"),
                cost_price: $(this).data("cost"),
                sale_price: $(this).data("sale"),
                customer_sale_price: $(this).find(".customer-sale-price").val(),
                is_active: $(this).find("input[type='checkbox']").is(":checked") ? 1 : 0
            });
        });
    
        /* ----------------------------------
           4) CONFIRM SAVE
        ---------------------------------- */
        Swal.fire({
            title: "Confirm Save?",
            text: "Do you want to save this customer-wise price list?",
            type: "question",
            showCancelButton: true,
            confirmButtonColor: "#0d6efd",
            confirmButtonText: "Yes, Save"
        }).then(result => {
    
            if (!result.value) {
                hideLoader();
                return;
            }

            /* ----------------------------------
               5) CALL BACKEND API
            ---------------------------------- */
            
            // Ensure CSRF token is available (Laravel standard)
            $.ajaxSetup({
                headers: {
                    "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content")
                }
            });
            
            $.ajax({
                url: "{{ route('admin.customer.customer-wise-price-change.save') }}",
                type: "POST",
                data: payload,
            
                success: function (res) {
                    hideLoader();
                    if (res.status === "success") {
                        Swal.fire({
                            title: "Saved!",
                            text: res.message,
                            icon: "success"
                        });
                        
                        $("#cwp_branch_name, #cwp_branch_id").val("");
                        $("#cwp_customer_type_name, #cwp_customer_type_id").val("");
                        $("#cwp_customer_name, #cwp_customer_id").val("");
                        $("#cwp_product_name, #cwp_product_id").val("");
                        
                        selectedProductIDs = [];
                        // Reset grid
                        $("#finalGridSection").addClass("d-none");
                        $("#finalGridTable tbody").html("");
            
                        // (Optional) Clear selectors also
                        // clearSelectors();
                    }
                    else {
                        hideLoader();
                        Swal.fire("Error", res.message || "Unable to save data.", "error");
                    }
                },
            
                error: function (xhr) {
                    hideLoader();
                    let msg = "Server error saving data.";
            
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        msg = xhr.responseJSON.message;
                    }
            
                    Swal.fire("Error", msg, "error");
                    console.error("SAVE API ERROR:", xhr);
                }
            });

    
        });
    });



    /* ------------------------------
       RESET BUTTON
    ------------------------------- */
    $("#gridResetBtn").click(function () {
        Swal.fire({
            title: "Reset Form?",
            text: "All selections and grid data will be cleared.",
            icon: "warning",
            showCancelButton: true,
            confirmButtonText: "Yes, Reset"
        }).then(r => {
            if (r.value) {
                showLoader();
                $("#cwp_branch_name, #cwp_branch_id").val("");
                $("#cwp_customer_type_name, #cwp_customer_type_id").val("");
                $("#cwp_customer_name, #cwp_customer_id").val("");
                $("#cwp_product_name, #cwp_product_id").val("");

                $("#finalGridTable tbody").html("");
                $("#finalGridSection").addClass("d-none");
                Swal.fire("Reset!", "The form is cleared.", "success");
                
                setTimeout(() => location.reload(), 300);
                
            }
        });
    });


    /* ------------------------------
       CANCEL BUTTON
    ------------------------------- */
    $("#gridCancelBtn").click(function () {
        Swal.fire({
            title: "Cancel?",
            text: "All unsaved data will be lost.",
            icon: "warning",
            showCancelButton: true,
            confirmButtonText: "Yes, Cancel"
        }).then(r => {
            if (r.value) {
                showLoader();
                setTimeout(() => location.reload(), 300);
            }
        });
    });


    /* ------------------------------
       BACK BUTTON
    ------------------------------- */
    $("#gridBackBtn").click(function (e) {
        e.preventDefault();

        Swal.fire({
            title: "Go Back?",
            text: "Unsaved changes will be lost.",
            icon: "warning",
            showCancelButton: true,
            confirmButtonText: "Yes, Go Back"
        }).then(r => {
            if (r.value) {
                showLoader();
                setTimeout(() => history.back(), 300);
            }
        });
    });
});
</script>
@endpush
