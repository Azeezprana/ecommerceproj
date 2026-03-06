<!-- ============================== CUSTOMER TYPE MODAL ============================== -->
<div class="modal" id="customerTypeModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            
            <div class="modal-header">
                <h5 class="modal-title">{{ \App\CPU\translate('Customer Type List') }}</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>

            <div class="modal-body">
                <input type="text" id="customerTypeSearch" class="form-control mb-3" placeholder="Search...">

                <table class="table table-bordered table-hover">
                    <thead class="thead-light">
                        <tr>
                            <th>Code</th>
                            <th>Name</th>
                        </tr>
                    </thead>

                    <tbody id="customerTypeTableBody">
                        @foreach($types as $t)
                        <tr class="customerTypeRow"
                            data-id="{{ $t->id }}"
                            data-name="{{ $t->customer_type }}">
                            <td>{{ $t->id }}</td>
                            <td>{{ $t->customer_type }}</td>
                        </tr>
                        @endforeach
                    </tbody>

                </table>

            </div>
        </div>
    </div>
</div>