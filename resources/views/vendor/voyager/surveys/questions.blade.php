@php
    $route = request()->route() ? request()->route()->getName() : '';
    $isBrowse = \Illuminate\Support\Str::contains($route, 'voyager.surveys.index');
    $isRead = \Illuminate\Support\Str::contains($route, ['voyager.surveys.show', 'voyager.surveys.read']);
    $isEdit = \Illuminate\Support\Str::contains($route, 'voyager.surveys.edit');
    $data = $data ?? $dataTypeContent ?? null;
    $questions = is_array($data?->questions) ? $data->questions : [];
@endphp
@if(count($questions))
    @if($isBrowse || $isRead)
        <ul style="padding-left:1rem; margin:0;">
            @foreach($questions as $question)
                <li>{{ \Illuminate\Support\Str::limit($question, 100) }}</li>
            @endforeach
        </ul>
    @elseif($isEdit)
        <div id="questions-wrapper">
            @foreach($questions as $index => $question)
                <div class="form-group mb-2">
                    <label>Вопрос {{ $index + 1 }}</label>
                    <input type="text" class="form-control" name="questions[]" value="{{ $question }}">
                </div>
            @endforeach
            <button type="button" class="btn btn-sm btn-primary" id="add-question">Добавить вопрос</button>
        </div>
        <script>
            document.getElementById('add-question').addEventListener('click', function() {
                let wrapper = document.getElementById('questions-wrapper');
                let index = wrapper.querySelectorAll('input[name="questions[]"]').length;
                let div = document.createElement('div');
                div.classList.add('form-group','mb-2');
                div.innerHTML = `<label>Вопрос ${index + 1}</label>
                                 <input type="text" class="form-control" name="questions[]" value="">`;
                wrapper.insertBefore(div, this);
            });
        </script>
    @endif
@else
    @if($isBrowse || $isRead)
        <span class="text-muted">Нет вопросов</span>
    @elseif($isEdit)
        <div id="questions-wrapper">
            <button type="button" class="btn btn-sm btn-primary mb-2" id="add-question">Добавить вопрос</button>
        </div>
        <script>
            document.getElementById('add-question').addEventListener('click', function() {
                let wrapper = document.getElementById('questions-wrapper');
                let index = wrapper.querySelectorAll('input[name="questions[]"]').length;
                let div = document.createElement('div');
                div.classList.add('form-group','mb-2');
                div.innerHTML = `<label>Вопрос ${index + 1}</label>
                                 <input type="text" class="form-control" name="questions[]" value="">`;
                wrapper.insertBefore(div, this);
            });
        </script>
    @endif
@endif