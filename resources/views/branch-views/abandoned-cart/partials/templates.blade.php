<div class="card-body">
   <!-- Filter Row -->
    <form method="POST" action="{{ route('branch.abandoned-cart.templates.link-Template') }}" id="applyTemplateForm">
    @csrf
    <div class="row mb-3">
        <div class="col-md-6 d-flex">
            <select class="form-control me-2" id="ruleType" name="template_name">
                <option value="">Select Type</option>
                <option value="Template1">Template 1</option>
                <option value="Template2">Template 2</option>
            </select>
            <input type="hidden" name="coupon_id" id="selectedCouponId" />
            <button type="submit" class="btn btn-primary" id="applyButton">Apply</button>
        </div>
        <div class="col-md-6 text-end">
            <button class="btn btn-primary" type="button" onclick="openModal()">Add Coupon Linking</button>
        </div>
    </div>
    <!-- Table -->
    <div class="table-responsive">
        <table class="table table-bordered table-striped align-middle">
            <thead>
                <tr>
                    <th></th>
                    <th>Template Name</th>
                    <th>Coupon Code</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($template_data as $template)
                <tr>
                    <td>
                        <input type="checkbox" value="{{ $template->id }}" class="coupon-checkbox" />
                    </td>
                    <td>{{ $template->template_name ?? '-' }}</td>
                    <td>{{ $template->code ?? '-' }}</td>
                    <td class="d-flex gap-3">
                        <a href="{{ route('branch.abandoned-cart.templates.edit', $template->code) }}" class="text-decoration-none text-primary">
                            <i class="fa fa-pencil-alt"></i>
                        </a>
                        <a href="{{ route('branch.abandoned-cart.templates.delete', $template->code) }}" class="text-decoration-none text-danger" onclick="return confirm('Are you sure you want to delete this coupon?')">
                            <i class="fa fa-trash"></i>
                        </a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="4" class="text-center">No coupons found</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</form>
</div>

<!-- Modal -->
<div id="couponModal" class="modal">
   <div class="modal-content p-3">
      <div class="modal-header border-0 pt-4 pb-2 justify-content-center position-relative">
         <h2 class="modal-title fw-bold">Add Coupon Code</h2>
         <button type="button" class="close position-absolute end-0 top-0 mt-3 me-3"
            style="top: 16px; right: 16px;" onclick="closeModal()">
            <i class="tio-clear"></i>
         </button>
      </div>

      <!-- Coupon Form -->
      <form id="couponForm" method="POST" action="{{ route('branch.abandoned-cart.templates.coupon-save') }}">
         @csrf

         <!-- Coupon Code Options -->
         <div class="form-group d-flex gap-4 mb-3">
            <label>
              <input type="radio" name="option" value="dynamic" checked onchange="toggleCouponSection()"> 
              Generate Dynamic Coupon
            </label>
            <label>
              <input type="radio" name="option" value="manual" onchange="toggleCouponSection()"> 
              Select from Coupons
            </label>
         </div>
         
         <!-- Dynamic Fields -->
         <div id="dynamicFields">
            <div class="form-group mb-3 col-md-6">
               <label class="form-label">Coupon Code Prefix</label>
               <input type="text" name="prefix" class="form-control" placeholder="Enter Prefix">
            </div>
            <div class="form-group mb-3 col-md-6">
               <label class="form-label">Coupon Discount Type</label>
               <select class="form-control" name="discount_type">
                  <option value="">Select Type</option>
                  <option value="fixed">Fixed Price</option>
                  <option value="percent">Percentage</option>
               </select>
            </div>
            <div class="form-group mb-3 col-md-6">
               <label class="form-label">Coupon Discount Amount</label>
               <input type="text" name="discount" class="form-control" placeholder="Enter discount amount">
            </div>
         </div>
        
         <!-- Manual Fields -->
         <div id="manualFields" style="display:none;">
            <div class="form-group mb-3 col-md-6">
               <label class="form-label">Select Coupon</label>
               <select class="form-control" id="couponDropdown" name="coupon_id">
                  <option value="">Select Coupon</option>
                  @foreach($coupons as $c)
                     <option value="{{ $c->id }}" 
                             data-discount="{{ $c->discount }}" 
                             data-type="{{ $c->discount_type }}">
                        {{ $c->code }} - {{ $c->title }}
                     </option>
                  @endforeach
               </select>
            </div>
            <div class="form-group mb-3 col-md-6">
               <label class="form-label">Coupon Discount Type</label>
               <input type="text" id="manualDiscountType" class="form-control" readonly>
            </div>
            <div class="form-group mb-3 col-md-6">
               <label class="form-label">Coupon Discount Amount</label>
               <input type="text" id="manualDiscountAmount" class="form-control" readonly>
            </div>
         </div>

         <!-- Filter Section -->
         <h6 class="fw-bold">Filter</h6>
         <div id="filterContainer"></div>
         <button type="button" class="btn btn-outline-primary mb-3" onclick="addFilterRow()">
            <i class="fa fa-plus"></i> Add Filter
         </button>

         <!-- Associate Section -->
        <h6 class="fw-bold">Associate the Dynamic Coupon to</h6>
        
        
        <div class="row mb-3">
            <div class="col-md-6 d-flex justify-content-between align-items-center">
                <label class="form-label">Customer’s Email ID</label>
                <label class="switcher mb-0">
                    <input type="checkbox" class="switcher_input" id="associateEmailCheckbox" name="associate_email" value="1">
                    <span class="switcher_control"></span>
                </label>
            </div>
            
            <div class="col-md-6 justify-content-between align-items-center" id="customerEmailField" style="display:none;">
                <div class="d-flex gap-2">
                    <input type="email" name="customer_email" id="customerEmailInput" 
                           class="form-control" placeholder="Enter email">
                </div>
            </div>
        </div>
        
       
         <!-- Expiry -->
         <div class="form-group mb-3 col-md-6">
            <label class="form-label">Coupon Expiry After</label>
            <div class="d-flex align-items-center gap-2">
               <input type="number" class="form-control" name="expiry_days" value="30">
               <span>Day(s)</span>
            </div>
         </div>

         <!-- Send Email Template -->
         <div class="form-group mb-3">
            <label class="form-label">Send Test Email Template</label>
            <div class="d-flex gap-2">
               <input type="email" name="test_email" class="form-control" placeholder="Enter email">
               <button type="button" class="btn btn-primary">Send Mail</button>
            </div>
         </div>

         <!-- Save Button -->
         <button type="submit" class="btn btn-primary">Save</button>
      </form>
   </div>
</div>

<!-- Font Awesome -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">

<style>
.modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0;
  width: 100%; height: 100%; background: rgba(0,0,0,0.6); }
.modal-content { background: #fff; margin: 5% auto; padding: 20px;
  border-radius: 8px; width: 60%; max-width: 800px;
  max-height: 80vh; overflow-y: auto; }
.close { float: right; font-size: 22px; cursor: pointer; }
.form-group { margin-bottom: 15px; }
.filter-row { display: flex; gap: 10px; margin: 15px 0; border: 1px solid #ddd;
  padding: 15px; border-radius: 6px; }
.filter-row div { flex: 1; }
</style>

<script>

function openModal() {
   document.getElementById("couponModal").style.display = "block";
   fillManualFieldsFromDropdown();
}

function closeModal() {
   document.getElementById("couponModal").style.display = "none";
}

function toggleCouponSection() {
   let selected = document.querySelector('input[name="option"]:checked').value;
   document.getElementById("dynamicFields").style.display = selected === "dynamic" ? "block" : "none";
   document.getElementById("manualFields").style.display = selected === "manual" ? "block" : "none";

   if (selected === "manual") {
      fillManualFieldsFromDropdown();
   }
}

let filterIndex = 0;
function addFilterRow() {
   const container = document.getElementById("filterContainer");
   const row = document.createElement("div");
   row.classList.add("row", "align-items-end", "filter-row");

   row.innerHTML = `
      <div class="form-group col-md-4">
         <label class="form-label">Based On</label>
         <select class="form-control" name="filters[${filterIndex}][based_on]">
            <option value="product">Product Id</option>
            <option value="category">Category Id</option>
         </select>
      </div>
      <div class="form-group col-md-4">
         <label class="form-label">Applicable Equation</label>
         <select class="form-control" name="filters[${filterIndex}][equation]">
            <option value="include">Include</option>
            <option value="exclude">Exclude</option>
         </select>
      </div>
      <div class="form-group col-md-4 d-flex">
         <input type="text" class="form-control me-2" name="filters[${filterIndex}][ids]" placeholder="Enter IDs (comma separated)">
         <button type="button" class="btn btn-outline-danger" onclick="removeFilterRow(this)">
            <i class="fa fa-trash"></i>
         </button>
      </div>
   `;
   container.appendChild(row);
   filterIndex++;
}

function removeFilterRow(button) {
   button.closest(".filter-row").remove();
}

function fillManualFieldsFromDropdown() {
   const dd = document.getElementById("couponDropdown");
   const typeEl = document.getElementById("manualDiscountType");
   const amtEl  = document.getElementById("manualDiscountAmount");

   if (!dd || !typeEl || !amtEl) return;

   const opt = dd.options[dd.selectedIndex];
   if (opt && opt.value) {
      typeEl.value = opt.getAttribute('data-type') || '';
      amtEl.value  = opt.getAttribute('data-discount') || '';
   } else {
      typeEl.value = '';
      amtEl.value = '';
   }
}

document.addEventListener("DOMContentLoaded", () => {
   addFilterRow();
   toggleCouponSection();

    document.querySelectorAll(".coupon-checkbox").forEach(cb => {
       cb.addEventListener("change", function() {
          if (this.checked) {
             document.querySelectorAll(".coupon-checkbox").forEach(other => {
                if (other !== this) other.checked = false;
             });
             document.getElementById('selectedCouponId').value = this.value; 
          }
       });
    });

   document.querySelectorAll('input[name="option"]').forEach(radio => {
      radio.addEventListener("change", () => {
         toggleCouponSection();
         if (radio.value === "manual" && radio.checked) {
            fillManualFieldsFromDropdown();
         }
      });
   });

   const dropdown = document.getElementById("couponDropdown");
   if (dropdown) {
      dropdown.addEventListener("change", fillManualFieldsFromDropdown);
      dropdown.addEventListener("input", fillManualFieldsFromDropdown);
      dropdown.addEventListener("keyup", fillManualFieldsFromDropdown);
   }

   // Apply Template form check
   const applyForm = document.getElementById('applyTemplateForm');
   if (applyForm) {
      applyForm.addEventListener('submit', function(e) {
         let checked = document.querySelector('.coupon-checkbox:checked');
         if (!checked) {
            e.preventDefault();
            alert('Please select a coupon to apply the template.');
            return false;
         }
         document.getElementById('selectedCouponId').value = checked.value;
      });
   }

   const checkbox   = document.getElementById("associateEmailCheckbox");
   const emailField = document.getElementById("customerEmailField");
   const emailInput = document.getElementById("customerEmailInput");
   
   if (checkbox && emailField && emailInput) {
       debugger;
       toggleEmailField(checkbox.checked); // init state
       checkbox.addEventListener("change", function () {
           toggleEmailField(this.checked);
       });
   }

   function toggleEmailField(show) {
       debugger;
       if (show) {
           debugger;
           emailField.style.display = "block";   
           emailInput.required = true;
       } else {
           debugger;
           emailField.style.display = "none";    
           emailInput.required = false;
           emailInput.value = "";                
       }
   }
});
</script>
