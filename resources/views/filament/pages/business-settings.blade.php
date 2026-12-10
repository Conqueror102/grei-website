<x-filament-panels::page>
    <x-filament::section heading="Business details">
        <p class="mb-6 text-sm text-gray-500">These details power the public website. Empty contact fields remain hidden. A WhatsApp handoff does not confirm that a message was sent.</p>
        <dl class="grid gap-6 md:grid-cols-2">@foreach($this->details() as $label=>$value)<div><dt class="text-sm text-gray-500">{{ $label }}</dt><dd class="mt-1 font-medium break-all">{{ $value }}</dd></div>@endforeach</dl>
    </x-filament::section>
    <x-filament::section heading="Check contact destinations">
        <div class="flex flex-wrap gap-4">
            @if($url=\App\Support\ContactLinks::email())<a href="{{ $url }}">Open email</a>@endif
            @if($url=\App\Support\ContactLinks::phone())<a href="{{ $url }}">Open phone</a>@endif
            @if($url=\App\Support\ContactLinks::whatsapp('Hello GREI, this is a contact-link test.'))<a href="{{ $url }}" target="_blank" rel="noopener noreferrer">Preview WhatsApp link</a>@endif
            @foreach(\App\Support\ContactLinks::socialLinks() as $link)<a href="{{ $link['url'] }}" target="_blank" rel="noopener noreferrer">{{ $link['label'] }}</a>@endforeach
        </div>
    </x-filament::section>
</x-filament-panels::page>
