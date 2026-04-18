@php
    use Illuminate\Support\Str;

    $route = request()->route()?->getName();

    $isBrowse = Str::contains($route, 'voyager.document-sections.index');
    $isRead   = Str::contains($route, ['voyager.document-sections.show', 'voyager.document-sections.read']);

    $data = $data ?? $dataTypeContent ?? null;

    $items = $data?->items ?? collect();
@endphp


@if($data && $items->count())

    {{-- BROWSE --}}
    @if($isBrowse)

        <div style="display:flex; flex-direction:column; gap:6px;">

            @foreach($items as $item)

                <div style="display:flex; flex-direction:column;">

                    {{-- RU --}}
                    @if($item->file_ru)
                        <a href="{{ asset('storage/' . $item->file_ru) }}"
                           target="_blank"
                           style="text-decoration:none; color:#208590;">
                            🇷🇺 {{ Str::limit($item->title_ru, 40) }}
                        </a>
                    @endif

                    {{-- KZ --}}
                    @if($item->file_kz)
                        <a href="{{ asset('storage/' . $item->file_kz) }}"
                           target="_blank"
                           style="text-decoration:none; color:#28a745;">
                            🇰🇿 {{ Str::limit($item->title_kz ?: $item->title_ru, 40) }}
                        </a>
                    @endif

                </div>

            @endforeach

        </div>


    {{-- READ / EDIT --}}
    @elseif($isRead)

        <div style="display:flex; flex-direction:column; gap:10px;">

            @foreach($items as $item)

                <div style="display:flex; flex-direction:column;">

                    {{-- RU --}}
                    @if($item->file_ru)
                        <a href="{{ asset('storage/' . $item->file_ru) }}"
                           target="_blank"
                           style="text-decoration:none; color:#208590;">
                            🇷🇺 {{ Str::limit($item->title_ru, 60) }}
                        </a>
                    @endif

                    {{-- KZ --}}
                    @if($item->file_kz)
                        <a href="{{ asset('storage/' . $item->file_kz) }}"
                           target="_blank"
                           style="text-decoration:none; color:#28a745;">
                            🇰🇿 {{ Str::limit($item->title_kz ?: $item->title_ru, 60) }}
                        </a>
                    @endif

                </div>

            @endforeach

        </div>

    @endif


@else
    <span class="text-muted">Нет документов</span>
@endif