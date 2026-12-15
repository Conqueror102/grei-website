@php($sent = session('enquiry_sent') && session('enquiry_flow') === 'stay-list')
<x-layouts.app title="List your property with GREI Stays" description="Submit your furnished property for consideration by GREI Stays." :confirm="false">
    <section class="bg-white">
        <div class="grid grid-cols-1 lg:grid-cols-12 min-h-[calc(100vh-80px)]">
            <aside class="lg:col-span-5 relative min-h-[280px] lg:min-h-full bg-[#EAEAEA]">
                <x-img :src="config('grei.images.pillar_stays')" alt="A furnished residence" :eager="true" class="absolute inset-0 w-full h-full object-cover" />
                <div class="absolute inset-0 bg-gradient-to-t from-black/65 to-transparent"></div>
                <div class="relative p-8 md:p-12 flex flex-col justify-end h-full min-h-[280px]">
                    <p class="text-white/80 text-[11px] uppercase tracking-[0.12em]">GREI Stays</p>
                    <p class="mt-4 text-white text-[28px] leading-[1.15] max-w-sm">A considered approach<br>to your property.</p>
                </div>
            </aside>
            <div class="lg:col-span-7 px-6 md:px-12 py-12 md:py-16">
                <div class="max-w-[620px] mx-auto">
                    <x-back-link :href="route('stays.index')">Explore Stays</x-back-link>
                    <h1 class="mt-8 text-[clamp(2rem,4vw,3rem)] leading-[1.1] tracking-[-0.03em]">List your property<br>with GREI Stays</h1>
                    <p class="mt-5 text-[14px] text-[#6E6E6E] leading-relaxed">Tell us about your apartment, house or villa for consideration by GREI Stays.</p>
                    @if ($sent)
                        <div class="mt-9 border border-[#EAEAEA] bg-[#F7F7F7] p-7" role="status">
                            <h2 class="text-xl">Thank you for your interest in GREI Stays.</h2>
                            <p class="mt-4 text-[14px] leading-relaxed text-[#6E6E6E]">Your property enquiry has been received. Our team will review your submission and respond within 24–48 business hours.</p>
                        </div>
                    @else
                        <form method="POST" action="{{ route('enquiries.store') }}" class="mt-9 space-y-6">
                            @csrf
                            <input type="hidden" name="type" value="stay_owner">
                            <input type="hidden" name="booking_type" value="stay-list">
                            <div class="hidden" aria-hidden="true"><input name="website" tabindex="-1" autocomplete="off"></div>
                            @if ($errors->any())<div role="alert" class="bg-red-50 text-red-700 border border-red-200 p-4 text-sm">{{ $errors->first() }}</div>@endif
                            <label class="block"><span class="zr-label">Full name</span><input name="name" value="{{ old('name') }}" required maxlength="120" autocomplete="name" class="zr-input"></label>
                            <div class="grid sm:grid-cols-2 gap-5">
                                <label><span class="zr-label">Email</span><input name="email" type="email" value="{{ old('email') }}" required maxlength="190" autocomplete="email" class="zr-input"></label>
                                <label><span class="zr-label">Phone number</span><input name="phone" type="tel" value="{{ old('phone') }}" required maxlength="40" autocomplete="tel" class="zr-input"></label>
                            </div>
                            <label class="block"><span class="zr-label">Property location</span><input name="location" value="{{ old('location') }}" required maxlength="120" placeholder="Area and city" class="zr-input"></label>
                            <div class="grid sm:grid-cols-2 gap-5">
                                <label><span class="zr-label">Property type</span><select name="property_type" required class="zr-input"><option value="">Select a property type</option>@foreach (['Apartment', 'House', 'Villa', 'Other'] as $type)<option @selected(old('property_type') === $type)>{{ $type }}</option>@endforeach</select></label>
                                <label><span class="zr-label">Proposed nightly rate ({{ config('grei.currency.code') }})</span><input name="proposed_nightly_rate" type="number" min="0.01" max="999999999.99" step="0.01" value="{{ old('proposed_nightly_rate') }}" required class="zr-input"></label>
                            </div>
                            <fieldset><legend class="zr-label">Are you interested in GREI's property management services?</legend><div class="flex gap-3">@foreach (['yes' => 'Yes', 'no' => 'No'] as $value => $label)<label class="zr-choice"><input type="radio" name="property_management" value="{{ $value }}" @checked(old('property_management') === $value) required><span>{{ $label }}</span></label>@endforeach</div></fieldset>
                            <label class="block"><span class="zr-label">Additional note (optional)</span><textarea name="message" rows="4" maxlength="3000" class="zr-input resize-none">{{ old('message') }}</textarea></label>
                            <div class="flex items-center justify-between gap-4"><p class="text-[12px] text-[#8A8A8A]">We respond within 24–48 business hours.</p><button type="submit" class="zr-btn-dark">Submit</button></div>
                        </form>
                    @endif
                    <div class="mt-12 pt-7 border-t border-[#EFEFEF]"><x-contact-links /></div>
                </div>
            </div>
        </div>
    </section>
</x-layouts.app>
