<script>
    /* ═══════════ ПЕЧАТЬ С ВЛОЖЕНИЯМИ ═══════════
     | printJS печатает копию #printPage, а встроенный PDF-просмотрщик
     | (iframe) браузер на печать не выводит: на листе оставалось только
     | имя файла. Поэтому перед печатью каждую страницу PDF-вложения
     | рисуем через pdf.js в картинку и временно подставляем вместо
     | просмотрщика. Каждая страница вложения — отдельный лист.
     | Картинки-вложения печатаются как есть.
     */
    const PRINT_PDFJS_URL = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js';
    const PRINT_PDFJS_WORKER = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
    let printBusy = false;

    function loadPrintPdfJs() {
        if (window.pdfjsLib) return Promise.resolve(window.pdfjsLib);
        return new Promise((resolve, reject) => {
            const s = document.createElement('script');
            s.src = PRINT_PDFJS_URL;
            s.onload = () => {
                window.pdfjsLib.GlobalWorkerOptions.workerSrc = PRINT_PDFJS_WORKER;
                resolve(window.pdfjsLib);
            };
            s.onerror = reject;
            document.head.appendChild(s);
        });
    }

    async function renderPdfPages(url) {
        const pdfjsLib = await loadPrintPdfJs();
        const resp = await fetch(url, {credentials: 'same-origin'});
        if (!resp.ok) throw new Error('PDF ' + resp.status);
        const pdf = await pdfjsLib.getDocument({data: await resp.arrayBuffer()}).promise;

        const images = [];
        for (let i = 1; i <= pdf.numPages; i++) {
            const page = await pdf.getPage(i);
            // ~150 dpi для A4: чётко на бумаге и не слишком тяжело
            const viewport = page.getViewport({scale: 2});
            const canvas = document.createElement('canvas');
            canvas.width = viewport.width;
            canvas.height = viewport.height;
            await page.render({canvasContext: canvas.getContext('2d'), viewport}).promise;
            images.push(canvas.toDataURL('image/jpeg', 0.9));
        }
        return images;
    }

    function setPrintButtonsBusy(busy) {
        document.querySelectorAll('[onclick="printContent()"]').forEach(btn => {
            btn.disabled = busy;
            btn.style.opacity = busy ? '0.6' : '';
            btn.style.cursor = busy ? 'progress' : '';
        });
    }

    async function printContent() {
        if (printBusy) return;
        const root = document.getElementById('printPage');
        if (!root) return;

        const frames = [...root.querySelectorAll('iframe.file-viewer-frame, iframe.document-iframe, iframe.iframe-content')]
            .filter(f => f.src);

        if (!frames.length) {
            printPageNew();
            return;
        }

        printBusy = true;
        setPrintButtonsBusy(true);
        const restore = [];

        try {
            for (const frame of frames) {
                // Карточка вложения целиком (заголовок + просмотрщик)
                const card = frame.closest('.file-viewer-card') || frame;
                let images;
                try {
                    images = await renderPdfPages(frame.src);
                } catch (e) {
                    console.error('Не удалось подготовить вложение к печати', e);
                    continue;
                }

                const pages = document.createElement('div');
                pages.className = 'print-attachment-pages';
                images.forEach(src => {
                    const img = document.createElement('img');
                    img.src = src;
                    img.setAttribute('style',
                        'display:block;width:100%;height:auto;margin:0;' +
                        'page-break-before:always;break-before:page;' +
                        'page-break-inside:avoid;break-inside:avoid;');
                    pages.appendChild(img);
                });

                const prevDisplay = card.style.display;
                card.style.display = 'none';
                card.after(pages);
                restore.push(() => { pages.remove(); card.style.display = prevDisplay; });
            }

            // printJS копирует #printPage синхронно — после вызова
            // временные картинки можно убирать
            printPageNew();
        } finally {
            restore.forEach(fn => fn());
            printBusy = false;
            setPrintButtonsBusy(false);
        }
    }
</script>
