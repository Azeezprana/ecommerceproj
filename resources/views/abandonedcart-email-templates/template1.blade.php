<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8">
  <title>We saved your cart</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
</head>
<body style="margin:0; padding:0; background:#f4f4f4; font-family:Arial,Helvetica,sans-serif;">

  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f4f4f4; padding:24px 0;">
    <tr>
      <td align="center">
        <table role="presentation" width="600" cellspacing="0" cellpadding="0" style="background:#ffffff; border-radius:8px; overflow:hidden;">
          
          <!-- header -->
          <tr>
            <td style="background:#0d6efd; color:#ffffff; padding:20px; text-align:center; font-size:20px; font-weight:bold;">
              don’t forget your picks!
            </td>
          </tr>

          <!-- greeting -->
          <tr>
            <td style="padding:20px; color:#333333; font-size:15px; line-height:1.6;">
              hi {{ $user->name ?? 'there' }},<br>
              you left these items in your cart. they’re still waiting — but they may sell out!
            </td>
          </tr>

          <!-- items -->
          <tr>
            <td style="padding:0 20px 8px 20px;">
              @foreach($cartItems as $item)
              <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-bottom:1px solid #eeeeee; padding:12px 0;">
                <tr>
                  <td width="88" valign="top" style="padding-right:12px;">
                    <img src="{{ $item->image_url ?? 'https://via.placeholder.com/80' }}"
                         alt="{{ $item->name }}" width="80" height="80"
                         style="display:block; border-radius:6px; object-fit:cover;">
                  </td>
                  <td valign="top" style="color:#333333; font-size:14px;">
                    <div style="font-weight:bold; margin-bottom:4px;">{{ $item->name }}</div>
                    <div style="color:#666666;">qty: {{ $item->qty }}</div>
                  </td>
                  <td valign="top" align="right" style="white-space:nowrap; color:#111111; font-weight:bold; font-size:14px;">
                    ₹{{ number_format($item->price * $item->qty, 2) }}
                  </td>
                </tr>
              </table>
              @endforeach
            </td>
          </tr>

          <!-- subtotal -->
          <tr>
            <td style="padding:12px 20px 0 20px;">
              <table role="presentation" width="100%" cellspacing="0" cellpadding="0">
                <tr>
                  <td align="right" style="color:#111111; font-size:15px; font-weight:bold;">
                    subtotal: ₹{{ number_format($subtotal, 2) }}
                  </td>
                </tr>
              </table>
            </td>
          </tr>

          <!-- coupon block (optional) -->
          @if(!empty($coupon))
          <tr>
            <td style="padding:20px;">
              <table role="presentation" width="100%" cellspacing="0" cellpadding="0" 
                     style="border:2px dashed #0d6efd; border-radius:8px;">
                <tr>
                  <td style="padding:16px; text-align:center; color:#0d6efd;">
                    <div style="font-size:16px; font-weight:bold; margin-bottom:6px;">
                      {{ $coupon['text'] ?? 'special offer just for you' }}
                    </div>
                    <div style="font-size:24px; font-weight:800; letter-spacing:1px; color:#111;">
                      {{ $coupon['code'] }}
                    </div>
                    @if(!empty($coupon['expires_at']))
                    <div style="font-size:12px; color:#666; margin-top:6px;">
                      valid until {{ \Carbon\Carbon::parse($coupon['expires_at'])->format('d M Y') }}
                    </div>
                    @endif
                  </td>
                </tr>
              </table>
            </td>
          </tr>
          @endif

          <!-- CTA -->
          <tr>
            <td align="center" style="padding:8px 20px 24px 20px;">
              <a href="{{ $cartUrl }}" 
                 style="background:#0d6efd; color:#ffffff; text-decoration:none; display:inline-block; 
                        padding:14px 28px; border-radius:6px; font-weight:bold;">
                return to cart
              </a>
              <div style="font-size:12px; color:#666; margin-top:10px; word-break:break-all;">
                if the button doesn’t work, copy and paste: {{ $cartUrl }}
              </div>
            </td>
          </tr>

          <!-- footer -->
          <tr>
            <td style="background:#f8f9fa; padding:16px 20px; color:#888888; font-size:12px; text-align:center;">
              you’re receiving this because you added items to your cart on {{ config('app.name') }}.<br>
              if this wasn’t you, please ignore this message.
            </td>
          </tr>

        </table>
      </td>
    </tr>
  </table>

</body>
</html>
