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
            {{-- ЛЕВАЯ КОЛОНКА (КОНТЕНТ И ДОКУМЕНТЫ) --}}
            <div class="col-md-8">

                {{-- SECTION --}}
                <div class="panel panel-bordered">
                    <div class="panel-body">

                        <input type="hidden" name="slug" value="{{ $dataTypeContent->slug }}">

                        {{-- TITLE --}}
                        <div class="form-group">
                            <label>Название (RU)</label>
                            <input type="text" name="title_ru"
                                   class="form-control"
                                   value="{{ old('title_ru', $dataTypeContent->title_ru) }}">
                        </div>

                        <div class="form-group">
                            <label>Название (KZ)</label>
                            <input type="text" name="title_kz"
                                   class="form-control"
                                   value="{{ old('title_kz', $dataTypeContent->title_kz) }}">
                        </div>

                        {{-- DESCRIPTION --}}
                        <div class="form-group">
                            <label>Описание (RU)</label>
                            <textarea name="description_ru"
                                      class="form-control"
                                      rows="4">{{ old('description_ru', $dataTypeContent->description_ru) }}</textarea>
                        </div>

                        <div class="form-group">
                            <label>Описание (KZ)</label>
                            <textarea name="description_kz"
                                      class="form-control"
                                      rows="4">{{ old('description_kz', $dataTypeContent->description_kz) }}</textarea>
                        </div>

                    </div>
                </div>

                {{-- DOCUMENTS --}}
                <div class="panel panel-bordered">
                    <div class="panel-body">

                        <h4>Документы</h4>

                        <div id="documents-wrapper">

                            @foreach($dataTypeContent->items as $index => $item)
                                <div class="document-item panel p-3 mb-3">

                                    <input type="hidden" name="items[{{ $index }}][id]" value="{{ $item->id }}">

                                    {{-- TITLE --}}
                                    <div class="form-group">
                                        <label>Название (RU)</label>
                                        <input type="text"
                                               name="items[{{ $index }}][title_ru]"
                                               class="form-control"
                                               value="{{ $item->title_ru }}">
                                    </div>

                                    <div class="form-group">
                                        <label>Название (KZ)</label>
                                        <input type="text"
                                               name="items[{{ $index }}][title_kz]"
                                               class="form-control"
                                               value="{{ $item->title_kz }}">
                                    </div>

                                    {{-- FILE RU --}}
                                    <div class="form-group">
                                        <label>Файл (RU)</label><br>
                                        @if($item->file_ru)
                                            <a href="{{ asset('storage/' . $item->file_ru) }}" target="_blank">
                                                📄 Открыть PDF (RU)
                                            </a>
                                        @endif
                                        <input type="file"
                                               name="items[{{ $index }}][file_ru]"
                                               class="form-control">
                                    </div>

                                    {{-- FILE KZ --}}
                                    <div class="form-group">
                                        <label>Файл (KZ)</label><br>
                                        @if($item->file_kz)
                                            <a href="{{ asset('storage/' . $item->file_kz) }}" target="_blank">
                                                📄 Открыть PDF (KZ)
                                            </a>
                                        @endif
                                        <input type="file"
                                               name="items[{{ $index }}][file_kz]"
                                               class="form-control">
                                    </div>

                                    <button type="button" class="btn btn-danger remove-item">
                                        Удалить
                                    </button>
                                </div>
                            @endforeach

                        </div>

                        {{-- ADD --}}
                        <button type="button" class="btn btn-primary" id="add-document">
                            Добавить документ
                        </button>

                    </div>
                </div>

            </div>

            {{-- ПРАВАЯ КОЛОНКА (ФОТО И КНОПКА СОХРАНЕНИЯ) --}}
            <div class="col-md-4">
                <div class="panel panel-bordered">
                    <div class="panel-heading">
                        <h3 class="panel-title">Фото раздела (для Омбудсмена)</h3>
                    </div>
                    <div class="panel-body">
                        <div class="form-group">
                            @if(isset($dataTypeContent->image) && $dataTypeContent->image)
                                <div style="margin-bottom: 15px;">
                                    <img src="{{ asset('storage/' . $dataTypeContent->image) }}" 
                                         style="max-width: 100%; max-height: 250px; display: block; border-radius: 3px; border: 1px solid #f1f1f1;">
                                </div>
                            @endif
                            <input type="file" name="image" accept="image/*" class="form-control">
                            <small class="text-muted" style="display: block; margin-top: 5px;">
                                Рекомендуется загружать квадратное или портретное фото.
                            </small>
                        </div>
                    </div>
                </div>

                <div class="panel">
                    <div class="panel-body">
                        <button type="submit" class="btn btn-success btn-block" style="font-weight: 600; font-size: 14px;">
                            Сохранить изменения
                        </button>
                    </div>
                </div>
            </div>
        </div>

    </form>

</div>

{{-- JS --}}
<script>
    let index = {{ count($dataTypeContent->items ?? []) }};

    document.getElementById('add-document').addEventListener('click', function () {

        let html = `
        <div class="document-item panel p-3 mb-3">

            <div class="form-group">
                <label>Название (RU)</label>
                <input type="text" name="items[${index}][title_ru]" class="form-control">
            </div>

            <div class="form-group">
                <label>Название (KZ)</label>
                <input type="text" name="items[${index}][title_kz]" class="form-control">
            </div>

            <div class="form-group">
                <label>Файл (RU)</label>
                <input type="file" name="items[${index}][file_ru]" class="form-control">
            </div>

            <div class="form-group">
                <label>Файл (KZ)</label>
                <input type="file" name="items[${index}][file_kz]" class="form-control">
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