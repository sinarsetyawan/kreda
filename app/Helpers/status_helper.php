<?php

if (! function_exists('status_transition_matrix')) {
    function status_transition_matrix(): array
    {
        return [
            'DRAFT'              => ['PROSPEK', 'CANCEL'],
            'PROSPEK'            => ['NEW_SUBMISSION', 'CANCEL'],
            'NEW_SUBMISSION'     => ['UNDER_REVIEW'],
            'UNDER_REVIEW'       => ['NEED_REVISION', 'READY_TO_RECOMMEND'],
            'NEED_REVISION'      => ['UNDER_REVIEW', 'REJECTED'],
            'READY_TO_RECOMMEND' => ['RECOMMENDED'],
            // Pimpinan menyetujui → langsung final (level pencairan cukup sampai Pimpinan)
            'RECOMMENDED'        => ['RETURN_TO_ANALYST', 'APPROVED', 'REJECTED'],
            'RETURN_TO_ANALYST'  => ['UNDER_REVIEW'],
            'APPROVED'           => [],
            'REJECTED'           => [],
            'CANCEL'             => [],
        ];
    }
}

if (! function_exists('can_transition')) {
    function can_transition(string $from, string $to): bool
    {
        $matrix = status_transition_matrix();
        return isset($matrix[$from]) && in_array($to, $matrix[$from], true);
    }
}

if (! function_exists('transition_status')) {
    function transition_status(int $pengajuanId, string $to, string $note = ''): bool
    {
        $pengajuanModel = new \App\Models\PengajuanModel();
        $historyModel   = new \App\Models\StatusHistoryModel();

        $pengajuan = $pengajuanModel->find($pengajuanId);
        if ($pengajuan === null) {
            return false;
        }

        $from = $pengajuan['status'];
        if (! can_transition($from, $to)) {
            return false;
        }

        $pengajuanModel->update($pengajuanId, ['status' => $to]);

        $historyModel->insert([
            'pengajuan_id' => $pengajuanId,
            'status_from'  => $from,
            'status_to'    => $to,
            'catatan'      => $note,
            'changed_by'   => session()->get('user_id'),
            'changed_at'   => date('Y-m-d H:i:s'),
        ]);

        return true;
    }
}

if (! function_exists('status_label')) {
    function status_label(string $status): string
    {
        return match ($status) {
            'DRAFT'              => 'Draft (Belum Diajukan)',
            'PROSPEK'            => 'Prospek',
            'NEW_SUBMISSION'     => 'Pengajuan Baru',
            'UNDER_REVIEW'       => 'Sedang Dianalisa',
            'NEED_REVISION'      => 'Perlu Revisi',
            'READY_TO_RECOMMEND' => 'Siap Direkomendasikan',
            'RECOMMENDED'        => 'Direkomendasikan Pimpinan',
            'RETURN_TO_ANALYST'  => 'Dikembalikan ke Analis',
            'APPROVED'           => 'Disetujui',
            'REJECTED'           => 'Ditolak',
            'CANCEL'             => 'Dibatalkan',
            default              => ucwords(strtolower(str_replace('_', ' ', $status))),
        };
    }
}

if (! function_exists('status_badge_class')) {
    function status_badge_class(string $status): string
    {
        return match ($status) {
            'DRAFT'              => 'bg-gray-100 text-gray-700',
            'PROSPEK'            => 'bg-blue-100 text-blue-700',
            'NEW_SUBMISSION'     => 'bg-indigo-100 text-indigo-700',
            'UNDER_REVIEW'       => 'bg-yellow-100 text-yellow-800',
            'NEED_REVISION'      => 'bg-orange-100 text-orange-700',
            'READY_TO_RECOMMEND' => 'bg-teal-100 text-teal-700',
            'RECOMMENDED'        => 'bg-purple-100 text-purple-700',
            'RETURN_TO_ANALYST'  => 'bg-amber-100 text-amber-700',
            'APPROVED'           => 'bg-green-100 text-green-700',
            'REJECTED'           => 'bg-red-100 text-red-700',
            'CANCEL'             => 'bg-slate-200 text-slate-700',
            default              => 'bg-gray-100 text-gray-700',
        };
    }
}
