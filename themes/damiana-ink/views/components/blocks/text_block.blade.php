@php
    $locale = app()->getLocale();
    $fallbackLocale = default_locale();
    $rawBody = $data['body'] ?? null;

    $body = is_array($rawBody)
        ? ($rawBody[$locale] ?? $rawBody[$fallbackLocale] ?? $rawBody['en'] ?? $rawBody['sr'] ?? '')
        : (is_string($rawBody) ? $rawBody : '');

    $pageType = isset($page)
        ? (is_object($page->type) ? $page->type->value : (string) $page->type)
        : '';

    $isLegalPage = in_array($pageType, [
        \Celios\Core\Enums\PageType::TERMS_AND_CONDITIONS->value,
        \Celios\Core\Enums\PageType::PRIVACY_POLICY->value,
        \Celios\Core\Enums\PageType::COOKIE_POLICY->value,
    ], true);

    $pageTitle = isset($page) ? trim((string) $page->getTranslation('title', $locale, true)) : '';
    $lastUpdated = isset($page) && $page->updated_at ? $page->updated_at->format('d/m/Y') : null;
@endphp

@if(trim(strip_tags((string) $body)) !== '' || $isLegalPage)
<section class="bg-black text-white {{ $isLegalPage ? 'py-24 mt-6 min-h-screen' : 'py-12' }}">
    <div class="container mx-auto px-4 max-w-3xl">
        @if($isLegalPage && $pageTitle !== '')
            <header class="mb-16">
                <h1 class="text-4xl font-heading text-center tracking-widest">
                    {{ $pageTitle }}
                </h1>
                <div class="w-24 h-1 bg-white mx-auto mt-4"></div>
            </header>
        @endif

        @if(trim((string) $body) !== '')
            <div class="space-y-6 font-body text-gray-300 leading-relaxed text-lg [&_h2]:font-heading [&_h2]:text-2xl [&_h2]:text-white [&_h2]:mt-10 [&_h2]:mb-4 [&_h2]:tracking-wider [&_h3]:font-heading [&_h3]:text-xl [&_h3]:text-white [&_h3]:mt-8 [&_h3]:mb-3 [&_p]:mb-4 [&_ul]:list-disc [&_ul]:pl-6 [&_ul]:space-y-2 [&_ol]:list-decimal [&_ol]:pl-6 [&_ol]:space-y-2 [&_a]:text-white [&_a]:underline [&_strong]:text-white">
                {!! $body !!}
            </div>
        @endif

        @if($isLegalPage && $lastUpdated)
            <footer class="mt-20 pt-8 border-t border-gray-900 text-center text-sm text-gray-600">
                {{ $locale === 'sr' ? 'Poslednje ažuriranje:' : 'Last updated:' }} {{ $lastUpdated }}
            </footer>
        @endif
    </div>
</section>
@endif
