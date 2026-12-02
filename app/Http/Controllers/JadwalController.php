<?php

namespace App\Http\Controllers;

use App\Models\Jadwal;
use App\Models\Mapel;
use Illuminate\Http\Request;

class JadwalController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $selectedMinggu = $request->get('minggu_ke', 1);
        $selectedHari = $request->get('hari');

        // Ambil semua jadwal pada minggu tersebut untuk perhitungan card hari
        $allJadwals = Jadwal::with(['mapel', 'guru'])->where('minggu_ke', $selectedMinggu)->get();

        // Jika hari dipilih, filter berdasarkan hari tersebut
        $jadwals = $allJadwals;
        if ($selectedHari) {
            $jadwals = $allJadwals->where('hari', $selectedHari);
        }

        return view('jadwal.index', compact('selectedMinggu', 'selectedHari', 'allJadwals', 'jadwals'));
    }

    public function create(Request $request)
    {
        if (auth()->user()->role !== 'admin') {
            abort(403, 'Unauthorized action.');
        }

        // Tangkap minggu_ke dari URL, default ke 1 jika tidak ada
        $selectedMinggu = $request->get('minggu_ke', 1);
        $mapels = Mapel::all();
        $gurus = \App\Models\Guru::all();

        return view('jadwal.create', compact('mapels', 'gurus', 'selectedMinggu'));
    }

    public function store(Request $request)
    {
        if (auth()->user()->role !== 'admin') {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'mapel_id' => 'required|exists:mapels,id',
            'guru_id' => 'nullable|exists:gurus,id',
            'hari' => 'required|string|max:255',
            'jam_mulai' => 'required',
            'jam_selesai' => 'required',
            'minggu_ke' => 'required|integer', // Validasi minggu_ke
        ]);

        $data = $request->all();
        // Menggunakan nilai minggu_ke yang dikirim dari form (tidak di-hardcode lagi)
        $data['minggu_ke'] = $request->input('minggu_ke', 1);

        Jadwal::create($data);

        // Redirect kembali ke halaman jadwal sesuai minggu yang sedang aktif
        return redirect()->route('jadwal.index', ['minggu_ke' => $data['minggu_ke']])
            ->with('success', 'Jadwal berhasil ditambahkan.');
    }

    public function edit(string $id)
    {
        if (auth()->user()->role !== 'admin') {
            abort(403, 'Unauthorized action.');
        }

        $jadwal = Jadwal::findOrFail($id);
        $mapels = Mapel::all();
        $gurus = \App\Models\Guru::all();
        return view('jadwal.edit', compact('jadwal', 'mapels', 'gurus'));
    }

    public function update(Request $request, string $id)
    {
        if (auth()->user()->role !== 'admin') {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'mapel_id' => 'required|exists:mapels,id',
            'guru_id' => 'nullable|exists:gurus,id',
            'hari' => 'required|string|max:255',
            'jam_mulai' => 'required',
            'jam_selesai' => 'required',
            'minggu_ke' => 'required|integer',
        ]);

        $jadwal = Jadwal::findOrFail($id);
        $jadwal->update($request->all());

        return redirect()->route('jadwal.index', ['minggu_ke' => $jadwal->minggu_ke])
            ->with('success', 'Jadwal berhasil diperbarui.');
    }

    public function destroy($id)
    {
        if (auth()->user()->role !== 'admin') {
            abort(403, 'Unauthorized action.');
        }

        $jadwal = \App\Models\Jadwal::findOrFail($id);
        $mingguKe = $jadwal->minggu_ke;
        $jadwal->delete();

        return redirect()->route('jadwal.index', ['minggu_ke' => $mingguKe])
            ->with('success', 'Jadwal berhasil dihapus!');
    }
}
