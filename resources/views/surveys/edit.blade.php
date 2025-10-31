@extends('voyager::master')

@section('content')
<div class="container">
    <h1 class="page-title"><i class="voyager-edit"></i> Редактирование анкеты</h1>
    <div class="panel">
        <div class="panel-body">
            <form id="editSurveyForm" enctype="multipart/form-data">
                @csrf
                <div class="form-group">
                    <h5>Название анкеты</h5>
                    <input type="text" name="title" id="title" class="form-control" value="{{ $survey->title }}" required>
                </div>
                <div id="questionsContainer">
                    <h3>Вопросы</h3>
                    @foreach(json_decode($survey->questions, true) as $index => $question)
                        <div class="question-block border p-3 mb-3">
                            <h5>Вопрос</h5>
                            <input type="text" name="questions[{{ $index }}][question]" class="form-control question-input" value="{{ $question['question'] }}" required>
                            <h5 class="mt-3">Варианты ответов</h5>
                            <div class="optionsContainer btn-sm">
                                @foreach($question['options'] as $option)
                                    <div class="input-group" style="display: flex; gap: 5px; align-items: center;">
                                        <input type="text" name="questions[{{ $index }}][options][]" class="form-control" value="{{ $option }}" required>
                                        <button type="button" class="btn btn-danger removeOptionBtn">×</button>
                                    </div>
                                @endforeach
                            </div>
                            <button type="button" class="btn btn-sm btn-success addOptionBtn">Добавить вариант</button>
                            <button type="button" class="btn btn-sm btn-danger removeQuestionBtn">Удалить вопрос</button>
                        </div>
                    @endforeach
                </div>

                <button type="button" class="btn btn-primary mt-3" id="addQuestionBtn">Добавить вопрос</button>

                <div class="form-group mt-4">
                    <label>Изображения</label>
                    <input type="file" name="images[]" class="form-control" style="width: 100%; padding: 8px; border: 1px solid #ccc; border-radius: 4px;" multiple>
                    <div class="mt-3">
                        @if(!empty($survey->images) && is_array(json_decode($survey->images, true)))
                            @foreach(json_decode($survey->images, true) as $image)
                                <div class="image-preview" style="display: flex; align-items: center; gap: 10px; margin-top: 10px;">
                                    <img src="{{ asset('storage/' . $image) }}" width="150">
                                    <button type="button" class="btn btn-danger removeImageBtn" data-image="{{ $image }}">Удалить</button>
                                </div>
                            @endforeach
                        @endif
                    </div>
                </div>

                <button type="submit" class="btn btn-success">Сохранить</button>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function () {
    let questionIndex = document.querySelectorAll(".question-block").length;
    document.getElementById("addQuestionBtn").addEventListener("click", function () {
        const container = document.getElementById("questionsContainer");
        const questionBlock = document.createElement("div");
        questionBlock.classList.add("question-block", "border", "p-3", "mb-3");
        questionBlock.innerHTML = `
            <label>Вопрос</label>
            <input type="text" name="questions[${questionIndex}][question]" class="form-control question-input" required>

            <h5 class="mt-3">Варианты ответов</h5>
            <div class="optionsContainer"></div>

            <button type="button" class="btn btn-sm btn-success addOptionBtn">Добавить вариант</button>
            <button type="button" class="btn btn-sm btn-danger removeQuestionBtn">Удалить вопрос</button>
        `;
        container.appendChild(questionBlock);
        questionIndex++;
    });

    document.addEventListener("click", function (event) {
        if (event.target.classList.contains("addOptionBtn")) {
            const optionsContainer = event.target.previousElementSibling;
            const inputGroup = document.createElement("div");
            inputGroup.classList.add("input-group", "mb-2");
            inputGroup.innerHTML = `
                <input type="text" name="questions[${questionIndex}][options][]" class="form-control" required>
                <div class="input-group-append">
                    <button type="button" class="btn btn-danger removeOptionBtn">×</button>
                </div>
            `;
            optionsContainer.appendChild(inputGroup);
        }
    });
    document.addEventListener("click", function (event) {
        if (event.target.classList.contains("removeOptionBtn")) {
            event.target.closest(".input-group").remove();
        }
    });
    document.addEventListener("click", function (event) {
        if (event.target.classList.contains("removeQuestionBtn")) {
            event.target.closest(".question-block").remove();
        }
    });
    document.addEventListener("click", function (event) {
        if (event.target.classList.contains("removeImageBtn")) {
            const image = event.target.dataset.image;
            fetch("{{ route('surveys.update', $survey->id) }}", {
                method: "POST",
                headers: { "X-CSRF-TOKEN": "{{ csrf_token() }}", "Content-Type": "application/json" },
                body: JSON.stringify({ 
                    _method: "PATCH",
                    delete_image: image 
                })
            }).then(response => response.json())
            .then(data => {
                if (data.success) {
                    event.target.closest(".image-preview").remove();
                } else {
                    alert("Ошибка при удалении изображения.");
                }
            })
            .catch(error => console.error("Ошибка:", error));
        }
    });
    document.getElementById("editSurveyForm").addEventListener("submit", function (e) {
        e.preventDefault();
        const formData = new FormData(this);
        formData.append('_method', 'PUT');
        fetch("{{ route('surveys.update', $survey->id) }}", {
            method: "POST",
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            window.location.reload();
        })
        .catch(error => console.error("Ошибка:", error));
    });
});
</script>
@endsection
