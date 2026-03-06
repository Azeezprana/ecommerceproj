<!-- GRIDs SELECTOR -->
<div class="card mt-4 d-none" id="finalGridSection">
        <div class="card-header">
            <h5 class="mb-0">{{ \App\CPU\translate('Customer Wise Product Price List')}}</h5>
        </div>
    
        <div class="card-body">
            <table class="table table-bordered table-hover" id="finalGridTable">
                <thead class="thead-light">
                    <tr>
                        <th>{{ \App\CPU\translate('SL')}}</th>
                        <th hidden>{{ \App\CPU\translate('Branch ID')}}</th>
                        <th>{{ \App\CPU\translate('Branch Name')}}</th>
                        <th hidden>{{ \App\CPU\translate('Customer Type ID')}}</th>
                        <th>{{ \App\CPU\translate('Customer Type')}}</th>
                        <th hidden>{{ \App\CPU\translate('Customers IDs')}}</th>
                        <th>{{ \App\CPU\translate('Customers')}}</th>
                        <th>{{ \App\CPU\translate('Product ID')}}</th>
                        <th>{{ \App\CPU\translate('Product Code')}}</th>
                        <th>{{ \App\CPU\translate('Product Name')}}</th>
                       
                        <th>{{ \App\CPU\translate('MRP')}}</th>
                      
                        <th>{{ \App\CPU\translate('Cost Price')}}</th>
                        <th>{{ \App\CPU\translate('Sale Price')}}</th>
                        <th>{{ \App\CPU\translate('Customer Sale Price')}}</th>
                        <th>{{ \App\CPU\translate('Active')}}</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
            <div id="priceErrorBox" class="text-danger mt-2 d-none"></div>
        </div>
        
        <div class="d-flex gap-2 justify-content-end mb-3 mr-3">

            <button class="btn btn--primary" id="gridSubmitBtn">
                <i class="tio-checkmark-circle-outlined"></i>
                {{ \App\CPU\translate('Save') }}
            </button>
        
            <button class="btn btn-warning" id="gridResetBtn">
                <i class="tio-refresh"></i>
                {{ \App\CPU\translate('Reset') }}
            </button>
        
            <button class="btn btn-danger" id="gridCancelBtn">
                <i class="tio-clear-circle-outlined"></i>
                {{ \App\CPU\translate('Cancel') }}
            </button>
        
            <a href="javascript:history.back()" class="btn btn-secondary" id="gridBackBtn">
                <i class="tio-arrow-left-circle"></i>
                {{ \App\CPU\translate('Back') }}
            </a>
        
        </div>
    </div>
    
    
