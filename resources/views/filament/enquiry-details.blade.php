@php($enquiry = $getRecord())
@if($enquiry && auth()->user()->can('view',$enquiry))
<div class="space-y-4">
    <dl class="grid gap-4 md:grid-cols-2">@foreach(['name'=>'Name','email'=>'Email','phone'=>'Phone','type'=>'Type','topic'=>'Topic','created_at'=>'Submitted'] as $key=>$label)<div><dt class="text-sm text-gray-500">{{ $label }}</dt><dd>{{ $enquiry->$key ?: '—' }}</dd></div>@endforeach</dl>
    @if($enquiry->subject)<p>Listing: {{ $enquiry->subject->title }}</p>@endif
    <p class="whitespace-pre-wrap">{{ $enquiry->message }}</p>
    @foreach($enquiry->meta ?? [] as $key=>$value)<p><strong>{{ ucwords(str_replace('_',' ',$key)) }}:</strong> {{ is_scalar($value)?$value:json_encode($value) }}</p>@endforeach
    <div class="flex gap-4"><a href="mailto:{{ $enquiry->email }}">Compose email</a>@if(preg_match('/^[1-9]\d{6,14}$/D', $digits=preg_replace('/\D/','',$enquiry->phone ?? '')))<a href="https://wa.me/{{ $digits }}" target="_blank" rel="noopener noreferrer">Open WhatsApp</a>@endif</div>
    <p class="text-sm text-gray-500">Contact actions open your email or WhatsApp app. Saving an enquiry never sends a customer message.</p>
    <h3 class="font-semibold">Private team notes</h3>
    @forelse($enquiry->notes()->with('author')->oldest()->get() as $note)<div class="border-t border-gray-200 py-3"><p class="text-sm text-gray-500">{{ $note->author?->name ?? 'Former staff' }} · {{ $note->created_at }}</p><p class="whitespace-pre-wrap">{{ $note->body }}</p></div>@empty<p>No notes yet.</p>@endforelse
</div>
@endif
