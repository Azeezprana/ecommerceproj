<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{Session::get('direction')}}"
      style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <!-- Title -->

    <title>@yield('title')</title>
    <meta name="_token" content="{{csrf_token()}}">
    <!--to make http ajax request to https-->
    <!--    <meta http-equiv="Content-Security-Policy" content="upgrade-insecure-requests">-->
    <!-- Favicon -->
    <link rel="shortcut icon" href="">
    <!-- Font -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;900&display=swap"
          rel="stylesheet">
    <!-- CSS Implementing Plugins -->
    
    <link rel="stylesheet" href="{{asset('public/assets/back-end')}}/css/vendor.min.css">
    <link rel="stylesheet" href="{{asset('public/assets/back-end')}}/css/bootstrap.min.css">
    <link rel="stylesheet" href="{{asset('public/assets/back-end')}}/css/custom.css">


    <link rel="stylesheet" href="{{asset('public/assets/back-end')}}/vendor/icon-set/style.css">
    <!-- CSS Front Template -->
    <link rel="stylesheet" href="{{asset('public/assets/back-end')}}/css/theme.minc619.css?v=1.0">
    <link rel="stylesheet" href="{{asset('public/assets/back-end')}}/css/style.css">
    @if(Session::get('direction') === "rtl")
        <link rel="stylesheet" href="{{asset('public/assets/back-end')}}/css/menurtl.css">
    @endif
    {{-- light box --}}
    <link rel="stylesheet" href="{{asset('public/css/lightbox.css')}}">
    @stack('css_or_js')
    <!-- <style>
        :root {
            --theameColor: #045cff;
        }

        .rtl {
            direction: {{ Session::get('direction') }};
        }

        .select2-results__options {
            text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};
        }
    </style> -->
    <style>
        @keyframes slideAndSpin {
            0% { transform: translate(-150%, -50%) scale(1) rotate(0deg); opacity: 0; }
            50% { transform: translate(-50%, -50%) scale(2) rotate(180deg); opacity: 1; }
            100% { transform: translate(0%, -50%) scale(1) rotate(360deg); opacity: 1; }
        }
        
        @keyframes fadeIn {
            0% { opacity: 0; transform: translateY(10px); }
            100% { opacity: 1; transform: translateY(0); }
        }
        
        /* Icon Animation */
        .move-center {
            position: fixed;
            top: 10%;
            right: 5%;
            font-size: 60px;
            z-index: 9999;
            animation: slideAndSpin 3s ease-in-out forwards;
        }
        
        /* Notification Message */
        .notification {
            position: fixed;
            top: 20%;
            right: 5%;
            background: #ed4c78;
            color: white;
            padding: 15px 30px;
            border-radius: 8px;
            font-size: 18px;
            font-weight: bold;
            text-align: center;
            max-width: 300px;
            z-index: 10000;
            opacity: 0;
            animation: fadeIn 1s ease-in forwards;
        }
        
        /* Responsive Styles */
        @media (max-width: 1024px) {
            .move-center { font-size: 50px; top: 15%; }
            .notification { font-size: 16px; padding: 12px 25px; top: 25%; }
        }
        
        @media (max-width: 768px) {
            .move-center { font-size: 40px; top: 20%; }
            .notification { font-size: 14px; padding: 10px 20px; top: 30%; }
        }
        
        @media (max-width: 480px) {
            .move-center { font-size: 30px; top: 70%; }
            .notification { font-size: 12px; padding: 8px 15px; top: 75%; }
        }
    </style>
    <script
        src="{{asset('public/assets/back-end')}}/vendor/hs-navbar-vertical-aside/hs-navbar-vertical-aside-mini-cache.js"></script>
    <link rel="stylesheet" href="{{asset('public/assets/back-end')}}/css/toastr.css">
</head>

<body class="footer-offset">
<!-- Builder -->

<!-- End Builder -->
<span class="d-none" id="placeholderImg" data-img="{{asset('public/assets/back-end/img/400x400/img3.png')}}"></span>
{{--loader--}}
<div class="row">
    <div class="col-12 position-fixed z-9999 mt-10rem">
        <div id="loading" class="d-none">
            <center>
                <img width="200"
                     src="{{asset('storage/app/public/company')}}/{{\App\CPU\Helpers::get_business_settings('loader_gif')}}"
                     onerror="this.src='{{asset('public/assets/front-end/img/loader.gif')}}'">
            </center>
        </div>
    </div>
</div>
{{--loader--}}

<!-- JS Preview mode only -->
@include('layouts.back-end.partials._header')
@include('layouts.back-end.partials._side-bar')

<!-- END ONLY DEV -->

<main id="content" role="main" class="main pointer-event">
    <!-- Content -->
    @yield('content')
    <!-- End Content -->

    <!-- Footer -->
    @include('layouts.back-end.partials._footer')
    <!-- End Footer -->

    @include('layouts.back-end.partials._modals')
    
</main>
<!-- ========== END MAIN CONTENT ========== -->

<!-- ========== END SECONDARY CONTENTS ========== -->
<script src="{{asset('public/assets/back-end')}}/js/custom.js"></script>
<!-- JS Implementing Plugins -->

{{--@stack('script')--}}

<!-- JS Front -->
<script src="{{asset('public/assets/back-end')}}/js/vendor.min.js"></script>
<script src="{{asset('public/assets/back-end')}}/js/theme.min.js"></script>
<script src="{{asset('public/assets/back-end')}}/js/sweet_alert.js"></script>
<script src="{{asset('public/assets/back-end')}}/js/toastr.js"></script>
{!! Toastr::message() !!}

<script>
    toastr.options = {
        "closeButton": false,
        "debug": false,
        "newestOnTop": false,
        "progressBar": false,
        "positionClass": "toast-bottom-left",
        "preventDuplicates": false,
        "onclick": null,
        "showDuration": "300",
        "hideDuration": "1000",
        "timeOut": "5000",
        "extendedTimeOut": "1000",
        "showEasing": "swing",
        "hideEasing": "linear",
        "showMethod": "fadeIn",
        "hideMethod": "fadeOut"
    }
</script>

@if ($errors->any())
    <script>
        @foreach($errors->all() as $error)
        toastr.error('{{$error}}', Error, {
            CloseButton: true,
            ProgressBar: true
        });
        @endforeach
    </script>
@endif
<!-- JS Plugins Init. -->
<script>
    $(document).on('ready', function () {
        "use strict"

        // Convert SVG code
        // =======================================================
        $("img.svg").each(function () {
            var $img = jQuery(this);
            var imgID = $img.attr("id");
            var imgClass = $img.attr("class");
            var imgURL = $img.attr("src");

            jQuery.get(
                imgURL,
                function (data) {
                    // Get the SVG tag, ignore the rest
                    var $svg = jQuery(data).find("svg");

                    // Add replaced image's ID to the new SVG
                    if (typeof imgID !== "undefined") {
                        $svg = $svg.attr("id", imgID);
                    }
                    // Add replaced image's classes to the new SVG
                    if (typeof imgClass !== "undefined") {
                        $svg = $svg.attr("class", imgClass + " replaced-svg");
                    }

                    // Remove any invalid XML tags as per http://validator.w3.org
                    $svg = $svg.removeAttr("xmlns:a");

                    // Check if the viewport is set, else we gonna set it if we can.
                    if (
                        !$svg.attr("viewBox") &&
                        $svg.attr("height") &&
                        $svg.attr("width")
                    ) {
                        $svg.attr(
                            "viewBox",
                            "0 0 " + $svg.attr("height") + " " + $svg.attr("width")
                        );
                    }

                    // Replace image with new SVG
                    $img.replaceWith($svg);
                },
                "xml"
            );
        });


        // ONLY DEV
        // =======================================================
        if (window.localStorage.getItem('hs-builder-popover') === null) {
            $('#builderPopover').popover('show')
                .on('shown.bs.popover', function () {
                    $('.popover').last().addClass('popover-dark')
                });

            $(document).on('click', '#closeBuilderPopover', function () {
                window.localStorage.setItem('hs-builder-popover', true);
                $('#builderPopover').popover('dispose');
            });
        } else {
            $('#builderPopover').on('show.bs.popover', function () {
                return false
            });
        }
        // END ONLY DEV
        // =======================================================

        // BUILDER TOGGLE INVOKER
        // =======================================================
        $('.js-navbar-vertical-aside-toggle-invoker').click(function () {
            $('.js-navbar-vertical-aside-toggle-invoker i').tooltip('hide');
        });

        // INITIALIZATION OF MEGA MENU
        // =======================================================
        /*var megaMenu = new HSMegaMenu($('.js-mega-menu'), {
            desktop: {
                position: 'left'
            }
        }).init();*/


        // INITIALIZATION OF NAVBAR VERTICAL NAVIGATION
        // =======================================================
        var sidebar = $('.js-navbar-vertical-aside').hsSideNav();


        // INITIALIZATION OF TOOLTIP IN NAVBAR VERTICAL MENU
        // =======================================================
        $('.js-nav-tooltip-link').tooltip({boundary: 'window'})

        $(".js-nav-tooltip-link").on("show.bs.tooltip", function (e) {
            if (!$("body").hasClass("navbar-vertical-aside-mini-mode")) {
                return false;
            }
        });


        // INITIALIZATION OF UNFOLD
        // =======================================================
        $('.js-hs-unfold-invoker').each(function () {
            var unfold = new HSUnfold($(this)).init();
        });


        // INITIALIZATION OF FORM SEARCH
        // =======================================================
        $('.js-form-search').each(function () {
            new HSFormSearch($(this)).init()
        });


        // INITIALIZATION OF SELECT2
        // =======================================================
        $('.js-select2-custom').each(function () {
            var select2 = $.HSCore.components.HSSelect2.init($(this));
        });


        // INITIALIZATION OF DATERANGEPICKER
        // =======================================================
        $('.js-daterangepicker').daterangepicker();

        $('.js-daterangepicker-times').daterangepicker({
            timePicker: true,
            startDate: moment().startOf('hour'),
            endDate: moment().startOf('hour').add(32, 'hour'),
            locale: {
                format: 'M/DD hh:mm A'
            }
        });

        var start = moment();
        var end = moment();

        function cb(start, end) {
            $('#js-daterangepicker-predefined .js-daterangepicker-predefined-preview').html(start.format('MMM D') + ' - ' + end.format('MMM D, YYYY'));
        }

        $('#js-daterangepicker-predefined').daterangepicker({
            startDate: start,
            endDate: end,
            ranges: {
                'Today': [moment(), moment()],
                'Yesterday': [moment().subtract(1, 'days'), moment().subtract(1, 'days')],
                'Last 7 Days': [moment().subtract(6, 'days'), moment()],
                'Last 30 Days': [moment().subtract(29, 'days'), moment()],
                'This Month': [moment().startOf('month'), moment().endOf('month')],
                'Last Month': [moment().subtract(1, 'month').startOf('month'), moment().subtract(1, 'month').endOf('month')]
            }
        }, cb);

        cb(start, end);


        // INITIALIZATION OF CLIPBOARD
        // =======================================================
        $('.js-clipboard').each(function () {
            var clipboard = $.HSCore.components.HSClipboard.init(this);
        });
    });
</script>
<script>
    $("#reset").on('click', function () {
        let placeholderImg = $("#placeholderImg").data('img');
        $('#viewer').attr('src', placeholderImg);
        $('.spartan_remove_row').click();
    });

    function openInfoWeb() {
        var x = document.getElementById("website_info");
        if (x.style.display === "none") {
            x.style.display = "block";
        } else {
            x.style.display = "none";
        }
    }
</script>
@stack('script')


<script src="{{asset('public/assets/back-end')}}/js/bootstrap.min.js"></script>
{{-- light box --}}
<script src="{{asset('public/js/lightbox.min.js')}}"></script>
<audio id="myAudio">
    <source src="{{asset('public/assets/back-end/sound/notification.mp3')}}" type="audio/mpeg">
</audio>
<script>
    var audio = document.getElementById("myAudio");

    function playAudio() {
        audio.play();
    }

    function pauseAudio() {
        audio.pause();
    }
</script>
<script type="module">
  import { initializeApp } from "https://www.gstatic.com/firebasejs/9.6.11/firebase-app.js";
  import { getMessaging, onMessage } from "https://www.gstatic.com/firebasejs/9.6.11/firebase-messaging.js";

  async function loadFirebaseConfig() {
    const response = await fetch("/admin/business-settings/firebase-config");
    if (!response.ok) throw new Error("Failed to load Firebase config");
    return await response.json();
  }

  // ✅ Close any open modal + cleanup backdrops to prevent "freeze"
  function closeAnyOpenModal() {
    try {
      // hide all open modals
      $('.modal.show').modal('hide');
    } catch (e) {}

    // cleanup leftover backdrop/modal-open (safety)
    setTimeout(() => {
      $('.modal-backdrop').remove();
      $('body').removeClass('modal-open');
      $('body').css('padding-right', ''); // sometimes Bootstrap adds this
    }, 150);
  }

  // ✅ Show a modal safely (no repeated appendTo, no duplicate backdrops)
  function showModalSafely(selector) {
    const $m = $(selector);

    if ($m.length === 0) return;

    // move to body only once if needed
    if (!$m.parent().is('body')) $m.appendTo('body');

    // if already visible, don't re-show
    if ($m.hasClass('show')) return;

    // close others first (prevents double modal/backdrop stacking)
    closeAnyOpenModal();

    // show modal
    $m.modal({
      backdrop: true,
      keyboard: true,
      focus: true
    });

    $m.modal('show');

    // remove extra backdrops if any got created
    setTimeout(() => {
      const backs = document.querySelectorAll('.modal-backdrop');
      for (let i = 1; i < backs.length; i++) backs[i].remove();
    }, 50);
  }

  // ✅ Attach cleanup handlers once (prevents stuck backdrop)
  function attachModalCleanupHandlers() {
    const ids = ['#popup-support-modal', '#popup-modal', '#popup-customer-modal'];

    ids.forEach((id) => {
      const $m = $(id);
      if ($m.length === 0) return;

      // avoid binding multiple times
      if ($m.data('cleanupBound')) return;
      $m.data('cleanupBound', true);

      $m.on('hidden.bs.modal', function () {
        // cleanup leftover backdrop/modal-open
        $('.modal-backdrop').remove();
        $('body').removeClass('modal-open');
        $('body').css('padding-right', '');
      });
    });
  }

  try {
    const firebaseConfig = await loadFirebaseConfig();
    const app = initializeApp(firebaseConfig);
    const messaging = getMessaging(app);

    attachModalCleanupHandlers();

    onMessage(messaging, (payload) => {
      console.log("💬 FCM Message received:", payload);

      if (typeof playAudio === 'function') playAudio();

      const type = payload?.data?.type;

      if (type === 'support_ticket') {
        showModalSafely('#popup-support-modal');
      } else if (type === 'order_management') {
        showModalSafely('#popup-modal');
      } else {
        showModalSafely('#popup-customer-modal');
      }
    });

  } catch (error) {
    console.error("❌ FCM listener error:", error);
  }
</script>

<script>
    @if(\App\CPU\Helpers::get_business_settings('prompt_membership_flag') == 1  && \App\CPU\Helpers::module_permission_check('order_management') && env('APP_MODE')!='dev')
    setInterval(function () {
        $.get({
            url: '{{route('admin.get-order-data')}}',
            dataType: 'json',
            success: function (response) {
                let data = response.data;
                if (data.new_order > 0) {
                    playAudio();
                    $('#popup-modal').appendTo("body").modal('show');
                }
            },
        });
    }, 60000);
    @endif

    // function check_order() {
    //     location.href = '{{route('admin.orders.list',['status'=>'all'])}}';
    // }
    
   
    // let orderCheckInterval; 

    // @if(\App\CPU\Helpers::module_permission_check('order_management') && env('APP_MODE')!='dev')
    // orderCheckInterval = setInterval(function () {
    //     $.get({
    //         url: '{{route('admin.get-order-data')}}',
    //         dataType: 'json',
    //         success: function (response) {
    //             let data = response.data;
    //             if (data.new_order > 0) {
    //                 playAudio();
    //                 $('#popup-modal').appendTo("body").modal('show');
    //             }
    //         },
    //     });
    // }, 10000);
    
    // setInterval(function () {
    //     $.get({
    //         url: '{{route('admin.get-delay-orders')}}',
    //         dataType: 'json',
    //         success: function (response) {
    //             let data = response.data;
    //             if (data.dealy_order > 0) {
    //                 // Play sound
    //                 playAudio();
    //                 animateIcon();
    //             }
    //         },
    //     });
    // }, 60000);
    
    
    // @endif
    // @if(\App\CPU\Helpers::module_permission_check('support_section'))
    // setInterval(function () {
    //     $.get({
    //         url: '{{route('admin.get-support-tickets')}}',
    //         dataType: 'json',
    //         success: function (response) {
    //             let data = response.data;
    //             if (data.support_tickets > 0) {
    //                 playAudio();
    //                 support_animateIcon();
    //             }
    //         },
    //     });
    // }, 60000);
    // @endif
    
    function check_order() {
        location.href = '{{route('admin.orders.list',['status'=>'all'])}}';
    }
    
    function support_ticket() {
        location.href = '{{route('admin.support-ticket.view')}}';
    }
    
    function check_customer() {
        // Inject the PHP value into a JavaScript variable using Blade
        var isPromptMembershipFlagEnabled = {{ \App\CPU\Helpers::get_business_settings('prompt_membership_flag') == 1 ? 'true' : 'false' }};
    
        if (isPromptMembershipFlagEnabled) {
            location.href = '{{ route('admin.customer.pending-approval') }}';
        } else {
            location.href = '{{ route('admin.customer.list') }}';
        }
    }
    
    function closeSupportPopup() {
        $('#popup-support-modal').modal('hide');
    }
    
    function closeCustomerPopup() {
        $('#popup-customer-modal').modal('hide');
    }

    function closePopup() {
        $('#popup-modal').modal('hide');
        // clearInterval(orderCheckInterval);
    }
    
    let notificationQueue = [];
    let isShowingNotification = false;
    
    
    function triggerIconNotification(messageText, iconClass, color) {
        // Push new notification into queue
        notificationQueue.push({ messageText, iconClass, color });
        showNextNotification();
    }
    
    function showNextNotification() {
        if (isShowingNotification || notificationQueue.length === 0) return;
    
        isShowingNotification = true;
        const { messageText, iconClass, color } = notificationQueue.shift();
    
        // Create animated icon
        const animatedIcon = document.createElement("i");
        animatedIcon.className = `${iconClass} move-center`;
        animatedIcon.style.color = color;
        document.body.appendChild(animatedIcon);
    
        // Show notification message
        const message = document.createElement("div");
        message.className = "notification";
        message.setAttribute("role", "alert");
        message.setAttribute("aria-live", "assertive");
        message.textContent = messageText;
        document.body.appendChild(message);
    
        // Remove after 5 seconds and show next
        setTimeout(() => {
            animatedIcon.remove();
            message.remove();
            isShowingNotification = false;
            showNextNotification(); // Check if another notification is waiting
        }, 5000);
    }
    
    // Wrapper functions
    function animateIcon() {
        triggerIconNotification(
            "You have delayed orders. Please check!",
            "tio-notifications",   // Clock icon
            "#FFD700"        // Red
        );
    }
    
    function support_animateIcon() {
        triggerIconNotification(
            "Customer has raised a new support ticket on the website!",
            "tio-chat",  // Ticket icon
            "#28a745"             // Green
        );
    }
 
    
</script>
<script>
    $("#search-bar-input").keyup(function () {
        $("#search-card").css("display", "block");
        let key = $("#search-bar-input").val();
        if (key.length > 0) {
            $.get({
                url: '{{url('/')}}/admin/search-function/',
                dataType: 'json',
                data: {
                    key: key
                },
                beforeSend: function () {
                    $('#loading').show();
                },
                success: function (data) {
                    $('#search-result-box').empty().html(data.result)
                },
                complete: function () {
                    $('#loading').hide();
                },
            });
        } else {
            $('#search-result-box').empty();
        }
    });

    $(document).mouseup(function (e) {
        var container = $("#search-card");
        if (!container.is(e.target) && container.has(e.target).length === 0) {
            container.hide();
        }
    });

    function form_alert(id, message) {
        Swal.fire({
            title: '{{\App\CPU\translate('Are you sure')}}?',
            text: message,
            type: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            cancelButtonText: 'No',
            confirmButtonText: 'Yes',
            reverseButtons: true
        }).then((result) => {
            if (result.value) {
                $('#' + id).submit()
            }
        })
    }
    
    
    function getCities(country_code){
        debugger;
        $('#company_city').html('<option value="">{{ \App\CPU\translate("Loading...") }}</option>');
        if(country_code){
            $.ajax({
                url: '{{ route("admin.getCitiesByCountry") }}', // Your API route
                type: 'GET',
                data: { country_code: country_code }, // Send country name
                success: function (response) {
                    console.log(response);
                    $('#company_city').empty(); // Clear existing options

                    if (response.status == 1) {
                        $('#company_city').append('<option value=null>{{ \App\CPU\translate("Select a city") }}</option>');
                        $.each(response.data, function (index, city) {
                            $('#company_city').append('<option value="' + city.name + '">' + city.name + '</option>');
                        });
                    } else {
                        $('#company_city').append('<option value="">{{ \App\CPU\translate("No cities found") }}</option>');
                    }

                    $('#company_city').select2(); // Reinitialize Select2
                },
                error: function () {
                    alert('{{ \App\CPU\translate("Error fetching cities") }}');
                }
            });
            
        }else{
            $('#company_city').html('<option value="">{{ \App\CPU\translate("Select a country first") }}</option>');
        }
    }
    
    function getCountryName(){
        debugger;
        let country = $('#country').val();
        return country;
    }
    
    
    function getAreas(city_code){
        debugger;
        $('#area').html('<option value="">{{ \App\CPU\translate("Loading...") }}</option>');
        if(city_code){
            $.ajax({
                url: '{{ route("admin.getAreasByCities") }}', // Your API route
                type: 'GET',
                data: { city_code: city_code }, // Send country name
                success: function (response) {
                    $('#area').empty(); // Clear existing options

                    if (response.status == 1) {
                        $('#area').append('<option value=null>{{ \App\CPU\translate("Select a Area") }}</option>');
                        $.each(response.data, function (index, area) {
                            $('#area').append('<option value="' + area.name + '">' + area.name + '</option>');
                        });
                    } else {
                        $('#area').append('<option value="">{{ \App\CPU\translate("No cities found") }}</option>');
                    }

                    $('#area').select2(); // Reinitialize Select2
                },
                error: function () {
                    alert('{{ \App\CPU\translate("Error fetching areas") }}');
                }
            });
            
        }else{
            $('#area').html('<option value="">{{ \App\CPU\translate("Select a city first") }}</option>');
        }
    }
    
    function getCityName(){
        debugger;
        let city = $('#company_city').val();
        return city;
    }
    
    function change_cancellation_reason(value) {
        let reasonInput = document.getElementById("enter_reason");
        let reasonForm = document.getElementById("enter_reason_form");
    
        if (value === '0') {
            reasonForm.style.display = "block"; // Show the form
            reasonInput.setAttribute("required", "required");
        } else {
            reasonInput.value = ''; // Clear the input field
            reasonInput.removeAttribute("required"); // Remove required attribute
            reasonForm.style.display = "none"; // Hide the form
        }
    }
    
    function setOrderId(orderId,status) {
        debugger;
        document.getElementById("current_cancel_order_id").value = orderId;
        document.getElementById("current_cancel_order_status").value = status;
        $('#cancellationReasonModel').modal('show');
        
    }
    
    function setRejectionOrderId(orderId) {
        document.getElementById("rejection_order_id").value = orderId;
        $('#rejectionReasonModel').modal('show');
        
    }
    
    function branch_id_change(id) {
        $.ajax({
            url: '{{ url('/admin/orders/branch-change') }}',
            type: 'GET',
            dataType: 'json',
            data: { id: id },
            beforeSend: function () {
                $('#loading').show();
            },
            success: function (response) {
                if (response.status === 1) {
                    Swal.fire({
                        icon: 'success',
                        title: response.title,
                        text: response.message,
                        confirmButtonText: 'OK'
                    }).then(() => {
                        window.location.href = "{{ route('admin.dashboard') }}";
                    });
                } else {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Warning',
                        text: 'Unable to switch branch.'
                    });
                }
            },
            error: function (xhr, status, error) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Something went wrong while switching branches.'
                });
            },
            complete: function () {
                $('#loading').hide();
            }
        });
    }
    
    
    function validatePhone(input) {
        const countryCode = document.getElementById('country_code').value;
        const errorElement = document.getElementById('phoneError');
        let value = input.value.replace(/\D/g, ''); // keep only digits
    
        // Prevent leading zero
        if (value.startsWith("0")) {
            errorElement.textContent = "Phone number should not start with 0.";
            errorElement.style.display = "block";
            input.value = "";
            return false;
        }
    
        let isValid = true;
        let regex, minLength, maxLength, countryName;
    
        // Country-specific validation
        if (countryCode === '+91') { // India
            regex = /^[6-9]\d{9}$/; // must start with 6-9 and have 10 digits
            minLength = maxLength = 10;
            countryName = 'India';
        } else if (countryCode === '+971') { // UAE
            regex = /^(50|51|52|54|55|56|58)\d{7}$/; // must start with valid UAE prefixes
            minLength = maxLength = 9;
            countryName = 'UAE';
        } else {
            // default fallback
            regex = /^\d{9,15}$/;
            minLength = 9;
            maxLength = 15;
            countryName = 'selected country';
        }
    
        // Enforce max length
        if (value.length > maxLength) {
            value = value.substring(0, maxLength);
        }
        input.value = value;
    
        // Validate with regex
        if (!regex.test(value)) {
            errorElement.textContent = `Please enter a valid ${countryName} phone number (${minLength} digits).`;
            errorElement.style.display = "block";
            isValid = false;
        } else {
            errorElement.style.display = "none";
            isValid = true;
        }
    
        return isValid;
    }
    
    document.querySelectorAll('[data-bs-dismiss="modal"]').forEach(button => {
        button.addEventListener('click', function () {
            var modalEl = document.getElementById('cancellationReasonModel');
            var modal = bootstrap.Modal.getInstance(modalEl);
            if (modal) {
                modal.hide();
            }
        });
    });
</script>

<script>
    function call_demo() {
        toastr.info('{{\App\CPU\translate('Update option is disabled for demo')}}!', {
            CloseButton: true,
            ProgressBar: true
        });
    }
</script>

<!-- IE Support -->
<script>
    if (/MSIE \d|Trident.*rv:/.test(navigator.userAgent)) document.write('<script src="{{asset('public/assets/back-end')}}/vendor/babel-polyfill/polyfill.min.js"><\/script>');
</script>
@stack('script_2')

<!-- ck editor -->

<!-- ck editor -->

<!-- <script>
    initSample();
</script> -->

<script>

</script>
<script>
    function getRndInteger() {
        return Math.floor(Math.random() * 90000) + 100000;
    }
</script>
</body>
</html>
