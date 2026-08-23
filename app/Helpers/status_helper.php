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
            // Pimpinan menyetujui → naik ke rantai persetujuan Kantor Pusat (berjenjang)
            'RECOMMENDED'        => ['RETURN_TO_ANALYST', 'HO_ADMIN_REVIEW', 'REJECTED'],
            'HO_ADMIN_REVIEW'    => ['HO_REVIEWER_REVIEW', 'RETURN_TO_ANALYST', 'REJECTED'],
            'HO_REVIEWER_REVIEW' => ['HO_RISK_REVIEW', 'HO_ADMIN_REVIEW', 'REJECTED'],
            'HO_RISK_REVIEW'     => ['HO_BISNIS_REVIEW', 'HO_REVIEWER_REVIEW', 'REJECTED'],
            'HO_BISNIS_REVIEW'   => ['APPROVED', 'HO_RISK_REVIEW', 'REJECTED'],
            'RETURN_TO_ANALYST'  => ['UNDER_REVIEW'],
            'APPROVED'           => [],
            'REJECTED'           => [],
            'CANCEL'             => [],
        ];
    }
}

/**
 * Konfigurasi rantai otorisasi berjenjang Kantor Pusat.
 * Tiap jenjang dipetakan ke: role yang menanganinya, status antrian masuk,
 * status tujuan saat "Lanjut" (disetujui & teruskan), status saat "Return" (turun
 * ke jenjang sebelumnya), dan apakah jenjang wajib mengisi plafond & tenor.
 */
if (! function_exists('ho_jenjang_config')) {
    function ho_jenjang_config(): array
    {
        return [
            'admin' => [
                'role'        => 'admin',
                'label'       => 'Admin (Kantor Pusat)',
                'status_in'   => 'HO_ADMIN_REVIEW',
                'status_next' => 'HO_REVIEWER_REVIEW',
                'status_back' => 'RETURN_TO_ANALYST',
                'pakai_plafond_tenor' => false,
                'urutan'      => 1,
            ],
            'reviewer' => [
                'role'        => 'reviewer',
                'label'       => 'Reviewer',
                'status_in'   => 'HO_REVIEWER_REVIEW',
                'status_next' => 'HO_RISK_REVIEW',
                'status_back' => 'HO_ADMIN_REVIEW',
                'pakai_plafond_tenor' => true,
                'urutan'      => 2,
            ],
            'pejabat_risk' => [
                'role'        => 'pejabat_risk',
                'label'       => 'Pejabat Risk',
                'status_in'   => 'HO_RISK_REVIEW',
                'status_next' => 'HO_BISNIS_REVIEW',
                'status_back' => 'HO_REVIEWER_REVIEW',
                'pakai_plafond_tenor' => true,
                'urutan'      => 3,
            ],
            'pejabat_bisnis' => [
                'role'        => 'pejabat_bisnis',
                'label'       => 'Pejabat Bisnis',
                'status_in'   => 'HO_BISNIS_REVIEW',
                'status_next' => 'APPROVED',
                'status_back' => 'HO_RISK_REVIEW',
                'pakai_plafond_tenor' => true,
                'urutan'      => 4,
            ],
        ];
    }
}

/** Daftar status yang termasuk rantai review Kantor Pusat (belum final). */
if (! function_exists('ho_status_list')) {
    function ho_status_list(): array
    {
        return array_values(array_map(static fn ($c) => $c['status_in'], ho_jenjang_config()));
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

/**
 * Hitung skor kelayakan review (berbobot ternormalisasi).
 *
 * @param array $modulList Daftar modul (masing-masing punya 'bobot' & 'items' berisi 'id')
 * @param array $skorMap   Map [checklist_item_id => skor 1-5]
 * @return array{total:int, kategori:string, per_modul:array}
 */
if (! function_exists('hitung_skor_review')) {
    function hitung_skor_review(array $modulList, array $skorMap): array
    {
        $total    = 0.0;
        $perModul = [];

        foreach ($modulList as $m) {
            $items     = $m['items'] ?? [];
            $pakaiSkor = (int) ($m['pakai_skor'] ?? 1) === 1;

            // Modul checklist-only (Ya/Tidak) tidak menyumbang Total Skor Kelayakan sama sekali
            if (! $pakaiSkor) {
                $ya = 0;
                foreach ($items as $it) {
                    if ((int) ($skorMap[$it['id']] ?? 0) === 1) {
                        $ya++;
                    }
                }
                $perModul[$m['id']] = [
                    'ya'    => $ya,
                    'total' => count($items),
                    'nilai' => null, // tidak dihitung ke Total Skor Kelayakan
                ];
                continue;
            }

            $bobot   = (float) ($m['bobot'] ?? 0);
            $sum     = 0;
            $terisi  = 0;

            foreach ($items as $it) {
                $skor = (int) ($skorMap[$it['id']] ?? 0);
                if ($skor >= 1 && $skor <= 5) {
                    $sum += $skor;
                    $terisi++;
                }
            }

            // Modul tanpa item terisi dikecualikan agar skor tidak terdistorsi
            $nilai = $terisi > 0 ? ($sum / ($terisi * 5)) * $bobot : 0.0;
            $total += $nilai;

            $perModul[$m['id']] = [
                'sum'    => $sum,
                'terisi' => $terisi,
                'maks'   => count($items) * 5,
                'nilai'  => round($nilai, 2),
            ];
        }

        $totalBulat = (int) round($total); // 74,5 → 75 ; 84,3 → 84
        return [
            'total'     => $totalBulat,
            'kategori'  => kategori_skor_review($totalBulat),
            'per_modul' => $perModul,
        ];
    }
}

if (! function_exists('kategori_skor_review')) {
    function kategori_skor_review(int $total): string
    {
        return match (true) {
            $total >= 75 => 'Layak Dilanjutkan',
            $total >= 60 => 'Perlu Perbaikan Minor',
            default      => 'Perlu Perbaikan Mayor',
        };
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
            'HO_ADMIN_REVIEW'    => 'Review Admin (Pusat)',
            'HO_REVIEWER_REVIEW' => 'Review Reviewer',
            'HO_RISK_REVIEW'     => 'Review Pejabat Risk',
            'HO_BISNIS_REVIEW'   => 'Review Pejabat Bisnis',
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
            'HO_ADMIN_REVIEW'    => 'bg-sky-100 text-sky-700',
            'HO_REVIEWER_REVIEW' => 'bg-cyan-100 text-cyan-700',
            'HO_RISK_REVIEW'     => 'bg-fuchsia-100 text-fuchsia-700',
            'HO_BISNIS_REVIEW'   => 'bg-violet-100 text-violet-700',
            'RETURN_TO_ANALYST'  => 'bg-amber-100 text-amber-700',
            'APPROVED'           => 'bg-green-100 text-green-700',
            'REJECTED'           => 'bg-red-100 text-red-700',
            'CANCEL'             => 'bg-slate-200 text-slate-700',
            default              => 'bg-gray-100 text-gray-700',
        };
    }
}
