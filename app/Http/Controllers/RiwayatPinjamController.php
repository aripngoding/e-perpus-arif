<?php

namespace App\Http\Controllers;

use App\Models\Buku;
use App\Models\User;
use App\Models\Profile;
use App\Models\Peminjaman;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use RealRashid\SweetAlert\Facades\Alert;


class RiwayatPinjamController extends Controller
{
    // Menampilkan riwayat peminjaman
    public function index()
    {
        $iduser = Auth::id();
        $profile = Profile::where('users_id', $iduser)->first();

        if (Auth::user()->isAdmin) {
            $peminjam = Peminjaman::with(['user', 'buku'])->orderBy('updated_at', 'desc')->get();
        } else {
            $peminjam = Peminjaman::with(['user', 'buku'])
                ->where('users_id', $iduser)
                ->orderBy('updated_at', 'desc')
                ->get();
        }

        $pinjamanUser = Peminjaman::where('users_id', $iduser)->get();

        return view('peminjaman.tampil', [
            'profile' => $profile,
            'peminjam' => $peminjam,
            'pinjamanUser' => $pinjamanUser
        ]);
    }

    // Form tambah peminjaman
    public function create()
    {
        $iduser = Auth::id();
        $profile = Profile::where('users_id', $iduser)->first();
        $buku = Buku::where('status', 'In Stock')->get();
        $users = User::all();

        $peminjam = Auth::user()->isAdmin ? Profile::where('users_id', '>', 1)->get() : $profile;

        return view('peminjaman.tambah', [
            'profile' => $profile,
            'users' => $users,
            'buku' => $buku,
            'peminjam' => $peminjam
        ]);
    }

    // Simpan peminjaman
    public function store(Request $request)
    {
        $request->validate([
            'users_id' => 'required',
            'buku_id' => 'required'
        ], [
            'users_id.required' => 'Harap masukkan nama peminjam',
            'buku_id.required' => 'Masukkan buku yang akan dipinjam'
        ]);

        $buku = Buku::findOrFail($request->buku_id);

        // Cek status buku
        if ($buku->status !== 'In Stock') {
            Alert::warning('Gagal', 'Buku sudah dipinjam');
            return redirect()->back();
        }

        // Cek limit pinjam user
        $count = Peminjaman::where('users_id', $request->users_id)
            ->whereNull('tanggal_pengembalian')
            ->count();

        if ($count >= 3) {
            Alert::warning('Gagal', 'User telah mencapai limit peminjaman (3 buku)');
            return redirect()->back();
        }

        $data = $request->all();
        $data['tanggal_pinjam'] = Carbon::now()->toDateString();
        $data['tanggal_wajib_kembali'] = Carbon::now()->addDays(7)->toDateString();

        try {
            DB::beginTransaction();

            // Simpan peminjaman
            Peminjaman::create($data);

            // Update status buku
            $buku->status = 'dipinjam';
            $buku->save();

            DB::commit();
            Alert::success('Berhasil', 'Berhasil meminjam buku');
            return redirect('/peminjaman');
        } catch (\Throwable $th) {
            DB::rollback();
            Alert::error('Gagal', 'Terjadi kesalahan saat meminjam buku');
            return redirect()->back();
        }
    }

    // Update peminjaman (mengembalikan buku)
    public function update(Request $request, $id)
    {
        $pinjaman = Peminjaman::findOrFail($id);

        if ($pinjaman->tanggal_pengembalian !== null) {
            Alert::warning('Gagal', 'Buku sudah dikembalikan');
            return redirect()->back();
        }

        DB::beginTransaction();
        try {
            // Update tanggal pengembalian
            $pinjaman->tanggal_pengembalian = Carbon::now()->toDateString();
            $pinjaman->save();

            // Update status buku
            $buku = Buku::findOrFail($pinjaman->buku_id);
            $buku->status = 'In Stock';
            $buku->save();

            DB::commit();
            Alert::success('Berhasil', 'Buku berhasil dikembalikan');
            return redirect()->back();
        } catch (\Throwable $th) {
            DB::rollback();
            Alert::error('Gagal', 'Terjadi kesalahan saat mengembalikan buku');
            return redirect()->back();
        }
    }

    // Hapus peminjaman
    public function destroy($id)
    {
        $pinjaman = Peminjaman::findOrFail($id);

        try {
            $pinjaman->delete();
            Alert::success('Berhasil', 'Data peminjaman berhasil dihapus');
            return redirect()->back();
        } catch (\Throwable $th) {
            Alert::error('Gagal', 'Terjadi kesalahan saat menghapus data peminjaman');
            return redirect()->back();
        }
    }
}
