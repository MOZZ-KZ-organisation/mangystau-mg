@php
    use Illuminate\Support\Str;

    $route = request()->route()?->getName();

    $isBrowse = Str::contains($route, 'voyager.canteen-meals.index');
    $isRead   = Str::contains($route, ['voyager.canteen-meals.show', 'voyager.canteen-meals.read']);
    $isEdit   = Str::contains($route, 'voyager.canteen-meals.edit');

    $data = $data ?? $dataTypeContent ?? null;
    $itemTitles = $data?->items?->map(fn($i) => $i->title)->filter()->toArray() ?? [];

    $titlesString = implode(', ', $itemTitles);
    $shortText = Str::limit($titlesString, 30);
@endphp


@if($data && $data->items->count())

    {{-- BROWSE --}}
    @if($isBrowse)

        <a href="{{ route('voyager.canteen-items.index', ['canteen_meal_id' => $data->id]) }}"
           style="text-decoration:none; color:#208590;">

            <p style="margin:0;">{{ $shortText }}</p>

        </a>

    {{-- READ / EDIT --}}
    @elseif($isRead || $isEdit)

        <div style="display:flex; flex-direction:column; gap:4px;">

            @foreach($data->items as $item)

                <a href="{{ route('voyager.canteen-items.show', $item->id) }}"
                   style="text-decoration:none; color:#208590;">

                    <p style="margin:0;">
                        {{ Str::limit($item->title, 50) }}
                    </p>

                </a>

            @endforeach

        </div>

    @endif

@else
    <span class="text-muted">Нет позиций</span>
@endif


@if(($isRead || $isBrowse || $isEdit) && $data)
    <div style="margin-top:8px;">
        <a href="{{ route('voyager.canteen-items.create', ['canteen_meal_id' => $data->id]) }}"
           class="btn btn-sm btn-success">
            Добавить блюдо
        </a>
    </div>
@endif