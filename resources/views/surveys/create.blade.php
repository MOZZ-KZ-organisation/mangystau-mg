<meta name="csrf-token" content="{{ csrf_token() }}">
@extends('voyager::master')

@section('content')
<div class="container">
    <h1 class="page-title"><i class="voyager-list"></i> Создать анкету</h1>
    <div class="panel">
        <div class="panel-body">
    <form id="surveyForm">
        @csrf
        <div class="form-group">
            <label class="control-label" style="font-weight: 600;">Название анкеты</label>
            <input type="text" name="title" id="title" class="form-control" required>
        </div>
        <div id="questionsContainer">
            <h3 class="title">Вопросы</h3>
        </div>
        <button type="button" class="btn btn-primary mt-2" id="addQuestionBtn"><i class="voyager-plus"></i> <span>Добавить вопрос</span></button>
        <br><br>
        <div class="form-group">
            <label class="control-label" style="font-weight: 600;">Загрузить фото</label>
            <input type="file" name="images[]" id="imageUpload" class="form-control" style="width: 100%; padding: 8px; border: 1px solid #ccc; border-radius: 4px;" multiple>
            <div id="imagePreview" class="mt-2"style="display: flex; align-items: center; gap: 10px; margin-top: 10px;"></div>
        </div> 
        <button type="submit" class="btn btn-success" id="submitBtn">
            <span id="submitText">Сохранить анкету</span>
            <span id="loadingSpinner" class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
        </button>        
    </form>
    </div>
</div>
</div>

<script>
    document.addEventListener("DOMContentLoaded", function () {
        let questionCount = 0;
        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute("content");

        document.getElementById("addQuestionBtn").addEventListener("click", function () {
            addQuestion();
        });

        function addQuestion() {
            questionCount++;
            const questionDiv = document.createElement("div");
            questionDiv.classList.add("form-group", "border", "p-3", "mb-3");
            questionDiv.innerHTML = `
                <label>Вопрос</label>
                <input type="text" name="questions[${questionCount}][question]" class="mb-2 form-control question-input" required>
                <div class="optionsContainer" style="margin: 10px;"></div>
                <button type="button" class="btn btn-success btn-add-new mt-2 addOptionBtn"><i class="voyager-plus"></i> <span>Добавить вариант</span></button>
                <button type="button" class="btn btn-danger mt-2 removeQuestionBtn"><i class="voyager-trash"></i> Удалить вопрос</button>
            `;
            document.getElementById("questionsContainer").appendChild(questionDiv);
            questionDiv.querySelector(".addOptionBtn").addEventListener("click", function () {
                addOption(questionDiv, questionCount);
            });
            questionDiv.querySelector(".removeQuestionBtn").addEventListener("click", function () {
                questionDiv.remove();
            });
            addOption(questionDiv, questionCount); 
            addOption(questionDiv, questionCount); 
        }

        function addOption(questionDiv, questionIndex) {
            const optionsContainer = questionDiv.querySelector(".optionsContainer");
            const optionIndex = optionsContainer.children.length;
            const optionDiv = document.createElement("div");
            optionDiv.classList.add("input-group", "mt-2");
            optionDiv.innerHTML = `
                <div class="input-group" style="display: flex; gap: 5px; align-items: center;">
                    <input type="text" name="questions[${questionIndex}][options][]" class="form-control" placeholder="ответ" required>
                    <button type="button" class="btn btn-danger removeOptionBtn"><i class="voyager-trash"></i></button>
                </div>
            `;
            optionsContainer.appendChild(optionDiv);
            optionDiv.querySelector(".removeOptionBtn").addEventListener("click", function () {
                optionDiv.remove();
            });
        }

            document.getElementById("imageUpload").addEventListener("change", function (event) {
            const previewContainer = document.getElementById("imagePreview");
            previewContainer.innerHTML = ""; 

            Array.from(event.target.files).forEach((file, index) => {
                const reader = new FileReader();
                reader.onload = function (e) {
                    const imgDiv = document.createElement("div");
                    imgDiv.classList.add("d-inline-block", "position-relative", "m-1");
                    imgDiv.innerHTML = `
                        <img src="${e.target.result}" class="img-thumbnail" style="width: 100px; height: 100px;">
                        <button type="button" class="btn btn-danger btn-sm position-absolute" style="top: 5px; right: 5px;" data-index="${index}">✖</button>
                    `;
                    previewContainer.appendChild(imgDiv);

                    imgDiv.querySelector("button").addEventListener("click", function () {
                        removeImage(index);
                    });
                };
                reader.readAsDataURL(file);
            });
        });

        function removeImage(index) {
            const input = document.getElementById("imageUpload");
            const dt = new DataTransfer();
            Array.from(input.files).forEach((file, i) => {
                if (i !== index) dt.items.add(file);
            });
            input.files = dt.files;

            document.getElementById("imagePreview").children[index].remove();
        }

        document.getElementById("surveyForm").addEventListener("submit", function (e) {
            e.preventDefault();
            const submitBtn = document.getElementById("submitBtn");
            const submitText = document.getElementById("submitText");
            const loadingSpinner = document.getElementById("loadingSpinner");
            submitBtn.disabled = true;
            submitText.textContent = "Сохранение...";
            loadingSpinner.classList.remove("d-none");

            const formData = new FormData(this);

            fetch("{{ route('surveys.store') }}", {
                method: "POST",
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                window.location.href = "{{ route('surveys.index') }}";
            })
            .catch(error => console.error("Ошибка:", error));
        });
    });
</script>
@endsection
