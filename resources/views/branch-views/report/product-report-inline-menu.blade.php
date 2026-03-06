<div class="inline-page-menu my-4">
    <ul class="list-unstyled">
        <li class="{{ Request::is('branch/report/all-product') ?'active':'' }}"><a href="{{route('branch.report.all-product')}}">{{\App\CPU\translate('All_Products')}}</a></li>
        <li class="{{ Request::is('branch/stock/product-stock') ?'active':'' }}"><a href="{{route('branch.stock.product-stock')}}">{{\App\CPU\translate('Product_Stock')}}</a></li>
        <li class="{{ Request::is('branch/stock/product-in-wishlist') ?'active':'' }}"><a href="{{route('branch.stock.product-in-wishlist')}}">{{\App\CPU\translate('Wish_Listed_Products')}}</a></li>
    </ul>
</div>
