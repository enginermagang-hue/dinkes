<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Master\Concerns\MengelolaMaster;
use App\Http\Requests\Master\FormulariumItemRequest;
use App\Http\Requests\Master\FormulariumRequest;
use App\Models\AuditLog;
use App\Models\Formularium;
use App\Models\FormulariumItem;
use App\Models\Obat;
use App\Support\Audit\AuditTrail;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FormulariumController extends Controller
{
    use MengelolaMaster;

    public function index(Request $request): View|JsonResponse
    {
        $cari = $request->string('cari')->toString();

        $daftar = $this->terapkanPencarian(
            Formularium::query()->withCount('items'),
            $cari,
            ['nama']
        )
            ->orderBy('nama')
            ->paginate($this->perHalaman())
            ->withQueryString();

        if (($balasan = $this->balasIndex($request, 'master.formularium._baris', $daftar)) !== null) {
            return $balasan;
        }

        return view('master.formularium.index', [
            'judul' => 'Formularium',
            'deskripsi' => 'Formularium daerah beserta item obatnya per jenis fasilitas.',
            'daftar' => $daftar,
            'cari' => $cari,
            'jenisFasilitas' => Formularium::JENIS_FASILITAS,
        ]);
    }

    public function store(FormulariumRequest $request): JsonResponse|RedirectResponse
    {
        $formularium = Formularium::query()->create($request->validated() + ['aktif' => true]);
        AuditTrail::catat(AuditLog::AKSI_CREATE, $formularium);

        return $this->berhasil('Formularium ditambahkan.');
    }

    public function update(FormulariumRequest $request, Formularium $formularium): JsonResponse|RedirectResponse
    {
        $lama = $formularium->getOriginal();
        $formularium->update($request->validated());
        AuditTrail::catat(AuditLog::AKSI_UPDATE, $formularium, $lama);

        return $this->berhasil('Formularium diperbarui.');
    }

    public function toggle(Formularium $formularium): JsonResponse|RedirectResponse
    {
        $lama = $formularium->getOriginal();

        $balasan = $this->balikAktif(
            $formularium,
            $formularium->items()->exists(),
            'Formularium masih memiliki item sehingga tidak dapat dinonaktifkan.'
        );

        if ($formularium->wasChanged()) {
            AuditTrail::catat(AuditLog::AKSI_UPDATE, $formularium, $lama);
        }

        return $balasan;
    }

    public function kelola(Formularium $formularium): View
    {
        $formularium->load(['items.obat.satuan']);

        return view('master.formularium.kelola', [
            'judul' => 'Kelola '.$formularium->nama,
            'deskripsi' => 'Item obat pada formularium '.$formularium->jenis_fasilitas.'.',
            'formularium' => $formularium,
            'obat' => Obat::query()->aktif()->orderBy('nama_generik')->get(['id', 'kode', 'nama_generik']),
        ]);
    }

    public function tambahItem(FormulariumItemRequest $request, Formularium $formularium): RedirectResponse
    {
        $item = $formularium->items()->create($request->validated() + ['wajib' => $request->boolean('wajib')]);
        AuditTrail::catat(AuditLog::AKSI_CREATE, $item);

        return back()->with('status', 'Item ditambahkan ke formularium.');
    }

    public function hapusItem(Formularium $formularium, FormulariumItem $item): RedirectResponse
    {
        abort_if($item->formularium_id !== $formularium->id, 404);

        $lama = $item->getOriginal();
        $item->delete();
        AuditTrail::catat(AuditLog::AKSI_DELETE, $item, $lama);

        return back()->with('status', 'Item dihapus dari formularium.');
    }
}
