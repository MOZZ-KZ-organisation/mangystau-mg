@php
    use Illuminate\Support\Str;
    $route = request()->route()?->getName();
    $isBrowse = Str::contains($route, 'voyager.medical-services.index');
    $isRead = Str::contains($route, ['voyager.medical-services.show', 'voyager.medical-services.read']);
    $isEdit = Str::contains($route, 'voyager.medical-services.edit');
    $data = $data ?? $dataTypeContent ?? null;
    $itemTitles = $data?->servicesList?->pluck('title')->toArray() ?? [];
    $titlesString = implode(', ', $itemTitles);
    $shortText = Str::limit($titlesString, 30);
@endphp
@if($data && $data->servicesList->count())
    @if($isBrowse)
        <a href="{{ route('voyager.service-items.index', ['medical_service_id' => $data->id]) }}"
           style="text-decoration:none; color:#208590;">
            <p style="margin:0;">{{ $shortText }}</p>
        </a>
    @elseif($isRead || $isEdit)
        <div style="display:flex; flex-direction:column; gap:4px;">
            @foreach($data->servicesList as $item)
                <a href="{{ route('voyager.service-items.show', $item->id) }}"
                   style="text-decoration:none; color:#208590;">
                    <p style="margin:0;">{{ Str::limit($item->title, 50) }}</p>
                </a>
            @endforeach
        </div>
    @endif
@else
    <span class="text-muted">Нет услуг</span>
@endif
@if(($isRead || $isBrowse || $isEdit) && $data)
    <div style="margin-top:8px;">
        <a href="{{ route('voyager.service-items.create', ['medical_service_id' => $data->id]) }}"
           class="btn btn-sm btn-success">
            Добавить услугу
        </a>
    </div>
@endif