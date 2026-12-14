<?php

namespace App\Filament\Widgets;

use App\Models\Pinjaman;
use Filament\Widgets\Widget;

class DpsPendingWidget extends Widget
{
    use DashboardWidgetFilter;

    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = 1;

    protected static string $view = 'filament.widgets.dps-pending';

    public function getViewData(): array
    {
        $query = Pinjaman::with('anggota', 'produk')
            ->where('dps_status', 'pending')
            ->whereIn('status', ['pengajuan', 'survey', 'analisa', 'approval', 'aktif'])
            ->orderByDesc('created_at');

        return [
            'pinjaman' => (clone $query)->limit(5)->get(),
            'totalCount' => (clone $query)->count(),
            'totalNilai' => (int) (clone $query)->sum('plafon'),
        ];
    }

    protected static function isVisibleToRole($user): bool
    {
        return $user->hasAnyRole(['super-admin', 'admin', 'dps', 'pengawas']);
    }
}
