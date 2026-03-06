<!-- ============================== BRANCH MODAL ============================== -->
<div class="modal" id="branchModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            
            <div class="modal-header">
                <h5 class="modal-title">{{ \App\CPU\translate('Branch List') }}</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>

            <div class="modal-body">
                <input type="text" id="branchSearch" class="form-control mb-3" placeholder="Search...">

                <table class="table table-bordered table-hover">
                    <thead class="thead-light">
                        <tr>
                            <th>Code</th>
                            <th>Name</th>
                        </tr>
                    </thead>
                    <tbody id="branchTableBody">
                        @foreach($branches as $b)
                        <tr class="branchRow" data-id="{{ $b->id }}" data-name="{{ $b->name }}">
                            <td>{{ $b->id }}</td>
                            <td>{{ $b->name }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>

            </div>
        </div>
    </div>
</div>