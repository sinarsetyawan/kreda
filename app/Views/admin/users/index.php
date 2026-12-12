<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="p-4 sm:p-6 space-y-4">

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
            <div>
                <h2 class="text-base font-semibold text-gray-800">Daftar User</h2>
                <p class="text-xs text-gray-500">Total: <?= $pager->getTotal() ?? count($users) ?> user</p>
            </div>
            <div class="flex items-center gap-2">
                <form method="get" class="flex items-center gap-2">
                    <input type="text" name="q" value="<?= esc($keyword ?? '') ?>" placeholder="Cari username/email/nama..." class="px-3 py-2 text-sm border border-gray-200 rounded-lg w-56 focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
                    <button type="submit" class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-3 py-2 rounded-lg text-sm"><i class="fa-solid fa-magnifying-glass"></i></button>
                </form>
                <a href="<?= base_url('admin/users/create') ?>" class="bg-primary-600 hover:bg-primary-700 text-white text-sm font-medium px-4 py-2 rounded-lg transition flex items-center gap-1">
                    <i class="fa-solid fa-plus"></i> Tambah User
                </a>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-gray-600 text-xs uppercase tracking-wider">
                    <tr>
                        <th class="px-3 py-2 text-left">#</th>
                        <th class="px-3 py-2 text-left">Username</th>
                        <th class="px-3 py-2 text-left">Nama</th>
                        <th class="px-3 py-2 text-left">Email</th>
                        <th class="px-3 py-2 text-left">Role</th>
                        <th class="px-3 py-2 text-left">Cabang</th>
                        <th class="px-3 py-2 text-center">Status</th>
                        <th class="px-3 py-2 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php $no = ($pager->getCurrentPage() - 1) * 15 + 1; ?>
                    <?php foreach ($users as $u): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-3 py-2 text-gray-500"><?= $no++ ?></td>
                        <td class="px-3 py-2 font-medium text-gray-800"><?= esc($u['username']) ?></td>
                        <td class="px-3 py-2 text-gray-700"><?= esc($u['nama_lengkap']) ?></td>
                        <td class="px-3 py-2 text-gray-600"><?= esc($u['email']) ?></td>
                        <td class="px-3 py-2">
                            <span class="text-[11px] font-bold uppercase px-2 py-0.5 rounded-full
                                <?= match($u['role']) {
                                    'superadmin' => 'bg-fuchsia-100 text-fuchsia-700',
                                    'admin'    => 'bg-purple-100 text-purple-700',
                                    'pimpinan' => 'bg-blue-100 text-blue-700',
                                    'analis'   => 'bg-amber-100 text-amber-700',
                                    default    => 'bg-emerald-100 text-emerald-700',
                                } ?>">
                                <?= esc($u['role']) ?>
                            </span>
                        </td>
                        <td class="px-3 py-2 text-gray-600"><?= esc($u['nama_cabang'] ?? '—') ?></td>
                        <td class="px-3 py-2 text-center">
                            <?php if ((int) $u['is_blacklisted'] === 1): ?>
                                <span class="text-[11px] font-semibold px-2 py-0.5 rounded-full bg-red-100 text-red-700">Blacklist</span>
                            <?php elseif ((int) $u['is_active'] === 1): ?>
                                <span class="text-[11px] font-semibold px-2 py-0.5 rounded-full bg-green-100 text-green-700">Aktif</span>
                            <?php else: ?>
                                <span class="text-[11px] font-semibold px-2 py-0.5 rounded-full bg-gray-100 text-gray-600">Nonaktif</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-3 py-2 text-right space-x-1">
                            <a href="<?= base_url('admin/users/edit/' . hid_encode((int)$u['id'])) ?>" class="inline-block px-2 py-1 text-xs bg-blue-50 text-blue-600 rounded hover:bg-blue-100" title="Edit">
                                <i class="fa-solid fa-pen"></i>
                            </a>
                            <?php if ((int) ($u['two_factor_enabled'] ?? 0) === 1): ?>
                            <form action="<?= base_url('admin/users/reset-2fa/' . hid_encode((int)$u['id'])) ?>" method="post" class="inline-block" onsubmit="return confirm('Reset 2FA user ini? User wajib setup ulang Google Authenticator saat login berikutnya.')">
                                <button type="submit" class="px-2 py-1 text-xs bg-amber-50 text-amber-600 rounded hover:bg-amber-100" title="Reset 2FA">
                                    <i class="fa-solid fa-shield-halved"></i>
                                </button>
                            </form>
                            <?php endif; ?>
                            <a href="<?= base_url('admin/users/delete/' . hid_encode((int)$u['id'])) ?>" onclick="return confirm('Hapus user ini?')" class="inline-block px-2 py-1 text-xs bg-red-50 text-red-600 rounded hover:bg-red-100" title="Hapus">
                                <i class="fa-solid fa-trash"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($users)): ?>
                    <tr><td colspan="8" class="px-3 py-8 text-center text-gray-400 italic">Belum ada data user.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="mt-4 flex justify-end">
            <?= $pager->links() ?>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
