@php
    use Illuminate\Support\Str;

    $route = request()->route()?->getName();

    $isBrowse = Str::contains($route, 'voyager.document-sections.index');
    $isRead   = Str::contains($route, ['voyager.document-sections.show', 'voyager.document-sections.read']);

    $data = $data ?? $dataTypeContent ?? null;

    $items = $data?->items ?? collect();
@endphp


@if($data && $items->count())

    {{-- BROWSE (короткий список) --}}
    @if($isBrowse)

        <div style="display:flex; flex-direction:column; gap:4px;">

            @foreach($items as $item)
                <a href="{{ asset('storage/' . $item->file) }}"
                target="_blank"
                style="text-decoration:none; color:#208590;">

                    {{ \Illuminate\Support\Str::limit($item->title, 40) }}

                </a>
            @endforeach

        </div>


    {{-- READ / EDIT (полный список) --}}
    @elseif($isRead)

        <div style="display:flex; flex-direction:column; gap:6px;">

            @foreach($items as $item)
                <a href="{{ asset('storage/' . $item->file) }}"
                   target="_blank"
                   style="text-decoration:none; color:#208590;">
                    {{ Str::limit($item->title, 60) }}
                </a>
            @endforeach

        </div>

    @endif


@else
    <span class="text-muted">Нет документов</span>
@endif