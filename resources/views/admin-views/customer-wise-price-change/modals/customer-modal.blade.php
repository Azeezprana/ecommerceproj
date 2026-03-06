<!-- ============================== CUSTOMER MODAL ============================== -->
<div class="modal" id="customerModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title">{{ \App\CPU\translate('Customer List')}}</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>

            <div class="modal-body">

                <input type="text" id="customerSearch" class="form-control mb-3" placeholder="Search...">

                <table class="table table-bordered">
                    <thead class="thead-light">
                        <tr>
                            <th><input type="checkbox" id="selectAllCustomers"></th>
                            <th>{{ \App\CPU\translate('ID')}}</th>
                            <th>{{ \App\CPU\translate('Name')}}</th>
                            <th>{{ \App\CPU\translate('Phone')}}</th>
                        </tr>
                    </thead>

                    <tbody id="customerTableBody">
                        <!-- AJAX LOADED -->
                    </tbody>
                </table>

                <button class="btn btn--primary w-100" id="saveCustomerSelection">
                    {{ \App\CPU\translate('Select Customers')}}
                </button>

            </div>
        </div>
    </div>
</div>