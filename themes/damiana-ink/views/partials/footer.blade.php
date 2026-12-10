@php
    $locale = app()->getLocale();
    $brand = current_brand();
    $siteName = $brand?->name ?: setting('site_name', config('app.name'));
    $logoUrl = ($brand && $brand->hasCustomLogo())
        ? ($brand->logo_dark_url ?: $brand->logo_light_url)
        : (file_exists(public_path('logo.png')) ? '/logo.png' : '');
    $homeUrl = $locale === default_locale() ? '/' : '/' . $locale;
    $footerItems = app(\Celios\Core\Services\MenuResolverService::class)->getMenuForLocation('footer', $locale);
    $socialLinks = is_array($brand?->social_links) ? array_filter($brand->social_links) : [];
    $copyrightText = trim((string) ($brand?->copyright_text ?? ''));
@endphp

<footer class="bg-black text-white py-12 border-t border-gray-900 font-body">
    <div class="container mx-auto px-4 text-center sm:px-16">

        <div class="mb-8">
            <a href="{{ $homeUrl }}">
                @if($logoUrl !== '')
                    <img
                        src="{{ $logoUrl }}"
                        alt="{{ $siteName }}"
                        class="h-12 sm:h-16 mx-auto object-contain hover:opacity-80 transition-opacity"
                    >
                @else
                    <span class="font-heading text-xl uppercase tracking-widest text-white">{{ $siteName }}</span>
                @endif
            </a>
        </div>

        @if($footerItems->isNotEmpty())
            <nav class="flex flex-col sm:flex-row justify-center items-center gap-y-4 sm:gap-x-8 mb-8 text-sm uppercase tracking-widest">
                @foreach($footerItems as $item)
                    <a href="{{ $item['url'] ?? '#' }}"
                       target="{{ $item['target'] ?? '_self' }}"
                       class="hover:text-gray-400 transition-colors">
                        {{ $item['title'] ?? '' }}
                    </a>
                @endforeach
            </nav>
        @endif

        @if(!empty($socialLinks))
            <div class="flex justify-center gap-x-8 mb-8 text-white">
                @foreach($socialLinks as $platform => $url)
                    @php $platformKey = strtolower(trim((string) $platform)); @endphp
                    <a href="{{ $url }}"
                       target="_blank"
                       rel="noopener noreferrer"
                       aria-label="{{ ucfirst($platformKey) }}"
                       class="hover:text-gray-400 transition-colors">
                        @if($platformKey === 'instagram')
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                <rect width="20" height="20" x="2" y="2" rx="5" ry="5"/>
                                <path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/>
                                <line x1="17.5" x2="17.51" y1="6.5" y2="6.5"/>
                            </svg>
                        @elseif($platformKey === 'facebook')
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/>
                            </svg>
                        @elseif(in_array($platformKey, ['x', 'twitter'], true))
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M4 4l11.733 16h4.267l-11.733 -16z"/>
                                <path d="M4 20l6.768 -6.768m2.46 -2.46l6.772 -6.772"/>
                            </svg>
                        @elseif($platformKey === 'youtube')
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M22.54 6.42a2.78 2.78 0 0 0-1.94-2C18.88 4 12 4 12 4s-6.88 0-8.6.46a2.78 2.78 0 0 0-1.94 2A29 29 0 0 0 1 11.75a29 29 0 0 0 .46 5.33A2.78 2.78 0 0 0 3.4 19c1.72.46 8.6.46 8.6.46s6.88 0 8.6-.46a2.78 2.78 0 0 0 1.94-2 29 29 0 0 0 .46-5.25 29 29 0 0 0-.46-5.33z"/>
                                <polygon points="9.75 15.02 15.5 11.75 9.75 8.48 9.75 15.02"/>
                            </svg>
                        @else
                            <span class="text-xs uppercase tracking-widest">{{ ucfirst($platformKey) }}</span>
                        @endif
                    </a>
                @endforeach
            </div>
        @endif

        <div class="text-[10px] text-gray-300 uppercase tracking-widest space-y-2">
            <div>&copy; {{ date('Y') }} {{ $copyrightText !== '' ? $copyrightText : $siteName }}</div>
            <div>
                Powered by
                <a href="https://celioscms.com"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="hover:text-white transition-colors">
                    Celios
                </a>
            </div>
        </div>
    </div>
</footer>
