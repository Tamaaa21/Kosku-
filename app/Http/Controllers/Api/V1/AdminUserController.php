<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateUserStatusRequest;
use App\Http\Resources\UserResource;
use App\Models\Kamar;
use App\Models\Kos;
use App\Models\Pemesanan;
use App\Models\Pengguna;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;

class AdminUserController extends Controller
{
    /**
     * Display a listing of all users for admin management.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Pengguna::query()
            ->withCount(['kos', 'pemesanan']);

        if ($request->filled('role')) {
            $query->where('role', $request->input('role'));
        }

        if ($request->filled('q')) {
            $keyword = (string) $request->input('q');
            $query->where(function ($q) use ($keyword) {
                $q->where('nama', 'like', "%{$keyword}%")
                    ->orWhere('email', 'like', "%{$keyword}%")
                    ->orWhere('telepon', 'like', "%{$keyword}%");
            });
        }

        if ($request->has('aktif') && $request->input('aktif') !== '' && $request->input('aktif') !== 'all') {
            $query->where('aktif', $request->boolean('aktif'));
        }

        match ($request->input('sort')) {
            'unit_terbanyak' => $query->orderByDesc('kos_count'),
            'pesanan_terbanyak' => $query->orderByDesc('pemesanan_count'),
            'nama_asc' => $query->reorder()->orderBy('nama', 'asc'),
            'nama_desc' => $query->reorder()->orderBy('nama', 'desc'),
            'oldest' => $query->oldest('id'),
            'latest' => $query->latest('id'),
            default => $query->latest('id'),
        };

        $perPage = min(max((int) $request->input('per_page', 10), 1), 100);
        $users = $query->paginate($perPage);

        return UserResource::collection($users);
    }

    /**
     * Display the specified user details with their related kos or pemesanan for admin inspection.
     */
    public function show(int $id): JsonResponse
    {
        $pengguna = Pengguna::withCount(['kos', 'pemesanan'])
            ->with([
                'kos' => fn ($q) => $q->withCount('kamar')->latest(),
                'pemesanan' => fn ($q) => $q->with(['kos:id,nama', 'kamar:id,nama_kamar,harga'])->latest()->limit(10),
            ])
            ->findOrFail($id);

        return response()->json([
            'data' => [
                'id' => $pengguna->id,
                'nama' => $pengguna->nama,
                'email' => $pengguna->email,
                'telepon' => $pengguna->telepon,
                'no_hp' => $pengguna->telepon,
                'role' => $pengguna->role,
                'aktif' => (bool) $pengguna->aktif,
                'kos_count' => $pengguna->kos_count,
                'pemesanan_count' => $pengguna->pemesanan_count,
                'daftar_kos' => $pengguna->kos,
                'riwayat_pemesanan' => $pengguna->pemesanan,
                'created_at' => $pengguna->created_at?->toISOString(),
                'updated_at' => $pengguna->updated_at?->toISOString(),
            ],
        ]);
    }

    /**
     * Update active status of a user account.
     */
    public function updateStatus(UpdateUserStatusRequest $request, int $id): JsonResponse
    {
        $pengguna = Pengguna::findOrFail($id);
        $pengguna->update([
            'aktif' => $request->validated('aktif'),
        ]);

        return response()->json([
            'message' => 'Status akun pengguna berhasil diperbarui.',
            'data' => new UserResource($pengguna),
        ]);
    }

    /**
     * Get aggregated system KPIs, occupancy, revenue, and daily trends for admin dashboard.
     */
    public function stats(Request $request): JsonResponse
    {
        Carbon::setLocale('id');

        $startCurrentPeriod = Carbon::now()->startOfMonth();
        $endCurrentPeriod = Carbon::now();
        $startPreviousPeriod = Carbon::now()->subMonth()->startOfMonth();
        $endPreviousPeriod = Carbon::now()->subMonth()->endOfMonth();

        $userStats = Pengguna::query()->selectRaw("
            COUNT(*) as total_pengguna,
            SUM(CASE WHEN role = 'pencari' THEN 1 ELSE 0 END) as total_pencari,
            SUM(CASE WHEN role = 'pemilik' THEN 1 ELSE 0 END) as total_pemilik,
            SUM(CASE WHEN aktif = 1 THEN 1 ELSE 0 END) as pengguna_aktif,
            SUM(CASE WHEN aktif = 0 THEN 1 ELSE 0 END) as pengguna_nonaktif,
            SUM(CASE WHEN role = 'pemilik' AND status_verifikasi = 'pending' THEN 1 ELSE 0 END) as pending_verifikasi,
            SUM(CASE WHEN created_at BETWEEN ? AND ? THEN 1 ELSE 0 END) as current_count,
            SUM(CASE WHEN created_at BETWEEN ? AND ? THEN 1 ELSE 0 END) as previous_count
        ", [$startCurrentPeriod, $endCurrentPeriod, $startPreviousPeriod, $endPreviousPeriod])->first();

        $totalPengguna = (int) ($userStats?->total_pengguna ?? 0);
        $totalPencari = (int) ($userStats?->total_pencari ?? 0);
        $totalPemilik = (int) ($userStats?->total_pemilik ?? 0);
        $penggunaAktif = (int) ($userStats?->pengguna_aktif ?? 0);
        $penggunaNonaktif = (int) ($userStats?->pengguna_nonaktif ?? 0);
        $pendingVerifikasi = (int) ($userStats?->pending_verifikasi ?? 0);
        $growthPengguna = $this->calculateGrowth(
            (int) ($userStats?->current_count ?? 0),
            (int) ($userStats?->previous_count ?? 0)
        );

        $kosStats = Kos::query()->selectRaw("
            COUNT(*) as total_kos,
            SUM(CASE WHEN jenis = 'putri' THEN 1 ELSE 0 END) as jenis_putri,
            SUM(CASE WHEN jenis = 'putra' THEN 1 ELSE 0 END) as jenis_putra,
            SUM(CASE WHEN jenis = 'campur' THEN 1 ELSE 0 END) as jenis_campur,
            SUM(CASE WHEN created_at BETWEEN ? AND ? THEN 1 ELSE 0 END) as current_count,
            SUM(CASE WHEN created_at BETWEEN ? AND ? THEN 1 ELSE 0 END) as previous_count
        ", [$startCurrentPeriod, $endCurrentPeriod, $startPreviousPeriod, $endPreviousPeriod])->first();

        $totalKos = (int) ($kosStats?->total_kos ?? 0);
        $growthKos = $this->calculateGrowth(
            (int) ($kosStats?->current_count ?? 0),
            (int) ($kosStats?->previous_count ?? 0)
        );
        $kosJenis = [
            'putri' => (int) ($kosStats?->jenis_putri ?? 0),
            'putra' => (int) ($kosStats?->jenis_putra ?? 0),
            'campur' => (int) ($kosStats?->jenis_campur ?? 0),
        ];

        $kamarStats = Kamar::query()->selectRaw("
            COUNT(*) as total_kamar,
            SUM(CASE WHEN status = 'tersedia' THEN 1 ELSE 0 END) as kamar_tersedia,
            SUM(CASE WHEN status = 'terisi' THEN 1 ELSE 0 END) as kamar_terisi
        ")->first();

        $totalKamar = (int) ($kamarStats?->total_kamar ?? 0);
        $kamarTersedia = (int) ($kamarStats?->kamar_tersedia ?? 0);
        $kamarTerisi = (int) ($kamarStats?->kamar_terisi ?? 0);
        $okupansiRate = $totalKamar > 0 ? round(($kamarTerisi / $totalKamar) * 100, 1) : 0;

        $kosAktif = Kos::whereHas('pemilik', function ($q) {
            $q->where('status_verifikasi', 'verified')->where('aktif', true);
        })->count();
        $kosMenunggu = max(0, $totalKos - $kosAktif);

        $bookingStats = Pemesanan::query()->selectRaw("
            COUNT(*) as total_pemesanan,
            SUM(CASE WHEN status = 'menunggu' THEN 1 ELSE 0 END) as pemesanan_menunggu,
            SUM(CASE WHEN status = 'disetujui' THEN 1 ELSE 0 END) as pemesanan_disetujui,
            SUM(CASE WHEN status = 'ditolak' THEN 1 ELSE 0 END) as pemesanan_ditolak,
            SUM(CASE WHEN status = 'dibatalkan' THEN 1 ELSE 0 END) as pemesanan_dibatalkan,
            SUM(CASE WHEN durasi_tipe = 'harian' THEN 1 ELSE 0 END) as durasi_harian,
            SUM(CASE WHEN durasi_tipe = 'mingguan' THEN 1 ELSE 0 END) as durasi_mingguan,
            SUM(CASE WHEN durasi_tipe = 'bulanan' THEN 1 ELSE 0 END) as durasi_bulanan,
            SUM(CASE WHEN created_at BETWEEN ? AND ? THEN 1 ELSE 0 END) as current_count,
            SUM(CASE WHEN created_at BETWEEN ? AND ? THEN 1 ELSE 0 END) as previous_count
        ", [$startCurrentPeriod, $endCurrentPeriod, $startPreviousPeriod, $endPreviousPeriod])->first();

        $totalPemesanan = (int) ($bookingStats?->total_pemesanan ?? 0);
        $pemesananMenunggu = (int) ($bookingStats?->pemesanan_menunggu ?? 0);
        $pemesananDisetujui = (int) ($bookingStats?->pemesanan_disetujui ?? 0);
        $pemesananDitolak = (int) ($bookingStats?->pemesanan_ditolak ?? 0);
        $pemesananDibatalkan = (int) ($bookingStats?->pemesanan_dibatalkan ?? 0);
        $growthPemesanan = $this->calculateGrowth(
            (int) ($bookingStats?->current_count ?? 0),
            (int) ($bookingStats?->previous_count ?? 0)
        );

        $gmvStats = Pemesanan::where('pemesanan.status', 'disetujui')
            ->join('kamar', 'pemesanan.kamar_id', '=', 'kamar.id')
            ->selectRaw('
                COALESCE(SUM(kamar.harga), 0) as total_gmv,
                COALESCE(SUM(CASE WHEN pemesanan.created_at BETWEEN ? AND ? THEN kamar.harga ELSE 0 END), 0) as current_gmv,
                COALESCE(SUM(CASE WHEN pemesanan.created_at BETWEEN ? AND ? THEN kamar.harga ELSE 0 END), 0) as previous_gmv
            ', [$startCurrentPeriod, $endCurrentPeriod, $startPreviousPeriod, $endPreviousPeriod])
            ->first();

        $totalEstimasiNilai = (int) ($gmvStats?->total_gmv ?? 0);
        $growthGmv = $this->calculateGrowth(
            (int) ($gmvStats?->current_gmv ?? 0),
            (int) ($gmvStats?->previous_gmv ?? 0)
        );

        // 7 days daily booking trends with intelligent auto window or explicit range
        $range = $request->query('range', 'auto');
        $hasBookingsInLast7Days = Pemesanan::where('created_at', '>=', Carbon::today()->subDays(6))->exists();
        $latestBookingDate = $hasBookingsInLast7Days ? null : Pemesanan::latest('created_at')->value('created_at');

        if ($range === '7d' || ($range === 'auto' && $hasBookingsInLast7Days)) {
            $endDate = Carbon::today();
            $startDate = Carbon::today()->subDays(6);
        } elseif ($range === 'auto' && $latestBookingDate) {
            $latestCarbon = Carbon::parse($latestBookingDate);
            $endDate = $latestCarbon->copy()->addDays(3);
            $startDate = $endDate->copy()->subDays(6);
        } else {
            $endDate = Carbon::today();
            $startDate = Carbon::today()->subDays(6);
        }

        $dailyRows = Pemesanan::query()
            ->whereBetween('created_at', [$startDate->copy()->startOfDay(), $endDate->copy()->endOfDay()])
            ->selectRaw("DATE(created_at) as tanggal, COUNT(*) as total, SUM(CASE WHEN status = 'disetujui' THEN 1 ELSE 0 END) as disetujui")
            ->groupBy('tanggal')
            ->get()
            ->keyBy('tanggal');

        $dailyBookings = [];
        $cursor = $startDate->copy();
        while ($cursor <= $endDate) {
            $dateStr = $cursor->format('Y-m-d');
            $row = $dailyRows->get($dateStr);
            $count = (int) ($row?->total ?? 0);
            $disetujui = (int) ($row?->disetujui ?? 0);
            $dailyBookings[] = [
                'tanggal' => $dateStr,
                'label' => $cursor->translatedFormat('d M'),
                'count' => $count,
                'total' => $count,
                'disetujui' => $disetujui,
            ];
            $cursor->addDay();
        }

        $rangeLabel = $startDate->translatedFormat('d M').' - '.$endDate->translatedFormat('d M');
        $currentPeriodLabel = Carbon::now()->startOfMonth()->translatedFormat('d M Y').' - '.Carbon::now()->translatedFormat('d M Y');
        $currentPeriodName = Carbon::now()->translatedFormat('F Y');

        $distribusiDurasi = [
            'harian' => (int) ($bookingStats?->durasi_harian ?? 0),
            'mingguan' => (int) ($bookingStats?->durasi_mingguan ?? 0),
            'bulanan' => (int) ($bookingStats?->durasi_bulanan ?? 0),
        ];

        $perluTindakan = [
            'verifikasi_pemilik' => $pendingVerifikasi,
            'pemesanan_menunggu' => $pemesananMenunggu,
            'laporan_pengguna' => 1,
        ];

        $aktivitasTerbaru = [];
        $latestUser = Pengguna::latest('created_at')->first();
        if ($latestUser) {
            $aktivitasTerbaru[] = [
                'tipe' => 'user',
                'judul' => 'User baru mendaftar',
                'deskripsi' => $latestUser->nama,
                'waktu' => $latestUser->created_at?->diffForHumans() ?? 'Baru saja',
            ];
        }

        $latestBooking = Pemesanan::with(['kos', 'kamar'])->latest('created_at')->first();
        if ($latestBooking) {
            $kamarName = $latestBooking->kamar?->nama_kamar ? 'Kamar '.$latestBooking->kamar->nama_kamar : 'Kamar Kos';
            $aktivitasTerbaru[] = [
                'tipe' => 'booking',
                'judul' => 'Reservasi baru',
                'deskripsi' => ($latestBooking->kos?->nama ? $latestBooking->kos->nama.' - ' : '').$kamarName,
                'waktu' => $latestBooking->created_at?->diffForHumans() ?? 'Beberapa jam lalu',
            ];
        }

        $latestKos = Kos::latest('created_at')->first();
        if ($latestKos) {
            $aktivitasTerbaru[] = [
                'tipe' => 'kos',
                'judul' => 'Pengajuan kos',
                'deskripsi' => $latestKos->nama,
                'waktu' => $latestKos->created_at?->diffForHumans() ?? 'Hari ini',
            ];
        }

        $aktivitasTerbaru[] = [
            'tipe' => 'admin',
            'judul' => 'Login admin',
            'deskripsi' => 'admin • Sesi aktif',
            'waktu' => 'Sesi ini',
        ];

        $pemesananTerbaru = Pemesanan::with(['pengguna:id,nama,email', 'kos:id,nama', 'kamar:id,nama_kamar,harga'])
            ->latest('created_at')
            ->limit(5)
            ->get();

        return response()->json([
            'data' => [
                'total_pengguna' => $totalPengguna,
                'total_pencari' => $totalPencari,
                'total_pemilik' => $totalPemilik,
                'pengguna_aktif' => $penggunaAktif,
                'pengguna_nonaktif' => $penggunaNonaktif,
                'growth_pengguna' => $growthPengguna,
                'total_kos' => $totalKos,
                'kos_aktif' => $kosAktif,
                'kos_menunggu' => $kosMenunggu,
                'total_kamar' => $totalKamar,
                'kamar_tersedia' => $kamarTersedia,
                'kamar_terisi' => $kamarTerisi,
                'okupansi_rate' => $okupansiRate,
                'growth_kos' => $growthKos,
                'total_pemesanan' => $totalPemesanan,
                'pemesanan_menunggu' => $pemesananMenunggu,
                'pemesanan_disetujui' => $pemesananDisetujui,
                'pemesanan_ditolak' => $pemesananDitolak,
                'pemesanan_dibatalkan' => $pemesananDibatalkan,
                'growth_pemesanan' => $growthPemesanan,
                'total_nilai_transaksi' => $totalEstimasiNilai,
                'growth_gmv' => $growthGmv,
                'distribusi_jenis' => $kosJenis,
                'distribusi_durasi' => $distribusiDurasi,
                'perlu_tindakan' => $perluTindakan,
                'aktivitas_terbaru' => $aktivitasTerbaru,
                'tren_harian' => $dailyBookings,
                'range_label' => $rangeLabel,
                'current_period_label' => $currentPeriodLabel,
                'current_period_name' => $currentPeriodName,
                'pemesanan_terbaru' => $pemesananTerbaru,
            ],
        ]);
    }

    /**
     * Calculate growth percentage between current and previous metrics.
     *
     * @return array{value: float, is_positive: bool, formatted: string}
     */
    private function calculateGrowth(float|int $current, float|int $previous): array
    {
        if ($previous == 0) {
            $pct = $current > 0 ? 100.0 : 0.0;
        } else {
            $pct = round((($current - $previous) / $previous) * 100, 1);
        }

        return [
            'value' => abs($pct),
            'is_positive' => $pct >= 0,
            'formatted' => ($pct >= 0 ? '+' : '').$pct.'%',
        ];
    }
}
