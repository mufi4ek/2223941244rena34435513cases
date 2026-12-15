<link rel="stylesheet" href="{{ url('/cases/ui/admin.css') }}">
<script src="{{ url('/cases/ui/admin.js') }}" defer></script>
<div class="rca" id="renacases-admin-pane">
    <nav class="rca-tabs" aria-label="Розділи кейсів">
        @foreach (['cases' => 'Кейси', 'activity' => 'Історія', 'settings' => 'Налаштування'] as $key => $label)
            <a href="{{ url('/admin/renacases?tab=' . $key) }}"
               hx-boost="true" hx-target="#renacases-admin-pane" hx-select="#renacases-admin-pane"
               hx-swap="outerHTML show:none" hx-push-url="true" hx-sync="closest .rca-tabs:replace"
               @if ($tab === $key) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>
    <header class="rca-header">
        <h1>{{ ['cases' => 'Кейси', 'activity' => 'Історія', 'settings' => 'Налаштування'][$tab] }}</h1>
        <div class="rca-actions">
            <a href="{{ url('/cases') }}">Відкрити каталог ↗</a>
            @if ($tab === 'cases')
                <button type="button" data-rc-dialog="rc-category">Додати категорію</button>
                <button type="button" class="rca-primary" data-rc-dialog="rc-create">Додати кейс</button>
            @endif
        </div>
    </header>
    @if (request()->query->has('invalid') || request()->query->has('unavailable'))
        <p role="alert">Не вдалося зберегти. Перевірте поля або поточний статус кейса.</p>
    @elseif (request()->query->has('saved'))
        <p role="status">Налаштування збережено.</p>
    @endif
    @if ($tab === 'activity')
        <section class="rca-panel">
            <h2>Останні поповнення колекцій</h2>
            @forelse ($history as $entry)
                <div class="rca-row"><strong>{{ $entry['reward'] }}</strong><span>{{ $entry['case'] }}</span>
                    <time>{{ !empty($entry['date']) ? (new \DateTimeImmutable($entry['date']))->setTimezone(new \DateTimeZone('Europe/Kyiv'))->format('d.m.Y · H:i') : '' }}</time>
                </div>
            @empty
                <div class="rca-empty">Історія поки порожня</div>
            @endforelse
        </section>
    @elseif ($tab === 'settings')
        <form method="post" action="{{ url('/admin/renacases/settings') }}">
            <input type="hidden" name="_csrf_token" value="{{ csrf_token() }}">
            @foreach (['Розділ' => ['enabled' => 'Розділ кейсів увімкнено', 'guests' => 'Показувати гостям'], 'Каталог' => ['counts' => 'Показувати кількість відкриттів'], 'Стрічка призів' => ['feed' => 'Показувати останні призи']] as $section => $fields)
                <section class="rca-panel">
                    <h2>{{ $section }}</h2>
                    @foreach ($fields as $field => $label)
                        <label class="rca-row">{{ $label }}
                            <input type="checkbox" role="switch" name="{{ $field }}" value="1" @if ($settings[$field]) checked @endif>
                        </label>
                    @endforeach
                    @if ($section === 'Розділ')
                        <label class="rca-row">Назва розділу <input name="title" maxlength="80" placeholder="Кейси" value="{{ $settings['title'] }}"></label>
                        <label class="rca-row">Фраза під заголовком каталогу <input name="subtitle" maxlength="200" value="{{ $settings['subtitle'] }}"></label>
                    @elseif ($section === 'Каталог')
                        <label class="rca-row">Порядок кейсів
                            <select name="sort">
                                @foreach (['' => 'Як задано в каталозі', 'new' => 'Спочатку нові', 'popular' => 'За популярністю'] as $value => $name)
                                    <option value="{{ $value }}" @if ($settings['sort'] === $value) selected @endif>{{ $name }}</option>
                                @endforeach
                            </select>
                        </label>
                    @elseif ($section === 'Стрічка призів')
                        <label class="rca-row">Призів у стрічці <input type="number" name="feed_limit" min="1" max="50" required value="{{ $settings['feed_limit'] }}"></label>
                    @endif
                </section>
            @endforeach
            <button type="submit" class="rca-primary">Зберегти</button>
        </form>
    @else
    <dialog id="rc-create" class="rca-dialog" aria-labelledby="rc-create-title">
    <form method="post" enctype="multipart/form-data" action="{{ url('/admin/renacases/create') }}">
        <header><h2 id="rc-create-title">Додати кейс</h2><button type="button" data-rc-close aria-label="Закрити">×</button></header>
        <div class="rca-dialog-body">
        <input type="hidden" name="_csrf_token" value="{{ csrf_token() }}">
        <p><label>Назва <input name="title" required maxlength="80" autofocus></label></p>
        <p><label>Адреса <input name="slug" maxlength="64" pattern="[a-z0-9]+(-[a-z0-9]+)*" placeholder="starter-case"></label>
            <small>Латиниця, цифри та дефіс. Після створення адреса незмінна.</small></p>
        <p><label>Опис <textarea name="description" maxlength="1000"></textarea></label></p>
        <p><label>Колір <input type="color" name="color" value="#79e0b5"></label></p>
        <p><label>Категорія <input name="category" maxlength="48" list="rc-category-options"></label></p>
<div class="rca-picker">
            <label>Обкладинка <input name="cover" value="crate" list="rc-cover-options" maxlength="500" placeholder="З набору або https://"></label>
            <div class="rca-gallery">
                @foreach ($covers as $art)
                    <button type="button" data-art="{{ $art }}" aria-label="Обкладинка {{ $loop->iteration }}" aria-pressed="{{ $art === ('crate') ? 'true' : 'false' }}">
                        <img loading="lazy" width="64" height="64" alt="" src="{{ url('/cases/art') }}?name={{ $art }}">
                    </button>
                @endforeach
            </div>
            <label>Завантажити зображення <input type="file" name="image" accept="image/png,image/jpeg,image/webp"></label>
            <small>PNG, JPG, WebP · до 3 МБ, 8 Мп</small>
        </div>
        <h2>Показ</h2>
        <div class="rca-field-grid">
            <p><label>Показувати з (Київ) <input name="starts" type="datetime-local"></label></p>
            <p><label>Показувати до (Київ) <input name="ends" type="datetime-local"></label></p>
        </div>
        <p><label>Порядок <input type="number" name="order" min="0" max="9999" value="0"></label></p>
        <p><label>Предмети · 1–20 для публікації, по одному в рядку <textarea name="rewards" maxlength="1700"></textarea></label></p>
        </div>
        <footer><button type="button" data-rc-close>Скасувати</button><button type="submit" class="rca-primary">Зберегти чернетку</button></footer>
    </form>
    </dialog>
    <dialog id="rc-category" class="rca-dialog" aria-labelledby="rc-category-title">
        <form method="post" action="{{ url('/admin/renacases/category') }}">
            <header><h2 id="rc-category-title">Додати категорію</h2><button type="button" data-rc-close aria-label="Закрити">×</button></header>
            <div class="rca-dialog-body">
                <input type="hidden" name="_csrf_token" value="{{ csrf_token() }}">
                <p><label>Назва <input name="title" maxlength="48" required autofocus></label></p>
                <p><label>Порядок <input type="number" name="order" min="0" max="9999" value="0" required></label></p>
                <label class="rca-row">Показувати <input type="checkbox" role="switch" name="visible" value="1" checked></label>
            </div>
            <footer><button type="button" data-rc-close>Скасувати</button><button type="submit" class="rca-primary">Додати категорію</button></footer>
        </form>
    </dialog>
    <section id="manage" class="rca-panel">
    @php
        $labels = ['draft' => 'Чернетка', 'published' => 'Опубліковано', 'paused' => 'Призупинено', 'archived' => 'Архів'];
        $actions = [
            'draft' => ['published' => 'Опублікувати', 'archived' => 'Архівувати'],
            'published' => ['paused' => 'Призупинити', 'archived' => 'Архівувати'],
            'paused' => ['published' => 'Відновити', 'archived' => 'Архівувати'],
        ];
    @endphp
    @forelse ($managedCases as $id => $case)
        @php
            $status = $case['status'] ?? 'published';
        @endphp
        @if (in_array($status, ['draft', 'paused'], true))
            <details>
                <summary>Редагувати: {{ $case['title'] }}</summary>
                <form method="post" enctype="multipart/form-data" action="{{ url('/admin/renacases/create') }}">
                    <input type="hidden" name="_csrf_token" value="{{ csrf_token() }}">
                    <input type="hidden" name="case" value="{{ $id }}">
                    <p><label>Назва <input name="title" required maxlength="80" value="{{ $case['title'] }}"></label></p>
                    <p><label>Адреса <input value="{{ ($case['slug'] ?? '') ?: $id }}" readonly></label></p>
                    <p><label>Опис <textarea name="description" maxlength="1000">{{ $case['description'] ?? '' }}</textarea></label></p>
                    <p><label>Колір <input type="color" name="color" value="{{ ($case['color'] ?? '') ?: '#79e0b5' }}"></label></p>
                    <p><label>Порядок <input type="number" name="order" min="0" max="9999" value="{{ $case['order'] ?? 0 }}"></label></p>
                    <p><label>Показувати з (Київ) <input name="starts" type="datetime-local" value="{{ $case['starts'] ?? '' }}"></label></p>
                    <p><label>Показувати до (Київ) <input name="ends" type="datetime-local" value="{{ $case['ends'] ?? '' }}"></label></p>
                    <p><label>Категорія <input name="category" list="rc-category-options" maxlength="48" value="{{ $case['category'] ?? '' }}"></label></p>
<div class="rca-picker">
            <label>Обкладинка <input name="cover" value="{{ $case['cover'] ?? '' }}" list="rc-cover-options" maxlength="500" placeholder="З набору або https://"></label>
            <div class="rca-gallery">
                @foreach ($covers as $art)
                    <button type="button" data-art="{{ $art }}" aria-label="Обкладинка {{ $loop->iteration }}" aria-pressed="{{ $art === ($case['cover'] ?? 'crate') ? 'true' : 'false' }}">
                        <img loading="lazy" width="64" height="64" alt="" src="{{ url('/cases/art') }}?name={{ $art }}">
                    </button>
                @endforeach
            </div>
            <label>Завантажити зображення <input type="file" name="image" accept="image/png,image/jpeg,image/webp"></label>
            <small>PNG, JPG, WebP · до 3 МБ, 8 Мп</small>
        </div>
                    <p><label>Предмети <textarea name="rewards" maxlength="1700">{{ implode("\n", array_column($case['rewards'], 'title')) }}</textarea></label></p>
                    <button type="submit">Зберегти зміни</button>
                </form>
            </details>
        @endif
        <form method="post" action="{{ url('/admin/renacases/status') }}">
            <input type="hidden" name="_csrf_token" value="{{ csrf_token() }}">
            <input type="hidden" name="case" value="{{ $id }}">
            <strong>{{ $case['title'] }}</strong> · {{ $labels[$status] }}
            <a href="{{ url('/cases/view') . '?' . http_build_query(['case' => $id, 'preview' => 1]) }}">Попередній перегляд</a>
            @foreach ($actions[$status] ?? [] as $next => $label)
                @if ($next === 'published' && empty($case['rewards']))
                    <small>Для публікації додайте хоча б один предмет.</small>
                    @continue
                @endif
                <button type="submit" name="status" value="{{ $next }}">{{ $label }}</button>
            @endforeach
        </form>
    @empty
        <div class="rca-empty">
            <strong>Кейсів поки немає</strong>
            <button type="button" class="rca-primary" data-rc-dialog="rc-create">Додати кейс</button>
        </div>
    @endforelse
    <datalist id="rc-cover-options">
        @foreach ($covers as $cover)
            <option value="{{ $cover }}">
        @endforeach
    </datalist>
</section>
    <section class="rca-panel">
        <h2>Категорії</h2>
        @forelse ($categories as $label => $category)
            <form class="rca-row" method="post" action="{{ url('/admin/renacases/category') }}">
                <input type="hidden" name="_csrf_token" value="{{ csrf_token() }}">
                <input type="hidden" name="title" value="{{ $label }}">
                <strong>{{ $label }}</strong>
                <label>Порядок <input type="number" name="order" min="0" max="9999" value="{{ $category['order'] }}" required></label>
                <label>Показувати <input type="checkbox" role="switch" name="visible" value="1" @if ($category['visible']) checked @endif></label>
                <button type="submit">Зберегти</button>
            </form>
        @empty
            <div class="rca-empty">
                <strong>Категорій поки немає</strong>
                <button type="button" class="rca-primary" data-rc-dialog="rc-category">Додати категорію</button>
            </div>
        @endforelse
    </section>
    <datalist id="rc-category-options">
        @foreach ($categories as $label => $category)
            <option value="{{ $label }}">
        @endforeach
    </datalist>
    @endif
</div>
