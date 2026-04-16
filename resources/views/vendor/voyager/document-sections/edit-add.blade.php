@extends('voyager::master')

@section('content')

<div class="page-content edit-add container-fluid">

    <h1 class="page-title">
        Раздел документов
    </h1>

    <form method="POST"
          action="{{ isset($dataTypeContent->id) 
              ? route('voyager.document-sections.update', $dataTypeContent->id)
              : route('voyager.document-sections.store') }}"
          enctype="multipart/form-data">

        @csrf
        @if(isset($dataTypeContent->id))
            @method("PUT")
        @endif

        <div class="row">
            <div class="col-md-8">

                {{-- TITLE (readonly) --}}
                <div class="panel panel-bordered">
                    <div class="panel-body">
                        <div class="form-group">
                            <label>Название раздела</label>
                            <input type="text"
                                   class="form-control"
                                   value="{{ $dataTypeContent->title }}"
                                   readonly>
                        </div>

                        {{-- SLUG (readonly) --}}
                        <div class="form-group">
                            <label>Slug</label>
                            <input type="text"
                                   class="form-control"
                                   value="{{ $dataTypeContent->slug }}"
                                   readonly>
                        </div>

                        {{-- DESCRIPTION --}}
                        <div class="form-group">
                            <label>Описание</label>
                            <textarea name="description"
                                      class="form-control"
                                      rows="4">{{ old('description', $dataTypeContent->description) }}</textarea>
                        </div>
                    </div>
                </div>

                {{-- DOCUMENTS --}}
                <div class="panel panel-bordered">
                    <div class="panel-body">

                        <h4>Документы</h4>

                        <div id="documents-wrapper">

                            @foreach($dataTypeContent->items as $index => $item)
                                <div class="document-item panel panel-default p-3 mb-3">

                                    <input type="hidden" name="items[{{ $index }}][id]" value="{{ $item->id }}">

                                    <div class="form-group">
                                        <label>Название документа</label>
                                        <input type="text"
                                               name="items[{{ $index }}][title]"
                                               class="form-control"
                                               value="{{ $item->title }}">
                                    </div>

                                    <div class="form-group">
                                        <label>Текущий файл:</label><br>
                                        @if($item->file)
                                            <a href="{{ asset('storage/' . $item->file) }}" target="_blank">
                                                📄 Открыть PDF
                                            </a>
                                        @endif
                                    </div>

                                    <div class="form-group">
                                        <label>Заменить файл</label>
                                        <input type="file"
                                               name="items[{{ $index }}][file]"
                                               class="form-control">
                                    </div>

                                    <button type="button" class="btn btn-danger remove-item">
                                        Удалить
                                    </button>
                                </div>
                            @endforeach

                        </div>

                        {{-- ADD BUTTON --}}
                        <button type="button" class="btn btn-primary" id="add-document">
                            Добавить документ
                        </button>

                    </div>
                </div>

            </div>
        </div>

        <button type="submit" class="btn btn-success">
            Сохранить
        </button>

    </form>

</div>

{{-- JS --}}
<script>
    let index = {{ count($dataTypeContent->items ?? []) }};

    document.getElementById('add-document').addEventListener('click', function () {

        let html = `
        <div class="document-item panel panel-default p-3 mb-3">
            <div class="form-group">
                <label>Название документа</label>
                <input type="text" name="items[${index}][title]" class="form-control">
            </div>

            <div class="form-group">
                <label>PDF файл</label>
                <input type="file" name="items[${index}][file]" class="form-control">
            </div>

            <button type="button" class="btn btn-danger remove-item">
                Удалить
            </button>
        </div>
        `;

        document.getElementById('documents-wrapper')
            .insertAdjacentHTML('beforeend', html);

        index++;
    });

    document.addEventListener('click', function (e) {
        if (e.target.classList.contains('remove-item')) {
            e.target.closest('.document-item').remove();
        }
    });
</script>

@endsection