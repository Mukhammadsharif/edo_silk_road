<style>
    /* ═══════════ ПОЛЯ ПРИ ПЕЧАТИ ═══════════
     | Было padding: 30px — почти 8 мм, и эти миллиметры ложились
     | СВЕРХ поля страницы из @page ниже. Слева в сумме выходило
     | около 38 мм, и широкие таблицы не помещались.
     |
     | Этот блок действует при обычной печати браузером (Ctrl+P).
     | Кнопка «Печать» идёт через printJS и берёт @page из style
     | в printPageNew() — менять нужно В ОБОИХ местах, иначе
     | два способа печати дадут разный результат.
     */
    @media print {
        #printPage {
            padding: 0;
        }

        @page {
            size: A4;
            /* сверху | справа | снизу | слева */
            margin: 8mm 8mm 12mm 15mm;
        }
    }
</style>
<link rel="stylesheet" href="{{ asset('/print/print.css') }}" type="text/css">
<script src='{{ asset('/print/print.js') }}'></script>
<script type="text/javascript">
    function printPageNewOld() {
        var new_str = document.getElementById('printPage').innerHTML;
        var old_str = document.body.innerHTML;
        //window.write('<body style="font-size:12pt">');
        //document.body.write('<body style="font-size:12pt">');
        document.body.innerHTML = new_str;
        //document.title = org;
        window.print();
        document.body.innerHTML = old_str;
        return false;
    }
    function printPageNew() {
        printJS({
            printable: 'printPage',
            type: 'html',
            css: [
                "{{ asset('/assets/dist/css/main.css') }}",
                "{{ asset('/print/print.css') }}",
            ],
            /* Поля листа: сверху | справа | снизу | слева.
             | Было 1cm 1.5cm 2cm 3cm — левое поле 30 мм под подшивку
             | съедало место, и текст не помещался по ширине.
             |
             | Снизу оставлено больше остальных: там у принтеров
             | механическая протяжка, и последняя строка обрезалась бы.
             | Меньше 5 мм ставить бессмысленно — лазерные принтеры
             | физически не печатают ближе к краю, содержимое просто
             | обрежется.
             |
             | padding: 0 на #printPage — иначе к этим полям добавятся
             | экранные отступы блока.
             */
            style: [
                '@page { size: A4; margin: 8mm 8mm 12mm 15mm; }',
                '#printPage { padding: 0 !important; margin: 0 !important; }',
                'body { margin: 0 !important; }'
            ],
            scanStyles: false
        })
    }
</script>

<script src="{{ asset('/js/html2pdf.bundle.min.js') }}"></script>

<script>
    document.getElementById("generatePdf")?.addEventListener("click", () => {
        const content = document.getElementById("printPage");

        // Create an instance of the html2pdf library
        const pdfOptions = {
            margin: 10,
            filename: "UzMRC_document.pdf",
            image: { type: "jpeg", quality: 1 },
            html2canvas: { scale: 2 },
            jsPDF: { unit: "mm", format: "a4", orientation: "portrait" }
        };

        html2pdf().from(content).set(pdfOptions).save();
    });
</script>
