@component('mail::message')

{{-- Company Logo --}}
@if(!empty($company_web_logo))
<img height="100" src="{{ url("storage/app/public/company/$company_web_logo") }}" alt="{{ $company_name }} Logo">
@endif

# Thank you for your patience.

We are writing to inform you that your concern – **"{{ $ticket->description }}"** – has been resolved.

---

**Ticket Status:** Resolved and Closed  
@component('mail::button', ['url' => url('/support-ticket/'.$ticket->id)])
View Ticket
@endcomponent

---

If you face any further issues or have additional concerns, please feel free to reach out again.  
We are here to help.

Best Regards,  
**Support Team**  
({{ $company_name }})

@endcomponent
