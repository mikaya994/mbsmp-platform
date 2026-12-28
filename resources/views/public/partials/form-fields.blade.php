@php
    /** @var array $schema */
    $sections = $schema['sections'] ?? [];
    $theme = $schema['appearance']['theme_color'] ?? '#2563eb';
    $fieldCount = 0;
    foreach ($sections as $s) { $fieldCount += count($s['fields'] ?? []); }
    $locField = function (array $arr, string $key) {
        $locale = app()->getLocale();
        if ($locale !== 'en' && ! empty($arr[$key . '_' . $locale])) { return $arr[$key . '_' . $locale]; }
        return $arr[$key] ?? '';
    };
@endphp
@if (count($sections) > 1)
    <div class="pub-step-bar">
        @foreach ($sections as $si => $section)
            <span class="pub-step-pill {{ $si === 0 ? 'active' : '' }}">{{ $si + 1 }}. {{ $locField($section, 'title') ?: ('Section ' . ($si + 1)) }}</span>
        @endforeach
    </div>
@endif

@foreach ($sections as $si => $section)
    <div class="form-step {{ $si > 0 ? 'd-none' : '' }}" data-step="{{ $si }}">
        @if (count($sections) > 1)
            <h5 class="fw-bold mb-1">{{ $locField($section, 'title') ?: ('Section ' . ($si + 1)) }}</h5>
            @if ($locField($section, 'description'))<p class="text-secondary small">{{ $locField($section, 'description') }}</p>@endif
        @elseif (! empty($section['title']) && count($sections) === 1 && ($section['title'] ?? '') !== 'General Information')
            <h5 class="fw-bold mb-3">{{ $locField($section, 'title') }}</h5>
        @endif

        @foreach (($section['fields'] ?? []) as $field)
            @php
                $key = $field['field_key'];
                $type = $field['type'];
                $required = ! empty($field['is_required']);
                $settings = $field['settings'] ?? [];
                $options = $field['options'] ?? [];
                $logic = $field['logic'] ?? null;
                $oldVal = old('fields.' . $key, $field['default_value'] ?? '');
                $helpId = 'help_' . $key;
            @endphp

            @if ($type === 'heading')
                <div class="field-wrap mb-3" data-key="{{ $key }}" data-type="heading" data-logic="{{ $logic ? json_encode($logic) : '' }}">
                    <hr class="mt-4">
                    <h5 class="fw-bold mb-1">{{ $locField($field, 'label') }}</h5>
                    @if ($locField($field, 'help_text'))<p class="text-secondary small mb-0">{{ $locField($field, 'help_text') }}</p>@endif
                </div>
            @elseif ($type === 'description_text')
                <div class="field-wrap mb-3" data-key="{{ $key }}" data-type="description_text" data-logic="{{ $logic ? json_encode($logic) : '' }}">
                    <p class="text-secondary mb-0">{{ $locField($field, 'label') }} @if ($locField($field, 'help_text')) {{ $locField($field, 'help_text') }} @endif</p>
                </div>
            @else
                <div class="field-wrap mb-3" data-key="{{ $key }}" data-type="{{ $type }}" data-required="{{ $required ? '1' : '0' }}" data-logic="{{ $logic ? json_encode($logic) : '' }}">
                    <label class="form-label fw-semibold" @if ($locField($field, 'help_text')) aria-describedby="{{ $helpId }}" @endif>
                        {{ $locField($field, 'label') }} @if ($required)<span class="required-star">*</span>@endif
                    </label>

                    @if ($type === 'long_text')
                        <textarea class="form-control @error('fields.' . $key) is-invalid @enderror" name="fields[{{ $key }}]" rows="{{ (int) ($settings['rows'] ?? 4) }}"
                            placeholder="{{ $locField($field, 'placeholder') }}" @if ($required) required @endif
                            @if (! empty($settings['max_length'])) maxlength="{{ (int) $settings['max_length'] }}" @endif
                            @if (! empty($settings['min_length'])) minlength="{{ (int) $settings['min_length'] }}" @endif>{{ $oldVal }}</textarea>
                    @elseif ($type === 'dropdown')
                        <select class="form-select @error('fields.' . $key) is-invalid @enderror" name="fields[{{ $key }}]" @if ($required) required @endif>
                            <option value="">{{ __('app.common.select') }}</option>
                            @foreach ($options as $opt)
                                <option value="{{ $opt['value'] }}" @selected((string) $oldVal === (string) $opt['value'])>{{ $locField($opt, 'label') }}</option>
                            @endforeach
                        </select>
                    @elseif ($type === 'radio' || $type === 'yes_no')
                        @php $pairs = $type === 'yes_no' ? [['label' => __('app.common.yes'), 'value' => 'yes'], ['label' => __('app.common.no'), 'value' => 'no']] : $options; @endphp
                        @foreach ($pairs as $opt)
                            <div class="form-check">
                                <input class="form-check-input @error('fields.' . $key) is-invalid @enderror" type="radio" id="{{ $key }}_{{ $loop->index }}" name="fields[{{ $key }}]" value="{{ $opt['value'] }}" @checked((string) $oldVal === (string) $opt['value']) @if ($required) required @endif>
                                <label class="form-check-label" for="{{ $key }}_{{ $loop->index }}">{{ $locField($opt, 'label') }}</label>
                            </div>
                        @endforeach
                    @elseif ($type === 'checkboxes')
                        @php $oldArr = is_array($oldVal) ? $oldVal : []; @endphp
                        @foreach ($options as $opt)
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="{{ $key }}_{{ $loop->index }}" name="fields[{{ $key }}][]" value="{{ $opt['value'] }}" @checked(in_array((string) $opt['value'], array_map('strval', $oldArr), true))>
                                <label class="form-check-label" for="{{ $key }}_{{ $loop->index }}">{{ $locField($opt, 'label') }}</label>
                            </div>
                        @endforeach
                    @elseif ($type === 'file' || $type === 'image')
                        @php
                            $allowed = $type === 'image' ? ['jpg', 'jpeg', 'png'] : ($settings['allowed_extensions'] ?? \App\Services\FileService::ALLOWED_EXTENSIONS);
                            $accept = collect($allowed)->map(fn ($ext) => '.' . trim($ext))->implode(',');
                            $maxFiles = max(1, (int) ($settings['max_files'] ?? 1));
                        @endphp
                        <input class="form-control @error('files.' . $key) is-invalid @enderror" type="file" name="files[{{ $key }}][]" accept="{{ $accept }}" @if ($maxFiles > 1) multiple @endif @if ($required) required @endif>
                        <div class="form-text">
                            {{ __('app.common.allowed') }}: {{ strtoupper(implode(', ', (array) $allowed)) }} · {{ __('app.common.max_each', ['size' => number_format(((int) ($settings['max_file_size'] ?? 5120)) / 1024, 1)]) }} @if ($maxFiles > 1) · × {{ $maxFiles }} @endif
                            @if ($locField($field, 'help_text')) · {{ $locField($field, 'help_text') }} @endif
                        </div>
                    @elseif ($type === 'signature')
                        <div class="signature-wrap">
                            <canvas class="signature-pad" aria-label="{{ $locField($field, 'label') }}"></canvas>
                            <input type="hidden" name="fields[{{ $key }}]" value="">
                            <div class="d-flex justify-content-between align-items-center mt-1">
                                <span class="form-text m-0">{{ __('app.common.sign_hint') }}</span>
                                <button type="button" class="btn btn-sm btn-link text-decoration-none p-0" data-signature-clear>{{ __('app.common.sign_clear') }}</button>
                            </div>
                        </div>
                    @else
                        @php
                            $inputType = [
                                'email' => 'email', 'phone' => 'tel', 'number' => 'number', 'date' => 'date',
                                'time' => 'time', 'datetime' => 'datetime-local', 'url' => 'url',
                            ][$type] ?? 'text';
                        @endphp
                        <input class="form-control @error('fields.' . $key) is-invalid @enderror" type="{{ $inputType }}" name="fields[{{ $key }}]" value="{{ $oldVal }}"
                            placeholder="{{ $locField($field, 'placeholder') }}" @if ($required) required @endif
                            @if ($type === 'number' && isset($settings['min']) && $settings['min'] !== '') min="{{ $settings['min'] }}" @endif
                            @if ($type === 'number' && isset($settings['max']) && $settings['max'] !== '') max="{{ $settings['max'] }}" @endif
                            @if (in_array($type, ['short_text', 'long_text'], true) && ! empty($settings['max_length'])) maxlength="{{ (int) $settings['max_length'] }}" @endif
                            @if (in_array($type, ['short_text', 'long_text'], true) && ! empty($settings['min_length'])) minlength="{{ (int) $settings['min_length'] }}" @endif>
                    @endif

                    @if ($locField($field, 'help_text') && ! in_array($type, ['file', 'image', 'signature'], true))
                        <div class="form-text" id="{{ $helpId }}">{{ $locField($field, 'help_text') }}</div>
                    @endif
                    @error('fields.' . $key)<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    @error('files.' . $key)<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>
            @endif
        @endforeach
    </div>
@endforeach

@if ($fieldCount === 0)
    <div class="alert alert-info">{{ __('app.common.empty_form') }}</div>
@endif

