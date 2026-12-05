@php
    $sponsorsCollection = collect($sponsors ?? []);
    $mainSponsors = $sponsorsCollection->where('tier', 'main')->values();
    $otherSponsors = $sponsorsCollection->where('tier', '!=', 'main')->values();
@endphp

@if($sponsorsCollection->isNotEmpty())
    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 sm:p-8">
        <div class="flex items-center justify-center gap-4 mb-6">
            <div class="h-px flex-1 bg-gradient-to-r from-transparent via-slate-200 to-slate-200"></div>
            <div class="inline-flex items-center gap-2 text-[11px] font-extrabold uppercase tracking-[0.15em] text-slate-500 text-center">
                <i class="fa-solid fa-star text-pmr-primary text-xs"></i>
                <span>Didukung Oleh &amp; Sponsor Resmi Kegiatan</span>
            </div>
            <div class="h-px flex-1 bg-gradient-to-l from-transparent via-slate-200 to-slate-200"></div>
        </div>

        <div class="space-y-8">
            @if($mainSponsors->isNotEmpty())
                <div class="flex flex-wrap items-stretch justify-center gap-5 sm:gap-6">
                    @foreach($mainSponsors as $sponsor)
                        @php $tag = $sponsor->website_url ? 'a' : 'div'; @endphp
                        <{{ $tag }}
                            @if($sponsor->website_url) href="{{ $sponsor->website_url }}" target="_blank" rel="noopener noreferrer" @endif
                            class="relative group bg-gradient-to-b from-white to-amber-50/70 border border-amber-300/90 hover:border-amber-400 rounded-2xl px-4 pt-6 pb-4 w-full sm:w-[340px] md:w-[380px] flex flex-col items-center justify-center text-center gap-3 shadow-xs hover:shadow-md transition"
                            title="{{ $sponsor->name }}{{ $sponsor->subtitle ? ' — '.$sponsor->subtitle : '' }}">
                            <span class="absolute -top-2.5 left-1/2 -translate-x-1/2 bg-amber-500 text-white text-[9px] font-black uppercase tracking-widest px-3 py-0.5 rounded-full whitespace-nowrap shadow-2xs">
                                Sponsor Utama
                            </span>
                            <div class="h-40 sm:h-48 w-full flex items-center justify-center">
                                <img src="{{ $sponsor->logo_url }}" alt="{{ $sponsor->name }}" class="w-full h-full object-contain group-hover:scale-105 transition-transform duration-200">
                            </div>
                            <div class="w-full min-w-0 pt-2 border-t border-amber-200/60">
                                <div class="text-xs sm:text-sm font-extrabold text-slate-900 leading-tight truncate">{{ $sponsor->name }}</div>
                                @if($sponsor->subtitle)
                                    <div class="text-[11px] font-semibold text-slate-500 truncate mt-0.5">{{ $sponsor->subtitle }}</div>
                                @endif
                            </div>
                        </{{ $tag }}>
                    @endforeach
                </div>
            @endif

            @if($otherSponsors->isNotEmpty())
                <div class="flex flex-wrap items-stretch justify-center gap-4 sm:gap-5">
                    @foreach($otherSponsors as $sponsor)
                        @php $tag = $sponsor->website_url ? 'a' : 'div'; @endphp
                        <{{ $tag }}
                            @if($sponsor->website_url) href="{{ $sponsor->website_url }}" target="_blank" rel="noopener noreferrer" @endif
                            class="group bg-slate-50/90 hover:bg-white border border-slate-200/90 hover:border-slate-300 rounded-2xl px-3 py-3.5 w-[calc(50%-0.5rem)] sm:w-[230px] md:w-[260px] flex flex-col items-center justify-center text-center gap-2 transition shadow-2xs hover:shadow-sm"
                            title="{{ $sponsor->name }}{{ $sponsor->subtitle ? ' — '.$sponsor->subtitle : '' }}">
                            <div class="h-28 sm:h-36 w-full flex items-center justify-center">
                                <img src="{{ $sponsor->logo_url }}" alt="{{ $sponsor->name }}" class="w-full h-full object-contain group-hover:scale-105 transition-transform duration-200">
                            </div>
                            <div class="w-full min-w-0">
                                <div class="text-xs font-bold text-slate-700 leading-tight truncate">{{ $sponsor->name }}</div>
                            </div>
                        </{{ $tag }}>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
@endif
