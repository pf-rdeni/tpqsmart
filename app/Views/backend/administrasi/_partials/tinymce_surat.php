<script src="https://cdnjs.cloudflare.com/ajax/libs/tinymce/6.8.2/tinymce.min.js" referrerpolicy="origin"></script>
<script>
window.getSuratPaperLayout = function() {
    var $ = typeof jQuery !== 'undefined' ? jQuery : null;
    var kertas = ($ && $('[name="UkuranKertas"]').length) ? String($('[name="UkuranKertas"]').val() || 'A4').toUpperCase().trim() : 'A4';
    var orient = ($ && $('[name="Orientasi"]').length) ? String($('[name="Orientasi"]').val() || 'Portrait').toLowerCase().trim() : 'portrait';
    var fontFamily = ($ && $('[name="FontFamily"]').length) ? ($('[name="FontFamily"]').val() || 'Times New Roman') : 'Times New Roman';
    var fontSize = ($ && $('[name="FontSize"]').length) ? (parseInt($('[name="FontSize"]').val(), 10) || 12) : 12;
    var marginKiri = ($ && $('[name="MarginKiri"]').length && $('[name="MarginKiri"]').val() !== '') ? parseFloat($('[name="MarginKiri"]').val()) : 25;
    var marginKanan = ($ && $('[name="MarginKanan"]').length && $('[name="MarginKanan"]').val() !== '') ? parseFloat($('[name="MarginKanan"]').val()) : 15;

    var isLandscape = (orient === 'landscape' || orient === 'l');
    var paperW = 210;
    if (kertas === 'F4' || kertas === 'FOLIO') {
        paperW = isLandscape ? 330 : 215;
    } else if (kertas === 'A5') {
        paperW = isLandscape ? 210 : 148;
    } else if (kertas === 'LEGAL') {
        paperW = isLandscape ? 356 : 216;
    } else {
        paperW = isLandscape ? 297 : 210;
    }

    var printableW = Math.max(80, paperW - (isNaN(marginKiri) ? 25 : marginKiri) - (isNaN(marginKanan) ? 15 : marginKanan));
    return {
        kertas: kertas,
        orient: isLandscape ? 'Landscape' : 'Portrait',
        printableWidthMm: printableW,
        fontFamily: fontFamily,
        fontSize: fontSize
    };
};

window.applySuratPaperWrap = function(editor, enabled) {
    if (!editor || !editor.getDoc) return;
    var doc = editor.getDoc();
    if (!doc || !doc.head) return;

    var layout = window.getSuratPaperLayout();
    var styleId = 'surat-paper-wrap-style';
    var styleEl = doc.getElementById(styleId);
    if (!styleEl) {
        styleEl = doc.createElement('style');
        styleEl.id = styleId;
        doc.head.appendChild(styleEl);
    }

    var fontCss = 'font-family: "' + layout.fontFamily.replace(/"/g, '') + '", Times, serif; font-size: ' + layout.fontSize + 'pt;';
    if (enabled) {
        styleEl.textContent =
            'html { background: #e9ecef !important; padding: 12px 10px !important; }' +
            'body { width: ' + layout.printableWidthMm + 'mm !important; max-width: ' + layout.printableWidthMm + 'mm !important; ' +
            'min-height: 220px !important; box-sizing: content-box !important; margin: 0 auto !important; ' +
            'padding: 16px 20px !important; background: #ffffff !important; ' +
            'box-shadow: 0 2px 10px rgba(0,0,0,0.14) !important; overflow-x: auto !important; ' + fontCss + ' }';
    } else {
        styleEl.textContent =
            'html { background: #ffffff !important; padding: 0 !important; }' +
            'body { width: auto !important; max-width: none !important; margin: 12px 16px !important; ' +
            'padding: 0 !important; box-shadow: none !important; ' + fontCss + ' }';
    }
};

window.refreshSuratPaperWrap = function() {
    if (typeof tinymce === 'undefined' || !tinymce.editors) return;
    tinymce.editors.forEach(function(ed) {
        if (ed && typeof ed._suratPaperWrapEnabled !== 'undefined') {
            window.applySuratPaperWrap(ed, ed._suratPaperWrapEnabled);
        }
    });
};

if (typeof jQuery !== 'undefined' && !window._suratPaperWrapListenersBound) {
    window._suratPaperWrapListenersBound = true;
    jQuery(document).on('change input', '[name="UkuranKertas"], [name="Orientasi"], [name="FontFamily"], [name="FontSize"], [name="MarginKiri"], [name="MarginKanan"]', function() {
        window.refreshSuratPaperWrap();
    });
}

window.setSuratEditorContent = function(id, value) {
    var val = value || '';
    if (typeof tinymce !== 'undefined' && tinymce.get(id)) {
        tinymce.get(id).setContent(val);
    }
    if (typeof jQuery !== 'undefined') {
        jQuery('#' + id).val(val);
    }
};

/**
 * Inisialisasi TinyMCE yang dioptimalkan menyerupai MS Word untuk penulisan konten tengah surat & lampiran.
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
        height: opts.height || 400,
        min_height: 260,
        menubar: false,
        statusbar: true,
        elementpath: false,
        resize: true,
        plugins: opts.plugins || 'advlist autolink lists link charmap searchreplace fullscreen table pagebreak code wordcount',
        toolbar_mode: 'wrap',
        toolbar: opts.toolbar || [
            'undo redo | blocks fontfamily fontsize lineheight | bold italic underline strikethrough superscript subscript removeformat',
            'forecolor backcolor | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | table charmap hr pagebreak | pageWrap insertPlaceholder | searchreplace fullscreen code'
        ],
        font_family_formats: 'Times New Roman=times new roman,times,serif; Arial=arial,helvetica,sans-serif; Calibri=calibri,sans-serif; Georgia=georgia,palatino,serif; Tahoma=tahoma,arial,helvetica,sans-serif; Verdana=verdana,geneva,sans-serif; Courier New=courier new,courier,monospace; Traditional Arabic=traditional arabic,serif; Amiri=amiri,serif',
        font_size_formats: '8pt 9pt 10pt 11pt 12pt 14pt 16pt 18pt 20pt 24pt',
        line_height_formats: '1 1.15 1.5 1.75 2 2.5',
        advlist_bullet_styles: 'default,circle,square',
        advlist_number_styles: 'default,lower-alpha,lower-roman,upper-alpha,upper-roman',
        table_default_attributes: { border: '1' },
        table_default_styles: { 'border-collapse': 'collapse', width: '100%' },
        table_resize_bars: true,
        object_resizing: true,
        table_toolbar: 'tableprops tabledelete | tableinsertrowbefore tableinsertrowafter tabledeleterow | tableinsertcolbefore tableinsertcolafter tabledeletecol | tableOutdent tableIndent',
        paste_merge_formats: true,
        content_style: [
            'body { font-family: "Times New Roman", Times, serif; font-size: 12pt; line-height: 1.5; text-align: justify; margin: 12px 16px; color: #000; }',
            'p { margin: 0 0 6pt 0; }',
            'ul, ol { margin: 4pt 0 6pt 0; padding-left: 22px; }',
            'table { border-collapse: collapse; margin: 8px 0; }',
            'table, th, td { border: 1px solid #000; }',
            'th, td { padding: 4px 6px; vertical-align: top; }'
        ].join(' '),
        setup: function(editor) {
            editor._suratPaperWrapEnabled = (opts.paperWrap !== false);

            editor.ui.registry.addToggleButton('pageWrap', {
                text: 'Lebar Kertas',
                tooltip: 'Sesuaikan lebar area ketik dengan ukuran kertas & margin surat (Word Wrap)',
                onAction: function(api) {
                    editor._suratPaperWrapEnabled = !editor._suratPaperWrapEnabled;
                    api.setActive(editor._suratPaperWrapEnabled);
                    window.applySuratPaperWrap(editor, editor._suratPaperWrapEnabled);
                },
                onSetup: function(api) {
                    api.setActive(editor._suratPaperWrapEnabled);
                    return function() {};
                }
            });

            function indentSelectedTable(deltaPt) {
                var table = editor.dom.getParent(editor.selection.getNode(), 'table');
                if (!table) return false;
                editor.undoManager.transact(function() {
                    var curRaw = table.style.marginLeft || '';
                    var curPt = parseFloat(curRaw) || 0;
                    if (curRaw.indexOf('px') !== -1) {
                        curPt = Math.round(curPt * 0.75);
                    }
                    var nextPt = Math.max(0, Math.min(180, curPt + deltaPt));
                    editor.dom.setStyle(table, 'margin-left', nextPt > 0 ? (nextPt + 'pt') : '');

                    var curW = (table.style.width || '').trim();
                    if (!curW || curW === '100%' || curW.indexOf('calc(') === 0) {
                        editor.dom.setStyle(table, 'width', nextPt > 0 ? ('calc(100% - ' + nextPt + 'pt)') : '100%');
                    }
                });
                editor.nodeChanged();
                return true;
            }

            editor.ui.registry.addButton('tableIndent', {
                icon: 'indent',
                tooltip: 'Geser Tabel ke Kanan (Indent)',
                onAction: function() {
                    indentSelectedTable(20);
                }
            });

            editor.ui.registry.addButton('tableOutdent', {
                icon: 'outdent',
                tooltip: 'Geser Tabel ke Kiri (Outdent)',
                onAction: function() {
                    indentSelectedTable(-20);
                }
            });

            // Tombol Indent / Outdent di toolbar utama ikut menggeser tabel jika kursor berada di dalam tabel
            editor.on('BeforeExecCommand', function(e) {
                if (e.command !== 'Indent' && e.command !== 'Outdent') return;
                var node = editor.selection.getNode();
                if (editor.dom.getParent(node, 'li')) return;
                if (editor.dom.getParent(node, 'table')) {
                    if (indentSelectedTable(e.command === 'Indent' ? 20 : -20)) {
                        e.preventDefault();
                    }
                }
            });

            editor.on('init', function() {
                window.applySuratPaperWrap(editor, editor._suratPaperWrapEnabled);
            });

            // Tombol Tab = First-line indent di awal paragraf (seperti MS Word), atau 4 spasi di tengah kalimat
            editor.on('keydown', function(e) {
                if (e.keyCode !== 9) {
                    return;
                }
                var node = editor.selection.getNode();
                // Di dalam sel tabel, biarkan Tab / Shift+Tab berpindah antar sel tabel
                if (editor.dom.getParent(node, 'td,th')) {
                    return;
                }
                e.preventDefault();
                if (editor.dom.getParent(node, 'li')) {
                    editor.execCommand(e.shiftKey ? 'Outdent' : 'Indent');
                    return;
                }

                var block = editor.dom.getParent(node, 'p,div,h1,h2,h3,h4,h5,h6');
                if (!block) {
                    if (!e.shiftKey) {
                        editor.insertContent('&nbsp;&nbsp;&nbsp;&nbsp;');
                    }
                    return;
                }

                if (e.shiftKey) {
                    editor.undoManager.transact(function() {
                        var curIndent = parseFloat(block.style.textIndent) || 0;
                        if (curIndent > 0) {
                            var nextIndent = Math.max(0, curIndent - 28);
                            editor.dom.setStyle(block, 'text-indent', nextIndent > 0 ? (nextIndent + 'pt') : '');
                        } else {
                            editor.execCommand('Outdent');
                        }
                    });
                    editor.nodeChanged();
                    return;
                }

                var rng = editor.selection.getRng();
                var textBefore = '';
                try {
                    var checkRng = editor.dom.createRng();
                    checkRng.selectNodeContents(block);
                    checkRng.setEnd(rng.startContainer, rng.startOffset);
                    textBefore = checkRng.toString().replace(/[\uFEFF\s]/g, '');
                } catch (err) {
                    textBefore = 'x';
                }

                if (rng.collapsed && textBefore.length === 0) {
                    editor.undoManager.transact(function() {
                        var curIndent = parseFloat(block.style.textIndent) || 0;
                        var nextIndent = Math.min(curIndent + 28, 112);
                        editor.dom.setStyle(block, 'text-indent', nextIndent + 'pt');
                    });
                    editor.nodeChanged();
                } else {
                    editor.insertContent('&nbsp;&nbsp;&nbsp;&nbsp;');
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
