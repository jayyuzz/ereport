<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ManualDataController extends Controller
{
    public function indexJurusan(Request $request)
    {
        $sekolahId = $request->user()->sekolah_id;

        $items = DB::table('jurusan_sp')
            ->leftJoin('ref.jurusan', 'jurusan_sp.jurusan_id', '=', 'ref.jurusan.jurusan_id')
            ->where('jurusan_sp.sekolah_id', $sekolahId)
            ->whereNull('jurusan_sp.deleted_at')
            ->select(
                'jurusan_sp.jurusan_sp_id',
                'jurusan_sp.nama_jurusan_sp',
                'jurusan_sp.jurusan_id',
                'ref.jurusan.nama_jurusan as ref_nama_jurusan'
            )
            ->orderBy('jurusan_sp.nama_jurusan_sp')
            ->get();

        $refJurusan = DB::table('ref.jurusan')
            ->select('jurusan_id', 'nama_jurusan')
            ->orderBy('nama_jurusan')
            ->get();

        return response()->json([
            'items' => $items,
            'ref_jurusan' => $refJurusan,
        ]);
    }

    public function storeJurusan(Request $request)
    {
        $validated = $request->validate([
            'jurusan_id' => 'required|string',
            'nama_jurusan_sp' => 'required|string|max:100',
        ]);

        $now = now();
        $id = Str::uuid()->toString();

        DB::table('jurusan_sp')->insert([
            'jurusan_sp_id' => $id,
            'jurusan_sp_id_dapodik' => $id,
            'sekolah_id' => $request->user()->sekolah_id,
            'jurusan_id' => $validated['jurusan_id'],
            'nama_jurusan_sp' => $validated['nama_jurusan_sp'],
            'created_at' => $now,
            'updated_at' => $now,
            'last_sync' => $now,
        ]);

        return response()->json(['message' => 'Jurusan berhasil ditambahkan', 'id' => $id], 201);
    }

    public function updateJurusan(Request $request, string $id)
    {
        $validated = $request->validate([
            'jurusan_id' => 'required|string',
            'nama_jurusan_sp' => 'required|string|max:100',
        ]);

        DB::table('jurusan_sp')
            ->where('jurusan_sp_id', $id)
            ->where('sekolah_id', $request->user()->sekolah_id)
            ->update([
                'jurusan_id' => $validated['jurusan_id'],
                'nama_jurusan_sp' => $validated['nama_jurusan_sp'],
                'updated_at' => now(),
                'last_sync' => now(),
            ]);

        return response()->json(['message' => 'Jurusan berhasil diperbarui']);
    }

    public function destroyJurusan(Request $request, string $id)
    {
        DB::table('jurusan_sp')
            ->where('jurusan_sp_id', $id)
            ->where('sekolah_id', $request->user()->sekolah_id)
            ->delete();

        return response()->json(['message' => 'Jurusan berhasil dihapus']);
    }

    public function indexGuru(Request $request)
    {
        $sekolahId = $request->user()->sekolah_id;

        $items = DB::table('guru')
            ->where('sekolah_id', $sekolahId)
            ->whereNull('deleted_at')
            ->select('guru_id', 'nama', 'nuptk', 'nip', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir', 'email')
            ->orderBy('nama')
            ->get();

        return response()->json(['items' => $items]);
    }

    public function storeGuru(Request $request)
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'jenis_kelamin' => 'required|in:L,P',
            'nuptk' => 'nullable|string|max:50',
            'nip' => 'nullable|string|max:50',
            'tempat_lahir' => 'nullable|string|max:255',
            'tanggal_lahir' => 'nullable|date',
            'email' => 'nullable|email|max:255',
        ]);

        $now = now();
        $guruId = Str::uuid()->toString();
        $sekolahId = $request->user()->sekolah_id;

        DB::table('guru')->insert([
            'guru_id' => $guruId,
            'sekolah_id' => $sekolahId,
            'nama' => $validated['nama'],
            'jenis_kelamin' => $validated['jenis_kelamin'],
            'nuptk' => $validated['nuptk'] ?? null,
            'nip' => $validated['nip'] ?? null,
            'tempat_lahir' => $validated['tempat_lahir'] ?: '-',
            'tanggal_lahir' => $validated['tanggal_lahir'] ?: '1990-01-01',
            'email' => $validated['email'] ?? null,
            'jenis_ptk_id' => 1,
            'agama_id' => 1,
            'status_kepegawaian_id' => 1,
            'kode_wilayah' => '176301AE',
            'is_dapodik' => 0,
            'created_at' => $now,
            'updated_at' => $now,
            'last_sync' => $now,
        ]);

        if (!empty($validated['email'])) {
            $user = \App\Models\User::firstOrCreate(
                ['email' => $validated['email']],
                [
                    'name' => $validated['nama'],
                    'password' => \Illuminate\Support\Facades\Hash::make('12345678'),
                    'sekolah_id' => $sekolahId,
                    'guru_id' => $guruId,
                    'active' => 1,
                    'last_sync' => $now,
                ]
            );
            $semesters = \App\Models\Semester::where('periode_aktif', 1)->get();
            foreach ($semesters as $sem) {
                $team = \App\Models\Team::firstOrCreate(['name' => $sem->nama], ['display_name' => $sem->nama, 'description' => $sem->nama]);
                if (!$user->hasRole('guru', $sem->nama)) {
                    $user->addRole('guru', $team);
                }
            }
        }

        return response()->json(['message' => 'Guru berhasil ditambahkan', 'id' => $guruId], 201);
    }

    public function updateGuru(Request $request, string $id)
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'jenis_kelamin' => 'required|in:L,P',
            'nuptk' => 'nullable|string|max:50',
            'nip' => 'nullable|string|max:50',
            'tempat_lahir' => 'nullable|string|max:255',
            'tanggal_lahir' => 'nullable|date',
            'email' => 'nullable|email|max:255',
        ]);

        DB::table('guru')
            ->where('guru_id', $id)
            ->where('sekolah_id', $request->user()->sekolah_id)
            ->update([
                'nama' => $validated['nama'],
                'jenis_kelamin' => $validated['jenis_kelamin'],
                'nuptk' => $validated['nuptk'] ?? null,
                'nip' => $validated['nip'] ?? null,
                'tempat_lahir' => $validated['tempat_lahir'] ?: '-',
                'tanggal_lahir' => $validated['tanggal_lahir'] ?: '1990-01-01',
                'email' => $validated['email'] ?? null,
                'updated_at' => now(),
                'last_sync' => now(),
            ]);

        return response()->json(['message' => 'Data guru berhasil diperbarui']);
    }

    public function destroyGuru(Request $request, string $id)
    {
        DB::table('guru')
            ->where('guru_id', $id)
            ->where('sekolah_id', $request->user()->sekolah_id)
            ->delete();

        return response()->json(['message' => 'Data guru berhasil dihapus']);
    }

    private function activeSemesterId(Request $request): string
    {
        return $request->input('semester_id')
            ?: $request->header('X-Semester-Id')
            ?: (DB::table('ref.semester')->where('periode_aktif', 1)->orderBy('semester_id')->value('semester_id') ?? '20261');
    }

    public function indexRombel(Request $request)
    {
        $sekolahId = $request->user()->sekolah_id;

        $items = DB::table('rombongan_belajar')
            ->leftJoin('guru', 'rombongan_belajar.guru_id', '=', 'guru.guru_id')
            ->leftJoin('jurusan_sp', 'rombongan_belajar.jurusan_sp_id', '=', 'jurusan_sp.jurusan_sp_id')
            ->leftJoin('ref.kurikulum', 'rombongan_belajar.kurikulum_id', '=', 'ref.kurikulum.kurikulum_id')
            ->where('rombongan_belajar.sekolah_id', $sekolahId)
            ->whereNull('rombongan_belajar.deleted_at')
            ->select(
                'rombongan_belajar.rombongan_belajar_id',
                'rombongan_belajar.nama',
                'rombongan_belajar.tingkat',
                'rombongan_belajar.semester_id',
                'rombongan_belajar.guru_id',
                'rombongan_belajar.jurusan_sp_id',
                'rombongan_belajar.kurikulum_id',
                'guru.nama as wali_kelas',
                'jurusan_sp.nama_jurusan_sp as jurusan',
                'ref.kurikulum.nama_kurikulum as kurikulum'
            )
            ->orderBy('rombongan_belajar.tingkat')
            ->orderBy('rombongan_belajar.nama')
            ->get();

        $gurus = DB::table('guru')
            ->where('sekolah_id', $sekolahId)
            ->whereNull('deleted_at')
            ->select('guru_id', 'nama')
            ->orderBy('nama')
            ->get();

        $jurusans = DB::table('jurusan_sp')
            ->where('sekolah_id', $sekolahId)
            ->whereNull('deleted_at')
            ->select('jurusan_sp_id', 'jurusan_id', 'nama_jurusan_sp')
            ->orderBy('nama_jurusan_sp')
            ->get();

        $kurikulums = DB::table('ref.kurikulum')
            ->select('kurikulum_id', 'nama_kurikulum')
            ->orderByDesc('kurikulum_id')
            ->limit(30)
            ->get();

        return response()->json([
            'items' => $items,
            'gurus' => $gurus,
            'jurusans' => $jurusans,
            'kurikulums' => $kurikulums,
        ]);
    }

    public function storeRombel(Request $request)
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'tingkat' => 'required|integer|in:10,11,12,13',
            'guru_id' => 'required|uuid',
            'jurusan_sp_id' => 'nullable|uuid',
            'kurikulum_id' => 'required|integer',
        ]);

        $now = now();
        $id = Str::uuid()->toString();
        $sekolahId = $request->user()->sekolah_id;
        $semesterId = $this->activeSemesterId($request);

        $jurusanId = null;
        if (!empty($validated['jurusan_sp_id'])) {
            $jurusanId = DB::table('jurusan_sp')
                ->where('jurusan_sp_id', $validated['jurusan_sp_id'])
                ->value('jurusan_id');
        }

        DB::table('rombongan_belajar')->insert([
            'rombongan_belajar_id' => $id,
            'rombel_id_dapodik' => $id,
            'sekolah_id' => $sekolahId,
            'semester_id' => $semesterId,
            'jurusan_sp_id' => $validated['jurusan_sp_id'] ?? null,
            'jurusan_id' => $jurusanId,
            'kurikulum_id' => $validated['kurikulum_id'],
            'nama' => $validated['nama'],
            'guru_id' => $validated['guru_id'],
            'tingkat' => $validated['tingkat'],
            'jenis_rombel' => 1,
            'kunci_nilai' => 0,
            'created_at' => $now,
            'updated_at' => $now,
            'last_sync' => $now,
        ]);

        return response()->json(['message' => 'Rombongan belajar berhasil ditambahkan', 'id' => $id], 201);
    }

    public function updateRombel(Request $request, string $id)
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'tingkat' => 'required|integer|in:10,11,12,13',
            'guru_id' => 'required|uuid',
            'jurusan_sp_id' => 'nullable|uuid',
            'kurikulum_id' => 'required|integer',
        ]);

        $jurusanId = null;
        if (!empty($validated['jurusan_sp_id'])) {
            $jurusanId = DB::table('jurusan_sp')
                ->where('jurusan_sp_id', $validated['jurusan_sp_id'])
                ->value('jurusan_id');
        }

        DB::table('rombongan_belajar')
            ->where('rombongan_belajar_id', $id)
            ->where('sekolah_id', $request->user()->sekolah_id)
            ->update([
                'jurusan_sp_id' => $validated['jurusan_sp_id'] ?? null,
                'jurusan_id' => $jurusanId,
                'kurikulum_id' => $validated['kurikulum_id'],
                'nama' => $validated['nama'],
                'guru_id' => $validated['guru_id'],
                'tingkat' => $validated['tingkat'],
                'updated_at' => now(),
                'last_sync' => now(),
            ]);

        return response()->json(['message' => 'Rombongan belajar berhasil diperbarui']);
    }

    public function destroyRombel(Request $request, string $id)
    {
        DB::table('rombongan_belajar')
            ->where('rombongan_belajar_id', $id)
            ->where('sekolah_id', $request->user()->sekolah_id)
            ->delete();

        return response()->json(['message' => 'Rombongan belajar berhasil dihapus']);
    }

    public function indexSiswa(Request $request)
    {
        $sekolahId = $request->user()->sekolah_id;

        $items = DB::table('peserta_didik')
            ->leftJoin('anggota_rombel', 'peserta_didik.peserta_didik_id', '=', 'anggota_rombel.peserta_didik_id')
            ->leftJoin('rombongan_belajar', 'anggota_rombel.rombongan_belajar_id', '=', 'rombongan_belajar.rombongan_belajar_id')
            ->where('peserta_didik.sekolah_id', $sekolahId)
            ->whereNull('peserta_didik.deleted_at')
            ->select(
                'peserta_didik.peserta_didik_id',
                'peserta_didik.nama',
                'peserta_didik.no_induk',
                'peserta_didik.nisn',
                'peserta_didik.jenis_kelamin',
                'peserta_didik.tempat_lahir',
                'peserta_didik.tanggal_lahir',
                'peserta_didik.agama_id',
                'peserta_didik.status',
                'peserta_didik.anak_ke',
                'peserta_didik.alamat',
                'peserta_didik.rt',
                'peserta_didik.rw',
                'peserta_didik.desa_kelurahan',
                'peserta_didik.kecamatan',
                'peserta_didik.kode_pos',
                'peserta_didik.no_telp',
                'peserta_didik.sekolah_asal',
                'peserta_didik.diterima_kelas',
                'peserta_didik.diterima',
                'peserta_didik.nama_ayah',
                'peserta_didik.nama_ibu',
                'peserta_didik.kerja_ayah',
                'peserta_didik.kerja_ibu',
                'peserta_didik.nama_wali',
                'peserta_didik.alamat_wali',
                'peserta_didik.telp_wali',
                'peserta_didik.kerja_wali',
                'anggota_rombel.rombongan_belajar_id',
                'rombongan_belajar.nama as nama_rombel'
            )
            ->orderBy('peserta_didik.nama')
            ->get();

        $rombels = DB::table('rombongan_belajar')
            ->where('sekolah_id', $sekolahId)
            ->where('jenis_rombel', 1)
            ->whereNull('deleted_at')
            ->select('rombongan_belajar_id', 'nama')
            ->orderBy('tingkat')
            ->orderBy('nama')
            ->get();

        $agamas = DB::table('ref.agama')->select('agama_id', 'nama')->orderBy('agama_id')->get();
        $pekerjaans = DB::table('ref.pekerjaan')->select('pekerjaan_id', 'nama')->orderBy('pekerjaan_id')->get();

        return response()->json([
            'items' => $items,
            'rombels' => $rombels,
            'agamas' => $agamas,
            'pekerjaans' => $pekerjaans,
        ]);
    }

    public function storeSiswa(Request $request)
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'no_induk' => 'required|string|max:50',
            'nisn' => 'nullable|string|max:50',
            'jenis_kelamin' => 'required|in:L,P',
            'tempat_lahir' => 'nullable|string|max:255',
            'tanggal_lahir' => 'nullable|date',
            'agama_id' => 'nullable|integer',
            'status' => 'nullable|string|max:100',
            'anak_ke' => 'nullable|integer',
            'alamat' => 'nullable|string|max:255',
            'rt' => 'nullable|string|max:10',
            'rw' => 'nullable|string|max:10',
            'desa_kelurahan' => 'nullable|string|max:100',
            'kecamatan' => 'nullable|string|max:100',
            'kode_pos' => 'nullable|string|max:10',
            'no_telp' => 'nullable|string|max:30',
            'sekolah_asal' => 'nullable|string|max:255',
            'diterima_kelas' => 'nullable|string|max:20',
            'diterima' => 'nullable|date',
            'nama_ayah' => 'nullable|string|max:255',
            'nama_ibu' => 'nullable|string|max:255',
            'kerja_ayah' => 'nullable|integer',
            'kerja_ibu' => 'nullable|integer',
            'nama_wali' => 'nullable|string|max:255',
            'alamat_wali' => 'nullable|string|max:255',
            'telp_wali' => 'nullable|string|max:30',
            'kerja_wali' => 'nullable|integer',
            'rombongan_belajar_id' => 'nullable|uuid',
        ]);

        $now = now();
        $siswaId = Str::uuid()->toString();
        $sekolahId = $request->user()->sekolah_id;
        $semesterId = $this->activeSemesterId($request);

        DB::table('peserta_didik')->insert([
            'peserta_didik_id' => $siswaId,
            'sekolah_id' => $sekolahId,
            'nama' => $validated['nama'],
            'no_induk' => $validated['no_induk'],
            'nisn' => $validated['nisn'] ?? null,
            'jenis_kelamin' => $validated['jenis_kelamin'],
            'tempat_lahir' => $validated['tempat_lahir'] ?: '-',
            'tanggal_lahir' => $validated['tanggal_lahir'] ?: '2008-01-01',
            'agama_id' => $validated['agama_id'] ?? 1,
            'status' => $validated['status'] ?: 'Anak Kandung',
            'anak_ke' => $validated['anak_ke'] ?? 1,
            'alamat' => $validated['alamat'] ?? null,
            'rt' => $validated['rt'] ?? null,
            'rw' => $validated['rw'] ?? null,
            'desa_kelurahan' => $validated['desa_kelurahan'] ?? null,
            'kecamatan' => $validated['kecamatan'] ?? null,
            'kode_pos' => $validated['kode_pos'] ?? null,
            'no_telp' => $validated['no_telp'] ?? null,
            'sekolah_asal' => $validated['sekolah_asal'] ?? null,
            'diterima_kelas' => $validated['diterima_kelas'] ?? null,
            'diterima' => $validated['diterima'] ?? null,
            'nama_ayah' => $validated['nama_ayah'] ?? null,
            'nama_ibu' => $validated['nama_ibu'] ?? null,
            'kerja_ayah' => $validated['kerja_ayah'] ?? null,
            'kerja_ibu' => $validated['kerja_ibu'] ?? null,
            'nama_wali' => $validated['nama_wali'] ?? null,
            'alamat_wali' => $validated['alamat_wali'] ?? null,
            'telp_wali' => $validated['telp_wali'] ?? null,
            'kerja_wali' => $validated['kerja_wali'] ?? null,
            'kode_wilayah' => '176301AE',
            'active' => 1,
            'created_at' => $now,
            'updated_at' => $now,
            'last_sync' => $now,
        ]);

        if (!empty($validated['rombongan_belajar_id'])) {
            $arId = Str::uuid()->toString();
            DB::table('anggota_rombel')->insert([
                'anggota_rombel_id' => $arId,
                'anggota_rombel_id_dapodik' => $arId,
                'sekolah_id' => $sekolahId,
                'semester_id' => $semesterId,
                'rombongan_belajar_id' => $validated['rombongan_belajar_id'],
                'peserta_didik_id' => $siswaId,
                'created_at' => $now,
                'updated_at' => $now,
                'last_sync' => $now,
            ]);
        }

        return response()->json(['message' => 'Peserta didik berhasil ditambahkan', 'id' => $siswaId], 201);
    }

    public function updateSiswa(Request $request, string $id)
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'no_induk' => 'required|string|max:50',
            'nisn' => 'nullable|string|max:50',
            'jenis_kelamin' => 'required|in:L,P',
            'tempat_lahir' => 'nullable|string|max:255',
            'tanggal_lahir' => 'nullable|date',
            'agama_id' => 'nullable|integer',
            'status' => 'nullable|string|max:100',
            'anak_ke' => 'nullable|integer',
            'alamat' => 'nullable|string|max:255',
            'rt' => 'nullable|string|max:10',
            'rw' => 'nullable|string|max:10',
            'desa_kelurahan' => 'nullable|string|max:100',
            'kecamatan' => 'nullable|string|max:100',
            'kode_pos' => 'nullable|string|max:10',
            'no_telp' => 'nullable|string|max:30',
            'sekolah_asal' => 'nullable|string|max:255',
            'diterima_kelas' => 'nullable|string|max:20',
            'diterima' => 'nullable|date',
            'nama_ayah' => 'nullable|string|max:255',
            'nama_ibu' => 'nullable|string|max:255',
            'kerja_ayah' => 'nullable|integer',
            'kerja_ibu' => 'nullable|integer',
            'nama_wali' => 'nullable|string|max:255',
            'alamat_wali' => 'nullable|string|max:255',
            'telp_wali' => 'nullable|string|max:30',
            'kerja_wali' => 'nullable|integer',
            'rombongan_belajar_id' => 'nullable|uuid',
        ]);

        $now = now();
        $sekolahId = $request->user()->sekolah_id;
        $semesterId = $this->activeSemesterId($request);

        DB::table('peserta_didik')
            ->where('peserta_didik_id', $id)
            ->where('sekolah_id', $sekolahId)
            ->update([
                'nama' => $validated['nama'],
                'no_induk' => $validated['no_induk'],
                'nisn' => $validated['nisn'] ?? null,
                'jenis_kelamin' => $validated['jenis_kelamin'],
                'tempat_lahir' => $validated['tempat_lahir'] ?: '-',
                'tanggal_lahir' => $validated['tanggal_lahir'] ?: '2008-01-01',
                'agama_id' => $validated['agama_id'] ?? 1,
                'status' => $validated['status'] ?: 'Anak Kandung',
                'anak_ke' => $validated['anak_ke'] ?? 1,
                'alamat' => $validated['alamat'] ?? null,
                'rt' => $validated['rt'] ?? null,
                'rw' => $validated['rw'] ?? null,
                'desa_kelurahan' => $validated['desa_kelurahan'] ?? null,
                'kecamatan' => $validated['kecamatan'] ?? null,
                'kode_pos' => $validated['kode_pos'] ?? null,
                'no_telp' => $validated['no_telp'] ?? null,
                'sekolah_asal' => $validated['sekolah_asal'] ?? null,
                'diterima_kelas' => $validated['diterima_kelas'] ?? null,
                'diterima' => $validated['diterima'] ?? null,
                'nama_ayah' => $validated['nama_ayah'] ?? null,
                'nama_ibu' => $validated['nama_ibu'] ?? null,
                'kerja_ayah' => $validated['kerja_ayah'] ?? null,
                'kerja_ibu' => $validated['kerja_ibu'] ?? null,
                'nama_wali' => $validated['nama_wali'] ?? null,
                'alamat_wali' => $validated['alamat_wali'] ?? null,
                'telp_wali' => $validated['telp_wali'] ?? null,
                'kerja_wali' => $validated['kerja_wali'] ?? null,
                'updated_at' => $now,
                'last_sync' => $now,
            ]);

        DB::table('anggota_rombel')
            ->where('peserta_didik_id', $id)
            ->where('sekolah_id', $sekolahId)
            ->delete();

        if (!empty($validated['rombongan_belajar_id'])) {
            $arId = Str::uuid()->toString();
            DB::table('anggota_rombel')->insert([
                'anggota_rombel_id' => $arId,
                'anggota_rombel_id_dapodik' => $arId,
                'sekolah_id' => $sekolahId,
                'semester_id' => $semesterId,
                'rombongan_belajar_id' => $validated['rombongan_belajar_id'],
                'peserta_didik_id' => $id,
                'created_at' => $now,
                'updated_at' => $now,
                'last_sync' => $now,
            ]);
        }

        return response()->json(['message' => 'Data peserta didik berhasil diperbarui']);
    }

    public function destroySiswa(Request $request, string $id)
    {
        $sekolahId = $request->user()->sekolah_id;
        DB::table('anggota_rombel')
            ->where('peserta_didik_id', $id)
            ->where('sekolah_id', $sekolahId)
            ->delete();
        DB::table('peserta_didik')
            ->where('peserta_didik_id', $id)
            ->where('sekolah_id', $sekolahId)
            ->delete();

        return response()->json(['message' => 'Data peserta didik berhasil dihapus']);
    }

    public function indexPembelajaran(Request $request)
    {
        $sekolahId = $request->user()->sekolah_id;

        $items = DB::table('pembelajaran')
            ->leftJoin('rombongan_belajar', 'pembelajaran.rombongan_belajar_id', '=', 'rombongan_belajar.rombongan_belajar_id')
            ->leftJoin('guru', 'pembelajaran.guru_id', '=', 'guru.guru_id')
            ->where('pembelajaran.sekolah_id', $sekolahId)
            ->whereNull('pembelajaran.deleted_at')
            ->select(
                'pembelajaran.pembelajaran_id',
                'pembelajaran.rombongan_belajar_id',
                'pembelajaran.mata_pelajaran_id',
                'pembelajaran.nama_mata_pelajaran',
                'pembelajaran.guru_id',
                'rombongan_belajar.nama as nama_rombel',
                'guru.nama as nama_guru'
            )
            ->orderBy('rombongan_belajar.nama')
            ->orderBy('pembelajaran.nama_mata_pelajaran')
            ->get();

        $rombels = DB::table('rombongan_belajar')
            ->where('sekolah_id', $sekolahId)
            ->whereNull('deleted_at')
            ->select('rombongan_belajar_id', 'nama')
            ->orderBy('tingkat')
            ->orderBy('nama')
            ->get();

        $gurus = DB::table('guru')
            ->where('sekolah_id', $sekolahId)
            ->whereNull('deleted_at')
            ->select('guru_id', 'nama')
            ->orderBy('nama')
            ->get();

        $mapels = DB::table('ref.mata_pelajaran')
            ->select('mata_pelajaran_id', 'nama')
            ->orderBy('nama')
            ->get();

        return response()->json([
            'items' => $items,
            'rombels' => $rombels,
            'gurus' => $gurus,
            'mapels' => $mapels,
        ]);
    }

    public function storePembelajaran(Request $request)
    {
        $validated = $request->validate([
            'rombongan_belajar_id' => 'required|uuid',
            'mata_pelajaran_id' => 'required|integer',
            'nama_mata_pelajaran' => 'required|string|max:255',
            'guru_id' => 'nullable|uuid',
        ]);

        $now = now();
        $id = Str::uuid()->toString();

        DB::table('pembelajaran')->insert([
            'pembelajaran_id' => $id,
            'sekolah_id' => $request->user()->sekolah_id,
            'semester_id' => $this->activeSemesterId($request),
            'rombongan_belajar_id' => $validated['rombongan_belajar_id'],
            'mata_pelajaran_id' => $validated['mata_pelajaran_id'],
            'nama_mata_pelajaran' => $validated['nama_mata_pelajaran'],
            'guru_id' => $validated['guru_id'] ?? null,
            'guru_pengajar_id' => $validated['guru_id'] ?? null,
            'kelompok_id' => DB::table('ref.kelompok')->value('kelompok_id') ?? 1,
            'no_urut' => 1,
            'created_at' => $now,
            'updated_at' => $now,
            'last_sync' => $now,
        ]);

        return response()->json(['message' => 'Pembelajaran berhasil ditambahkan', 'id' => $id], 201);
    }

    public function updatePembelajaran(Request $request, string $id)
    {
        $validated = $request->validate([
            'rombongan_belajar_id' => 'required|uuid',
            'mata_pelajaran_id' => 'required|integer',
            'nama_mata_pelajaran' => 'required|string|max:255',
            'guru_id' => 'nullable|uuid',
        ]);

        DB::table('pembelajaran')
            ->where('pembelajaran_id', $id)
            ->where('sekolah_id', $request->user()->sekolah_id)
            ->update([
                'rombongan_belajar_id' => $validated['rombongan_belajar_id'],
                'mata_pelajaran_id' => $validated['mata_pelajaran_id'],
                'nama_mata_pelajaran' => $validated['nama_mata_pelajaran'],
                'guru_id' => $validated['guru_id'] ?? null,
                'guru_pengajar_id' => $validated['guru_id'] ?? null,
                'updated_at' => now(),
                'last_sync' => now(),
            ]);

        return response()->json(['message' => 'Pembelajaran berhasil diperbarui']);
    }

    public function destroyPembelajaran(Request $request, string $id)
    {
        DB::table('pembelajaran')
            ->where('pembelajaran_id', $id)
            ->where('sekolah_id', $request->user()->sekolah_id)
            ->delete();

        return response()->json(['message' => 'Pembelajaran berhasil dihapus']);
    }

    public function showSekolah(Request $request)
    {
        $sekolahId = $request->user()->sekolah_id;
        $sekolah = DB::table('sekolah')
            ->where('sekolah_id', $sekolahId)
            ->first();

        $gurus = DB::table('guru')
            ->where('sekolah_id', $sekolahId)
            ->whereNull('deleted_at')
            ->select('guru_id', 'nama')
            ->orderBy('nama')
            ->get();

        return response()->json(['item' => $sekolah, 'gurus' => $gurus]);
    }

    public function updateSekolah(Request $request)
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'npsn' => 'required|string|max:20',
            'nss' => 'nullable|string|max:20',
            'alamat' => 'nullable|string|max:255',
            'desa_kelurahan' => 'nullable|string|max:100',
            'kecamatan' => 'nullable|string|max:100',
            'kabupaten' => 'nullable|string|max:100',
            'provinsi' => 'nullable|string|max:100',
            'kode_pos' => 'nullable|string|max:10',
            'no_telp' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:100',
            'website' => 'nullable|string|max:100',
            'guru_id' => 'nullable|uuid',
        ]);

        DB::table('sekolah')
            ->where('sekolah_id', $request->user()->sekolah_id)
            ->update(array_merge($validated, [
                'updated_at' => now(),
                'last_sync' => now(),
            ]));

        return response()->json(['message' => 'Profil sekolah berhasil diperbarui']);
    }

    public function indexEkskul(Request $request)
    {
        $sekolahId = $request->user()->sekolah_id;

        $items = DB::table('ekstrakurikuler')
            ->leftJoin('guru', 'ekstrakurikuler.guru_id', '=', 'guru.guru_id')
            ->where('ekstrakurikuler.sekolah_id', $sekolahId)
            ->whereNull('ekstrakurikuler.deleted_at')
            ->select(
                'ekstrakurikuler.ekstrakurikuler_id',
                'ekstrakurikuler.nama_ekskul',
                'ekstrakurikuler.guru_id',
                'guru.nama as pembina'
            )
            ->orderBy('ekstrakurikuler.nama_ekskul')
            ->get();

        $gurus = DB::table('guru')
            ->where('sekolah_id', $sekolahId)
            ->whereNull('deleted_at')
            ->select('guru_id', 'nama')
            ->orderBy('nama')
            ->get();

        return response()->json([
            'items' => $items,
            'gurus' => $gurus,
        ]);
    }

    public function storeEkskul(Request $request)
    {
        $validated = $request->validate([
            'nama_ekskul' => 'required|string|max:255',
            'guru_id' => 'required|uuid',
        ]);

        $now = now();
        $id = Str::uuid()->toString();
        $rombelId = Str::uuid()->toString();
        $sekolahId = $request->user()->sekolah_id;
        $semesterId = $this->activeSemesterId($request);
        $kurikulumId = DB::table('ref.kurikulum')->orderByDesc('kurikulum_id')->value('kurikulum_id') ?? 10852;

        DB::table('rombongan_belajar')->insert([
            'rombongan_belajar_id' => $rombelId,
            'rombel_id_dapodik' => $rombelId,
            'sekolah_id' => $sekolahId,
            'semester_id' => $semesterId,
            'kurikulum_id' => $kurikulumId,
            'nama' => $validated['nama_ekskul'],
            'guru_id' => $validated['guru_id'],
            'tingkat' => 0,
            'jenis_rombel' => 51,
            'kunci_nilai' => 0,
            'created_at' => $now,
            'updated_at' => $now,
            'last_sync' => $now,
        ]);

        DB::table('ekstrakurikuler')->insert([
            'ekstrakurikuler_id' => $id,
            'sekolah_id' => $sekolahId,
            'semester_id' => $semesterId,
            'guru_id' => $validated['guru_id'],
            'nama_ekskul' => $validated['nama_ekskul'],
            'rombongan_belajar_id' => $rombelId,
            'created_at' => $now,
            'updated_at' => $now,
            'last_sync' => $now,
        ]);

        return response()->json(['message' => 'Ekstrakurikuler berhasil ditambahkan', 'id' => $id], 201);
    }

    public function updateEkskul(Request $request, string $id)
    {
        $validated = $request->validate([
            'nama_ekskul' => 'required|string|max:255',
            'guru_id' => 'required|uuid',
        ]);

        DB::table('ekstrakurikuler')
            ->where('ekstrakurikuler_id', $id)
            ->where('sekolah_id', $request->user()->sekolah_id)
            ->update([
                'nama_ekskul' => $validated['nama_ekskul'],
                'guru_id' => $validated['guru_id'],
                'updated_at' => now(),
                'last_sync' => now(),
            ]);

        return response()->json(['message' => 'Ekstrakurikuler berhasil diperbarui']);
    }

    public function destroyEkskul(Request $request, string $id)
    {
        DB::table('ekstrakurikuler')
            ->where('ekstrakurikuler_id', $id)
            ->where('sekolah_id', $request->user()->sekolah_id)
            ->delete();

        return response()->json(['message' => 'Ekstrakurikuler berhasil dihapus']);
    }

    public function indexDudi(Request $request)
    {
        $items = DB::table('dudi')
            ->where('sekolah_id', $request->user()->sekolah_id)
            ->whereNull('deleted_at')
            ->select('dudi_id', 'nama', 'nama_bidang_usaha', 'alamat_jalan', 'nomor_telepon as telp')
            ->orderBy('nama')
            ->get();

        return response()->json(['items' => $items]);
    }

    public function storeDudi(Request $request)
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:100',
            'nama_bidang_usaha' => 'required|string|max:40',
            'alamat_jalan' => 'required|string|max:80',
            'telp' => 'nullable|string|max:20',
        ]);

        $now = now();
        $id = Str::uuid()->toString();

        DB::table('dudi')->insert([
            'dudi_id' => $id,
            'dudi_id_dapodik' => $id,
            'sekolah_id' => $request->user()->sekolah_id,
            'nama' => $validated['nama'],
            'bidang_usaha_id' => '00',
            'nama_bidang_usaha' => $validated['nama_bidang_usaha'],
            'alamat_jalan' => $validated['alamat_jalan'],
            'desa_kelurahan' => '-',
            'kode_wilayah' => '176301AE',
            'nomor_telepon' => $validated['telp'] ?? null,
            'lintang' => 0,
            'bujur' => 0,
            'created_at' => $now,
            'updated_at' => $now,
            'last_sync' => $now,
        ]);

        return response()->json(['message' => 'DU/DI berhasil ditambahkan', 'id' => $id], 201);
    }

    public function updateDudi(Request $request, string $id)
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:100',
            'nama_bidang_usaha' => 'required|string|max:40',
            'alamat_jalan' => 'required|string|max:80',
            'telp' => 'nullable|string|max:20',
        ]);

        DB::table('dudi')
            ->where('dudi_id', $id)
            ->where('sekolah_id', $request->user()->sekolah_id)
            ->update([
                'nama' => $validated['nama'],
                'nama_bidang_usaha' => $validated['nama_bidang_usaha'],
                'alamat_jalan' => $validated['alamat_jalan'],
                'nomor_telepon' => $validated['telp'] ?? null,
                'updated_at' => now(),
                'last_sync' => now(),
            ]);

        return response()->json(['message' => 'DU/DI berhasil diperbarui']);
    }

    public function destroyDudi(Request $request, string $id)
    {
        DB::table('dudi')
            ->where('dudi_id', $id)
            ->where('sekolah_id', $request->user()->sekolah_id)
            ->delete();

        return response()->json(['message' => 'DU/DI berhasil dihapus']);
    }

    public function storeTpDirect(Request $request)
    {
        $validated = $request->validate([
            'pembelajaran_id' => 'required|uuid',
            'cp_id' => 'nullable|integer',
            'kd_id' => 'nullable|uuid',
            'tp_list' => 'required|string',
        ]);

        $lines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $validated['tp_list']))));
        if (empty($lines)) {
            return response()->json(['message' => 'Daftar TP tidak boleh kosong'], 422);
        }

        $now = now();
        foreach ($lines as $desc) {
            $tpId = Str::uuid()->toString();
            DB::table('tujuan_pembelajaran')->insert([
                'tp_id' => $tpId,
                'cp_id' => $validated['cp_id'] ?? null,
                'kd_id' => $validated['kd_id'] ?? null,
                'deskripsi' => $desc,
                'created_at' => $now,
                'updated_at' => $now,
                'last_sync' => $now,
            ]);
            DB::table('tp_mapel')->insert([
                'tp_mapel_id' => Str::uuid()->toString(),
                'tp_id' => $tpId,
                'pembelajaran_id' => $validated['pembelajaran_id'],
                'created_at' => $now,
                'updated_at' => $now,
                'last_sync' => $now,
            ]);
        }

        return response()->json(['message' => count($lines) . ' Tujuan Pembelajaran berhasil disimpan']);
    }

    public function rekapCetak(Request $request)
    {
        $sekolahId = $request->user()->sekolah_id;
        $semesterId = $this->activeSemesterId($request);

        $rombels = DB::table('rombongan_belajar')
            ->leftJoin('jurusan_sp', 'rombongan_belajar.jurusan_sp_id', '=', 'jurusan_sp.jurusan_sp_id')
            ->where('rombongan_belajar.sekolah_id', $sekolahId)
            ->where('rombongan_belajar.semester_id', $semesterId)
            ->where('rombongan_belajar.jenis_rombel', 1)
            ->whereNull('rombongan_belajar.deleted_at')
            ->select(
                'rombongan_belajar.rombongan_belajar_id',
                'rombongan_belajar.nama',
                'rombongan_belajar.tingkat',
                'rombongan_belajar.jurusan_sp_id',
                DB::raw("COALESCE(jurusan_sp.nama_jurusan_sp, 'Umum') as jurusan")
            )
            ->orderBy('rombongan_belajar.tingkat')
            ->orderBy('rombongan_belajar.nama')
            ->get();

        $mapelPerRombel = DB::table('pembelajaran')
            ->where('sekolah_id', $sekolahId)
            ->where('semester_id', $semesterId)
            ->whereNull('deleted_at')
            ->select('rombongan_belajar_id', DB::raw('COUNT(*) as total_mapel'))
            ->groupBy('rombongan_belajar_id')
            ->pluck('total_mapel', 'rombongan_belajar_id');

        $nilaiPerAnggota = DB::table('nilai_akhir')
            ->where('sekolah_id', $sekolahId)
            ->select(
                'anggota_rombel_id',
                DB::raw('COUNT(DISTINCT pembelajaran_id) as mapel_dinilai'),
                DB::raw('ROUND(AVG(nilai)::numeric, 1) as rata_rata')
            )
            ->groupBy('anggota_rombel_id')
            ->get()
            ->keyBy('anggota_rombel_id');

        $rows = DB::table('anggota_rombel')
            ->join('peserta_didik', 'anggota_rombel.peserta_didik_id', '=', 'peserta_didik.peserta_didik_id')
            ->join('rombongan_belajar', 'anggota_rombel.rombongan_belajar_id', '=', 'rombongan_belajar.rombongan_belajar_id')
            ->leftJoin('jurusan_sp', 'rombongan_belajar.jurusan_sp_id', '=', 'jurusan_sp.jurusan_sp_id')
            ->where('anggota_rombel.sekolah_id', $sekolahId)
            ->where('anggota_rombel.semester_id', $semesterId)
            ->where('rombongan_belajar.jenis_rombel', 1)
            ->whereNull('anggota_rombel.deleted_at')
            ->whereNull('peserta_didik.deleted_at')
            ->select(
                'anggota_rombel.anggota_rombel_id',
                'peserta_didik.peserta_didik_id',
                'peserta_didik.nama',
                'peserta_didik.no_induk',
                'peserta_didik.nisn',
                'rombongan_belajar.rombongan_belajar_id',
                'rombongan_belajar.nama as nama_rombel',
                'rombongan_belajar.tingkat',
                DB::raw("COALESCE(jurusan_sp.nama_jurusan_sp, 'Umum') as jurusan")
            )
            ->orderBy('rombongan_belajar.tingkat')
            ->orderBy('rombongan_belajar.nama')
            ->orderBy('peserta_didik.nama')
            ->get()
            ->map(function ($r) use ($mapelPerRombel, $nilaiPerAnggota) {
                $stat = $nilaiPerAnggota->get($r->anggota_rombel_id);
                $r->total_mapel = (int) ($mapelPerRombel[$r->rombongan_belajar_id] ?? 0);
                $r->mapel_dinilai = (int) ($stat?->mapel_dinilai ?? 0);
                $r->rata_rata = ($stat && $stat->rata_rata !== null) ? (float) $stat->rata_rata : null;
                return $r;
            });

        return response()->json([
            'sekolah_id' => $sekolahId,
            'semester_id' => $semesterId,
            'rombels' => $rombels,
            'items' => $rows,
        ]);
    }

    public function raporModern(string $anggota_rombel_id, string $sekolah_id, string $semester_id)
    {
        $anggota = DB::table('anggota_rombel')
            ->where('anggota_rombel_id', $anggota_rombel_id)
            ->firstOrFail();

        $siswa = DB::table('peserta_didik')
            ->where('peserta_didik_id', $anggota->peserta_didik_id)
            ->firstOrFail();

        $rombel = DB::table('rombongan_belajar')
            ->where('rombongan_belajar_id', $anggota->rombongan_belajar_id)
            ->firstOrFail();

        $sekolah = DB::table('sekolah')
            ->where('sekolah_id', $sekolah_id)
            ->firstOrFail();

        $semester = DB::table('ref.semester')
            ->where('semester_id', $semester_id)
            ->first();

        $waliKelas = DB::table('guru')
            ->where('guru_id', $rombel->guru_id)
            ->first();

        $kasek = $sekolah->guru_id
            ? DB::table('guru')->where('guru_id', $sekolah->guru_id)->first()
            : null;

        $nilaiMap = DB::table('nilai_akhir')
            ->where('anggota_rombel_id', $anggota_rombel_id)
            ->get()
            ->keyBy('pembelajaran_id');

        $deskripsiMap = DB::table('deskripsi_mata_pelajaran')
            ->where('anggota_rombel_id', $anggota_rombel_id)
            ->get()
            ->keyBy('pembelajaran_id');

        $mapels = DB::table('pembelajaran')
            ->where('rombongan_belajar_id', $anggota->rombongan_belajar_id)
            ->where('semester_id', $semester_id)
            ->whereNull('deleted_at')
            ->orderBy('no_urut')
            ->orderBy('nama_mata_pelajaran')
            ->get()
            ->map(function ($m) use ($nilaiMap, $deskripsiMap) {
                $n = $nilaiMap->get($m->pembelajaran_id);
                $d = $deskripsiMap->get($m->pembelajaran_id);
                $m->nilai = $n?->nilai;
                $m->deskripsi_baik = $d?->deskripsi_pengetahuan ?? $d?->deskripsi ?? null;
                $m->deskripsi_perlu = $d?->deskripsi_keterampilan ?? null;
                return $m;
            });

        $absensi = DB::table('absensi')
            ->where('anggota_rombel_id', $anggota_rombel_id)
            ->first();

        $catatanWali = DB::table('catatan_wali')
            ->where('anggota_rombel_id', $anggota_rombel_id)
            ->value('uraian_deskripsi');

        $fase = ((int) $rombel->tingkat === 10) ? 'E' : 'F';
        $tahunAjaran = $semester ? preg_replace('/\s+(Ganjil|Genap)$/i', '', $semester->nama) : '2026/2027';

        $pdf = \PDF::loadView('cetak.rapor-modern', [
            'siswa' => $siswa,
            'rombel' => $rombel,
            'sekolah' => $sekolah,
            'semester' => $semester ?? (object) ['semester' => 1, 'nama' => '2026/2027 Ganjil'],
            'waliKelas' => $waliKelas,
            'kasekNama' => $kasek?->nama ?? '',
            'kasekNip' => $kasek?->nip ?? '',
            'mapels' => $mapels,
            'absensi' => $absensi,
            'catatanWali' => $catatanWali,
            'fase' => $fase,
            'tahunAjaran' => $tahunAjaran,
            'tanggalCetak' => now()->translatedFormat('d F Y'),
        ], [], [
            'format' => 'A4',
            'margin_top' => 14,
            'margin_bottom' => 14,
            'margin_left' => 14,
            'margin_right' => 14,
        ]);

        return $pdf->stream('Rapor-' . Str::slug($siswa->nama) . '.pdf');
    }
}
