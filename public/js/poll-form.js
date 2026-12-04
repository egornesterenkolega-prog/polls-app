// Динамическая форма вопросов и вариантов (без перезагрузки страницы).
// Все значения подставляются через DOM-свойства (value/textContent), поэтому XSS исключён.
(function () {
    const cfg = window.POLL_FORM;
    const box = document.getElementById('questions');
    const structure = cfg.mode === 'draft';            // можно менять структуру
    const reorder = cfg.mode !== 'locked';             // можно менять порядок вопросов
    let questions = cfg.questions.map(q => Object.assign({options: []}, q));

    if (structure && questions.length === 0) questions.push(blank());

    function blank() {
        return {id: null, type: 'single', text: '', is_required: true, min_choices: 1, max_choices: 1, scale_max: 5,
            options: [{id: null, text: ''}, {id: null, text: ''}]};
    }

    function err(key) {
        const m = cfg.errors[key];
        if (!m) return null;
        const d = document.createElement('div');
        d.className = 'err';
        d.textContent = m[0];
        return d;
    }

    function el(tag, props, children) {
        const e = document.createElement(tag);
        Object.assign(e, props || {});
        (children || []).forEach(c => c && e.appendChild(typeof c === 'string' ? document.createTextNode(c) : c));
        return e;
    }

    function hidden(name, value) {
        return el('input', {type: 'hidden', name: name, value: value === null || value === undefined ? '' : value});
    }

    function input(name, value, onInput, extra) {
        const i = el('input', Object.assign({type: 'text', name: name, value: value === null || value === undefined ? '' : value}, extra || {}));
        i.addEventListener('input', () => onInput(i.value));
        return i;
    }

    function render() {
        box.innerHTML = '';
        questions.forEach((q, i) => box.appendChild(renderQuestion(q, i)));
    }

    function renderQuestion(q, i) {
        const p = `questions[${i}]`;
        const card = el('div', {className: 'question'});
        const head = el('div', {className: 'actions'});
        head.appendChild(el('strong', {textContent: `Вопрос ${i + 1}`}));
        if (reorder) {
            const up = el('button', {type: 'button', textContent: '↑', disabled: i === 0});
            up.onclick = () => { questions.splice(i - 1, 0, questions.splice(i, 1)[0]); render(); };
            const down = el('button', {type: 'button', textContent: '↓', disabled: i === questions.length - 1});
            down.onclick = () => { questions.splice(i + 1, 0, questions.splice(i, 1)[0]); render(); };
            head.append(up, down);
        }
        if (structure) {
            const del = el('button', {type: 'button', className: 'btn-danger', textContent: 'Удалить вопрос', disabled: questions.length === 1});
            del.onclick = () => { questions.splice(i, 1); render(); };
            head.appendChild(del);
        }
        card.appendChild(head);
        if (q.id) card.appendChild(hidden(`${p}[id]`, q.id));

        // Тип
        card.appendChild(el('label', {textContent: 'Тип'}));
        if (structure) {
            const sel = el('select', {name: `${p}[type]`});
            Object.entries(cfg.types).forEach(([k, v]) => sel.appendChild(el('option', {value: k, textContent: v, selected: q.type === k})));
            sel.onchange = () => { q.type = sel.value; if (q.type === 'single' || q.type === 'multiple') { if (q.options.length < 2) q.options = [{id: null, text: ''}, {id: null, text: ''}]; } render(); };
            card.appendChild(sel);
        } else {
            card.appendChild(el('div', {textContent: cfg.types[q.type] || q.type}));
        }
        const te = err(`questions.${i}.type`); te && card.appendChild(te);

        // Текст
        card.appendChild(el('label', {textContent: 'Текст вопроса'}));
        card.appendChild(input(`${p}[text]`, q.text, v => q.text = v));
        const xe = err(`questions.${i}.text`); xe && card.appendChild(xe);

        // Обязательность
        if (structure) {
            const lab = el('label', {className: 'check'});
            lab.appendChild(hidden(`${p}[is_required]`, 0));
            const cb = el('input', {type: 'checkbox', name: `${p}[is_required]`, value: 1, checked: q.is_required !== false && q.is_required !== 0});
            cb.onchange = () => q.is_required = cb.checked;
            lab.append(cb, 'Обязательный вопрос');
            card.appendChild(lab);
        } else {
            card.appendChild(el('div', {className: 'muted', textContent: q.is_required ? 'Обязательный вопрос' : 'Необязательный вопрос'}));
        }
        const re = err(`questions.${i}.is_required`); re && card.appendChild(re);

        // Параметры типа
        if (q.type === 'scale') {
            card.appendChild(el('label', {textContent: 'Шкала от 1 до N'}));
            if (structure) {
                const sel = el('select', {name: `${p}[scale_max]`});
                [5, 10].forEach(n => sel.appendChild(el('option', {value: n, textContent: n, selected: Number(q.scale_max) === n})));
                sel.onchange = () => q.scale_max = Number(sel.value);
                card.appendChild(sel);
            } else card.appendChild(el('div', {textContent: String(q.scale_max)}));
            const e = err(`questions.${i}.scale_max`); e && card.appendChild(e);
        }
        if (q.type === 'multiple') {
            const row = el('div', {className: 'row'});
            const mk = (label, key) => {
                const d = el('div');
                d.appendChild(el('label', {textContent: label}));
                if (structure) d.appendChild(input(`${p}[${key}]`, q[key], v => q[key] = v, {type: 'number', min: 1}));
                else d.appendChild(el('div', {textContent: String(q[key])}));
                return d;
            };
            row.append(mk('Минимум выбранных', 'min_choices'), mk('Максимум выбранных', 'max_choices'));
            card.appendChild(row);
            const e = err(`questions.${i}.min_choices`) || err(`questions.${i}.max_choices`); e && card.appendChild(e);
        }

        // Варианты ответа
        if (q.type === 'single' || q.type === 'multiple') {
            card.appendChild(el('label', {textContent: 'Варианты ответа'}));
            q.options.forEach((o, j) => {
                const row = el('div', {className: 'option-row'});
                const wrap = el('div');
                if (o.id) wrap.appendChild(hidden(`${p}[options][${j}][id]`, o.id));
                wrap.appendChild(input(`${p}[options][${j}][text]`, o.text, v => o.text = v));
                const oe = err(`questions.${i}.options.${j}.text`); oe && wrap.appendChild(oe);
                row.appendChild(wrap);
                if (structure) {
                    const rm = el('button', {type: 'button', className: 'btn-sm', textContent: '×', disabled: q.options.length <= 2});
                    rm.onclick = () => { q.options.splice(j, 1); render(); };
                    row.appendChild(rm);
                }
                card.appendChild(row);
            });
            const oe = err(`questions.${i}.options`); oe && card.appendChild(oe);
            if (structure) {
                const add = el('button', {type: 'button', className: 'btn-sm', textContent: '+ Вариант', disabled: q.options.length >= 6});
                add.onclick = () => { q.options.push({id: null, text: ''}); render(); };
                card.appendChild(add);
            }
        }
        return card;
    }

    const addBtn = document.getElementById('add-question');
    if (addBtn) addBtn.onclick = () => { questions.push(blank()); render(); };
    render();
})();
