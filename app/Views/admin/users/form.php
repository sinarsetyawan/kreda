<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="p-4 sm:p-6 max-w-3xl mx-auto">

    <form action="<?= $user ? base_url('admin/users/update/' . hid_encode((int)$user['id'])) : base_url('admin/users/store') ?>" method="post" class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4">
        <?= csrf_field() ?>
        <h2 class="text-base font-semibold text-gray-800"><?= $user ? 'Edit User' : 'Tambah User Baru' ?></h2>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Username <span class="text-red-500">*</span></label>
                <input type="text" name="username" value="<?= esc(old('username', $user['username'] ?? '')) ?>" <?= $user ? 'disabled' : 'required' ?> minlength="3" class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:border-primary-500 focus:ring-1 focus:ring-primary-500 <?= $user ? 'bg-gray-50 text-gray-500' : '' ?>">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Email <span class="text-red-500">*</span></label>
                <input type="email" name="email" value="<?= esc(old('email', $user['email'] ?? '')) ?>" required class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Nama Lengkap <span class="text-red-500">*</span></label>
                <input type="text" name="nama_lengkap" value="<?= esc(old('nama_lengkap', $user['nama_lengkap'] ?? '')) ?>" required class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Role <span class="text-red-500">*</span></label>
                <select name="role" required class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm bg-white focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
                    <?php
                    $roleLabels = [
                        'sales'          => 'Sales',
                        'analis'         => 'Analis',
                        'pimpinan'       => 'Pimpinan',
                        'superadmin'     => 'Super Admin',
                        'admin'          => 'Admin (Kantor Pusat)',
                        'pejabat'        => 'Pejabat (Kantor Pusat)',
                    ];
                    foreach ($roleLabels as $r => $label): ?>
                    <option value="<?= $r ?>" <?= (old('role', $user['role'] ?? 'sales') === $r) ? 'selected' : '' ?>><?= esc($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Cabang <span class="text-gray-400 font-normal">(kosongkan untuk Kantor Pusat)</span></label>
                <select name="cabang_id" class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm bg-white focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
                    <option value="">— Kantor Pusat (Tanpa Cabang) —</option>
                    <?php foreach ($cabangs as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= ((int) old('cabang_id', $user['cabang_id'] ?? 0) === (int) $c['id']) ? 'selected' : '' ?>><?= esc($c['kode_cabang']) ?> — <?= esc($c['nama_cabang']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">
                    Password <?= $user ? '<span class="text-gray-400 font-normal">(kosongkan jika tidak diubah)</span>' : '<span class="text-red-500">*</span>' ?>
                </label>
                <input type="password" name="password" <?= $user ? '' : 'required' ?> minlength="6" class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">
                    PIN Tanda Tangan (6 digit) <span class="text-gray-400 font-normal">(kosongkan jika tidak diubah)</span>
                </label>
                <input type="password" name="pin" inputmode="numeric" pattern="[0-9]{6}" minlength="6" maxlength="6" autocomplete="off" class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm tracking-widest font-mono focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
                <?php if ($user): ?>
                <p class="text-[11px] mt-1 <?= ! empty($user['pin']) ? 'text-green-600' : 'text-gray-400' ?>">
                    <i class="fa-solid <?= ! empty($user['pin']) ? 'fa-circle-check' : 'fa-circle-info' ?> mr-0.5"></i>
                    Status PIN: <?= ! empty($user['pin']) ? 'sudah diatur' : 'belum diatur' ?>
                </p>
                <?php endif; ?>
            </div>
            <div class="flex items-center gap-4 md:col-span-2">
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="is_active" value="1" <?= ((int) old('is_active', $user['is_active'] ?? 1) === 1) ? 'checked' : '' ?> class="rounded">
                    Aktif
                </label>
                <?php if ($user): ?>
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="is_blacklisted" value="1" <?= ((int) old('is_blacklisted', $user['is_blacklisted'] ?? 0) === 1) ? 'checked' : '' ?> class="rounded">
                    Blacklist
                </label>
                <?php endif; ?>
            </div>
        </div>

        <div class="flex justify-end gap-2 pt-2">
            <a href="<?= base_url('admin/users') ?>" class="px-4 py-2 text-sm text-gray-600 hover:bg-gray-100 rounded-lg">Batal</a>
            <button type="submit" class="bg-primary-600 hover:bg-primary-700 text-white text-sm font-medium px-5 py-2 rounded-lg transition">
                <i class="fa-solid fa-save mr-1"></i> Simpan
            </button>
        </div>
    </form>
</div>
<?= $this->endSection() ?>
