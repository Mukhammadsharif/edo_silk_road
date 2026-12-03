<script src="{{ asset('/js/html2canvas.min.js') }}"></script>
<script src="{{ asset('/js/jspdf.umd.min.js') }}"></script>

{{--
 | ВЫГРУЗКА ДОКУМЕНТА В PDF
 |
 | Что было не так (разбор на реальном файле «Заявка на ТМЦ», X.F.XALILOV):
 |
 |  1. Экранная вёрстка документа выше, чем в Word, примерно в 1,7 раза:
 |     форма, занимающая в Word одну страницу, в выгрузке растягивалась
 |     на две. Виноваты padding ячеек и line-height экранных стилей —
 |     на экране это читается хорошо, на бумаге даёт лишний лист.
 |
 |  2. Блок согласующих добавлял ещё ~175 мм (по строке на человека,
 |     QR ~20 мм) — почти целый лист сверху.
 |
 |  3. Поля страницы: сверху 15 + снизу 25 = 40 мм против 30 мм у самого
 |     документа, то есть минус ещё 10 мм полезной высоты на каждом листе.
 |
 |  4. Холст резался вслепую через равные промежутки, без оглядки на
 |     содержимое: строка таблицы «Цель заявки / The purpose of requisition»
 |     оказывалась разорванной между листами.
 |
 | Что сделано:
 |
 |  • на время съёмки к #printPage добавляется класс .pdf-compact —
 |    компактные отступы только для PDF, экранный вид не меняется;
 |  • разрез страниц проходит по границам элементов, а не по пикселям;
 |  • поля уменьшены до 12/15 мм сверху/снизу;
 |  • если содержимое перелезает на последний лист совсем немного,
 |    оно ужимается в пределах 12 % и лист уходит.
 |
 | Все пороги вынесены в PDF_OPTIONS ниже — правятся без правки логики.
 --}}

<style>
    /* ═══════════ КОМПАКТНЫЙ РЕЖИМ (только на время съёмки в PDF) ═══════════
     | Класс навешивается на #printPage перед html2canvas и снимается сразу
     | после. На экран эти правила не влияют никогда.
     |
     | Цель — приблизить плотность вёрстки к Word: у Word в ячейке таблицы
     | отступ порядка 0–1 мм и межстрочный 1,0–1,15, тогда как экранные
     | стили ставят 6–10 px и 1,5–1,7.
     */
    #printPage.pdf-compact,
    #printPage.pdf-compact * {
        line-height: 1.15 !important;
    }

    #printPage.pdf-compact table {
        border-collapse: collapse !important;
    }

    /* Жёсткие height у строк приходят из конвертации Word → HTML
       и мешают ячейкам сжаться по содержимому. */
    #printPage.pdf-compact tr,
    #printPage.pdf-compact td,
    #printPage.pdf-compact th {
        height: auto !important;
        min-height: 0 !important;
    }

    #printPage.pdf-compact td,
    #printPage.pdf-compact th {
        padding: 1px 4px !important;
        vertical-align: top !important;
    }

    #printPage.pdf-compact p {
        margin: 0 0 2px !important;
    }

    #printPage.pdf-compact h1,
    #printPage.pdf-compact h2,
    #printPage.pdf-compact h3,
    #printPage.pdf-compact h4,
    #printPage.pdf-compact h5 {
        margin: 4px 0 2px !important;
    }

    /* ─────────── Блок согласующих ───────────
     | Был самой дорогой частью: строка на человека, QR ~20 мм,
     | щедрые отступы. Ужимаем отступы и QR; 64 px ≈ 17 мм —
     | такой код уверенно читается телефоном и на печати.
     | Если на вашем принтере QR перестанет сканироваться — поднимите
     | значение до 72–76 px, лист при этом обычно не прибавляется.
     */
    #printPage.pdf-compact .agreement-section-modern,
    #printPage.pdf-compact .app-executor-modern {
        margin-top: 6px !important;
    }

    #printPage.pdf-compact .section-title-print {
        margin: 6px 0 4px !important;
    }

    #printPage.pdf-compact .signature-table td,
    #printPage.pdf-compact .app-table td {
        padding: 2px 6px !important;
    }

    #printPage.pdf-compact .qr-wrapper img,
    #printPage.pdf-compact .qr-wrapper canvas,
    #printPage.pdf-compact .qr-wrapper svg {
        width: 64px !important;
        height: 64px !important;
    }

    #printPage.pdf-compact .status-badge-print {
        padding: 0 4px !important;
    }
</style>

<script>
    const { jsPDF } = window.jspdf;

    /* ═══════════ НАСТРОЙКИ ВЫГРУЗКИ ═══════════ */
    const PDF_OPTIONS = {
        /* Компактная вёрстка на время съёмки. false — вернуться
           к прежнему виду (и прежнему числу листов). */
        compact: true,

        /* Поля листа, мм. Левое поле 30 мм оставлено как было —
           под подшивку. У самого документа в Word поля 10/20,
           поэтому 12/15 ближе к оригиналу, чем прежние 15/25. */
        margins: { top: 12, right: 15, bottom: 15, left: 30 },

        /* Разрезать страницы по границам элементов, а не по пикселям. */
        smartBreaks: true,

        /* Разрез не ближе этой доли страницы от её верха — иначе
           один высокий блок мог бы оставить почти пустой лист. */
        minPageFill: 0.45,

        /* Если содержимое перелезает на лишний лист чуть-чуть —
           ужать всё целиком и убрать лист. 0.12 = не более 12 %.
           0 — никогда не ужимать. */
        maxShrink: 0.12,

        /* Множитель разрешения съёмки. 2 — как было. */
        captureScale: 2,

        /* Качество JPEG. 0.92 даёт файл втрое меньше при той же
           визуальной чёткости, чем прежняя единица. */
        jpegQuality: 0.92,
    };

    /**
     * Границы, по которым резать безопасно: верх и низ каждого видимого
     * блока внутри документа. Значения в CSS-пикселях от верха #printPage.
     * Считать нужно ПОСЛЕ применения .pdf-compact — раскладка уже другая.
     */
    function collectBreakpoints(root) {
        const base = root.getBoundingClientRect().top;
        const points = new Set();

        root.querySelectorAll('tr, p, h1, h2, h3, h4, h5, li, img, table, div')
            .forEach(el => {
                const r = el.getBoundingClientRect();
                if (r.height < 1) return;
                points.add(r.top - base);
                points.add(r.bottom - base);
            });

        return Array.from(points)
            .filter(v => v > 0)
            .sort((a, b) => a - b);
    }

    /**
     * Разбиение холста на страницы.
     * Возвращает массив пар [начало, конец] в пикселях холста.
     */
    function paginate(totalHeight, pageHeight, breaks) {
        const pages = [];
        let y = 0;
        let guard = 0;

        while (y < totalHeight - 1 && guard++ < 500) {
            const want = y + pageHeight;

            // Остаток помещается целиком — последний лист.
            if (want >= totalHeight) {
                pages.push([y, totalHeight]);
                break;
            }

            let cut = 0;

            if (PDF_OPTIONS.smartBreaks) {
                const minCut = y + pageHeight * PDF_OPTIONS.minPageFill;
                for (let i = 0; i < breaks.length; i++) {
                    const p = breaks[i];
                    if (p > minCut && p <= want && p > cut) cut = p;
                }
            }

            // Безопасной границы нет (например, одна таблица выше листа) —
            // режем как раньше, по месту.
            if (!cut) cut = want;

            pages.push([y, cut]);
            y = cut;
        }

        return pages;
    }

    function downloadAsPDF() {
        const element = document.getElementById('printPage');
        if (!element) return;

        // html2canvas не умеет снимать содержимое iframe —
        // прячем их и подписи к ним на время съёмки.
        const iframeTexts = Array.from(element.querySelectorAll('.iframe-text'));
        const iframeTextsDisplay = iframeTexts.map(el => el.style.display);
        iframeTexts.forEach(el => el.style.display = 'none');

        const iframes = Array.from(element.querySelectorAll('iframe'));
        const iframesDisplay = iframes.map(el => el.style.display);
        iframes.forEach(el => el.style.display = 'none');

        if (PDF_OPTIONS.compact) element.classList.add('pdf-compact');

        const restore = () => {
            element.classList.remove('pdf-compact');
            iframes.forEach((el, i) => el.style.display = iframesDisplay[i]);
            iframeTexts.forEach((el, i) => el.style.display = iframeTextsDisplay[i]);
        };

        // Два кадра ожидания: после смены класса браузер должен
        // пересчитать раскладку, иначе снимем старые размеры.
        requestAnimationFrame(() => requestAnimationFrame(() => {

            const cssWidth = element.getBoundingClientRect().width;
            const breaksCss = collectBreakpoints(element);

            html2canvas(element, { scale: PDF_OPTIONS.captureScale, useCORS: true })
                .then(canvas => {
                    restore();

                    const m = PDF_OPTIONS.margins;
                    const pageW = 210;
                    const pageH = 297;

                    const contentW = pageW - m.left - m.right;   // полезная ширина, мм
                    const usableH  = pageH - m.top - m.bottom;    // полезная высота, мм

                    // Пикселей холста на миллиметр при печати во всю ширину.
                    const pxPerMm = canvas.width / contentW;

                    // Границы разреза переводим из CSS-пикселей в пиксели холста.
                    const cssToCanvas = canvas.width / cssWidth;
                    const breaks = breaksCss.map(v => v * cssToCanvas);

                    // shrink = 1 — печать в натуральную величину.
                    // shrink > 1 — всё уменьшено, на лист влезает больше.
                    let shrink = 1;
                    let pages = paginate(canvas.height, usableH * pxPerMm, breaks);

                    /* ─── Попытка убрать последний лист ───
                     | Считаем, во сколько раз надо ужать, чтобы содержимое
                     | село на лист меньше. Если в пределах maxShrink —
                     | пробуем; разбиение по границам может не сойтись,
                     | тогда откатываемся к натуральной величине.
                     */
                    if (PDF_OPTIONS.maxShrink > 0 && pages.length > 1) {
                        const target = pages.length - 1;
                        const need = canvas.height / (target * usableH * pxPerMm);

                        if (need <= 1 + PDF_OPTIONS.maxShrink) {
                            // Небольшой запас сверх расчётного: разрез по границам
                            // почти всегда оставляет немного воздуха внизу листа.
                            for (const k of [need * 1.02, need * 1.06, 1 + PDF_OPTIONS.maxShrink]) {
                                if (k > 1 + PDF_OPTIONS.maxShrink) continue;
                                const test = paginate(canvas.height, usableH * pxPerMm * k, breaks);
                                if (test.length <= target) {
                                    shrink = k;
                                    pages = test;
                                    break;
                                }
                            }
                        }
                    }

                    const pdf = new jsPDF('p', 'mm', 'a4');

                    // При ужатии документ становится уже полосы набора —
                    // центрируем, иначе он прижмётся к левому полю.
                    const drawW = contentW / shrink;
                    const drawX = m.left + (contentW - drawW) / 2;

                    const slice = document.createElement('canvas');
                    const ctx = slice.getContext('2d');

                    pages.forEach(([from, to], index) => {
                        const h = Math.round(to - from);
                        if (h <= 0) return;

                        slice.width = canvas.width;
                        slice.height = h;

                        // Белая подложка: без неё прозрачные участки
                        // холста станут чёрными в JPEG.
                        ctx.fillStyle = '#ffffff';
                        ctx.fillRect(0, 0, canvas.width, h);
                        ctx.drawImage(canvas, 0, -Math.round(from));

                        if (index > 0) pdf.addPage();

                        pdf.addImage(
                            slice.toDataURL('image/jpeg', PDF_OPTIONS.jpegQuality),
                            'JPEG',
                            drawX,
                            m.top,
                            drawW,
                            h / (pxPerMm * shrink)
                        );
                    });

                    const filename = document.querySelector('#downloadName')?.value || '1';
                    pdf.save(`${filename}.pdf`);
                })
                .catch(error => {
                    restore();
                    console.error('Error:', error);
                    alert('Failed to generate PDF');
                });
        }));
    }
</script>
