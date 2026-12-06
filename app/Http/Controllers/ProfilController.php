<?php

namespace App\Http\Controllers;

use App\Http\Middleware\EnsureHr;
use App\Support\DataSikap;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class ProfilController extends Controller
{
    public function simpan(Request $request)
    {
        $request->validate(
            ['foto' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048']],
            [
                'foto.required' => 'Pilih foto terlebih dahulu.',
                'foto.uploaded' => 'Foto gagal diunggah. Ukuran maksimal 2 MB.',
                'foto.image' => 'Berkas harus berupa gambar.',
                'foto.mimes' => 'Gunakan format JPG, PNG, atau WEBP.',
                'foto.max' => 'Ukuran foto maksimal 2 MB.',
            ]
        );

        $this->ganti($request->file('foto')->store('foto', 'public'));

        return back()->with('foto_sukses', 'Foto profil diperbarui.');
    }

    public function hapus()
    {
        $this->ganti(null);

        return back()->with('foto_sukses', 'Foto profil dihapus.');
    }

    private function ganti(?string $baru): void
    {
        if (Auth::check() && EnsureHr::adalahHr(Auth::user())) {
            if (! Schema::hasColumn('users', 'foto')) {
                Schema::table('users', function (Blueprint $table) {$table->string('foto')->nullable();
                });
            }

            $lama = DB::table('users')->where('id', Auth::id())->value('foto');
            DB::table('users')->where('id', Auth::id())->update(['foto' => $baru]);
        } else {
            $id = DataSikap::pengguna()['id_karyawan'];
            $lama = DB::table('employees')->where('id',$id)->value('foto');
            DB::table('employees')->where('id', $id)->update(['foto' =>$baru]);
        }

        if ($lama) {
            Storage::disk('public')->delete($lama);
        }
    }
}
