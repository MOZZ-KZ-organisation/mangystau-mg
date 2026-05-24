@extends('voyager::master')

@section('page_title', 'Редактировать страницу')

@section('content')
<div class="page-content edit-add container-fluid">
    <form action="{{ route('voyager.accommodation-pages.update', $dataTypeContent->id) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        
        <div class="panel">
            <div class="panel-body">
                
                {{-- Стандартные поля --}}
                <div class="form-group">
                    <label>Заголовок (RU)</label>
                    <input type="text" class="form-control" name="title_ru" value="{{ $dataTypeContent->title_ru }}">
                </div>
                
                <div class="form-group">
                    <label>Заголовок (KZ)</label>
                    <input type="text" class="form-control" name="title_kz" value="{{ $dataTypeContent->title_kz }}">
                </div>
                
                <div class="form-group">
                    <label>Контент (RU)</label>
                    <textarea class="form-control" name="content_ru" rows="5">{{ $dataTypeContent->content_ru }}</textarea>
                </div>
                
                <div class="form-group">
                    <label>Контент (KZ)</label>
                    <textarea class="form-control" name="content_kz" rows="5">{{ $dataTypeContent->content_kz }}</textarea>
                </div>
                
                {{-- Телефоны --}}
                <div class="form-group">
                    <label>Номера телефонов</label>
                    <div id="phones-container">
                        @foreach($dataTypeContent->phones as $phone)
                        <div class="input-group mb-2">
                            <input type="text" class="form-control" name="phones[{{ $phone->id }}]" value="{{ $phone->phone }}">
                            <input type="hidden" name="phone_ids[]" value="{{ $phone->id }}">
                            <button type="button" class="btn btn-danger" onclick="this.parentElement.remove()">Удалить</button>
                        </div>
                        @endforeach
                    </div>
                    <button type="button" class="btn btn-success mt-2" onclick="addPhone()">+ Добавить телефон</button>
                </div>
                
                <button type="submit" class="btn btn-primary">Сохранить</button>
            </div>
        </div>
    </form>
</div>

<script>
let phoneIndex = 1000;
function addPhone() {
    const container = document.getElementById('phones-container');
    const div = document.createElement('div');
    div.className = 'input-group mb-2';
    div.innerHTML = `
        <input type="text" class="form-control" name="new_phones[]" placeholder="+7 (___) ___-__-__">
        <button type="button" class="btn btn-danger" onclick="this.parentElement.remove()">Удалить</button>
    `;
    container.appendChild(div);
    phoneIndex++;
}
</script>
@endsection