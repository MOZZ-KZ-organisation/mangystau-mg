@if(isset($items) && count($items))

    <div class="document-items-list">

        @foreach($items as $item)

            <div style="margin-bottom:8px;">
                <a href="{{ asset('storage/' . $item->file) }}"
                   target="_blank"
                   style="font-weight:500; text-decoration:underline;">
                    📄 {{ $item->title }}
                </a>
            </div>

        @endforeach

    </div>

@else
    <span class="text-muted">Нет документов</span>
@endif