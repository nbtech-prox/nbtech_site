@component('mail::message')
# Novo testemunho recebido

Recebeste um novo testemunho através do site NBTech. Ficará pendente até ser aprovado.

@component('mail::panel')
**Nome:** {{ $testimonial->name }}  
**Empresa:** {{ $testimonial->company ?: '—' }}  
**Website:** {{ $testimonial->company_url ?: '—' }}  
**Pontuação:** {{ $testimonial->rating }} / 5
@endcomponent

## Testemunho

{{ $testimonial->quote }}

@component('mail::button', ['url' => route('admin.testimonials.edit', $testimonial)])
Ver no painel admin
@endcomponent

Obrigado,  
{{ config('app.name') }}
@endcomponent
