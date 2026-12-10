<script src="https://cdnjs.cloudflare.com/ajax/libs/tinymce/6.8.2/tinymce.min.js" referrerpolicy="origin"></script>
<script>
window.getSuratEditorContent = function(id) {
    if (typeof tinymce !== 'undefined' && tinymce.get(id)) {
        return tinymce.get(id).getContent();
    }
    return typeof jQuery !== 'undefined' ? (jQuery('#' + id).val() || '') : '';
};

window.isSuratHtmlEmpty = function(html) {
    var text = String(html || '').replace(/<[^>]*>/g, '').replace(/&nbsp;/gi, ' ').trim();
    return text === '';
};

window.detectSuratEditorMode = function(data) {
    var d = data || {};
    var hasSeparate = !window.isSuratHtmlEmpty(d.SalamPembuka)
        || !window.isSuratHtmlEmpty(d.MukadimahIsi)
        || !window.isSuratHtmlEmpty(d.Penutup)
        || !window.isSuratHtmlEmpty(d.SalamPenutup);
    return (!hasSeparate && !window.isSuratHtmlEmpty(d.IsiSurat)) ? 'bebas' : 'terstruktur';
};

/**
 * Pengelola Mode Editor (Terstruktur vs Bebas / MS Word) tanpa migrasi DB.
 */
window.initSuratEditorModeToggle = function(cfg) {
    var $ = jQuery;
    var structuredIds = [cfg.salamPembukaId, cfg.mukadimahId, cfg.penutupId, cfg.salamPenutupId];
    var backup = null;
    var mergedSnapshot = null;
    var currentMode = cfg.initialMode || 'terstruktur';

    function wrapIfPlain(val) {
        var v = String(val || '').trim();
        if (!v) return '';
        return /^</.test(v) ? v : '<p>' + v + '</p>';
    }

    function applyUi(mode) {
        currentMode = mode;
        $(cfg.modeBtnSelector).removeClass('active btn-info').addClass('btn-outline-info');
        $(cfg.modeBtnSelector + '[data-mode="' + mode + '"]').removeClass('btn-outline-info').addClass('active btn-info');

        if (mode === 'bebas') {
            $(cfg.structuredGroupSelector).hide();
            $(cfg.isiLabelSelector).html('Konten Tengah Surat (Salam Pembuka, Isi, s/d Salam Penutup) <span class="text-danger">*</span>');
            $(cfg.modeHintSelector).text('Mode Bebas aktif: Bagian Atas (Kop/Nomor/Tujuan) & Bawah (TTD) otomatis oleh sistem. Bagian tengah bebas diedit atau copy-paste utuh dari MS Word.');
        } else {
            $(cfg.structuredGroupSelector).show();
            $(cfg.isiLabelSelector).html('Isi Pokok Surat <span class="text-danger">*</span>');
            $(cfg.modeHintSelector).text('Mode Terstruktur aktif: Salam Pembuka, Mukadimah, Isi Pokok, Penutup, dan Salam Penutup dipisah per bagian.');
        }
    }

    function performSwitchToTerstruktur(restoreBackup) {
        if (restoreBackup && backup) {
            window.setSuratEditorContent(cfg.salamPembukaId, backup.salamPembuka);
            window.setSuratEditorContent(cfg.mukadimahId, backup.mukadimah);
            window.setSuratEditorContent(cfg.isiId, backup.isi);
            window.setSuratEditorContent(cfg.penutupId, backup.penutup);
            window.setSuratEditorContent(cfg.salamPenutupId, backup.salamPenutup);
        }
        // Jika restoreBackup === false, isi yang sudah diketik di Mode Bebas tetap dipertahankan di cfg.isiId
        applyUi('terstruktur');
    }

    function switchMode(targetMode, shouldMerge, isUserAction) {
        if (targetMode === currentMode) {
            applyUi(targetMode);
            return;
        }

        if (targetMode === 'bebas') {
            if (shouldMerge) {
                var s1 = window.getSuratEditorContent(cfg.salamPembukaId);
                var s2 = window.getSuratEditorContent(cfg.mukadimahId);
                var s3 = window.getSuratEditorContent(cfg.isiId);
                var s4 = window.getSuratEditorContent(cfg.penutupId);
                var s5 = window.getSuratEditorContent(cfg.salamPenutupId);

                backup = { salamPembuka: s1, mukadimah: s2, isi: s3, penutup: s4, salamPenutup: s5 };

                var parts = [wrapIfPlain(s1), wrapIfPlain(s2), wrapIfPlain(s3), wrapIfPlain(s4), wrapIfPlain(s5)]
                    .filter(function(p) { return !window.isSuratHtmlEmpty(p); });
                var merged = parts.join('\n');
                if (parts.length > 0) {
                    window.setSuratEditorContent(cfg.isiId, merged);
                }
                mergedSnapshot = window.getSuratEditorContent(cfg.isiId);
            } else {
                backup = null;
                mergedSnapshot = null;
            }
            structuredIds.forEach(function(id) {
                window.setSuratEditorContent(id, '');
            });
            applyUi('bebas');
        } else {
            var currentIsi = window.getSuratEditorContent(cfg.isiId);
            var hasTypedInBebas = !window.isSuratHtmlEmpty(currentIsi);
            var isModifiedSinceMerge = (mergedSnapshot === null) || (currentIsi !== mergedSnapshot);

            if (isUserAction && hasTypedInBebas) {
                if (!isModifiedSinceMerge && backup) {
                    // Belum ada perubahan sejak merge; langsung pulihkan struktur asal
                    performSwitchToTerstruktur(true);
                    return;
                }

                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        title: 'Beralih ke Mode Terstruktur?',
                        html: 'Teks yang sudah Anda ketik di <strong>Mode Bebas</strong> akan <strong>tetap dipertahankan</strong> di kolom <em>Isi Pokok Surat</em> agar tidak hilang.<br><small class="text-muted">Anda tinggal melengkapi atau menyesuaikan Salam Pembuka, Mukadimah, dan Penutup secara terpisah.</small>',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#17a2b8',
                        cancelButtonColor: '#6c757d',
                        confirmButtonText: 'Ya, Beralih & Pertahankan Teks',
                        cancelButtonText: 'Batal'
                    }).then(function(result) {
                        if (result.isConfirmed) {
                            performSwitchToTerstruktur(false);
                        }
                    });
                    return;
                }
            }

            performSwitchToTerstruktur(!isModifiedSinceMerge);
        }
    }

    $(document).on('click', cfg.modeBtnSelector, function() {
        var mode = $(this).data('mode');
        switchMode(mode, true, true);
    });

    applyUi(currentMode);

    return {
        setMode: function(mode, shouldMerge) {
            switchMode(mode, !!shouldMerge, false);
        },
        getMode: function() {
            return currentMode;
        }
    };
};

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
 * Inisialisasi TinyMCE yang dioptimalkan menyerupai MS Word untuk penulisan isi surat.
 * Mendukung mode lengkap (Isi Pokok / Lampiran) maupun mode ringkas (compact: true) untuk Salam & Mukadimah/Penutup.
 * Digunakan bersama oleh wizard surat keluar dan form template surat.
 */
window.initSuratTinyMce = function(options) {
    if (typeof tinymce === 'undefined') {
        return;
    }

    var opts = options || {};
    var isCompact = !!opts.compact;
    var placeholders = opts.placeholders || [];

    var defaultPlugins = isCompact
        ? 'lists charmap searchreplace code'
        : 'advlist autolink lists link charmap searchreplace fullscreen table pagebreak code wordcount';

    var defaultToolbar = isCompact
        ? 'undo redo | fontfamily fontsize lineheight | bold italic underline strikethrough removeformat | forecolor backcolor | alignleft aligncenter alignright alignjustify | outdent indent | pageWrap | charmap code'
        : [
            'undo redo | blocks fontfamily fontsize lineheight | bold italic underline strikethrough superscript subscript removeformat',
            'forecolor backcolor | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | table charmap hr pagebreak | pageWrap insertPlaceholder | searchreplace fullscreen code'
        ];

    tinymce.init({
        selector: opts.selector || '#inputIsiSurat',
        height: opts.height || (isCompact ? 135 : 360),
        min_height: isCompact ? 110 : 240,
        menubar: false,
        statusbar: !isCompact,
        elementpath: false,
        resize: true,
        plugins: opts.plugins || defaultPlugins,
        toolbar_mode: 'wrap',
        toolbar: opts.toolbar || defaultToolbar,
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

            editor.on('init', function() {
                window.applySuratPaperWrap(editor, editor._suratPaperWrapEnabled);
            });

            // Tombol Tab = First-line indent di awal paragraf (seperti MS Word), atau 4 spasi di tengah kalimat
            editor.on('keydown', function(e) {
                if (e.keyCode !== 9) {
                    return;
                }
                e.preventDefault();

                var node = editor.selection.getNode();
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
