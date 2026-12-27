@csrf
<div class="row">
    @foreach (['ru' => 'рус.', 'kz' => 'каз.'] as $lang => $label)
        <div class="col-md-6">
            <div class="form-group"><label>Название ({{ $label }})</label><input name="title_{{ $lang }}" class="form-control" value="{{ old("title_$lang", $course?->{"title_$lang"}) }}" maxlength="255" required></div>
            <div class="form-group"><label>Материал ({{ $label }})</label><textarea name="content_{{ $lang }}" class="form-control" rows="6" required>{{ old("content_$lang", $course?->{"content_$lang"}) }}</textarea></div>
            <div class="form-group"><label>PDF ({{ $label }}), до 20 МБ, необязательно{{ $course?->{"file_$lang"} ? '. Уже загружен, новый его заменит' : '' }}</label><input type="file" name="file_{{ $lang }}" accept="application/pdf"></div>
        </div>
    @endforeach
</div>
<div class="form-inline">
    <label>Сдан при верных ответах от, % <input type="number" name="pass_percent" class="form-control" style="width: 90px" value="{{ old('pass_percent', $course?->pass_percent ?? 80) }}" min="1" max="100" required></label>
    <label>Действует дней (пусто — бессрочно) <input type="number" name="valid_days" class="form-control" style="width: 100px" value="{{ old('valid_days', $course?->valid_days) }}" min="1" max="3650"></label>
    <label><input type="checkbox" name="for_all" value="1" @checked($errors->any() ? old('for_all') : $course?->for_all)> для всех сотрудников</label>
    <button class="btn btn-success">{{ $course ? 'Сохранить' : 'Создать' }}</button>
</div>
