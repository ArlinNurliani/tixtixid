<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\UserExport;
use Yajra\DataTables\Facades\DataTables;

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     */
        public function index()
    {
        $user = User::all();
        return view('admin.user.index', compact('user'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.user.create');
    }


    public function register(Request $request)
    // Request $request mengambil, memvalidasi, dan memanipulasi semua data dari http yang masuk
    // [ ATRIBUT ]
    {
        $request->validate([
            'first_name' => 'required|min:3', //required : harus diisi
            'last_name' => 'required|min:3',
            'email' => 'required|email:dns',
            'password' => 'required|min:8',
        ],[
            'first_name.required' => 'First name wajib diisi',
            'first_name.min' => 'First name minimal 3 karakter',
            'last_name.required' => 'Last name wajib diisi',
            'last_name.min' => 'Last name minimal 3 karakter',
            'email.required' => 'Email wajib diisi',
            'email.email' => 'Email tidak valid',
            'password.required' => 'Password wajib diisi',
            'password.min' => 'Password minimal 8 karakter',
        ]);

        //User:: (sumber berasal dari model)
        // (())elokuen model
        // setelah $request : mengambil dari name input

        $createData = User::create([
            'name' => $request->first_name. '' .$request->last_name,
            'email' => $request->email,
            'password' => Hash::make($request->password), //Hash-> untuk mengacak password yang sudah terkirim
            'role' => 'user'
        ]);

        // with : untuk mengirim notifikasi
        // agar notif bisa muncul diambil dari usercontroller if section success / failed
        if ($createData){
            return redirect()->route('login')->with('success', 'Berhasil membuat akun, silahkan login!');
        } else {
            return redirect()->route('signup')->with('error', 'Gagal memproses data, silahkan coba lagi!');
        }
    }

    public function authentication(Request $request)
    {
        $request->validate([
            'email' => 'required',
            'password' => 'required',
        ],[
            'email.required' => 'Email wajib diisi',
            'password.required' => 'Password wajib diisi',
        ]);

        //data yang digunakan untuk verifikasi login
        $data = $request->only('email', 'password');

        if (Auth::attempt($data)) {
            if(Auth::user()->role == 'admin'){
                return redirect()->route('admin.dashboard')->with('success', 'datang Admin!');
            } elseif (Auth::user()->role == 'staff') {
                return redirect()->route('staff.dashboard')->with('success', 'Selamat datang Staff!');
            }else {
                return redirect()->route('home')->with('success', 'Selamat datang!');
            }
        } else {
            return redirect()->back()->with('error', 'Email atau password salah, silahkan coba lagi!');
        }
    }

    public function logout()
    {
        Auth::logout();
        return redirect()->route('home')->with('logoutSuccess', 'Anda telah logout!');
    }



    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
                'name' => 'required|min:3',
                'email' => 'required|email|unique:users,email',
                'password' => 'required|min:10',
            ]);

            User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => 'staff',
            ]);

            return redirect()->route('admin.users.index')->with('success', 'User berhasil dibuat!');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {

    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $user = User::find($id);
        return view('admin.user.edit', compact('user'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $request->validate([
            'name' => 'required|min:3',
            'email' => 'required|email|unique:users,email,' . $id,
            'password' => 'nullable|min:10',
        ], [
            'name.required' => 'Nama Lengkap Harus diisi',
            'name.min' => 'Nama Lengkap harus minimal 3 karakter',
            'email.required' => 'Email harus diisi',
            'email.email' => 'Email harus valid',
            'password.min' => 'Password harus minimal 10 karakter',
        ]);

        $user = User::find($id);
        if (!$user) {
            return redirect()->back()->with('failed', 'User tidak ditemukan');
        }

        $user->name = $request->name;
        $user->email = $request->email;

        if ($request->filled('password')) {
            $user->password = Hash::make($request->password);
        }

        $user->role = 'staff'; // bisa diganti jika ingin dinamis
        $user->save();

        return redirect()->route('admin.users.index')->with('success', 'Berhasil mengubah data Admin & Staff!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $deleteData = User::where('id', $id)->delete();
        if ($deleteData) {
            return redirect()->route('admin.users.index')->with('success', 'Berhasil menghapus data Admin & Staff!');
        } else {
            return redirect()->back()->with('failed', 'Gagal menghapus data Admin & Staff!');
        }
    }

    public function trash()
    {
        $userTrash = User::onlyTrashed()->get();

        return view('admin.user.trash', compact('userTrash'));
    }


    public function restore($id)
    {
        $user = User::onlyTrashed()->find($id);
        // restore() -> mengembalikan data yang sudah dihapua (menghapus nilai tanggal p)
        $user->restore();
        return redirect()->route('admin.users.index')->with('success', 'Berhasil mengembalikan data!');
    }

    public function deletePermanent($id)
    {
        $user = User::onlyTrashed()->find($id);
        // forceDelete() -> menghapus data secara permanen, data hilang bahk
        $user->forceDelete();
        return redirect()->back()->with('success', 'Berhasil menghapus seutuhnya!');
    }

    public function export() {
        //nama file yang akan di download
        //ekstensi antara xlsx/csv
        $fileName = "data.pengguna.xlsx";
        //proses download
        return Excel::download(new UserExport, $fileName);
    }

     public function datatables ()
    {
        $users = User::query();
        // DataTable::of($movies) -> mengambil data dari query model movie, keseluruhan field
        return DataTables::of($users)
        // addIndexColumn -> mengambil index data, mulai dari 1
        ->addIndexColumn()
        // addColumn -> untuk menambahkan column yang bukan bagian dari field movies, biasanya digunakan untuk button atau field yang nilainya akan diolah/manipulasi
        ->addColumn('email', function ($user){
            return  '<span class="badge badge-secondary">' . ($user->email) . '</span>';
        })

        ->addColumn('role', function ($user) {
            if ($user->role == 'admin') {
                return  '<span class="badge badge-success">Admin</span>';
            } elseif ($user->role == 'staff'){
                return '<span class="badge badge-primary">Staff</span>';
            } else {
                return '<span class="badge badge-warning">User</span>';
            }
        })

        ->addColumn('action', function ($user){
            $btnEdit = '<a href="' . route('admin.users.edit', $user->id) . '"
            class="btn btn-primary me-2">Edit</a>';

            $btnDelete = '
            <form class="me-2" action="' . route('admin.users.delete', $user->id) .'"
            method="post">
            '. @csrf_field().' '. method_field('DELETE') . '
                <button type="submit" class="btn btn-warning">Hapus</button>
            </form>';

            return '<div class="d-flex justify-content-center align-items-center align-items-center
            gap-2">' . $btnEdit . $btnDelete. '</div>';
        })

        // rawColumns -> mendaftarkan column yang baru dibuat pada addColumn
        ->rawColumns(['name', 'email', 'role', 'action'])
        ->make(true);

    }
}
