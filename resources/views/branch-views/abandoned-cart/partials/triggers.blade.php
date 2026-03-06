<div class="card-body">
  <p class="text-muted small mb-3">
    Set the triggers to send abandoned cart email.
  </p>

  <!-- Add Trigger Button -->
  <div class="mb-2 text-end">
    <button class="btn btn-success btn-sm" onclick="addTriggerRow()">
      <i class="fa fa-plus"></i> Add Trigger
    </button>
  </div>

  <div class="table-responsive">
    <table class="table table-bordered align-middle text-center">
      <thead class="table-light">
        <tr>
          <th>Trigger Name</th>
          <th>Template Name</th>
          <th>Email Rule</th>
          <th>Send Email After</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody id="triggerTable">
        <tr>
          <!-- Trigger Name -->
          <td>
            <input type="text" class="form-control" value="Default" />
          </td>

          <!-- Template Name -->
          <td>
            <select class="form-control">
              <option>Default</option>
              <option>Template 1</option>
              <option>Template 2</option>
            </select>
          </td>

          <!-- Email Rule -->
          <td>
            <select class="form-control">
              <option>Default</option>
              <option>Rule 1</option>
              <option>Rule 2</option>
            </select>
          </td>

          <!-- Send Email After -->
          <td class="d-flex align-items-center justify-content-center gap-2">
            <input type="number" class="form-control w-50" value="24" />
            <select class="form-control w-50">
              <option>Hour(s)</option>
              <option>Day(s)</option>
            </select>
          </td>

          <!-- Status -->
          <td>
            <label class="switcher mb-0">
              <input type="checkbox" class="switcher_input"/>
              <span class="switcher_control"></span>
            </label>
          </td>
          
          <!-- Actions -->
          <td>
            <button class="btn btn-outline-danger btn-sm" onclick="deleteRow(this)">
              <i class="fa fa-trash"></i>
            </button>
          </td>
        </tr>
      </tbody>
    </table>
  </div>

  <button class="btn btn-primary mt-2">Save Changes</button>
</div>

<!-- Switcher CSS -->
<style>
.switcher {
  position: relative;
  display: inline-block;
  width: 42px;
  height: 22px;
}
.switcher_input {
  display: none;
}
.switcher_control {
  position: absolute;
  cursor: pointer;
  background-color: #ccc;
  border-radius: 22px;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  transition: 0.3s;
}
.switcher_control:before {
  position: absolute;
  content: "";
  height: 16px;
  width: 16px;
  left: 3px;
  bottom: 3px;
  background-color: white;
  border-radius: 50%;
  transition: 0.3s;
}
.switcher_input:checked + .switcher_control {
  background-color: #28a745; /* green */
}
.switcher_input:checked + .switcher_control:before {
  transform: translateX(20px);
}
</style>

<!-- Font Awesome -->
<link
  rel="stylesheet"
  href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css"
/>

<!-- Script to handle row add/remove -->
<script>
function addTriggerRow() {
  let table = document.getElementById("triggerTable");
  let row = document.createElement("tr");

  row.innerHTML = `
    <td><input type="text" class="form-control" value="Default" /></td>
    <td>
      <select class="form-control">
        <option>Default</option>
        <option>Template 1</option>
        <option>Template 2</option>
      </select>
    </td>
    <td>
      <select class="form-control">
        <option>Default</option>
        <option>Rule 1</option>
        <option>Rule 2</option>
      </select>
    </td>
    <td class="d-flex align-items-center justify-content-center gap-2">
      <input type="number" class="form-control w-50" value="24" />
      <select class="form-control w-50">
        <option>Hour(s)</option>
        <option>Day(s)</option>
      </select>
    </td>
    <td>
      <label class="switcher mb-0">
        <input type="checkbox" class="switcher_input"/>
        <span class="switcher_control"></span>
      </label>
    </td>
    <td>
      <button class="btn btn-outline-danger btn-sm" onclick="deleteRow(this)">
        <i class="fa fa-trash"></i>
      </button>
    </td>
  `;

  table.appendChild(row);
}

function deleteRow(button) {
  let row = button.closest("tr");
  row.remove();
}
</script>
