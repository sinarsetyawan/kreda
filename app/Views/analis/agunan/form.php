<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="p-4 sm:p-6 max-w-7xl mx-auto">

    <a href="<?= base_url('analis/agunan/' . hid_encode((int)$pengajuan['id'])) ?>" class="text-sm text-gray-500 hover:text-primary-600 block mb-4">
        <i class="fa-solid fa-arrow-left mr-1"></i> Kembali ke Daftar Agunan
    </a>

    <form action="<?= base_url('analis/agunan/store/' . hid_encode((int)$pengajuan['id'])) ?>" method="post" class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4">
        <?= csrf_field() ?>
        <h2 class="text-base font-semibold text-gray-800">Tambah Agunan</h2>

        <div>
            <label class="block text-xs font-semibold text-gray-600 mb-1">Jenis Agunan <span class="text-red-500">*</span></label>
            <select name="jenis_agunan" required class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm bg-white focus:border-primary-500">
                <option value="">— Pilih Jenis —</option>
                <?php foreach (['Tanah Kosong','Tanah & Bangunan','Kios','Ruko','Kendaraan Bekas','Deposito','Tabungan'] as $j): ?>
                <option value="<?= $j ?>"><?= $j ?></option>
                <?php endforeach; ?>
            </select>
            <p class="text-xs text-gray-500 mt-1">Untuk Tanah Kosong / Tanah & Bangunan / Kendaraan Bekas: akan diarahkan ke form detail taksasi.</p>
        </div>

        <div class="flex justify-end gap-2 pt-2">
            <a href="<?= base_url('analis/agunan/' . hid_encode((int)$pengajuan['id'])) ?>" class="px-4 py-2 text-sm text-gray-600 hover:bg-gray-100 rounded-lg">Batal</a>
            <button type="submit" class="bg-primary-600 hover:bg-primary-700 text-white text-sm font-medium px-5 py-2 rounded-lg">
                <i class="fa-solid fa-plus mr-1"></i> Tambah
            </button>
        </div>
    </form>
</div>
<?= $this->endSection() ?>
