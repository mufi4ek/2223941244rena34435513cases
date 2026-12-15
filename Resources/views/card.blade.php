<li class="cases-card">
    <a class="cases-card__link" href="{{ url('/cases/view') . '?' . http_build_query(['case' => ($case['slug'] ?? '') ?: $id]) }}">
        <span class="cases-card__art">
            @include('renacases::cover', ['class' => 'cases-card__img'])
        </span>
        <span class="cases-card__name">{{ $case['title'] }}</span>
        <span class="cases-card__price cases-card__price--free">{{ isset($collection[$id]) ? 'У колекції' : 'Безкоштовно' }}</span>
        <span class="cases-card__note">{{ $collection[$id]['reward'] ?? 'Один предмет на вибір' }}</span>
    </a>
    @if (!empty($counts[$id]))
        <span class="cases-card__opened" aria-label="Відкрито: {{ $counts[$id] }}">{{ $counts[$id] }}</span>
    @endif
</li>
