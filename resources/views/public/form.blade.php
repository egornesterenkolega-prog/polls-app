<!DOCTYPE html>
<html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $poll->title }}</title><link rel="stylesheet" href="{{ asset('css/app.css') }}"></head>
<body>
<div class="public">
    <div class="card">
        <h1>{{ $poll->title }}</h1>
        <p class="muted">Категория: {{ $poll->category->title }}</p>
        <p>{{ $poll->description }}</p>
    </div>
    @if ($errors->any())<div class="alert alert-err">Проверьте ответы: есть ошибки.</div>@endif
    @error('form')<div class="alert alert-err">{{ $message }}</div>@enderror
    <form method="POST" action="{{ route('survey.submit', $code) }}" id="survey-form" novalidate>
        @csrf
        <input type="hidden" name="form_token" value="{{ $token }}">
        @foreach ($questions as $q)
            <div class="card">
                <h3>{{ $loop->iteration }}. {{ $q->text }}@if ($q->is_required) <span class="req">*</span>@endif</h3>
                @if ($q->type === 'single')
                    @foreach ($q->options as $o)
                        <label class="check"><input type="radio" name="answers[{{ $q->id }}]" value="{{ $o->id }}" data-q="{{ $q->id }}" @checked((string) old('answers.'.$q->id) === (string) $o->id)>{{ $o->text }}</label>
                    @endforeach
                @elseif ($q->type === 'multiple')
                    <p class="muted">Выберите от {{ $q->min_choices }} до {{ $q->max_choices }}</p>
                    @foreach ($q->options as $o)
                        <label class="check"><input type="checkbox" name="answers[{{ $q->id }}][]" value="{{ $o->id }}" data-q="{{ $q->id }}" @checked(in_array($o->id, (array) old('answers.'.$q->id, [])))>{{ $o->text }}</label>
                    @endforeach
                @elseif ($q->type === 'scale')
                    <div style="display:flex;gap:10px;flex-wrap:wrap">
                    @for ($i = 1; $i <= $q->scale_max; $i++)
                        <label class="check"><input type="radio" name="answers[{{ $q->id }}]" value="{{ $i }}" data-q="{{ $q->id }}" @checked((string) old('answers.'.$q->id) === (string) $i)>{{ $i }}</label>
                    @endfor
                    </div>
                @else
                    <textarea name="answers[{{ $q->id }}]" maxlength="500" data-q="{{ $q->id }}">{{ old('answers.'.$q->id) }}</textarea>
                @endif
                @error('answers.'.$q->id)<div class="err">{{ $message }}</div>@enderror
            </div>
        @endforeach
        <button class="btn-primary" type="submit" id="finish" data-required="{{ $questions->where('is_required', true)->pluck('id')->implode(',') }}">Завершить опрос</button>
    </form>
</div>
<script>
// Кнопка недоступна, пока нет ответов на обязательные вопросы. Это лишь удобство:
// сервер проверяет всё самостоятельно, независимо от JavaScript.
(function () {
    const form = document.getElementById('survey-form');
    const btn = document.getElementById('finish');
    const required = btn.dataset.required ? btn.dataset.required.split(',') : [];
    function answered(id) {
        const fields = form.querySelectorAll('[data-q="' + id + '"]');
        return Array.from(fields).some(f => (f.type === 'radio' || f.type === 'checkbox') ? f.checked : f.value.trim() !== '');
    }
    function update() { btn.disabled = !required.every(answered); }
    form.addEventListener('input', update); form.addEventListener('change', update);
    form.addEventListener('submit', () => { btn.disabled = true; });
    update();
})();
</script>
</body></html>
