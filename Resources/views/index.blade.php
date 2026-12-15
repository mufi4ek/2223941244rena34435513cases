@extends('flute::layouts.app')
@section('title', 'Кейси')
@push('content')
<section id="rc-catalog" class="container cases rc">
    @if ($feed)
        <section class="rc-feed" aria-label="Нові предмети у колекціях">
            @foreach ($feed as $drop)
                <div><strong>{{ $drop['reward'] }}</strong><small>{{ $drop['case'] }}</small></div>
            @endforeach
        </section>
    @endif
    <header class="cases-top">
        <x-typography variant="h2" as="h1" class="cases-top__title">{{ $settings['title'] ?: 'Кейси' }}</x-typography>
        @if ($settings['subtitle'] !== '')
            <p>{{ $settings['subtitle'] }}</p>
        @endif
    </header>
    <div class="cases-bar" hx-boost="true" hx-target="#rc-catalog" hx-select="#rc-catalog" hx-swap="outerHTML show:none" hx-push-url="true" hx-sync="this:replace">
        <nav class="cases-chips" aria-label="Категорії">
            <a class="cases-chips__item" href="{{ url('/cases') }}" @if ($category === '') aria-current="true" @endif>Усі кейси <b>{{ $total }}</b></a>
            @foreach ($categories as $label => $quantity)
                <a class="cases-chips__item" @if ((string) $label === $category) aria-current="true" @endif
                   href="{{ url('/cases') . '?' . http_build_query(['category' => $label, 'sort' => $sort]) }}">{{ $label }} <b>{{ $quantity }}</b></a>
            @endforeach
        </nav>
        @if ($total > 1)
            <nav class="cases-seg" aria-label="Сортування кейсів">
                @foreach (['' => 'За порядком', 'popular' => 'Популярні', 'new' => 'Нові'] as $key => $label)
                    <a href="{{ url('/cases') . '?' . http_build_query(['sort' => $key, 'category' => $category]) }}"
                       @if ($sort === $key) aria-current="true" @endif>{{ $label }}</a>
                @endforeach
            </nav>
        @endif
    </div>
    @if (request()->query->has('unavailable'))
        <p role="alert">Кейс недоступний або його статус уже змінився.</p>
    @endif
    <div class="cases-main">
        @forelse ($groups as $label => $cases)
            <section class="cases-group">
                @if ((string) $label !== '')
                    <header class="cases-group__head">
                        <h2 class="cases-group__title">{{ $label }}</h2>
                    </header>
                @endif
                <ul class="cases-grid">
                    @foreach ($cases as $id => $case)
                        @include('renacases::card', ['case' => $case, 'id' => $id])
                    @endforeach
                </ul>
            </section>
        @empty
            <x-empty-state>
                <x-typography variant="h5" as="h2">Кейсів поки немає</x-typography>
            </x-empty-state>
        @endforelse
    </div>
    @if ($collection)
        <section id="collection">
            <h2>Моя колекція · {{ count($collection) }}</h2>
            <ul class="rc-items">
                @foreach ($collection as $item)
                    <li><img src="{{ url('/cases/art') }}?name=gift" width="54" height="54" alt="">
                        <strong>{{ $item['reward'] }}</strong><small>{{ $item['case'] }}</small>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</section>
@endpush
@push('styles')
@at('Modules/RenaCases/Resources/assets/scss/cases.scss')
@at('Modules/RenaCases/Resources/assets/scss/reference/cases.scss')
@at('Modules/RenaCases/Resources/assets/scss/reference/cases-layout.scss')
@at('Modules/RenaCases/Resources/assets/scss/reference/cases-catalog.scss')
@at('Modules/RenaCases/Resources/assets/scss/reference/cases-card.scss')
@endpush
