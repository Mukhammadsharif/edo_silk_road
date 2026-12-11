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
 | Доработка (служебная записка, X.F.XALILOV): QR-коды подписей уезжали
 | на второй лист, хотя текст короткий.
 |
 |  • снимается не экран, а копия фиксированной ширины (captureWidth) —
 |    результат не зависит от окна, правый край не обрезается;
 |  • в копии убираются пустые абзацы в конце текста из Word
 |    (ими в шаблоне «отодвигают» подпись вниз);
 |  • сброшен min-height листа 297 мм — он давал пустой хвост;
 |  • блоки подписей в формальном виде: без рамок, теней и бейджей,
 |    все QR в одной колонке.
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

    /* ═══════════ ФОРМАЛЬНЫЙ ВИД БЛОКОВ ПОДПИСЕЙ В PDF ═══════════
     | На экране QR в «карточках» с рамкой, тенью и цветными бейджами.
     | На бумаге это выглядит как скриншот интерфейса — в PDF убираем:
     | без рамок и теней, подписи мелким серым шрифтом, имя с тонкой
     | чертой, как строка подписи в деловом документе.
     */
    /* На экране лист имеет min-height 297 мм — в PDF это пустой хвост,
       из-за которого картинка ужималась сильнее нужного. Поля листа
       задаёт jsPDF, поэтому собственные отступы и тень тоже не нужны. */
    #printPage.pdf-compact {
        min-height: 0 !important;
        height: auto !important;
        padding: 0 !important;
        box-shadow: none !important;
        border: none !important;
    }

    #printPage.pdf-compact .qr-wrapper {
        padding: 0 !important;
        border: none !important;
        border-radius: 0 !important;
        box-shadow: none !important;
        background: transparent !important;
    }

    #printPage.pdf-compact .header-verifier-modern,
    #printPage.pdf-compact .signature-section-modern,
    #printPage.pdf-compact .agreement-section-modern,
    #printPage.pdf-compact .executor-section-modern {
        margin: 8px 0 0 !important;
        padding: 0 !important;
        background: transparent !important;
        box-shadow: none !important;
        border: none !important;
    }

    #printPage.pdf-compact .header-table td,
    #printPage.pdf-compact .executor-table td {
        padding: 0 4px !important;
        vertical-align: middle !important;
    }

    #printPage.pdf-compact .signature-table td {
        vertical-align: middle !important;
    }

    /* Все QR — в одной колонке по центру, как подписи в столбик:
       должность 35 % | QR 30 % | ФИО 35 %. */
    #printPage.pdf-compact .position-cell,
    #printPage.pdf-compact .name-cell,
    #printPage.pdf-compact .executor-info-cell,
    #printPage.pdf-compact .executor-table .empty-cell {
        width: 35% !important;
    }

    #printPage.pdf-compact .signature-table .qr-cell,
    #printPage.pdf-compact .executor-table .qr-cell {
        width: 30% !important;
        text-align: center !important;
    }

    /* Подпись «Должность:» в бумажном документе не нужна — сама должность видна. */
    #printPage.pdf-compact .position-label {
        display: none !important;
    }

    #printPage.pdf-compact .position-value,
    #printPage.pdf-compact .position-text {
        font-size: 13px !important;
        font-weight: 400 !important;
        color: #000 !important;
    }

    #printPage.pdf-compact .name-value,
    #printPage.pdf-compact .name-text,
    #printPage.pdf-compact .executor-name {
        font-size: 13px !important;
        font-weight: 700 !important;
        color: #000 !important;
        border-bottom: none !important;
        margin: 0 !important;
        padding: 0 !important;
    }

    #printPage.pdf-compact .status-badge-print {
        background: none !important;
        border: none !important;
        color: #555 !important;
        font-size: 10px !important;
        font-weight: 400 !important;
        margin: 0 !important;
    }

    #printPage.pdf-compact .section-title-print {
        font-size: 12px !important;
        letter-spacing: 0 !important;
        color: #000 !important;
    }

    #printPage.pdf-compact .executor-role,
    #printPage.pdf-compact .executor-phone,
    #printPage.pdf-compact .sign-date {
        font-size: 11px !important;
        color: #333 !important;
        margin: 0 !important;
    }

    #printPage.pdf-compact .sent-doc-date-number,
    #printPage.pdf-compact .doc-reg-number {
        font-size: 13px !important;
        font-weight: 700 !important;
        color: #000 !important;
        margin: 0 0 6px !important;
        padding: 0 !important;
        background: none !important;
    }

    #printPage.pdf-compact .doc-text {
        margin-bottom: 4px !important;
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
           ужать всё целиком и убрать лист. 0.15 = не более 15 %.
           0 — никогда не ужимать. */
        maxShrink: 0.15,

        /* Множитель разрешения съёмки. 2 — как было. */
        captureScale: 2,

        /* Ширина «листа», с которого снимается документ, CSS px.
           Снимаем не экран, а копию этой ширины: тогда вёрстка не зависит
           от размера окна и ничего не обрезается справа.
           640 px ≈ 169 мм — ширина строки Word при полях 2/1 см. */
        captureWidth: 640,

        /* Пустые абзацы в конце текста (их ставят в Word, чтобы
           «отодвинуть» подпись вниз) в PDF только сдвигают QR-коды
           на следующий лист — убираем. Подряд идущие пустые абзацы
           внутри текста сводим к одному. */
        trimEmptyParagraphs: true,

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

    /** Пустой блок: только пробелы и &nbsp;, без картинок и таблиц. */
    function isEmptyBlock(el) {
        if (el.querySelector('img, svg, canvas, table, iframe')) return false;
        return (el.textContent || '').replace(/[\s ​]/g, '') === '';
    }

    /** Есть ли что-то значимое после el внутри root. */
    function hasContentAfter(el, root) {
        for (let node = el; node && node !== root; node = node.parentElement) {
            for (let sib = node.nextSibling; sib; sib = sib.nextSibling) {
                if (sib.nodeType === 3 && sib.textContent.replace(/[\s ​]/g, '')) return true;
                if (sib.nodeType === 1 && !isEmptyBlock(sib)) return true;
            }
        }
        return false;
    }

    /**
     * Убирает пустые абзацы в конце текста документа и сводит
     * подряд идущие пустые абзацы к одному. Работает на копии.
     */
    function trimEmptyParagraphs(root) {
        root.querySelectorAll('.doc-text').forEach(text => {
            const paras = Array.from(text.querySelectorAll('p')).filter(p => !p.closest('table'));

            // Хвост: с конца, пока абзац пуст и после него ничего нет.
            for (let i = paras.length - 1; i >= 0; i--) {
                const p = paras[i];
                if (!isEmptyBlock(p) || hasContentAfter(p, text)) break;
                p.remove();
                paras.pop();
            }

            // Внутри: второй и следующие пустые абзацы подряд.
            let prev = null;
            paras.forEach(p => {
                if (!p.isConnected) return;
                const empty = isEmptyBlock(p);
                if (empty && prev && prev.empty && p.previousElementSibling === prev.el) {
                    p.remove();
                    return;
                }
                prev = { el: p, empty };
            });
        });
    }

    /* ═══════════ ВЛОЖЕНИЯ В СКАЧИВАЕМОМ PDF ═══════════
     | html2canvas не снимает iframe, поэтому PDF-вложение (входящие)
     | раньше в файл не попадало. Его страницы заранее рисуем через
     | pdf.js (renderPdfPages из print/iframe-print) и добавляем в конец
     | файла — каждую на свой лист, вписанной в поля.
     */
    let downloadBusy = false;

    async function collectAttachmentPages(source) {
        if (typeof renderPdfPages !== 'function') return [];
        const frames = [...source.querySelectorAll('iframe.file-viewer-frame')].filter(f => f.src);
        const pages = [];
        for (const frame of frames) {
            try {
                pages.push(...await renderPdfPages(frame.src));
            } catch (e) {
                console.error('Не удалось добавить вложение в PDF', e);
            }
        }
        return pages;
    }

    function loadImage(src) {
        return new Promise((resolve, reject) => {
            const img = new Image();
            img.onload = () => resolve(img);
            img.onerror = reject;
            img.src = src;
        });
    }

    async function appendAttachmentPages(pdf, pages) {
        const m = PDF_OPTIONS.margins;
        const boxW = 210 - m.left - m.right;
        const boxH = 297 - m.top - m.bottom;
        for (const src of pages) {
            const img = await loadImage(src);
            const k = Math.min(boxW / img.width, boxH / img.height);
            const w = img.width * k;
            const h = img.height * k;
            pdf.addPage();
            pdf.addImage(src, 'JPEG', m.left + (boxW - w) / 2, m.top, w, h);
        }
    }

    function setDownloadButtonsBusy(busy) {
        document.querySelectorAll('[onclick="downloadAsPDF()"]').forEach(btn => {
            btn.disabled = busy;
            btn.style.opacity = busy ? '0.6' : '';
            btn.style.cursor = busy ? 'progress' : '';
        });
    }

    async function downloadAsPDF() {
        const source = document.getElementById('printPage');
        if (!source || downloadBusy) return;

        downloadBusy = true;
        setDownloadButtonsBusy(true);
        const done = () => { downloadBusy = false; setDownloadButtonsBusy(false); };

        let attachmentPages = [];
        try {
            attachmentPages = await collectAttachmentPages(source);
        } catch (e) {
            console.error(e);
        }

        /* Снимаем не сам экран, а копию фиксированной ширины рядом
           с ним (за пределами видимой области): экранный вид не
           меняется, а результат не зависит от ширины окна. */
        const sandbox = document.createElement('div');
        sandbox.style.cssText = 'position:absolute; left:-10000px; top:0; background:#fff; width:'
            + PDF_OPTIONS.captureWidth + 'px;';

        const element = source.cloneNode(true);
        element.style.width = PDF_OPTIONS.captureWidth + 'px';
        element.style.maxWidth = 'none';
        element.style.margin = '0';
        element.style.background = '#fff';
        sandbox.appendChild(element);
        source.parentNode.insertBefore(sandbox, source.nextSibling);

        // Карточки PDF-вложений: их страницы уже добавлены в конец файла,
        // а пустая шапка с именем файла на листе документа не нужна.
        if (attachmentPages.length) {
            element.querySelectorAll('.file-viewer-card').forEach(card => {
                if (card.querySelector('iframe.file-viewer-frame')) card.remove();
            });
        }

        // Экранное ужатие широких таблиц (templates/paper-fit) в файл не переносим
        element.querySelectorAll('.doc-table-fit').forEach(w => {
            w.style.removeProperty('--tw');
            w.style.removeProperty('--tz');
        });

        // html2canvas не умеет снимать содержимое iframe — убираем их из копии.
        element.querySelectorAll('iframe, .iframe-text').forEach(el => el.remove());

        if (PDF_OPTIONS.trimEmptyParagraphs) trimEmptyParagraphs(element);
        if (PDF_OPTIONS.compact) element.classList.add('pdf-compact');

        const restore = () => sandbox.remove();

        // Два кадра ожидания: браузер должен разложить копию,
        // иначе снимем неверные размеры.
        requestAnimationFrame(() => requestAnimationFrame(() => {

            const cssWidth = element.getBoundingClientRect().width;
            const breaksCss = collectBreakpoints(element);

            html2canvas(element, {
                scale: PDF_OPTIONS.captureScale,
                useCORS: true,
                backgroundColor: '#ffffff',
            })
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

                    return appendAttachmentPages(pdf, attachmentPages).then(() => {
                        const filename = document.querySelector('#downloadName')?.value || '1';
                        pdf.save(`${filename}.pdf`);
                        done();
                    });
                })
                .catch(error => {
                    restore();
                    done();
                    console.error('Error:', error);
                    alert('Failed to generate PDF');
                });
        }));
    }
</script>
