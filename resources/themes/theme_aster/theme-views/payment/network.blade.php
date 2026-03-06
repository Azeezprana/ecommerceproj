<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Checkout with N-Genius</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://paypage-uat.ngenius-payments.com/hosted-sessions/sdk.js"></script>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
    <!-- Bootstrap JS bundle (if not already included) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f4f4;
        }

        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.6);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 9999;
        }

        .modal-content {
            background: #fff;
            width: 90%;
            max-width: 700px;
            min-height: 600px;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.3);
            position: relative;
        }

        .close-btn {
            position: absolute;
            top: 10px;
            right: 15px;
            font-size: 20px;
            cursor: pointer;
            font-weight: bold;
        }

        #session-timer {
            text-align: center;
            font-weight: bold;
            color: red;
            margin-bottom: 10px;
        }

        #cardContainer {
            height: 300px;
            margin-bottom: 20px;
        }

        #3dsContainer {
            height: 1000px;
            display: none;
        }

        #paybutton {
            width: 100%;
            padding: 12px;
            font-size: 1rem;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            background-color: #007bff;
            color: white;
            display: none;
        }

        #paybutton:hover {
            background: #0056b3;
        }
        body.modal-open-like {
          overflow: hidden;
        }
        
        /*Loader Styles*/
        
        /* Loader Overlay */
       #loader-overlay {
          position: absolute;
          top: 0;
          left: 0;
          width: 100%;
          height: 100%;
          background: rgba(255, 255, 255, 0.8);
          z-index: 10000;
          display: none;
          justify-content: center;
          align-items: center;
          flex-direction: column; /* centers both loader and text vertically */
          border-radius: 10px;
        }

        
        /* Spinner */
        .loader {
          border: 6px solid #f3f3f3;
          border-top: 6px solid #007bff;
          border-radius: 50%;
          width: 60px;
          height: 60px;
          animation: spin 1s linear infinite;
        }
        
        /* Loader Text */
        .loader-text {
          margin-top: 20px;
          font-size: 1rem;
          color: #333;
          text-align: center;
          font-weight: 500;
          max-width: 300px;
          line-height: 1.4;
        }
        
        @keyframes spin {
          0% { transform: rotate(0deg); }
          100% { transform: rotate(360deg); }
        }

        
    </style>
</head>

<body>
    
    <div class="text-center mt-5" style="display:none">
        <button id="open-modal" class="btn btn-primary">Open Checkout</button>
    </div>
    
    <div id="checkout-modal" class="modal-overlay">
        <div class="modal-content">
            <span id="close-modal" class="close-btn">&times;</span>
            <h3 class="text-center mb-3">Checkout</h3>
            <p id="session-timer">Session expires in 05:00</p>
            <div id="cardContainer"></div>
            <div id="3dsContainer"></div>
            <button id="paybutton">Pay Now</button>
        </div>
    <div id="loader-overlay">
        <div class="loader"></div>
        <p class="loader-text">Processing your payment...<br>Please don’t refresh or close this page.</p>
    </div>
</div>

    </div>

    <!-- Payment Success Modal -->
    <div class="modal fade" id="paymentSuccessModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title">Payment Successful ✅</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                        aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-2"><strong>Amount:</strong> <span id="ps-amount">-</span></p>
                    <p class="mb-2"><strong>Card:</strong> <span id="ps-card">-</span></p>
                    <p class="mb-2"><strong>Auth Code:</strong> <span id="ps-auth">-</span></p>
                    <p class="mb-2"><strong>Order Ref:</strong> <span id="ps-order">-</span></p>
                    <p class="mb-0"><strong>Payment Ref:</strong> <span id="ps-payment">-</span></p>
                </div>
                <div class="modal-footer">
                    <button id="ps-ok" type="button" class="btn btn-success" data-bs-dismiss="modal">OK</button>
                </div>
            </div>
        </div>
    </div>
    
    <form id="successForm" action="{{ route('success-callback-network') }}" method="POST">
        @csrf
        <input type="hidden" name="order_ref" id="orderRefInput">
    </form>
    
    <script>
        const modal = document.getElementById('checkout-modal');
        const openBtn = document.getElementById('open-modal');
        const closeBtn = document.getElementById('close-modal');
        let sessionRefresher, countdownInterval;
        let countdownSeconds = 300;
        let cardMounted = false;
        const dynamicAction = "AUTH";

        // openBtn.onclick = () => { modal.style.display = 'flex'; mountCardFields(); startAutoRefresh(); };
        closeBtn.onclick = closeModal;
        // window.onclick = e => { if (e.target === modal) closeModal(); };

        window.addEventListener('load', () => {
            const tryOpen = () => {
              if (window.NI && typeof window.NI.mountCardInput === 'function') {
                openCheckout();
              } else {
                setTimeout(tryOpen, 100);
              }
            };
            tryOpen();
        });

        function openCheckout() {
            modal.style.display = 'flex';
            document.body.classList.add('modal-open-like');
            if (!cardMounted) {
              mountCardFields();
              startAutoRefresh();
            }
          }

        function closeModal() {
            modal.style.display = 'none';
            document.body.classList.remove('modal-open-like');
            window.NI?.unMountCardInputs();
            stopAutoRefresh();
        }

        function startAutoRefresh() {
            startCountdown();
            sessionRefresher = setInterval(() => {
                // window.NI?.unMountCardInputs();
                // mountCardFields();
                window.location.href = "{{ url('checkout-payment') }}";
                countdownSeconds = 300;
                startCountdown();
            }, 300000);
        }
        function stopAutoRefresh() { clearInterval(sessionRefresher); clearInterval(countdownInterval); }

        function startCountdown() {
            clearInterval(countdownInterval);
            updateTimerDisplay();
            countdownInterval = setInterval(() => {
                countdownSeconds--;
                if (countdownSeconds <= 0) {
                    clearInterval(countdownInterval);
                    document.getElementById('session-timer').textContent = "Session expired! Refreshing...";
                } else updateTimerDisplay();
            }, 1000);
        }
        function updateTimerDisplay() {
            const s = String(countdownSeconds % 60).padStart(2, '0');
            const m = String(Math.floor(countdownSeconds / 60)).padStart(2, '0');
            document.getElementById('session-timer').textContent = `Session expires in ${m}:${s}`;
        }

        function hideCheckoutOverlay() {
            const el = document.getElementById('checkout-modal');
            if (!el) return;
            el.style.display = 'none';
            // clean up session + mounted inputs
            window.NI?.unMountCardInputs?.();
            stopAutoRefresh?.();
        }
        
        function showLoader() {
          document.getElementById('loader-overlay').style.display = 'flex';
        }
        
        function hideLoader() {
          document.getElementById('loader-overlay').style.display = 'none';
        }

        function mountCardFields() {
            debugger;
            const style = { showInputsLabel: true };
            window.NI.mountCardInput('cardContainer', {
                apiKey: "{{ $hosted_session_key }}",
                outletRef: "{{$outlet_reference}}",
                language: 'en',
                style,
                onSuccess: () => { cardMounted = true; },
                onFail: err => console.error('Card mount failed ❌', err),
                onChangeValidStatus: ({ isCVVValid, isExpiryValid, isNameValid, isPanValid }) => {
                    const btn = document.getElementById('paybutton');
                    btn.style.display = (isCVVValid && isExpiryValid && isNameValid && isPanValid) ? 'block' : 'none';
                }
            });
        }

        window.addEventListener('beforeunload', () => { if (cardMounted) window.NI.unMountCardInputs(); });
        document.getElementById('paybutton').addEventListener('click', () => createPayment());

        function getCsrf() {
            const el = document.querySelector('meta[name="csrf-token"]');
            return el ? el.content : null;
        }

        /** Call your capture endpoint */
        const CAPTURE_URL = "{{ route('payments-capture') }}";

        function capturePayment(outletRef, orderRef, opts = {}) {
            debugger;
            return new Promise((resolve, reject) => {
                const csrf = getCsrf();

                $.ajax({
                    type: 'POST',
                    url: CAPTURE_URL,
                    headers: csrf ? { 'X-CSRF-TOKEN': csrf } : {},
                    contentType: 'application/json',
                    dataType: 'json',
                    data: JSON.stringify({
                        outletRef,
                        orderRef,
                        // paymentIndex: opts.paymentIndex,
                        // forceAmount:  opts.forceAmount,
                    }),
                    success: (resp) => {
                        const json = (typeof resp === 'string') ? JSON.parse(resp) : resp;

                        const capturedState = json?.captureResponse?.state || 'CAPTURED';
                        if (
                            json?.message === 'Capture submitted' &&
                            (capturedState === 'CAPTURED' || (json?.capturedValue ?? 0) > 0)
                        ) {
                            this.hideLoader();
                            showPaymentSuccessModal(json);
                        }
                        document.getElementById('orderRefInput').value = orderRef;
                        document.getElementById('successForm').submit();
                    //   $.ajax({
                    //         type: 'POST',
                    //         url: "{{ route('success-callback-network') }}",
                    //         headers: csrf ? { 'X-CSRF-TOKEN': csrf } : {},
                    //         contentType: 'application/json',   // telling server this is JSON
                    //         data: JSON.stringify({ order_ref: orderRef }),  // ✅ must stringify
                    //         success: (resp) => {
                    //             console.log('Success:', resp);
                    //         },
                    //         error: (xhr, status, err) => {
                    //             console.error('Error:', xhr.responseText);
                    //             let msg = 'Capture failed';
                    //             try {
                    //                 const body = JSON.parse(xhr.responseText || '{}');
                    //                 msg = body?.detail || body?.error || msg;
                    //             } catch (_) { /* ignore */ }
                    //             console.error('[capturePayment] AJAX error:', status, err, xhr.responseText);
                    //             reject(new Error(msg));
                    //         }
                    //     });

                        
                        resolve(json);
                    },
                    error: (xhr, status, err) => {
                        // Try to surface server message from your controller
                        let msg = 'Capture failed';
                        try {
                            const body = JSON.parse(xhr.responseText || '{}');
                            msg = body?.detail || body?.error || msg;
                        } catch (_) { /* ignore */ }

                        console.error('[capturePayment] AJAX error:', status, err, xhr.responseText);
                        reject(new Error(msg));
                    }
                });
            });
        }

        function showPaymentSuccessModal(capJson) {
            debugger;
            const currency = capJson?.currency || capJson?.captureResponse?.amount?.currencyCode || '';
            const captured = capJson?.capturedValue ?? capJson?.captureResponse?.amount?.value ?? 0;
            const amountStr = `${currency} ${formatMinorUnits(captured)}`;

            const pm = capJson?.captureResponse?.paymentMethod || {};
            const cardStr = [pm?.name, pm?.pan].filter(Boolean).join(' • '); // e.g., "MASTERCARD • 230377******0408"

            const authCode = capJson?.captureResponse?.authResponse?.authorizationCode || '-';
            const orderRef = capJson?.orderRef || capJson?.captureResponse?.orderReference || '-';
            const paymentRef = capJson?.paymentRef || capJson?.captureResponse?.reference || '-';

            document.getElementById('ps-amount').textContent = amountStr;
            document.getElementById('ps-card').textContent = cardStr || '-';
            document.getElementById('ps-auth').textContent = authCode;
            document.getElementById('ps-order').textContent = orderRef;
            document.getElementById('ps-payment').textContent = paymentRef;

            hideCheckoutOverlay();

            const m = new bootstrap.Modal(document.getElementById('paymentSuccessModal'));
            m.show();

            // Reload the whole window when user clicks OK
            // const okBtn = document.getElementById('ps-ok');
            // okBtn.onclick = () => window.location.reload();
        }

        function formatMinorUnits(value) {
            if (typeof value !== 'number') value = parseInt(value || 0, 10);
            return (value / 100).toFixed(2);
        }
 
        async function createPayment() {
            debugger;
            try {
                console.debug('[createPayment] starting');
                const response = await window.NI.generateSessionId();
                const sessionId = response?.session_id;
                if (!sessionId) {
                    alert('Unable to start payment session. Please refresh and try again.');
                    // window.location.href = "{{ url('checkout-payment') }}";
                    return;
                }

                document.getElementById('paybutton').style.display = 'none';

                $.ajax({
                    type: 'POST',
                    url: "{{ route('create-websdk-order') }}",
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    contentType: 'application/json',
                    data: JSON.stringify({
                        sessionId,
                        outletRef: "{{$outlet_reference}}",
                        apiKey: "{{$merchant_key}}",
                        amount: "{{$cart_total}}",
                        currency: "{{$currency}}",
                        action: dynamicAction,
                        email: "{{$customer_email}}"
                    }),
                    success: async (resp) => {
                        debugger;
                        const json = (typeof resp === 'string') ? JSON.parse(resp) : resp;
                        console.log('[createPayment] order created:', json);

                        const orderRef = json?.orderReference;
                        if (!orderRef) {
                            console.error('orderReference missing in create order response');
                            return;
                        }

                        if (json.state === 'AWAIT_3DS') {
                            debugger;
                            document.getElementById('cardContainer').style.display = 'none';
                            document.getElementById('3dsContainer').style.display = 'block';
                            document.getElementById('3dsContainer').style.height = '600px';

                            try {
                                const threeDSResult = await handle3DS(json);
                                console.log('[createPayment] 3DS result:', threeDSResult);
                                handleFinalStatus(threeDSResult.status);

                                // Fetch order details → then capture
                                const { payment } = await fetchOrderDetails("{{$outlet_reference}}", orderRef);
                                if ((payment?.state === 'AUTHORISED') || (json?.action === 'AUTH')) {
                                    try {
                                        debugger;
                                        const cap = await capturePayment("{{$outlet_reference}}", orderRef);
                                        console.log('[capturePayment] success:', cap);
                                    } catch (capErr) {
                                        debugger;
                                        alert('Error while capturing payment due to', capErr);
                                        // window.location.href = "{{ url('checkout-payment') }}";
                                        return;
                                    }
                                }
                            } catch (e) {
                                handleFinalStatus(window.NI.paymentStates.THREE_DS_FAILURE);
                                // window.location.href = "{{ url('checkout-payment') }}";
                                return;

                            }
                        } else {
                            // Non-3DS
                            handleFinalStatus(json.state);
                            const { payment } = await fetchOrderDetails("{{$outlet_reference}}", orderRef);
                            if ((payment?.state === 'AUTHORISED') || (json?.action === 'AUTH')) {
                                try {
                                    const cap = await capturePayment("{{$outlet_reference}}", orderRef);
                                } catch (capErr) {
                                    alert('Error while awaiting 3DS due to', capErr);
                                    // window.location.href = "{{ url('checkout-payment') }}";
                                    return;

                                }
                            }
                        }
                    },
                    error: (xhr, s, e) => {
                        debugger;
                        alert('Error creating order. Please try again.');
                        // window.location.href = "{{ url('checkout-payment') }}";
                        // alert('Error Due to :', s, e, xhr?.responseText);
                        return;

                        document.getElementById('paybutton').style.display = 'block';
                    }
                });

            } catch (err) {
                alert('Could not start payment. Please try again.');
                // window.location.href = "{{ url('checkout-payment') }}";
                return;
                document.getElementById('paybutton').style.display = 'block';
            }
        }

        function handle3DS(orderCreateResponse) {
            debugger;
            return window.NI.handlePaymentResponse(orderCreateResponse, { mountId: '3dsContainer' });
        }

        function fetchOrderDetails(outletRef, orderRef) {
            debugger;
            return new Promise((resolve, reject) => {
                const csrf = getCsrf();

                $.ajax({
                    type: 'POST',
                    url: "{{ route('get-order-details-network') }}", // replace with literal URL if not Blade
                    headers: csrf ? { 'X-CSRF-TOKEN': csrf } : {},
                    contentType: 'application/json',
                    data: JSON.stringify({ outletRef, orderRef }),
                    success: (orderResp) => {
                        debugger;
                        const orderJson = (typeof orderResp === 'string') ? JSON.parse(orderResp) : orderResp;
                        console.log('[fetchOrderDetails] order details:', orderJson);

                        const payments = orderJson?._embedded?.payment || [];
                        const preferredStates = new Set(['AUTHORISED', 'CAPTURED', 'PURCHASED']);
                        const payment =
                            payments.find(p => preferredStates.has(p?.state)) ||
                            payments[payments.length - 1] || null;

                        const pm = payment?.paymentMethod || {};
                        const cardDetails = {
                            cardCategory: pm.cardCategory ?? null,
                            cardType: pm.cardType ?? null,
                            cardholderName: pm.cardholderName ?? null,
                            expiry: pm.expiry ?? null,
                            issuingCountry: pm.issuingCountry ?? null,
                            issuingOrg: pm.issuingOrg ?? null,
                            name: pm.name ?? null,
                            pan: pm.pan ?? null
                        };

                        resolve({ order: orderJson, payment, cardDetails });
                    },
                    error: (xhr, s, e) => {
                        alert('Order details AJAX error:', s, e, xhr?.responseText);
                        // window.location.href = "{{ url('checkout-payment') }}";
                        return;
                    }
                });
            });
        }

        function safelySetText(selector, value) {
            const el = document.querySelector(selector);
            if (el) el.textContent = value ?? '-';
        }

        function handleFinalStatus(status) {
            debugger;
            this.showLoader();
            console.debug('[handleFinalStatus]', status);

            const successStates = [
                window.NI.paymentStates.AUTHORISED,
                window.NI.paymentStates.CAPTURED,
                window.NI.paymentStates.PURCHASED
            ];

            const failStates = [
                window.NI.paymentStates.FAILED,
                window.NI.paymentStates.THREE_DS_FAILURE
            ];

            // if (successStates.includes(status)) {
            //     debugger;
            //     alert('Payment Successful ✅: ' + status);
            // } else if (failStates.includes(status)) {
            //     debugger;
            //     alert('Payment Failed ❌: ' + status);
            // } else {
            //     debugger;
            //     console.log('Payment state:', status);
            // }
        }
    </script>
</body>
</html>