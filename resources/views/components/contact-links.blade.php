@props(['showAddress' => false])
@php
    $email = \App\Support\ContactLinks::email();
    $phone = \App\Support\ContactLinks::phone();
    $whatsapp = \App\Support\ContactLinks::whatsapp();
@endphp
<ul class="space-y-5 text-[13px]">
    @if ($email)
        <li class="flex gap-3"><i class="ph-duotone ph-envelope-simple text-[18px] text-[#8C8C8C]"></i><span><span class="block text-[11px] text-[#8A8A8A]">Email</span><a class="hover:underline" href="{{ $email }}">{{ config('grei.contact.email') }}</a></span></li>
    @endif
    @if ($phone)
        <li class="flex gap-3"><i class="ph-duotone ph-phone text-[18px] text-[#8C8C8C]"></i><span><span class="block text-[11px] text-[#8A8A8A]">Phone</span><a class="hover:underline" href="{{ $phone }}">{{ config('grei.contact.phone') }}</a></span></li>
    @endif
    @if ($whatsapp)
        <li class="flex gap-3"><i class="ph-duotone ph-whatsapp-logo text-[18px] text-[#8C8C8C]"></i><span><span class="block text-[11px] text-[#8A8A8A]">WhatsApp</span><a class="hover:underline" href="{{ $whatsapp }}">Chat with GREI</a></span></li>
    @endif
    @if (! $email && ! $phone && ! $whatsapp)
        <li class="text-[#6E6E6E] leading-[1.6]">Send an enquiry or <a class="underline underline-offset-4" href="{{ route('book', ['for' => 'call']) }}">request a phone conversation</a> with the GREI team.</li>
    @endif
    @if ($showAddress && config('grei.contact.address') && config('grei.contact.address') !== 'Studio address to be confirmed')
        <li class="flex gap-3"><i class="ph-duotone ph-map-pin text-[18px] text-[#8C8C8C]"></i><span><span class="block text-[11px] text-[#8A8A8A]">Studio</span>{{ config('grei.contact.address') }}</span></li>
    @endif
    <li class="flex gap-3"><i class="ph-duotone ph-clock text-[18px] text-[#8C8C8C]"></i><span><span class="block text-[11px] text-[#8A8A8A]">Hours</span>{{ config('grei.contact.hours') }}</span></li>
</ul>
