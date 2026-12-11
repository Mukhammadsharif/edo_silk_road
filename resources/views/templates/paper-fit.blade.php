{{-- ═══════════ ТАБЛИЦЫ ДОКУМЕНТА «КАК ЕСТЬ» ═══════════
 | Текст из OnlyOffice/Word несёт свои ширины столбцов. В узкой
 | средней колонке (между двумя боковыми панелями) таблица сжималась
 | ниже этих ширин, и узкие столбцы ломали слова по буквам
 | («Pas/port/tu/ri…»), хотя в скачанном PDF всё было ровно.
 |
 | Теперь таблица в .doc-text листа с классом paper-fit сохраняет
 | авторские ширины: если ей не хватает места, она уменьшается
 | целиком (CSS zoom), как картинка. Обычный текст остаётся своего
 | размера. Таблицы с шириной в процентах (резиновые) не трогаем.
 |
 | Значения лежат в CSS-переменных обёртки, а правило — только в этой
 | странице: в окно печати копия уходит без правила (масштаб 1),
 | а скачивание переменные снимает (templates/download).
 --}}
<style>
    .paper-fit .doc-table-fit {
        width: var(--tw, auto);
        zoom: var(--tz, 1);
        max-width: none;
    }
</style>
<script>
    (function () {
        function isFluid(table) {
            const w = (table.getAttribute('width') || table.style.width || '').trim();
            return w.endsWith('%');
        }

        function fitTable(wrap) {
            const table = wrap.firstElementChild;
            const host = wrap.parentElement;
            if (!table || !host) return;

            // Естественная ширина: даём таблице простор и меряем
            wrap.style.setProperty('--tz', '1');
            wrap.style.setProperty('--tw', '4000px');
            const natural = Math.ceil(table.offsetWidth);
            const available = host.clientWidth;

            if (natural > available && natural > 0) {
                wrap.style.setProperty('--tw', natural + 'px');
                wrap.style.setProperty('--tz', (available / natural).toFixed(4));
            } else {
                wrap.style.removeProperty('--tw');
                wrap.style.removeProperty('--tz');
            }
        }

        function init() {
            document.querySelectorAll('.printPage.paper-fit .doc-text table').forEach(table => {
                if (isFluid(table) || table.parentElement.classList.contains('doc-table-fit')) return;
                // Вложенные таблицы масштабируются вместе с внешней
                if (table.parentElement.closest('table')) return;

                const wrap = document.createElement('div');
                wrap.className = 'doc-table-fit';
                table.parentNode.insertBefore(wrap, table);
                wrap.appendChild(table);

                fitTable(wrap);
                if (window.ResizeObserver) {
                    let last = wrap.parentElement.clientWidth;
                    new ResizeObserver(() => {
                        const w = wrap.parentElement.clientWidth;
                        if (w !== last) { last = w; fitTable(wrap); }
                    }).observe(wrap.parentElement);
                }
            });
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', init);
        } else {
            init();
        }
    })();
</script>
