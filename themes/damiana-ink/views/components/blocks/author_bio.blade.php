@php
    $locale = app()->getLocale();
    $fallbackLocale = default_locale();

    $get = function (array $keys) use ($data, $locale, $fallbackLocale): string {
        foreach ($keys as $field) {
            if (! isset($data[$field])) {
                continue;
            }
            $value = $data[$field];
            if (is_array($value)) {
                $resolved = $value[$locale]
                    ?? $value[$fallbackLocale]
                    ?? $value['en']
                    ?? $value['sr']
                    ?? collect($value)->first(fn ($v) => is_string($v) && trim($v) !== '');
                if (is_string($resolved) && trim($resolved) !== '') {
                    return trim($resolved);
                }
            } elseif (is_string($value) && trim($value) !== '') {
                return trim($value);
            }
        }
        return '';
    };

    $photoUrl = $get(['photo_url', 'avatar_url', 'circleImageUrl']);
    $sectionTag = $get(['section_tag']);
    $heading = $get(['section_heading', 'name', 'author_name']);
    $authorRole = $get(['author_role', 'title']);
    $shortStory = $get(['story_paragraph_1', 'bio']);
    $extendedStory = $get(['story_paragraph_2', 'extended_bio']);

    $parseBlocks = function (string $text): array {
        if ($text === '') {
            return [];
        }
        $chunks = preg_split('/\R{2,}/', str_replace("\r\n", "\n", $text)) ?: [];
        $blocks = [];
        foreach ($chunks as $chunk) {
            $chunk = trim($chunk);
            if ($chunk === '') {
                continue;
            }
            if (str_starts_with($chunk, '### ')) {
                $blocks[] = ['type' => 'heading', 'text' => trim(substr($chunk, 4))];
            } elseif (str_starts_with($chunk, '## ')) {
                $blocks[] = ['type' => 'heading', 'text' => trim(substr($chunk, 3))];
            } else {
                $blocks[] = ['type' => 'paragraph', 'text' => $chunk];
            }
        }
        return $blocks;
    };

    $shortBlocks = $parseBlocks($shortStory);
    $extendedBlocks = $parseBlocks($extendedStory);

    $readMoreLabel = $locale === 'sr' ? 'Pročitaj više »' : 'Read More »';
    $showLessLabel = $locale === 'sr' ? '« Prikaži manje' : '« Show Less';
@endphp

<section class="bg-black text-white py-12 sm:py-28" x-data="{ isExpanded: false }">
    <div class="container mx-auto px-4 flex flex-col lg:flex-row items-center justify-center">
        @if($photoUrl !== '')
            <!-- Author Avatar Circle -->
            <div
                class="rounded-full w-48 h-48 sm:w-64 sm:h-64 mb-8 lg:mb-0 lg:mr-20 shrink-0 bg-cover bg-center bg-zinc-900"
                style="background-image: url('{{ $photoUrl }}');"
            ></div>
        @endif

        <div class="text-left flex flex-col lg:max-w-md">
            @if($sectionTag !== '')
                <p class="text-xs uppercase tracking-widest text-gray-400 mb-2 text-center lg:text-left font-body">
                    {{ $sectionTag }}
                </p>
            @endif

            @if($heading !== '')
                <div class="text-center lg:text-left">
                    <h2 class="font-heading text-4xl mb-6">{{ $heading }}</h2>
                </div>
            @endif

            @if(!empty($shortBlocks))
                <div>
                    @foreach($shortBlocks as $block)
                        @if($block['type'] === 'heading')
                            <h3 class="font-heading text-2xl mt-4 mb-2">{{ $block['text'] }}</h3>
                        @else
                            <p class="mb-4 font-body text-left">{!! nl2br(e($block['text'])) !!}</p>
                        @endif
                    @endforeach
                </div>
            @endif

            @if(!empty($extendedBlocks))
                <div>
                    <div x-show="!isExpanded"
                         @click="isExpanded = true"
                         class="text-center sm:text-right py-8">
                        <button type="button" class="inline-block px-2 sm:px-6 py-1 border border-gray-100 text-gray-100 font-button uppercase tracking-wide hover:bg-gray-100 hover:text-black transition-colors duration-300 cursor-pointer">
                            {{ $readMoreLabel }}
                        </button>
                    </div>

                    <div x-show="isExpanded"
                         x-transition:enter="transition ease-out duration-500"
                         x-transition:enter-start="opacity-0"
                         x-transition:enter-end="opacity-100"
                         x-transition:leave="transition ease-in duration-300"
                         x-transition:leave-start="opacity-100"
                         x-transition:leave-end="opacity-0"
                         style="display: none;">
                        @foreach($extendedBlocks as $block)
                            @if($block['type'] === 'heading')
                                <h3 class="font-heading text-2xl mt-6">{{ $block['text'] }}</h3>
                            @else
                                <p class="font-body mt-4 text-left">{!! nl2br(e($block['text'])) !!}</p>
                            @endif
                        @endforeach

                        <div @click="isExpanded = false" class="py-8 text-center sm:text-right">
                            <button type="button" class="inline-block px-2 sm:px-6 py-1 border border-gray-100 text-gray-100 font-button uppercase tracking-wide hover:bg-gray-100 hover:text-black transition-colors duration-300 cursor-pointer">
                                {{ $showLessLabel }}
                            </button>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</section>
