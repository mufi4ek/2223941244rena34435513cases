@extends('flute::layouts.app')
@section('title', $case['title'])
@push('content')
<section class="container cases cases--one rc">
    <a href="{{ url('/cases') }}">← Усі кейси</a>
    <div class="rc-showcase" style="--tone: {{ ($case['color'] ?? '') ?: '#79e0b5' }}">
        @include('renacases::cover', ['case' => $case, 'class' => 'rc-main-art'])
        <div>
            <small>{{ ($case['category'] ?? '') ?: 'Колекція' }}</small>
            <h1>{{ $case['title'] }}</h1>
            @if (!empty($case['description']))
                <p>{{ $case['description'] }}</p>
            @endif
            @if ($preview)
                <p>Попередній перегляд · для персоналу</p>
            @elseif ($result)
                <div role="status" class="rc-kept {{ $reveal ? 'rc-arrived' : '' }}">
                    <small>У вашій колекції</small><strong>{{ $result['reward'] }}</strong>
                    <a href="{{ url('/cases') }}#collection">До колекції →</a>
                </div>
            @elseif (!$signedIn)
                <a class="rc-pill" href="{{ url('/login') }}">Увійти, щоб обрати</a>
            @else
                <p>Оберіть один предмет безкоштовно. Змінити вибір не можна.</p>
            @endif
        </div>
    </div>
    <form class="rc-choice" method="post" action="{{ url('/cases/open') }}">
        <input type="hidden" name="_csrf_token" value="{{ csrf_token() }}">
        <input type="hidden" name="case" value="{{ $id }}">
        <div class="rc-items">
        @foreach ($case['rewards'] as $reward)
            <label>
                @if (!$preview && !$result && $signedIn)
                    <input type="radio" required name="choice" value="{{ $reward['title'] }}">
                @endif
                <img src="{{ url('/cases/art') }}?name=gift" alt="" width="64" height="64">
                <strong>{{ $reward['title'] }}</strong>
            </label>
        @endforeach
        </div>
        @if (!$preview && !$result && $signedIn && !empty($case['rewards']))
            <button class="rc-pill" type="submit">Додати до колекції</button>
        @endif
    </form>
    @if ($count !== null)
        <small>Гравців із предметом · {{ $count }}</small>
    @endif
</section>
@endpush
@push('styles')
@at('Modules/RenaCases/Resources/assets/scss/cases.scss')
@at('Modules/RenaCases/Resources/assets/scss/reference/cases.scss')
@at('Modules/RenaCases/Resources/assets/scss/reference/cases-layout.scss')
@at('Modules/RenaCases/Resources/assets/scss/reference/cases-scene.scss')
@at('Modules/RenaCases/Resources/assets/scss/reference/cases-case.scss')
@at('Modules/RenaCases/Resources/assets/scss/reference/cases-open.scss')
@endpush
