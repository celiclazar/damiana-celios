@php
    $locale = app()->getLocale();
    $fallbackLocale = default_locale();

    $formId = $data['form_id'] ?? null;
    $form = $formId ? \Celios\Core\Models\Form::where('is_active', true)->find($formId) : null;

    if (! $form) {
        return;
    }

    $resolve = function ($value) use ($locale, $fallbackLocale): string {
        if (is_array($value)) {
            $resolved = $value[$locale]
                ?? $value[$fallbackLocale]
                ?? $value['en']
                ?? $value['sr']
                ?? '';
            return is_string($resolved) ? trim($resolved) : '';
        }
        return is_string($value) ? trim($value) : '';
    };

    $showTitle = (bool) ($data['show_title'] ?? true);
    $showDescription = (bool) ($data['show_description'] ?? false);

    $formTitle = trim((string) ($form->getTranslation('title', $locale, false)
        ?: $form->getTranslation('title', $fallbackLocale, false)
        ?: $form->getTranslation('title', 'en', false)));

    $formDescription = trim((string) ($form->getTranslation('description', $locale, false)
        ?: $form->getTranslation('description', $fallbackLocale, false)
        ?: $form->getTranslation('description', 'en', false)));

    $submitLabel = html_entity_decode(
        trim((string) ($form->getTranslation('submit_button_text', $locale, false)
            ?: $form->getTranslation('submit_button_text', $fallbackLocale, false)
            ?: ($locale === 'sr' ? 'Pošalji »' : 'Send »'))),
        ENT_QUOTES,
        'UTF-8'
    );

    $successMessage = trim((string) ($form->getTranslation('success_message', $locale, false)
        ?: $form->getTranslation('success_message', $fallbackLocale, false)
        ?: ($locale === 'sr' ? 'Hvala! Vaš upit je uspešno poslat.' : 'Thank you! Your inquiry has been received.')));

    $defaultErrorMessage = $locale === 'sr'
        ? 'Slanje nije uspelo. Proverite obavezna polja.'
        : 'Submission failed. Please ensure all required fields are correctly filled.';

    $sendingLabel = $locale === 'sr' ? 'Slanje...' : 'Sending...';

    $submitUrl = '/' . $locale . '/forms/' . $form->slug . '/submit';
    $fields = is_array($form->fields) ? $form->fields : [];

    $dateFields = [];
    foreach ($fields as $f) {
        if (($f['type'] ?? '') === 'date' && ! empty($f['key'])) {
            $dateFields[$f['key']] = ! empty($f['required']);
        }
    }

    $monthNames = $locale === 'sr'
        ? ['Januar', 'Februar', 'Mart', 'April', 'Maj', 'Jun', 'Jul', 'Avgust', 'Septembar', 'Oktobar', 'Novembar', 'Decembar']
        : ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];

    $weekDays = $locale === 'sr'
        ? ['Po', 'Ut', 'Sr', 'Če', 'Pe', 'Su', 'Ne']
        : ['Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa', 'Su'];

    $todayLabel = $locale === 'sr' ? 'Danas' : 'Today';
    $clearLabel = $locale === 'sr' ? 'Obriši' : 'Clear';
@endphp

<!-- CMS FORM SECTION -->
<div id="booking" class="section-book bg-black text-white py-12" x-data="{
    status: null,
    errorMessage: {{ json_encode($defaultErrorMessage) }},
    isSubmitting: false,
    activePicker: null,
    dates: {{ json_encode(array_fill_keys(array_keys($dateFields), '')) }},
    requiredDates: {{ json_encode($dateFields) }},
    dateErrors: {},
    viewYear: new Date().getFullYear(),
    viewMonth: new Date().getMonth(),
    monthNames: {{ json_encode($monthNames) }},
    weekDays: {{ json_encode($weekDays) }},
    get blankDays() {
        const firstDay = new Date(this.viewYear, this.viewMonth, 1).getDay();
        return Array.from({ length: (firstDay + 6) % 7 }, (_, i) => i);
    },
    get daysInMonth() {
        const count = new Date(this.viewYear, this.viewMonth + 1, 0).getDate();
        return Array.from({ length: count }, (_, i) => i + 1);
    },
    formatYmd(year, month, day) {
        const m = String(month + 1).padStart(2, '0');
        const d = String(day).padStart(2, '0');
        return `${year}-${m}-${d}`;
    },
    isPast(day) {
        const today = new Date();
        today.setHours(0, 0, 0, 0);
        return new Date(this.viewYear, this.viewMonth, day) < today;
    },
    isToday(day) {
        const now = new Date();
        return this.viewYear === now.getFullYear() && this.viewMonth === now.getMonth() && day === now.getDate();
    },
    isSelected(key, day) {
        return this.dates[key] === this.formatYmd(this.viewYear, this.viewMonth, day);
    },
    selectDay(key, day) {
        if (this.isPast(day)) return;
        this.dates[key] = this.formatYmd(this.viewYear, this.viewMonth, day);
        this.dateErrors[key] = false;
        this.activePicker = null;
    },
    selectToday(key) {
        const now = new Date();
        this.viewYear = now.getFullYear();
        this.viewMonth = now.getMonth();
        this.dates[key] = this.formatYmd(this.viewYear, this.viewMonth, now.getDate());
        this.dateErrors[key] = false;
        this.activePicker = null;
    },
    clearDate(key) {
        this.dates[key] = '';
        this.activePicker = null;
    },
    prevMonth() {
        if (this.viewMonth === 0) {
            this.viewMonth = 11;
            this.viewYear--;
        } else {
            this.viewMonth--;
        }
    },
    nextMonth() {
        if (this.viewMonth === 11) {
            this.viewMonth = 0;
            this.viewYear++;
        } else {
            this.viewMonth++;
        }
    },
    async handleSubmit(e) {
        this.status = null;
        this.errorMessage = {{ json_encode($defaultErrorMessage) }};

        for (const [key, isReq] of Object.entries(this.requiredDates)) {
            if (isReq && !this.dates[key]) {
                this.dateErrors[key] = true;
                this.activePicker = key;
                return;
            }
            this.dateErrors[key] = false;
        }

        this.isSubmitting = true;
        const formData = new FormData(e.target);

        try {
            const res = await fetch('{{ $submitUrl }}', {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                body: formData
            });

            if (res.ok) {
                this.status = 'success';
                e.target.reset();
                for (const key of Object.keys(this.dates)) {
                    this.dates[key] = '';
                }
                setTimeout(() => { this.status = null; }, 7000);
            } else {
                const payload = await res.json().catch(() => null);
                if (payload?.errors) {
                    const firstErr = Object.values(payload.errors).flat()[0];
                    if (firstErr) this.errorMessage = firstErr;
                } else if (payload?.message) {
                    this.errorMessage = payload.message;
                }
                this.status = 'error';
            }
        } catch (err) {
            this.status = 'error';
        } finally {
            this.isSubmitting = false;
        }
    }
}">
    <form @submit.prevent="handleSubmit" enctype="multipart/form-data" class="section-book bg-black text-white py-12">
        @csrf
        {{-- Honeypots --}}
        <input type="text" name="_hp_name" style="display:none !important;" tabindex="-1" autocomplete="off" />
        <input type="hidden" name="_hp_time" value="{{ time() - 10 }}" />

        <div class="container mx-auto px-4 max-w-4xl">
            @if($showTitle && $formTitle !== '')
                <h2 class="font-heading text-2xl sm:text-4xl text-center {{ $showDescription && $formDescription !== '' ? 'mb-3' : 'mb-10' }}">
                    {{ $formTitle }}
                </h2>
            @endif

            @if($showDescription && $formDescription !== '')
                <p class="font-body text-sm sm:text-base text-gray-400 text-center mb-10 max-w-xl mx-auto">
                    {{ $formDescription }}
                </p>
            @endif

            <div x-show="status" class="text-center mb-8 min-h-6" style="display: none;">
                <p x-show="status === 'success'" class="text-white font-body italic tracking-widest uppercase text-xs sm:text-sm">
                    {{ $successMessage }}
                </p>
                <p x-show="status === 'error'" x-text="errorMessage" class="text-red-500 font-body italic tracking-widest uppercase text-xs sm:text-sm">
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                @foreach($fields as $field)
                    @php
                        $key = $field['key'] ?? null;
                        if (! $key) continue;

                        $type = $field['type'] ?? 'text';
                        $isRequired = ! empty($field['required']);
                        $label = $resolve($field['label'] ?? null) ?: $key;
                        $placeholder = $resolve($field['placeholder'] ?? null) ?: ($label . ($isRequired ? '*' : ''));
                        $width = (string) ($field['width'] ?? '12');
                        $colSpan = match ($width) {
                            '4' => 'md:col-span-4',
                            '6' => 'md:col-span-6',
                            '8' => 'md:col-span-8',
                            default => 'md:col-span-12',
                        };
                        $options = [];
                        if (! empty($field['options'])) {
                            $options = is_array($field['options'])
                                ? $field['options']
                                : array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $field['options']) ?: [])));
                        }
                    @endphp

                    <div class="{{ $colSpan }}">
                        @if($type === 'textarea')
                            <textarea
                                name="{{ $key }}"
                                class="booking-input min-h-40 font-body italic"
                                placeholder="{{ $placeholder }}"
                                @if($isRequired) required @endif
                            ></textarea>

                        @elseif($type === 'select')
                            <select
                                name="{{ $key }}"
                                class="booking-input font-body italic bg-black text-white"
                                @if($isRequired) required @endif
                            >
                                <option value="" class="bg-black text-gray-400">{{ $placeholder }}</option>
                                @foreach($options as $opt)
                                    <option value="{{ $opt }}" class="bg-black text-white">{{ $opt }}</option>
                                @endforeach
                            </select>

                        @elseif($type === 'date')
                            <div class="relative flex flex-row space-x-2 items-center h-full py-2" @click.outside="if (activePicker === {{ json_encode($key) }}) activePicker = null" @keydown.escape.window="activePicker = null">
                                <button type="button" @click="activePicker = activePicker === {{ json_encode($key) }} ? null : {{ json_encode($key) }}" class="cursor-pointer focus:outline-none" aria-label="{{ $label }}">
                                    <img src="/icons/calendar.png" alt="Calendar Icon" class="w-5 h-5 object-contain">
                                </button>

                                <div class="custom-input-wrapper relative flex items-center flex-1">
                                    <input
                                        type="text"
                                        name="{{ $key }}"
                                        x-model="dates[{{ json_encode($key) }}]"
                                        @click="activePicker = activePicker === {{ json_encode($key) }} ? null : {{ json_encode($key) }}"
                                        placeholder="{{ $placeholder }}"
                                        readonly
                                        class="date-dark-input underline-input font-body italic text-white pr-6 w-full focus:outline-none"
                                        :class="{ '!border-red-500': dateErrors[{{ json_encode($key) }}] }"
                                    />
                                    <button
                                        type="button"
                                        x-show="dates[{{ json_encode($key) }}]"
                                        @click.stop="clearDate({{ json_encode($key) }})"
                                        class="absolute right-1 text-gray-400 hover:text-white text-sm leading-none cursor-pointer"
                                        aria-label="{{ $clearLabel }}"
                                        style="display: none;"
                                    >&times;</button>
                                </div>

                                <!-- Pitch-Black Studio Calendar Popover -->
                                <div
                                    x-show="activePicker === {{ json_encode($key) }}"
                                    x-transition:enter="transition ease-out duration-150"
                                    x-transition:enter-start="opacity-0 translate-y-1"
                                    x-transition:enter-end="opacity-100 translate-y-0"
                                    x-transition:leave="transition ease-in duration-100"
                                    x-transition:leave-start="opacity-100 translate-y-0"
                                    x-transition:leave-end="opacity-0 translate-y-1"
                                    class="absolute left-0 bottom-full mb-2 z-50 w-72 bg-black border border-[#333333] p-4 text-white select-none"
                                    style="display: none;"
                                >
                                    <div class="flex items-center justify-between mb-3 pb-2 border-b border-[#333333]">
                                        <button type="button" @click="prevMonth()" class="w-7 h-7 flex items-center justify-center rounded hover:bg-[#333333] text-gray-300 hover:text-white transition-colors cursor-pointer" aria-label="Previous month">&lsaquo;</button>
                                        <div class="font-heading text-sm tracking-wide">
                                            <span x-text="monthNames[viewMonth]"></span>
                                            <span x-text="viewYear" class="ml-1 text-gray-300"></span>
                                        </div>
                                        <button type="button" @click="nextMonth()" class="w-7 h-7 flex items-center justify-center rounded hover:bg-[#333333] text-gray-300 hover:text-white transition-colors cursor-pointer" aria-label="Next month">&rsaquo;</button>
                                    </div>

                                    <div class="grid grid-cols-7 gap-1 text-center text-[11px] font-body text-gray-400 mb-1">
                                        <template x-for="dayName in weekDays" :key="dayName">
                                            <div class="py-1" x-text="dayName"></div>
                                        </template>
                                    </div>

                                    <div class="grid grid-cols-7 gap-1 text-center text-xs font-body">
                                        <template x-for="blank in blankDays" :key="'blank-' + blank">
                                            <div class="h-8"></div>
                                        </template>

                                        <template x-for="day in daysInMonth" :key="'day-' + day">
                                            <button
                                                type="button"
                                                @click="selectDay({{ json_encode($key) }}, day)"
                                                :disabled="isPast(day)"
                                                class="h-8 w-8 mx-auto flex items-center justify-center rounded-full transition-colors"
                                                :class="{
                                                    'bg-white text-black font-semibold cursor-pointer': isSelected({{ json_encode($key) }}, day),
                                                    'border border-[#767676] text-white': isToday(day) && !isSelected({{ json_encode($key) }}, day),
                                                    'text-white hover:bg-[#333333] cursor-pointer': !isPast(day) && !isSelected({{ json_encode($key) }}, day),
                                                    'text-neutral-600 cursor-not-allowed': isPast(day)
                                                }"
                                                x-text="day"
                                            ></button>
                                        </template>
                                    </div>

                                    <div class="flex items-center justify-between mt-3 pt-2 border-t border-[#333333] text-xs font-body italic">
                                        <button type="button" @click="selectToday({{ json_encode($key) }})" class="text-gray-300 hover:text-white transition-colors cursor-pointer">{{ $todayLabel }}</button>
                                        <button type="button" @click="clearDate({{ json_encode($key) }})" class="text-gray-400 hover:text-white transition-colors cursor-pointer">{{ $clearLabel }}</button>
                                    </div>
                                </div>
                            </div>

                        @elseif($type === 'file')
                            @php
                                $accept = '';
                                if (! empty($field['allowed_types'])) {
                                    $exts = array_filter(array_map(fn ($e) => '.' . ltrim(trim($e), '.'), explode(',', (string) $field['allowed_types'])));
                                    $accept = implode(',', $exts);
                                }
                            @endphp
                            <label class="block">
                                <span class="block text-xs font-body italic text-gray-400 mb-1.5">
                                    {{ $label }}@if($isRequired)*@endif
                                </span>
                                <input
                                    type="file"
                                    name="{{ $key }}"
                                    @if($accept !== '') accept="{{ $accept }}" @endif
                                    @if($isRequired) required @endif
                                    class="booking-input font-body text-sm text-gray-300 file:mr-4 file:py-1 file:px-3 file:border file:border-gray-500 file:bg-transparent file:text-xs file:uppercase file:tracking-wider file:text-white hover:file:bg-white hover:file:text-black file:cursor-pointer file:transition-colors"
                                />
                            </label>

                        @elseif($type === 'checkbox')
                            <label class="flex items-center gap-3 py-2 cursor-pointer font-body text-sm text-gray-300">
                                <input
                                    type="checkbox"
                                    name="{{ $key }}"
                                    value="1"
                                    @if($isRequired) required @endif
                                    class="w-4 h-4 bg-black border border-gray-500 rounded-none accent-white"
                                />
                                <span>{{ $label }}@if($isRequired)*@endif</span>
                            </label>

                        @elseif($type === 'radio')
                            <fieldset class="space-y-2 py-1">
                                <legend class="text-xs font-body italic text-gray-400 mb-1">{{ $label }}@if($isRequired)*@endif</legend>
                                <div class="flex flex-wrap gap-4">
                                    @foreach($options as $opt)
                                        <label class="flex items-center gap-2 cursor-pointer font-body text-sm text-gray-300">
                                            <input type="radio" name="{{ $key }}" value="{{ $opt }}" @if($isRequired) required @endif class="accent-white" />
                                            <span>{{ $opt }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </fieldset>

                        @else
                            <input
                                name="{{ $key }}"
                                class="booking-input font-body italic"
                                type="{{ in_array($type, ['email', 'tel', 'number', 'url'], true) ? $type : 'text' }}"
                                placeholder="{{ $placeholder }}"
                                @if($isRequired) required @endif
                            >
                        @endif
                    </div>
                @endforeach
            </div>

            <div class="text-center md:text-right mt-8">
                <button type="submit"
                        :disabled="isSubmitting"
                        class="inline-block px-6 py-1 border border-gray-100 text-gray-100 font-button uppercase tracking-wide hover:bg-gray-100 hover:text-black transition-colors duration-300 disabled:opacity-50 cursor-pointer">
                    <span x-text="isSubmitting ? {{ json_encode($sendingLabel) }} : {{ json_encode($submitLabel) }}">{{ $submitLabel }}</span>
                </button>
            </div>
        </div>
    </form>
</div>
