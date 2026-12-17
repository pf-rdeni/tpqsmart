<script>
(function(window, $) {
    window.initWilayahCascading = function(cfg) {
        const baseUrl = String(cfg.baseUrl || '').replace(/\/+$/, '');
        const apiPrefix = String(cfg.wilayahPrefix || '/backend/wilayah').replace(/\/+$/, '');
        const $prov = $(cfg.provSel);
        const $kab  = $(cfg.kabSel);
        const $kec  = $(cfg.kecSel);
        const $kel  = $(cfg.kelSel);

        const state = {
            prov: cfg.initProv || '',
            kab:  cfg.initKab  || '',
            kec:  cfg.initKec  || '',
            kel:  cfg.initKel  || '',
            busy: false
        };

        function toTitleCaseWilayah(str) {
            const keepUpper = ['DKI', 'DI', 'II', 'III', 'IV'];
            return String(str || '')
                .trim()
                .replace(/\s+/g, ' ')
                .split(' ')
                .filter(Boolean)
                .map(function(w) {
                    const up = w.toUpperCase();
                    if (keepUpper.includes(up)) return up;
                    return w.charAt(0).toUpperCase() + w.slice(1).toLowerCase();
                })
                .join(' ');
        }

        function normCore(str) {
            return String(str || '')
                .trim()
                .toLowerCase()
                .replace(/^(kabupaten|kab\.|kota)\s+/i, '');
        }

        function findBestMatchOption($sel, targetVal) {
            const targetRaw = String(targetVal || '').trim().toLowerCase();
            if (!targetRaw) return '';
            let exactVal = '';
            let coreVal  = '';
            const targetCore = normCore(targetRaw);

            $sel.find('option').each(function() {
                const v = String($(this).val() || '');
                if (!v) return;
                if (v.toLowerCase() === targetRaw) {
                    exactVal = v;
                    return false;
                }
                if (!coreVal && normCore(v) === targetCore) {
                    coreVal = v;
                }
            });
            return exactVal || coreVal;
        }

        function populateSelect($sel, items, placeholder, selectedVal) {
            $sel.empty().append($('<option>').val('').text(placeholder));
            (items || []).forEach(function(item) {
                const label = toTitleCaseWilayah(item.name);
                $sel.append($('<option>').val(label).attr('data-id', item.id).text(label));
            });
            if (selectedVal) {
                const matched = findBestMatchOption($sel, selectedVal);
                if (matched) {
                    $sel.val(matched);
                } else {
                    const fallbackLabel = toTitleCaseWilayah(selectedVal);
                    $sel.append($('<option>').val(fallbackLabel).attr('data-id', '').text(fallbackLabel));
                    $sel.val(fallbackLabel);
                }
            }
        }

        function loadVillages(kecId, targetKel) {
            if (!kecId) {
                populateSelect($kel, [], '-- Pilih Kelurahan/Desa --', targetKel || '');
                return $.Deferred().resolve().promise();
            }
            $kel.html('<option value="">Memuat kelurahan/desa...</option>');
            return $.getJSON(baseUrl + apiPrefix + '/villages/' + encodeURIComponent(kecId))
                .done(function(res) {
                    populateSelect($kel, res.data || [], '-- Pilih Kelurahan/Desa --', targetKel || '');
                })
                .fail(function() {
                    populateSelect($kel, [], '-- Pilih Kelurahan/Desa --', targetKel || '');
                });
        }

        function loadDistricts(kabId, targetKec, targetKel) {
            if (!kabId) {
                populateSelect($kec, [], '-- Pilih Kecamatan --', targetKec || '');
                populateSelect($kel, [], '-- Pilih Kelurahan/Desa --', targetKel || '');
                return $.Deferred().resolve().promise();
            }
            $kec.html('<option value="">Memuat kecamatan...</option>');
            populateSelect($kel, [], '-- Pilih Kelurahan/Desa --', '');
            return $.getJSON(baseUrl + apiPrefix + '/districts/' + encodeURIComponent(kabId))
                .done(function(res) {
                    populateSelect($kec, res.data || [], '-- Pilih Kecamatan --', targetKec || '');
                    const kecId = $kec.find('option:selected').attr('data-id') || '';
                    loadVillages(kecId, targetKel || '');
                })
                .fail(function() {
                    populateSelect($kec, [], '-- Pilih Kecamatan --', targetKec || '');
                    populateSelect($kel, [], '-- Pilih Kelurahan/Desa --', targetKel || '');
                });
        }

        function loadRegencies(provId, targetKab, targetKec, targetKel) {
            if (!provId) {
                populateSelect($kab, [], '-- Pilih Kabupaten/Kota --', targetKab || '');
                populateSelect($kec, [], '-- Pilih Kecamatan --', targetKec || '');
                populateSelect($kel, [], '-- Pilih Kelurahan/Desa --', targetKel || '');
                return $.Deferred().resolve().promise();
            }
            $kab.html('<option value="">Memuat kabupaten/kota...</option>');
            populateSelect($kec, [], '-- Pilih Kecamatan --', '');
            populateSelect($kel, [], '-- Pilih Kelurahan/Desa --', '');
            return $.getJSON(baseUrl + apiPrefix + '/regencies/' + encodeURIComponent(provId))
                .done(function(res) {
                    populateSelect($kab, res.data || [], '-- Pilih Kabupaten/Kota --', targetKab || '');
                    const kabId = $kab.find('option:selected').attr('data-id') || '';
                    loadDistricts(kabId, targetKec || '', targetKel || '');
                })
                .fail(function() {
                    populateSelect($kab, [], '-- Pilih Kabupaten/Kota --', targetKab || '');
                    populateSelect($kec, [], '-- Pilih Kecamatan --', targetKec || '');
                    populateSelect($kel, [], '-- Pilih Kelurahan/Desa --', targetKel || '');
                });
        }

        function loadProvincesAndCascade() {
            $prov.html('<option value="">Memuat provinsi...</option>');
            return $.getJSON(baseUrl + apiPrefix + '/provinces')
                .done(function(res) {
                    populateSelect($prov, res.data || [], '-- Pilih Provinsi --', state.prov);
                    const provId = $prov.find('option:selected').attr('data-id') || '';
                    loadRegencies(provId, state.kab, state.kec, state.kel);
                })
                .fail(function() {
                    populateSelect($prov, [], '-- Pilih Provinsi --', state.prov);
                    populateSelect($kab, [], '-- Pilih Kabupaten/Kota --', state.kab);
                    populateSelect($kec, [], '-- Pilih Kecamatan --', state.kec);
                    populateSelect($kel, [], '-- Pilih Kelurahan/Desa --', state.kel);
                });
        }

        $prov.on('change', function() {
            if (state.busy) return;
            const provId = $(this).find('option:selected').attr('data-id') || '';
            loadRegencies(provId, '', '', '');
        });

        $kab.on('change', function() {
            if (state.busy) return;
            const kabId = $(this).find('option:selected').attr('data-id') || '';
            loadDistricts(kabId, '', '');
        });

        $kec.on('change', function() {
            if (state.busy) return;
            const kecId = $(this).find('option:selected').attr('data-id') || '';
            loadVillages(kecId, '');
        });

        loadProvincesAndCascade();

        return {
            setValues: function(prov, kab, kec, kel) {
                state.prov = prov || '';
                state.kab  = kab  || '';
                state.kec  = kec  || '';
                state.kel  = kel  || '';
                if ($prov.find('option').length > 1) {
                    state.busy = true;
                    const matchedProv = findBestMatchOption($prov, state.prov);
                    if (matchedProv) {
                        $prov.val(matchedProv);
                    } else if (state.prov) {
                        $prov.append($('<option>').val(state.prov).attr('data-id', '').text(state.prov)).val(state.prov);
                    } else {
                        $prov.val('');
                    }
                    state.busy = false;
                    const provId = $prov.find('option:selected').attr('data-id') || '';
                    loadRegencies(provId, state.kab, state.kec, state.kel);
                } else {
                    loadProvincesAndCascade();
                }
            }
        };
    };
})(window, jQuery);
</script>
