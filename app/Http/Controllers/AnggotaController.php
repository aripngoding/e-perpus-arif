<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Profile;
use App\Models\Peminjaman;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use RealRashid\SweetAlert\Facades\Alert;
use Illuminate\Support\Facades\File;

class AnggotaController extends Controller
{
    // Menampilkan semua anggota (bukan admin)
    public function index()
    {
        $iduser = Auth::id();
        $anggota = User::where('isAdmin', 0)->get();
        $profile = Profile::where('users_id', $iduser)->first();

        return view('anggota.tampil', ['anggota' => $anggota, 'profile' => $profile]);
    }

    // Form tambah anggota
    public function create()
    {
        $iduser = Auth::id();
        $profile = Profile::where('users_id', $iduser)->first();

        return view('anggota.tambah', ['profile' => $profile]);
    }

    // Simpan anggota baru
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required',
            'npm' => 'required|unique:profile',
            'prodi' => 'required',
            'alamat' => 'required',
            'noTelp' => 'required',
            'email' => 'required|unique:users',
            'password' => 'required|min:8',
        ], [
            'name.required' => "Nama tidak boleh kosong",
            'npm.required' => "Nomor Induk tidak boleh kosong",
            'npm.unique' => "NPM telah digunakan",
            'prodi.required' => "Prodi tidak boleh kosong",
            'alamat.required' => "Alamat tidak boleh kosong",
            'noTelp.required' => "Nomor Telepon tidak boleh kosong",
            'email.required' => "Email tidak boleh kosong",
            'email.unique' => "Email telah digunakan",
            'password.required' => "Password tidak boleh kosong",
            'password.min' => "Password minimal 8 karakter"
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'isAdmin' => 0
        ]);

        Profile::create([
            'npm' => $request->npm,
            'prodi' => $request->prodi,
            'alamat' => $request->alamat,
            'noTelp' => $request->noTelp,
            'users_id' => $user->id
        ]);

        Alert::success('Success', 'Berhasil menambah anggota');
        return redirect('/anggota');
    }

    // Lihat detail anggota
    public function show($id)
    {
        $user = User::findOrFail($id);
        $profile = Profile::where('users_id', $id)->first();
        $pinjamanUser = Peminjaman::where('users_id', $id)->get();

        return view('anggota.detail', [
            'user' => $user,
            'profile' => $profile,
            'pinjamanUser' => $pinjamanUser
        ]);
    }

    // Form edit anggota
    public function edit($id)
    {
        $user = User::findOrFail($id);
        $profile = Profile::where('users_id', $id)->first();

        return view('anggota.edit', ['user' => $user, 'profile' => $profile]);
    }

    // Update anggota
    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => 'required',
            'npm' => 'required',
            'prodi' => 'required',
            'alamat' => 'required',
            'noTelp' => 'required',
            'photoProfile' => 'nullable|mimes:jpg,jpeg,png|max:2048'
        ], [
            'name.required' => "Nama tidak boleh kosong",
            'npm.required' => "Nomor Induk tidak boleh kosong",
            'prodi.required' => "Prodi tidak boleh kosong",
            'alamat.required' => "Alamat tidak boleh kosong",
            'noTelp.required' => "Nomor Telepon tidak boleh kosong",
            'photoProfile.mimes' => "Foto profil harus berupa jpg, jpeg, atau png",
            'photoProfile.max' => "Ukuran gambar tidak boleh lebih dari 2 MB"
        ]);

        $user = User::findOrFail($id);
        $profile = Profile::where('users_id', $id)->firstOrFail();

        // Upload foto profil
        if ($request->hasFile('photoProfile')) {
            $path = public_path('images/photoProfile/');

            // Hapus foto lama jika ada
            if ($profile->photoProfile && file_exists($path . $profile->photoProfile)) {
                File::delete($path . $profile->photoProfile);
            }

            $namaGambar = time() . '.' . $request->photoProfile->extension();
            $request->photoProfile->move($path, $namaGambar);
            $profile->photoProfile = $namaGambar;
        }

        // Update data user & profile
        $user->name = $request->name;
        $profile->npm = $request->npm;
        $profile->prodi = $request->prodi;
        $profile->alamat = $request->alamat;
        $profile->noTelp = $request->noTelp;

        $user->save();
        $profile->save();

        Alert::success('Success', 'Berhasil mengubah profile anggota');
        return redirect('/anggota');
    }

    // Hapus anggota
    public function destroy($id)
    {
        $user = User::findOrFail($id);
        $profile = Profile::where('users_id', $id)->first();

        // Hapus foto profil jika ada
        if ($profile && $profile->photoProfile) {
            $path = public_path('images/photoProfile/');
            if (file_exists($path . $profile->photoProfile)) {
                File::delete($path . $profile->photoProfile);
            }
            $profile->delete();
        }

        $user->delete();

        Alert::success('Berhasil', 'Berhasil menghapus anggota');
        return redirect('/anggota');
    }
}
