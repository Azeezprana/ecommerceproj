
<style>
    .email-rules-wrapper {
        max-height: 60vh; /* Adjust based on your screen */
        overflow-y: auto;
        padding-bottom: 20px;
    }

    .email-rules-container {
        padding-bottom: 80px; /* Prevent footer overlap */
    }
      .modal-title {
    font-weight: 600;
    font-size: 20px;
  }

  .form-label {
    font-weight: 500;
  }

  .form-select,
  .form-control {
    border-radius: 6px;
  }

  .modal-content {
    border-radius: 10px;
  }

  .btn-outline-secondary {
    border-radius: 6px;
  }

</style>


<div class="email-rules-container">
    <h4 class="mb-4">Email Rules</h4>

    <div class="d-flex justify-content-between align-items-center mb-2">
        <p class="mb-0">Define rules for sending cart recovery emails.</p>
      
        <a href="javascript:void(0)" id="openAddRuleModal" class="btn btn-primary btn-sm" style="padding: 12px 26px;">
           Add New Rule
        </a>
    </div>

    <div class="alert alert-warning py-2" style="font-size: 14px;">
        Turning Off / Deleting Any Rule will Disable the Associated Email Triggers.
    </div>


    <div class="email-rules-wrapper">
    
    @foreach($rules as $rule)
    <!--<pre>{{ var_dump($rules->toArray()) }}</pre>-->
    <div class="card p-3 shadow-sm mb-3">
        <div class="d-flex justify-content-between align-items-center">
            <strong>{{ $rule->name ?? 'Unnamed Rule' }}</strong>
            <div class="d-flex align-items-center gap-2">
                <span class="mr-2">Status:</span>

                <!-- Form around the status checkbox -->
                <form method="POST" action="{{ route('branch.abandoned-cart.rules.update-status', $rule->id) }}" class="mb-0">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status" value="{{ $rule->status ? 0 : 1 }}">
                    <label class="switcher mb-0">
                        <input type="checkbox"
                               class="switcher_input"
                               onchange="this.form.submit()"
                               {{ $rule->status ? 'checked' : '' }}>
                        <span class="switcher_control"></span>
                    </label>
                </form>
                
               
               <a href="javascript:void(0)" class="text-primary mx-2 edit-rule-btn" 
                   data-id="{{ $rule->id }}" 
                   data-name="{{ $rule->name }}" 
                   data-type="{{ $rule->type }}"
                   data-conditions='@json($rule->conditions)'>
                    <i class="tio-edit"></i>
                </a>

                <!-- Delete Form (No AJAX) -->
                <form method="POST"
                      action="{{ route('branch.abandoned-cart.rules.destroy', $rule->id) }}"
                      onsubmit="return confirm('Are you sure you want to delete this rule?');"
                      class="mb-0">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn p-0 text-danger" style="border: none; background: transparent;">
                        <i class="tio-delete-outlined"></i>
                    </button>
                </form>
            </div>
        </div>
    </div>
@endforeach

      




        <!-- Additional rules/cards can go here -->
    </div>
</div>

<!-- Modal -->

<div class="modal" id="addRuleModal" tabindex="-1" aria-labelledby="addRuleModalLabel" aria-hidden="true" data-backdrop="static" data-keyboard="false">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content p-3">
      <div class="modal-header border-0 pt-4 pb-2 justify-content-center position-relative">
        <h5 class="modal-title fw-bold" id="addRuleModalLabel">Add New Rule</h5>
        <button type="button" class="close position-absolute end-0 top-0 mt-3 me-3" 
                style="top: 16px; right: 16px;" data-dismiss="modal" aria-label="Close">
          <i class="tio-clear"></i>
        </button>
      </div>

      <div class="modal-body pt-2">
        <form id="ruleForm" method="post" onsubmit="return add()">
          @csrf
          <div id="methodField"></div> <!-- For PUT method in edit -->

          <div class="row mb-3">
            <div class="col-md-4">
              <label class="form-label">Rule name</label>
              <input type="text" class="form-control" id="ruleName" name="rule_name" placeholder="Enter rule name">
            </div>

            <div class="col-md-4">
              <label class="form-label">Type</label>
              <select class="form-control" id="ruleType" name="rule_type">
              <!--  <option value="And">And</option>-->
              <!--  <option value="Or">Or</option>-->
               <option value="">Select Type</option>
                <option value="AND">AND</option>
                <option value="OR">OR</option>
                
              </select>
            </div>
          </div>

          <!-- Filter Group 1 -->
          <div class="mb-3 filter-group">
            <label class="form-label">Filters</label>
            <div class="d-flex flex-wrap align-items-center gap-2 border rounded px-3 py-3">
              <select class="form-control me-2 filter-type" id='filter' name="filters[0][type]" style="width: 200px;">
                <option value="" selected>None</option>
                <option value="No of Items" >No of Items</option>
                <option value="User Role" >User Role</option>
                <option value="Total Amount" >Total Amount</option>
                <option value="Product Id" >Product Id</option>
                <option value="Product Category" >Product Category</option>
              </select>

              <select class="form-control me-2" id="aa" name="filters[0][condition]" style="width: 200px;">
                <option>Greater Than</option>
                <option>Less Than</option>
                <option>Equal To</option>
                <option>Less Than & Equal To</option>
                <option>Greater than & Equal to</option>
              </select>

              <div class="input-wrapper">
                <input type="text" class="form-control me-2" name="filters[0][value]" id="value" placeholder="Value" style="width: 150px;" />
              </div>
            </div>
          </div>
          
          <!--Filter Group 2-->
          
          <div class="mb-3 filter-group">
            <div class="d-flex flex-wrap align-items-center gap-2 border rounded px-3 py-3">
              <select class="form-control me-2 filter-type" id="filter1" name="filters[1][type]" style="width: 200px;">
                <option value="" selected>None</option>
                <option value="No of Items" >No of Items</option>
                <option value="User Role" >User Role</option>
                <option value="Total Amount" >Total Amount</option>
                <option value="Product Id" >Product Id</option>
                <option value="Product Category" >Product Category</option>
              </select>

              <select class="form-control me-2" id="bbb" name="filters[1][condition]" style="width: 200px;">
                <option>Greater Than</option>
                <option>Less Than</option>
                <option>Equal To</option>
                <option>Less Than & Equal To</option>
                <option>Greater than & Equal to</option>
              </select>

              <div class="input-wrapper">
                <input type="text" class="form-control me-2" id="value1" name="filters[1][value]" placeholder="Value" style="width: 150px;" />
              </div>
            </div>
          </div>

          <div class="d-flex justify-content-end gap-2">
            <button type="submit" class="btn btn-primary">Add Rule</button>
            <button type="button" class="btn btn-secondary" id="clearRuleForm">Clear</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>



<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
$(function () {
  // ====== Helpers ======
  function validateForm() {
    const ruleName = $('#ruleName').val().trim();
    const ruleType = $('#ruleType').val().trim();

    if (!ruleName) {
      Swal.fire('Validation Error', 'Please enter Rule Name.', 'error');
      return false;
    }
    if (!ruleType) {
      Swal.fire('Validation Error', 'Please select Rule Type.', 'error');
      return false;
    }

    // Validate each filter-group strictly (Filter, Condition, Value required)
    let ok = true;

    $('.filter-group').each(function (i) {
      const idx = i; // 0-based
      const $g = $(this);

      const type = $g.find('.filter-type').val(); // filters[idx][type]
      const condition = $g.find(`[name="filters[${idx}][condition]"]`).val();
      const $valueField = $g.find(`[name="filters[${idx}][value]"]`);
      const value = ($valueField.val() || '').toString().trim();

      if (!type) {
        Swal.fire('Validation Error', `Please select Filter ${idx + 1}.`, 'error');
        ok = false; return false;
      }
      if (!condition) {
        Swal.fire('Validation Error', `Please select Condition for Filter ${idx + 1}.`, 'error');
        ok = false; return false;
      }
      if (!value) {
        Swal.fire('Validation Error', `Please enter Value for Filter ${idx + 1}.`, 'error');
        ok = false; return false;
      }

      // Type-based numeric enforcement
      if ((type === 'No of Items' || type === 'Total Amount') && isNaN(value)) {
        Swal.fire('Validation Error', `Value must be a number for Filter ${idx + 1}.`, 'error');
        ok = false; return false;
      }
    });

    return ok;
  }

  // ====== Submit handler (works for Add & Update) ======
  $('#ruleForm').on('submit', function (e) {
    if (!validateForm()) {
      e.preventDefault();
      return false;
    }
    // valid -> allow normal submit to the set action (Add or Update)
    return true;
  });

  // ====== Open Add modal ======
  $('#openAddRuleModal').on('click', function () {
    $('#addRuleModalLabel').text('Add New Rule');
    $('#ruleForm').attr('action', "{{ route('branch.abandoned-cart.rules.save') }}");
    $('#methodField').html('');
    $('#ruleForm')[0].reset();

    // reset dynamic value inputs to simple text inputs
    $('.input-wrapper').each(function (i) {
      $(this).html(
        `<input type="text" class="form-control me-2" name="filters[${i}][value]" placeholder="Value" style="width:150px;" />`
      );
    });

    $('#ruleForm button[type="submit"]').text('Add Rule');
    $('#addRuleModal').modal('show');
  });

  // ====== Open Edit modal ======
  $('.edit-rule-btn').on('click', function () {
    const id = $(this).data('id');
    const name = $(this).data('name');
    const type = $(this).data('type');
    const conditions = $(this).data('conditions') || [];

    $('#addRuleModalLabel').text('Edit Rule');
    $('#ruleForm').attr('action', `/branch/abandoned-cart/rules/${id}/update`);
    $('#methodField').html(''); // add a hidden _method=PUT here if your route needs it
    $('#ruleName').val(name || '');
    $('#ruleType').val((type || '').toString().toUpperCase());

    // Reset groups first
    $('#ruleForm .filter-group').each(function (i) {
      $(this).find('.filter-type').val('').trigger('change');
      // reset value to text input
      $(this).find('.input-wrapper').html(
        `<input type="text" class="form-control me-2" name="filters[${i}][value]" placeholder="Value" style="width:150px;" />`
      );
      $(this).find(`[name="filters[${i}][condition]"]`).val('');
    });

    // Fill conditions (field_name, operator, value)
    if (conditions.length) {
      conditions.forEach((cond, index) => {
        const field = cond.field_name || '';
        const op = cond.operator || '';
        const val = (cond.value ?? '').toString();

        // Set type -> triggers dynamic value control if needed
        $('.filter-type').eq(index).val(field).trigger('change');

        // After type change, set condition and value
        $(`[name="filters[${index}][condition]"]`).val(op);

        // Value element may be input or select depending on type
        const $valEl = $(`[name="filters[${index}][value]"]`);
        if ($valEl.is('select')) {
          $valEl.val(val);
        } else {
          $valEl.val(val);
        }
      });
    }

    $('#ruleForm button[type="submit"]').text('Update Rule');
    $('#addRuleModal').modal('show');
  });

  // ====== Dynamic value control (by type) ======
  const roles = @json($AdminRoles);
  const products = @json($products);
  const categories = @json($categories);

  $(document).on('change', '.filter-type', function () {
    const selected = $(this).val();
    const $group = $(this).closest('.filter-group');
    const index = $('.filter-group').index($group); // 0 or 1
    const $wrapper = $group.find('.input-wrapper');

    let html = '';
    if (selected === 'No of Items') {
      html = `<input type="number" class="form-control me-2" name="filters[${index}][value]" placeholder="No. of items" style="width:150px;" />`;
    } else if (selected === 'Total Amount') {
      html = `<input type="number" class="form-control me-2" name="filters[${index}][value]" placeholder="Amount" style="width:150px;" />`;
    } else if (selected === 'User Role') {
      html = `<select class="form-control me-2" name="filters[${index}][value]" style="width:150px;">
                <option value="" selected disabled>Select Role</option>
                ${roles.map(r => `<option value="${r.id}">${r.name}</option>`).join('')}
              </select>`;
    } else if (selected === 'Product Id') {
      html = `<select class="form-control me-2" name="filters[${index}][value]" style="width:150px;">
                <option value="" selected disabled>Select Product</option>
                ${products.map(p => `<option value="${p.id}">${p.name}</option>`).join('')}
              </select>`;
    } else if (selected === 'Product Category') {
      html = `<select class="form-control me-2" name="filters[${index}][value]" style="width:150px;">
                <option value="" selected disabled>Select Category</option>
                ${categories.map(c => `<option value="${c.id}">${c.name}</option>`).join('')}
              </select>`;
    } else {
      html = `<input type="text" class="form-control me-2" name="filters[${index}][value]" placeholder="Value" style="width:150px;" />`;
    }

    $wrapper.html(html);
  });

  // ====== Clear form ======
  $('#clearRuleForm').on('click', function () {
    $('#ruleForm')[0].reset();
    // reset dynamic inputs back to text
    $('.input-wrapper').each(function (i) {
      $(this).html(
        `<input type="text" class="form-control me-2" name="filters[${i}][value]" placeholder="Value" style="width:150px;" />`
      );
    });
    // reset filters to blank (not "None") to force proper validation
    $('.filter-type').val('').trigger('change');
    // reset conditions to blank option
    $('[name="filters[0][condition]"], [name="filters[1][condition]"]').val('');
  });
});
</script>


