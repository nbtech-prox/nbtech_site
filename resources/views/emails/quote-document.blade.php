@component('mail::message')
# {{ $documentType }} {{ $documentNumber }}

Segue em anexo o documento PDF referente ao projeto **{{ $quote->title }}** ({{ $quote->client_name }}).

@component('mail::panel')
**Documento:** {{ $documentType }}  
**Número:** {{ $documentNumber }}  
**Cliente:** {{ $quote->client_name }}  
**Total:** € {{ number_format((float) $quote->total, 2, ',', '.') }}
@endcomponent

Qualquer dúvida, basta responder a este email.

Obrigado,  
{{ config('app.name') }}
@endcomponent
