<x-layouts.app :admin-preview="$adminPreview ?? false" :title="\App\Support\PageContent::get('about', 'copy_001')" :description="\App\Support\PageContent::get('about', 'copy_002')">
    <x-hero :title="\App\Support\PageContent::get('about', 'copy_003')" cta="Book a call" modal="modal-call" :image="config('grei.images.about_hero')" :framed="true"
        alt="Bright design studio with soft seating and timber shelving"
        :eyebrow="\App\Support\PageContent::get('about', 'copy_004')" icon="compass-tool"
        :chips="[['buildings', 'Real estate'], ['armchair', 'Interiors'], ['bed', 'Stays']]"
        :card="[['users-three', 'One team', 'Property, design, hosting'], ['seal-check', 'One standard', 'From brief to handover'], ['map-pin-line', 'Local insight', 'Advised privately']]"
        :text="\App\Support\PageContent::get('about', 'copy_005')" />

    <section class="bg-[#F5F5F5] pt-20 md:pt-24 pb-16 md:pb-20">
        <div class="max-w-[1320px] mx-auto px-6 md:px-12">
            <x-split-head :title="\App\Support\PageContent::get('about', 'copy_006')">
                {{ \App\Support\PageContent::get('about', 'copy_011') }}
            </x-split-head>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                @foreach ([
                    ['magnifying-glass', 'Discover Real Estate', \App\Support\PageContent::get('about', 'copy_014'), route('real-estate.index')],
                    ['paint-brush-household', 'Transform Interiors', \App\Support\PageContent::get('about', 'copy_015'), route('interiors.index')],
                    ['key', 'Experience Stays', \App\Support\PageContent::get('about', 'copy_016'), route('stays.index')],
                ] as [$icon, $h, $t, $href])
                    <a href="{{ $href }}" class="group bg-white border border-[#EAEAEA] hover:border-[#D0D0D0] transition-colors p-6 md:p-7 flex flex-col">
                        <i class="ph-duotone ph-{{ $icon }} text-[26px] text-[#111111]"></i>
                        <h3 class="mt-5 text-[15px] font-medium tracking-[-0.01em]">{{ $h }}</h3>
                        <p class="mt-2 text-[13px] leading-[1.6] text-[#737373]">{{ $t }}</p>
                        <span class="mt-6 pt-4 border-t border-[#F2F2F2] text-[11px] text-[#737373] inline-flex items-center gap-1.5 group-hover:text-[#111111]">Explore <i class="ph-duotone ph-arrow-right text-[12px]"></i></span>
                    </a>
                @endforeach
            </div>

            <div class="mt-6 grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="bg-white border border-[#EAEAEA] p-8 sm:p-10">
                    <p class="text-[11px] font-medium tracking-[0.08em] uppercase text-[#8A8A8A]">Vision</p>
                    <p class="mt-3 text-[20px] leading-[1.4] tracking-[-0.015em]">{{ \App\Support\PageContent::get('about', 'copy_009') }}</p>
                </div>
                <div class="bg-white border border-[#EAEAEA] p-8 sm:p-10">
                    <p class="text-[11px] font-medium tracking-[0.08em] uppercase text-[#8A8A8A]">Mission</p>
                    <p class="mt-3 text-[20px] leading-[1.4] tracking-[-0.015em]">{{ \App\Support\PageContent::get('about', 'copy_010') }}</p>
                </div>
            </div>
        </div>
    </section>

    <section class="bg-white pt-20 md:pt-24 pb-16 md:pb-20">
        <div class="max-w-[1320px] mx-auto px-6 md:px-12">
            <x-split-head :title="\App\Support\PageContent::get('about', 'copy_007')">{{ \App\Support\PageContent::get('about', 'copy_012') }}</x-split-head>
            <div class="grid grid-cols-2 md:grid-cols-5 border border-[#EAEAEA]">
                @foreach ([['Trustworthy', 'handshake'], ['Refined', 'diamond'], ['Intentional', 'target'], ['Considered', 'compass-tool'], ['Contemporary', 'sparkle']] as $i => [$v, $icon])
                    <div class="p-6 {{ $i ? 'border-l border-[#F2F2F2]' : '' }} {{ $i >= 2 ? 'max-md:border-t' : '' }}">
                        <i class="ph-duotone ph-{{ $icon }} text-[22px]"></i>
                        <p class="mt-4 text-[15px] font-medium">{{ $v }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <x-feature :title="\App\Support\PageContent::get('about', 'copy_008')" :image="config('grei.images.about_team')" button="Free phone consult" modal="modal-consult" pad="pt-20 pb-20 md:pb-28">
        {{ \App\Support\PageContent::get('about', 'copy_013') }}
    </x-feature>
</x-layouts.app>
