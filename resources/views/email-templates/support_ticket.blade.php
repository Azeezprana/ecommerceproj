@component('mail::message')

{{-- Company Logo --}}
@if(!empty($company_web_logo))
<img height="40" src="{{ asset("storage/app/public/company/$company_web_logo") }}" alt="{{ $company_name }} Logo">
@endif

# Dear {{ $user->f_name }},

Thank you for reaching out to us.  
Your support ticket has been successfully registered. 🎫

---

@component('mail::panel')
**Your Concern:**  
{{ $ticket->description }}
@endcomponent

@component('mail::panel')
**{{ $company_name }} Team Response:**  
We are sorry for the inconvenience.  
Our team will resolve this within **24 hours**.
@endcomponent

---

**Ticket Status:** `In Progress`

@component('mail::button', ['url' => url('/support-ticket/'.$ticket->id)])
View Ticket
@endcomponent

Thanks & Regards,  
**Support Team**  
({{ $company_name }})

@endcomponent
