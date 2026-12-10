<script src="https://cdnjs.cloudflare.com/ajax/libs/tinymce/6.8.2/tinymce.min.js" referrerpolicy="origin"></script>
<script>
/**
 * Inisialisasi TinyMCE yang dioptimalkan menyerupai MS Word untuk penulisan isi surat.
 * Digunakan bersama oleh wizard surat keluar dan form template surat.
 */
window.initSuratTinyMce = function(options) {
    if (typeof tinymce === 'undefined') {
        return;
    }

    var opts = options || {};
    var placeholders = opts.placeholders || [];

    tinymce.init({
        selector: opts.selector || '#inputIsiSurat',
        height: opts.height || 360,
        min_height: 240,
        menubar: false,
        statusbar: true,
        elementpath: false,
        resize: true,
        plugins: 'advlist autolink lists link charmap searchreplace fullscreen table pagebreak code wordcount',
        toolbar_mode: 'wrap',
        toolbar: [
            'undo redo | blocks fontfamily fontsize lineheight | bold italic underline strikethrough superscript subscript removeformat',
            'forecolor backcolor | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | table charmap hr pagebreak | insertPlaceholder | searchreplace fullscreen code'
        ],
        font_family_formats: 'Times New Roman=times new roman,times,serif; Arial=arial,helvetica,sans-serif; Calibri=calibri,sans-serif; Georgia=georgia,palatino,serif; Tahoma=tahoma,arial,helvetica,sans-serif; Verdana=verdana,geneva,sans-serif; Courier New=courier new,courier,monospace; Traditional Arabic=traditional arabic,serif; Amiri=amiri,serif',
        font_size_formats: '8pt 9pt 10pt 11pt 12pt 14pt 16pt 18pt 20pt 24pt',
        line_height_formats: '1 1.15 1.5 1.75 2 2.5',
        advlist_bullet_styles: 'default,circle,square',
        advlist_number_styles: 'default,lower-alpha,lower-roman,upper-alpha,upper-roman',
        table_default_attributes: { border: '1' },
        table_default_styles: { 'border-collapse': 'collapse', width: '100%' },
        paste_merge_formats: true,
        content_style: [
            'body { font-family: "Times New Roman", Times, serif; font-size: 12pt; line-height: 1.5; text-align: justify; margin: 12px 16px; color: #000; }',
            'p { margin: 0 0 6pt 0; }',
            'ul, ol { margin: 4pt 0 6pt 0; padding-left: 22px; }',
            'table { width: 100%; border-collapse: collapse; margin: 8px 0; }',
            'table, th, td { border: 1px solid #000; }',
            'th, td { padding: 4px 6px; vertical-align: top; }'
        ].join(' '),
        setup: function(editor) {
            // Tombol Tab = Indentasi seperti di MS Word (Shift+Tab = Outdent)
            editor.on('keydown', function(e) {
                if (e.keyCode === 9) {
                    e.preventDefault();
                    editor.execCommand(e.shiftKey ? 'Outdent' : 'Indent');
                }
            });

            if (placeholders.length > 0) {
                editor.ui.registry.addMenuButton('insertPlaceholder', {
                    text: opts.placeholderLabel || '{ Variabel }',
                    icon: 'code',
                    fetch: function(callback) {
                        var items = placeholders.map(function(p) {
                            return {
                                type: 'menuitem',
                                text: p.text,
                                onAction: function() {
                                    editor.insertContent(p.value);
                                }
                            };
                        });
                        callback(items);
                    }
                });
            }

            if (typeof opts.onSetup === 'function') {
                opts.onSetup(editor);
            }
        }
    });
};
</script>
