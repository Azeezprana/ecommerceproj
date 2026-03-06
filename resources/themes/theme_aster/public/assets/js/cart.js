/* global $, toastr */

window.updateCartQuantityList = function(minimum_order_qty, key, incr, mode) {
  const $input = $("#cartQuantity" + key);
  let quantity = parseInt($input.val(), 10) + parseInt(incr, 10);

  if (minimum_order_qty > quantity && mode !== 'delete') {
    toastr.error(window.trans_min_qty || ('Minimum order quantity cannot be less than ' + minimum_order_qty));
    $input.val(minimum_order_qty);
    return;
  }

  if ($input.val() == $input.data('min') && mode === 'delete') {
    $.post($('meta[name=route-cart-remove]').attr('content'), {
      _token: $('meta[name=_token]').attr('content'),
      key: key
    }, function (res) {
      toastr.info('Item has been removed from cart');
      $('#cart-summary').html(res.data);
    });
    return;
  }

  $.post($('meta[name=route-cart-update-qty]').attr('content'), {
    _token: $('meta[name=_token]').attr('content'),
    key: key,
    quantity: quantity
  }, function (res) {
    if (res.status === 0) {
      toastr.error(res.message);
      $input.val(res.qty);
    } else {
      $input.val(res.qty);
      if (parseInt(incr, 10) > 0) toastr.success('Qty increased');
      else if (parseInt(incr, 10) < 0) toastr.info('Qty reduced');
      else toastr.success('Qty updated');
      $('#cart-summary').html(res.html);
    }
  });
};

// use your EXISTING customer routes:
window.set_shipping_id = function(id, cart_group_id) {
  $.get($('meta[name=route-customer-set-shipping]').attr('content'), {
    id, cart_group_id
  }, function() {
    // optional: partial refresh via another call
    location.reload();
  });
};

/* EXPRESS DELIVERY */
window.set_express_delivery = function(val, cart_group_id) {
    $.get(
        $('meta[name=route-customer-set-express]').attr('content'),
        { id: val, cart_group_id: cart_group_id },
        function(res) {
            if(res.status === 1) {
                toastr.success("Express Delivery Updated");
                location.reload(); // refresh summary + cart
            } else {
                toastr.error(res.message || "Failed to update express delivery");
            }
        }
    );
};

/* SELF PICKUP / DELIVERY */
window.self_picking_type = function(type, cart_group_id) {
    $.get(
        $('meta[name=route-customer-set-self-pick]').attr('content'),
        { id: type, cart_group_id: cart_group_id },
        function() {
            toastr.info("Shipping method updated");
            location.reload();
        }
    );
};

/* DELIVERY DATE */
window.set_delivery_date = function(date, cart_group_id) {
    $.get(
        $('meta[name=route-customer-set-delivery-date]').attr('content'),
        { id: date, cart_group_id: cart_group_id },
        function() {
            toastr.success("Delivery date updated");
        }
    );
};

/* DELIVERY TIME SLOT */
window.set_delivery_time = function(slot, cart_group_id) {
    $.get(
        $('meta[name=route-customer-set-delivery-time]').attr('content'),
        { id: slot, cart_group_id: cart_group_id },
        function() {
            toastr.success("Delivery time updated");
        }
    );
};


window.remove_free_product = function(product_id, promo_id, url) {
  $.post(url, {
    _token: $('meta[name=_token]').attr('content'),
    product_id, promo_id
  }, function(){
    $('#free-product-card-' + product_id).remove();
    toastr.info('Removed free product');
  });
};

// save order note when user clicks "Proceed to Next" in summary box


// alias if your theme calls "checkout()"
window.checkout = window.proceed_to_checkout;

// per-item notes
$(document).on('input', '.order-note', function () {
  let v = this.value.replace(/[^a-zA-Z0-9 ,.]/g, '');
  if (v.length > 50) v = v.substring(0, 50);
  this.value = v;
});

$(document).on('change', '.order-note', function () {
  $.post($('meta[name=route-cart-update-notes]').attr('content'), {
    _token: $('meta[name=_token]').attr('content'),
    cart_id: this.dataset.cartId,
    order_note: this.value
  });
});
