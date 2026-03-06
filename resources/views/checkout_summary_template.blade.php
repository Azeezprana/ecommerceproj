$html = "
<div style='padding:20px;font-family:Arial;'>
    <h2>Checkout Summary</h2>

    <p><strong>Delivery Date:</strong> ".$request->delivery_date."</p>
    <p><strong>Time Slot:</strong> ".$request->time_slot_id."</p>
    <p><strong>Express Delivery:</strong> ".(intval($request->express_delivery)==1?'Yes':'No')."</p>

    <hr>

    <table width='100%' style='font-size:14px;'>
        <tr><td>Item Price</td><td style='text-align:right;'>".$item_price."</td></tr>
        <tr><td>Product Discount</td><td style='text-align:right;'>- ".$product_discount."</td></tr>
        <tr><td>Tax</td><td style='text-align:right;'>".$tax."</td></tr>
        <tr><td>Shipping Fee</td><td style='text-align:right;'>".$shipping_fee."</td></tr>
        <tr><td>Platform Fee</td><td style='text-align:right;'>".$platform_fee."</td></tr>
        <tr><td>Applied Discount</td><td style='text-align:right;'>- ".$coupon_discount."</td></tr>
    </table>

    <hr>
    <h3>Total: ".$amount."</h3>
</div>";

