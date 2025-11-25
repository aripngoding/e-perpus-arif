<?php

namespace App\Http\Controllers;

use App\Models\Profile;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\User; // Menggunakan App\Models\User jika Anda menggunakan Laravel 8+
use Illuminate\Support\Facades\Auth;
use RealRashid\SweetAlert\Facades\Alert;
use Illuminate\Support\Facades\File; // INI PERBAIKAN UTAMA

class ProfileController extends Controller
{
    public function index(){
        $iduser = Auth::id();
        $profile = Profile::where('users_id', $iduser)->first();
        return view('profile.tampil', ['profile' => $profile]);
    }

    public function edit(){
        $iduser = Auth::id();
        $profile = Profile::where('users_id', $iduser)->first();
        return view('profile.edit', ['profile' => $profile]);
    }

    public function update(Request $request, $id){
        $request->validate([
            'name'         => 'required',
            'npm'          => 'required',
            'prodi'        => 'required',
            'alamat'       => 'required',
            'noTelp'       => 'required',
            'photoProfile' => 'nullable|mimes:jpg,jpeg,png|max:2048'
        ],
        [
            'name.required'        => "Nama tidak boleh kosong",
            'npm.required'         => "Nomor Induk tidak boleh kosong",
            'prodi.required'       => "Prodi tidak boleh kosong",
            'alamat.required'      => "Alamat tidak boleh kosong",
            'noTelp.required'      => "Nomor Telepon tidak boleh kosong",
            'photoProfile.mimes'   => "Foto Profile Harus Berupa jpg,jpeg,atau png",
            'photoProfile.max'     => "Ukuran gambar tidak boleh lebih dari 2048 KB" // Saya asumsikan Anda maksud KB, bukan MB
        ]);

        $iduser = Auth::id();
        
        // Mengambil data Profile dan User
        $profile = Profile::where('users_id', $iduser)->first();
        $user = User::where('id', $iduser)->first(); // Menggunakan Model User

        // 1. Logika Update Foto Profile
        if($request->hasFile('photoProfile')){ // Menggunakan hasFile untuk upload
            
            $folderPath = 'images/photoProfile/'; // Path folder yang BENAR

            // Hapus foto lama jika ada dan bukan foto default
            if ($profile->photoProfile && File::exists(public_path($folderPath . $profile->photoProfile))) {
                File::delete(public_path($folderPath . $profile->photoProfile));
            }

            // Upload foto baru
            $namaGambar = time() . '.' . $request->photoProfile->extension();
            $request->photoProfile->move(public_path($folderPath), $namaGambar);
            
            // Simpan nama file baru di database Profile
            $profile->photoProfile = $namaGambar;
        }

        // 2. Logika Update Data Teks
        $user->name      = $request->name;
        $profile->npm    = $request->npm;
        $profile->prodi  = $request->prodi;
        $profile->alamat = $request->alamat;
        $profile->noTelp = $request->noTelp;

        // 3. Simpan perubahan (Cukup panggil sekali)
        $profile->save();
        $user->save();

        Alert::success('Success', 'Berhasil Mengubah Profile');
        return redirect('/profile');
    }

}