<html>
<head>
  <script src="https://test-gateway.mastercard.com/static/checkout/checkout.min.js" data-error="errorCallback" data-cancel="cancelCallback"></script>
  <script type="text/javascript">
    function errorCallback(error) {
      console.log('Error:', JSON.stringify(error));
    }

    function cancelCallback() {
      console.log('Payment cancelled');
    }

    window.onload = function () {
      const sessionId = "{{ $sessionId }}"; // Injected from backend

      if (sessionId) {
        Checkout.configure({
          session: {
            id: sessionId
          }
        });

        // Automatically trigger payment page
        Checkout.showPaymentPage();
      }
    };
  </script>
</head>
<body>
  <div id="embed-target"></div>
  <input type="button" value="Pay with Embedded Page" onclick="Checkout.showEmbeddedPage('#embed-target');" />
  <input type="button" value="Pay with Payment Page" onclick="Checkout.showPaymentPage();" />
</body>
</html>
