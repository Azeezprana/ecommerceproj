<!-- ============================== CUSTOMER MODAL ============================== -->
<div class="modal" id="productModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title">{{ \App\CPU\translate('Product List')}}</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>

            <div class="modal-body">

                <input type="text" id="productSearch" class="form-control mb-3" placeholder="{{ \App\CPU\translate('Search...')}}">

                <table class="table table-bordered">
                    <thead class="thead-light">
                        <tr>
                            <th><input type="checkbox" id="selectAllproducts"></th>
                            <th>{{ \App\CPU\translate('ID')}}</th>
                            <th>{{ \App\CPU\translate('Code')}}</th>
                            <th>{{ \App\CPU\translate('Name')}}</th>
                        </tr>
                    </thead>

                    <tbody id="productTableBody">
                        <!-- AJAX LOADED -->
                    </tbody>
                </table>

                <button class="btn btn--primary w-100" id="saveProductSelection">
                    {{ \App\CPU\translate('Select Products')}}
                </button>

            </div>
        </div>
    </div>
</div>