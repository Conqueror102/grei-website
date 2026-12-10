<x-filament-panels::page>
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">@foreach($this->metrics() as $label=>$count)<x-filament::section><p class="text-sm text-gray-500">{{ $label }}</p><p class="mt-2 text-3xl font-semibold">{{ number_format($count) }}</p></x-filament::section>@endforeach</div>
    <x-filament::section heading="GREI administration"><p>Prepare content as drafts, preview it, and publish when approved. Manage enquiries and follow-ups from the inbox. Stay requests continue through WhatsApp and the separate booking system.</p></x-filament::section>
    @if(auth()->user()->hasAdminPermission('audit.view'))<x-filament::section heading="Needs attention">@forelse($this->issues() as $issue)<p class="py-2">{{ $issue }}</p>@empty<p>No operational issues detected.</p>@endforelse</x-filament::section>@endif
</x-filament-panels::page>
