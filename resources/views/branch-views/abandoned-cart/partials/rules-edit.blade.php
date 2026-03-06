 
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
        <!-- Add New Rule Button -->
        <a href="#" id="openAddRuleModal" class="btn btn-primary btn-sm" style="padding: 12px 26px;"
           data-toggle="modal" data-target="#addRuleModal">
           Add New Rule
        </a>

     </div>

    <div class="alert alert-warning py-2" style="font-size: 14px;">
        Turning Off / Deleting Any Rule will Disable the Associated Email Triggers.
    </div>


    <div class="email-rules-wrapper">
    
    @foreach($rules as $rule)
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

                <!-- Edit Icon -->
               <a class="text-primary mx-2" href="{{ route('branch.abandoned-cart.rules.edit', $rule->id) }}">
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
<div class="modal fade" id="addRuleModal" tabindex="-1" aria-labelledby="addRuleModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content p-3">
      <div class="modal-header border-0 pt-4 pb-2 justify-content-center position-relative">
        <h5 class="modal-title fw-bold" id="addRuleModalLabel">Add New Rule</h5>
        <button type="button" class="close position-absolute end-0 top-0 mt-3 me-3" style="top: 16px; right: 16px;" data-dismiss="modal" aria-label="Close">
          <i class="tio-clear"></i>
        </button>
      </div>

      <div class="modal-body pt-2">
        <form class="__shop-apply" action="{{ route('branch.abandoned-cart.rules.save') }}" id="form-id" method="post">
          @csrf

          <div class="row mb-3">
            <div class="col-md-4">
              <label for="ruleName" class="form-label">Rule name</label>
              <input type="text" class="form-control" id="ruleName" name="rule_name" placeholder="Enter rule name">
            </div>

            <div class="col-md-4">
              <label for="ruleType" class="form-label">Type</label>
              <select class="form-control" id="ruleType" name="rule_type">
                <option value="and">And</option>
                <option value="or">Or</option>
              </select>
            </div>
          </div>

           <!--Filter Group 1 -->
          <div class="mb-3 filter-group">
            <label class="form-label">Filters</label>
            <div class="d-flex flex-wrap align-items-center gap-2 border rounded px-3 py-3">
              <select class="form-control me-2 filter-type" name="filters[0][type]" style="width: 200px;">
                <option selected>None</option>
                <option>No of Items</option>
                <option>User Role</option>
                <option>Total Amount</option>
                <option>Product Id</option>
                <option>Product Category</option>
              </select>

              <select class="form-control me-2" name="filters[0][condition]" style="width: 200px;">
                <option>Greater Than</option>
                <option>Less Than</option>
                <option>Equal To</option>
                <option>Less Than & Equal To</option>
                <option>Greater than & Equal to</option>
              </select>

              <div class="input-wrapper">
                <input type="text" class="form-control me-2" name="filters[0][value]" placeholder="Value" style="width: 150px;" />
              </div>
            </div>
          </div>

           <!--Filter Group 2 -->
          <div class="mb-3 filter-group">
            <div class="d-flex flex-wrap align-items-center gap-2 border rounded px-3 py-3">
              <select class="form-control me-2 filter-type" name="filters[1][type]" style="width: 200px;">
                <option selected>None</option>
                <option>No of Items</option>
                <option>User Role</option>
                <option>Total Amount</option>
                <option>Product Id</option>
                <option>Product Category</option>
              </select>

              <select class="form-control me-2" name="filters[1][condition]" style="width: 200px;">
                <option>Greater Than</option>
                <option>Less Than</option>
                <option>Equal To</option>
                <option>Less Than & Equal To</option>
                <option>Greater than & Equal to</option>
              </select>

              <div class="input-wrapper">
                <input type="text" class="form-control me-2" name="filters[1][value]" placeholder="Value" style="width: 150px;" />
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

 



<!--@if(isset($rule))-->
<!--<script>-->
<!--  $(document).ready(function () {-->
<!--    $('#addRuleModal').modal('show');-->

    // Pre-fill form with existing rule data
<!--    $('#ruleName').val(@json($rule->name));-->
<!--    $('#ruleType').val(@json($rule->type));-->

<!--    @foreach($rule->conditions as $index => $condition)-->
<!--      $('.filter-type').eq({{ $index }}).val(@json($condition->field)).trigger('change');-->
<!--      $('[name="filters[{{ $index }}][condition]"]').val(@json($condition->operator));-->

<!--      setTimeout(() => {-->
<!--        $('[name="filters[{{ $index }}][value]"]').val(@json($condition->value));-->
      }, 300); // delay to wait for dynamic field replacement
<!--    @endforeach-->

    // Change submit button label to 'Update Rule'
<!--    $('.modal-title').text('Edit Rule');-->
<!--    $('form#form-id').attr('action', "{{ route('branch.abandoned-cart.rules.update', $rule->id) }}");-->
<!--    $('form#form-id').append('@method("PUT")');-->
<!--    $('form#form-id button[type="submit"]').text('Update Rule');-->
<!--  });-->
<!--</script>-->
<!--@endif-->



<script>
    $(document).ready(function () {
    // Add New Rule button click
    $('#openAddRuleModal').on('click', function () {
        $('#addRuleModalLabel').text('Add New Rule');
        $('#ruleForm').attr('action', "{{ route('branch.abandoned-cart.rules.save') }}");
        $('#methodField').html('');
        $('#ruleForm')[0].reset();
        $('#ruleForm button[type="submit"]').text('Add Rule');
        $('#addRuleModal').modal('show');
    });

    // Edit button click
    $('.edit-rule-btn').on('click', function () {
        const id = $(this).data('id');
        const name = $(this).data('name');
        const type = $(this).data('type');
        const conditions = $(this).data('conditions');

        $('#addRuleModalLabel').text('Edit Rule');
        $('#ruleForm').attr('action', "/branch/abandoned-cart/rules/" + id);
        $('#methodField').html('@method("PUT")');
        $('#ruleName').val(name);
        $('#ruleType').val(type);

        // Fill conditions
        if (conditions && conditions.length) {
            conditions.forEach((cond, index) => {
                $(`.filter-type`).eq(index).val(cond.field).trigger('change');
                $(`[name="filters[${index}][condition]"]`).val(cond.operator);
                $(`[name="filters[${index}][value]"]`).val(cond.value);
            });
        }

        $('#ruleForm button[type="submit"]').text('Update Rule');
        $('#addRuleModal').modal('show');
    });

    // Clear form
    $('#clearRuleForm').on('click', function () {
        $('#ruleForm')[0].reset();
    });
});

</script>


<!-- Script Section -->
<script>
$(document).ready(function () {
  const roles = @json($AdminRoles);
  const products = @json($products);
  const categories = @json($categories);

  // Filter dynamic input change
  $(document).on('change', '.filter-type', function () {
    const selected = $(this).val();
    const $group = $(this).closest('.filter-group');
    const index = $('.filter-group').index($group); // gets the filter index (0, 1, etc.)
    const $wrapper = $group.find('.input-wrapper');
    let html = "";

    if (selected === 'No of Items') {
      html = `<input type="number" class="form-control me-2" name="filters[${index}][value]" placeholder="No. of items" style="width: 150px;" />`;
    } 
    else if (selected === 'Total Amount') {
      html = `<input type="number" class="form-control me-2" name="filters[${index}][value]" placeholder="Amount" style="width: 150px;" />`;
    } 
    else if (selected === 'User Role') {
      html = `<select class="form-control me-2" name="filters[${index}][value]" style="width: 150px;">
                <option selected disabled>Select Role</option>
                ${roles.map(r => `<option value="${r.id}">${r.name}</option>`).join("")}
              </select>`;
    } 
    else if (selected === 'Product Id') {
      html = `<select class="form-control me-2" name="filters[${index}][value]" style="width: 150px;">
                <option selected disabled>Select Product</option>
                ${products.map(p => `<option value="${p.id}">${p.name}</option>`).join("")}
              </select>`;
    } 
    else if (selected === 'Product Category') {
      html = `<select class="form-control me-2" name="filters[${index}][value]" style="width: 150px;">
                <option selected disabled>Select Category</option>
                ${categories.map(c => `<option value="${c.id}">${c.name}</option>`).join("")}
              </select>`;
    } 
    else {
      html = `<input type="text" class="form-control me-2" name="filters[${index}][value]" placeholder="Enter value" style="width: 150px;" />`;
    }

    $wrapper.html(html);
  });

  // Clear button functionality
  $('#clearRuleForm').on('click', function () {
    const form = $('#form-id')[0];
    if (form) {
      form.reset();
    }

    // Clear all dynamic inputs
    $('.input-wrapper').each(function (i) {
      $(this).html(`<input type="text" class="form-control me-2" name="filters[${i}][value]" placeholder="Value" style="width: 150px;" />`);
    });

    // Optionally reset all select filters to "None"
    $('.filter-type').each(function () {
      $(this).val('None').trigger('change');
    });
  });
});
</script>

