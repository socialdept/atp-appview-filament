@php use SocialDept\AtpAppviewFilament\Support\Hosted; @endphp
<span class="atp-avatar-wrap">
    <img class="{{ $class }}" src="{{ $src }}" alt="" loading="lazy" @if (! empty($fallback) && $fallback !== $src) onerror="this.onerror=null;this.src={{ json_encode($fallback) }}" @endif>
    @if ($host)
        <span class="atp-hosted atp-hosted-on-avatar" title="{{ Hosted::label($host) }}" aria-label="{{ Hosted::label($host) }}">
            {{ svg('heroicon-m-home', 'atp-hosted-icon') }}
        </span>
    @endif
</span>
