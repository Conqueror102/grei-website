@php($topics = ['property' => 'Property enquiry', 'interiors' => 'Interior design', 'stays' => 'Short stay', 'corporate' => 'Corporate stays'])
<x-layouts.app :admin-preview="$adminPreview ?? false" :title="\App\Support\PageContent::get('contact', 'copy_001')" :description="\App\Support\PageContent::get('contact', 'copy_002')">
    <x-hero :title="\App\Support\PageContent::get('contact', 'copy_003')" cta="Book a call" modal="modal-call" :framed="true"
        :image="config('grei.images.contact')" alt="Sunlit meeting room with a long timber table and floor-to-ceiling windows"
        :eyebrow="\App\Support\PageContent::get('contact', 'copy_004')" icon="chats-circle"
        :text="\App\Support\PageContent::get('contact', 'copy_005')"
        :chips="[['envelope-simple', 'Email'], ['phone', 'Phone'], ['whatsapp-logo', 'WhatsApp chat']]"
        :card="[['clock', 'Reply in one day', 'Monday to Friday'], ['user-circle', 'A named advisor', 'One point of contact'], ['shield-check', 'No obligation', 'Just a conversation']]" />

    <section id="enquiry" class="scroll-mt-24 bg-[#F5F5F5] pt-16 md:pt-20 pb-20 md:pb-28">
        <div class="max-w-[1320px] mx-auto px-6 md:px-12">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
                <div class="lg:col-span-7 bg-white border border-[#EAEAEA] p-8 sm:p-10">
                    <h2 class="text-[22px] font-normal tracking-[-0.02em] mb-6">Send an enquiry</h2>
                    <x-consult-form :topic="$topics[$topic] ?? 'General enquiry'" :cancel="false" submit="Send Enquiry" message-label="How can we help?" />
                </div>
                <div class="lg:col-span-5 bg-white border border-[#EAEAEA] p-8 sm:p-10 flex flex-col">
                    <img src="{{ asset('images/brand/grei-mark-dark-tight.png') }}" alt="" class="h-12 w-auto self-start">
                    <div class="mt-8"><x-contact-links :show-address="true" /></div>
                    <div class="mt-auto pt-8 flex flex-wrap gap-3">
                        <button type="button" data-open-modal="modal-call" class="zr-btn-dark">Book a call</button>
                        <button type="button" data-open-modal="modal-list" class="zr-btn-outline">List a property</button>
                    </div>
                </div>
            </div>
        </div>
    </section>
</x-layouts.app>
