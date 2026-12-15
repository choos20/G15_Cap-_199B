@props(['items', 'label' => 'Dashboard summary'])

<section class="sd-summary" aria-label="{{ $label }}">
    @foreach($items as $item)
        @php($href = $item['href'] ?? null)
        <{{ $href ? 'a' : 'div' }} @if($href) href="{{ $href }}" @endif @class(['sd-stat', 'pl-interactive-card' => $href, 'sd-stat--primary' => $item['primary'] ?? false])>
            <span class="sd-stat-icon"><x-ui-icon :name="$item['icon']" :size="21" /></span>
            <span class="sd-stat-copy">
                <span class="sd-stat-label">{{ $item['label'] }}</span>
                <strong class="sd-stat-value" data-count-up="{{ $item['value'] }}" aria-label="{{ number_format($item['value']) }}">{{ number_format($item['value']) }}</strong>
                @if(!empty($item['detail']))<span class="sd-stat-detail">{{ $item['detail'] }}</span>@endif
            </span>
            @if($href)<x-ui-icon class="sd-stat-arrow" name="chevron-right" :size="17" />@endif
        </{{ $href ? 'a' : 'div' }}>
    @endforeach
</section>
