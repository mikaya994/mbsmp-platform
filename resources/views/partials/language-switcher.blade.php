@php $currentLocale = \App\Support\Locale::current(); @endphp
<div class="lang-switcher {{ $class ?? '' }}" role="group" aria-label="{{ __('app.language.label') }}">
    @foreach (\App\Support\Locale::SUPPORTED as $code => $label)
        <a href="{{ route('language.switch', ['locale' => $code, 'redirect' => request()->fullUrl()]) }}"
           class="lang-link {{ $currentLocale === $code ? 'active' : '' }}"
           data-lang-switch hreflang="{{ $code }}" lang="{{ $code }}">{{ $label }}</a>
    @endforeach
</div>
