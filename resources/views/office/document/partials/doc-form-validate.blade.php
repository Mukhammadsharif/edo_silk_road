{{--
 | Предварительная проверка формы документа ДО перехода в OnlyOffice / сохранения.
 |
 | window.validateDocForm(form, url) отправляет поля формы (без файлов, только их
 | имена) на сервер, где работают те же правила, что и в store()/update().
 | При ошибках подсвечивает поля, показывает список и НЕ даёт уйти со страницы —
 | поэтому заполненные данные и текст не теряются.
--}}
@php
    $dvLoc = session()->get('locale', app()->getLocale());
    $dvTitle = ['uz' => 'Majburiy maydonlarni to\'ldiring', 'ru' => 'Заполните обязательные поля', 'en' => 'Fill in the required fields'][$dvLoc] ?? 'Majburiy maydonlarni to\'ldiring';
@endphp

<style>
    .doc-validate-summary { margin: 0 0 1rem; padding: 12px 16px; border-radius: 12px; background: #fef2f2; border: 1px solid #fecaca; color: #b91c1c; }
    .doc-validate-summary strong { display: block; margin-bottom: 4px; }
    .doc-validate-summary ul { margin: 0; padding-left: 18px; }
    .js-val-invalid, .js-val-invalid + .select2 .select2-selection { border-color: #ef4444 !important; }
</style>

<script>
    (function () {
        if (window.validateDocForm) return;

        var TITLE = @json($dvTitle);

        function clear(form) {
            form.querySelectorAll('.js-val-err, .doc-validate-summary').forEach(function (el) { el.remove(); });
            form.querySelectorAll('.js-val-invalid').forEach(function (el) { el.classList.remove('js-val-invalid'); });
        }

        function fieldFor(form, key) {
            return form.querySelector('[name="' + key + '"]') || form.querySelector('[name="' + key + '[]"]');
        }

        function show(form, errors) {
            var first = null;
            var items = [];

            Object.keys(errors).forEach(function (key) {
                var msg = errors[key];
                items.push(msg);

                var field = fieldFor(form, key);
                var holder = null;
                if (field) {
                    if (field.type === 'radio' || field.type === 'checkbox') {
                        var all = form.querySelectorAll('[name="' + field.name + '"]');
                        holder = all[all.length - 1].closest('.form-group-modern') || document.getElementById('execution_steps');
                    } else {
                        field.classList.add('js-val-invalid');
                        holder = field.closest('.form-group-modern') || field.parentElement;
                    }
                }
                if (holder) {
                    var p = document.createElement('p');
                    p.className = 'error-text js-val-err';
                    p.textContent = msg;
                    holder.appendChild(p);
                    first = first || holder;
                }
            });

            var box = document.createElement('div');
            box.className = 'doc-validate-summary';
            box.innerHTML = '<strong></strong><ul></ul>';
            box.querySelector('strong').textContent = TITLE;
            items.forEach(function (m) {
                var li = document.createElement('li');
                li.textContent = m;
                box.querySelector('ul').appendChild(li);
            });
            form.insertBefore(box, form.firstChild);

            (first || box).scrollIntoView({ behavior: 'smooth', block: 'center' });
        }

        /** Возвращает Promise<boolean>: true — можно отправлять форму. */
        window.validateDocForm = function (form, url) {
            if (!form || !url) return Promise.resolve(true);
            if (form.dataset.validating === '1') return Promise.resolve(false);
            form.dataset.validating = '1';

            var data = new FormData();
            new FormData(form).forEach(function (value, key) {
                if (value instanceof File) {
                    if (value.name) data.append(key.replace(/\[\]$/, '') + '_names[]', value.name);
                } else {
                    data.append(key, value);
                }
            });

            var token = (document.querySelector('meta[name="csrf-token"]') || {}).content
                || (form.querySelector('input[name="_token"]') || {}).value || '';

            return fetch(url, {
                method: 'POST',
                body: data,
                credentials: 'same-origin',
                headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            })
                .then(function (r) {
                    if (!r.ok) throw new Error('HTTP ' + r.status);
                    return r.json();
                })
                .then(function (res) {
                    clear(form);
                    if (res && res.ok) return true;
                    show(form, (res && res.errors) || {});
                    return false;
                })
                // Сеть/сервер недоступны — не блокируем: сервер всё равно проверит
                // форму перед открытием редактора и при сохранении.
                .catch(function () { return true; })
                .finally(function () { form.dataset.validating = ''; });
        };
    })();
</script>
