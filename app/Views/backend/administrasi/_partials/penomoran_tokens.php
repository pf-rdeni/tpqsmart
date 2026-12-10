<?php
/**
 * Partial panduan & tombol sisip cepat token Format Penomoran Surat.
 * @var string $targetInputSelector Selector CSS input FormatNomor (default: 'input[name="FormatNomor"]')
 * @var string|null $onInsertCallback Nama fungsi JS opsional yang dipanggil setelah token disisipkan
 */
$targetSelector   = $targetInputSelector ?? 'input[name="FormatNomor"]';
$onInsertCallback = $onInsertCallback ?? '';
$tokens = [
    ['code' => '[NO:3]',        'desc' => 'Nomor urut 3 digit (001); angka 3 bisa diubah, misal [NO:4]'],
    ['code' => '[NO]',          'desc' => 'Nomor urut standar 3 digit (001)'],
    ['code' => '[KODE-TPQ]',    'desc' => 'Kode lembaga (FKPQ untuk Admin / singkatan nama TPQ)'],
    ['code' => '[KODE-KAT]',    'desc' => 'Kode kategori surat (UND, SK, SP, dll.)'],
    ['code' => '[BLN-ROMAWI]',  'desc' => 'Bulan dalam angka Romawi (I - XII)'],
    ['code' => '[BLN]',         'desc' => 'Bulan dalam 2 digit angka (01 - 12)'],
    ['code' => '[TAHUN]',       'desc' => 'Tahun 4 digit (' . date('Y') . ')'],
    ['code' => '[TAHUN-PENDEK]','desc' => 'Tahun 2 digit (' . date('y') . ')'],
];
?>
<div class="mt-2 p-2 bg-white border rounded small">
    <div class="font-weight-bold text-dark mb-1">
        <i class="fas fa-info-circle text-info mr-1"></i> Kode Penomoran Tersedia <span class="font-weight-normal text-muted">(klik kode untuk menyisipkan ke Format Penomoran)</span>:
    </div>
    <div class="d-flex flex-wrap mb-2" style="gap: 4px;">
        <?php foreach ($tokens as $tk): ?>
            <button type="button"
                    class="btn btn-outline-primary btn-xs font-weight-bold btn-insert-nomor-token"
                    data-token="<?= esc($tk['code']) ?>"
                    data-target="<?= esc($targetSelector) ?>"
                    data-callback="<?= esc($onInsertCallback) ?>"
                    title="<?= esc($tk['desc']) ?>">
                + <?= esc($tk['code']) ?>
            </button>
        <?php endforeach; ?>
    </div>
    <ul class="mb-0 pl-3 text-muted" style="font-size: 0.78rem; columns: 2; column-gap: 18px;">
        <li><code>[NO:3]</code> / <code>[NO]</code>: Nomor urut (<code>001</code>; ganti <code>3</code> ke <code>2</code>/<code>4</code> jika perlu)</li>
        <li><code>[KODE-TPQ]</code>: Kode lembaga (<code>FKPQ</code> / nama TPQ)</li>
        <li><code>[KODE-KAT]</code>: Kode kategori surat (<code>UND</code>, <code>SK</code>, dll.)</li>
        <li><code>[BLN-ROMAWI]</code>: Bulan Romawi (<code>I</code> &ndash; <code>XII</code>)</li>
        <li><code>[BLN]</code>: Bulan angka 2 digit (<code>01</code> &ndash; <code>12</code>)</li>
        <li><code>[TAHUN]</code> / <code>[TAHUN-PENDEK]</code>: <code><?= date('Y') ?></code> / <code><?= date('y') ?></code></li>
    </ul>
</div>
<script>
if (!window._nomorTokenHandlerBound) {
    window._nomorTokenHandlerBound = true;
    document.addEventListener('click', function(e) {
        var btn = e.target.closest('.btn-insert-nomor-token');
        if (!btn) return;
        var token = btn.getAttribute('data-token') || '';
        var selector = btn.getAttribute('data-target') || 'input[name="FormatNomor"]';
        var cbName = btn.getAttribute('data-callback') || '';
        var input = document.querySelector(selector);
        if (!input) return;

        var start = typeof input.selectionStart === 'number' ? input.selectionStart : input.value.length;
        var end   = typeof input.selectionEnd === 'number' ? input.selectionEnd : input.value.length;
        var val   = input.value || '';
        var prefix = (start > 0 && val[start - 1] !== '/' && val[start - 1] !== '-') ? '/' : '';
        input.value = val.slice(0, start) + prefix + token + val.slice(end);
        input.focus();
        var newPos = start + prefix.length + token.length;
        if (typeof input.setSelectionRange === 'function') {
            input.setSelectionRange(newPos, newPos);
        }
        if (cbName && typeof window[cbName] === 'function') {
            window[cbName]();
        }
    });
}
</script>
