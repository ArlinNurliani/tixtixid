<?php

namespace App\Http\Controllers;

use App\Models\Cinema;
use App\Models\Schedule;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\CinemaExport;
use Yajra\DataTables\Facades\DataTables;

class CinemaController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //Model::all() ambil semua data di model
        $cinemas = Cinema::all();
        // compact() -> mengirim data ke blade, nama compact harus sama dengan nama variabel
        return view('admin.cinema.index', compact('cinemas'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.cinema.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required',
            'location' => 'required|min:10',
        ],[
            'name.required' => 'Nama bioskop harus diisi.',
            'location.required' => 'Lokasi harus diisi.',
            'location.min' => 'Lokasi minimal 10 karakter.',
        ]);

        $createData = Cinema::create([
            'name' => $request->name,
            'location' => $request->location,
        ]);

        if($createData){
            return redirect()->route('admin.cinemas.index')->with('success', 'Berhasil membuat data baru!');
        } else {
            return redirect()->back()->with('error', 'Gagal silahkan coba lagi');
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Cinema $cinema)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        //edit($id) => $id dari {$id} di route edit
        // cinema = Cinema::find($id) -> mencari data berdasarkan id
        $cinema = Cinema::find($id);
        // dd($cinema->toArray());
        // kalo gaada toArray nanti keluar semua data kalo pake cuma keluar atributnya aja
        return view('admin.cinema.edit', compact('cinema'));

    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        //(request $request), $id : Request $request (ambil data form), $id (ambil data berdasarkan id)dari route
        $request->validate([
            'name' => 'required',
            'location' => 'required|min:10',
        ],[
            'name.required' => 'Nama bioskop harus diisi.',
            'location.required' => 'Lokasi harus diisi.',
            'location.min' => 'Lokasi Bioskop harus diisi minimal 10 karakter.',
        ]);
        // where('id', $id) -> sebelum di upa=date harus dicari dulu datanya berdasarkan id, untuk memcarinya salah satunya menggunakan where
        $updateData = Cinema::where('id', $id)->update([
            'name' => $request->name,
            'location' => $request->location,
        ]);
        if($updateData){
            return redirect()->route('admin.cinemas.index')->with('success', 'Berhasil mengubah data!');
        } else {
            return redirect()->back()->with('error', 'Gagal silahkan coba lagi');
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $schedules = Schedule::where('cinema_id', $id)->count();
        if($schedules) {
            return redirect()->route('admin.cinemas.index')->with('error', 'Tidak dapat menghapus data bioskop! Data tertaut dengan jadwal tayang');
        }
        Cinema::where('id', $id)->delete();
        return redirect()->route('admin.cinemas.index')->with('success', 'Berhasil menghapus data!');
    }

    public function trash()
    {
        $cinemaTrash = Cinema::onlyTrashed()->get();

        return view('admin.cinema.trash', compact('cinemaTrash'));
    }

    public function restore($id)
    {
        $cinema = Cinema::onlyTrashed()->find($id);
        // restore() -> mengembalikan data yang sudah dihapus (menghapus nilai tanggal p)
        $cinema->restore();
        return redirect()->route('admin.cinemas.index')->with('success', 'Berhasil mengembalikan data!');
    }

    public function deletePermanent($id)
    {
        $cinema = Cinema::onlyTrashed()->find($id);
        // forceDelete() -> menghapus data secara permanen, data hilang bahkan

        Schedule::where('cinema_id', $id)->delete();
        $cinema->forceDelete();
        return redirect()->back()->with('success', 'Berhasil menghapus seutuhnya!');
    }

    public function export() {
        //nama file yang akan di download
        //ekstensi antara xlsx/csv
        $fileName = "data.bioskop.xlsx";
        //proses download
        return Excel::download(new CinemaExport, $fileName);
    }

    public function datatables ()
    {
        $cinemas = Cinema::query();
        // DataTable::of($cinemas) -> mengambil data dari query model movie, keseluruhan field
        return DataTables::of($cinemas)
        // addIndexColumn -> mengambil index data, mulai dari 1
        ->addIndexColumn()
        // addColumn -> untuk menambahkan column yang bukan bagian dari field cine$cinemas, biasanya digunakan untuk button atau field yang nilainya akan diolah/manipulasi
        ->addColumn('action', function ($cinema){
            $btnEdit = '<a href="' . route('admin.cinemas.edit', $cinema->id) . '"
            class="btn btn-primary me-2">Edit</a>';

            $btnDelete = '
            <form class="me-2" action="' . route('admin.cinemas.delete', $cinema->id) .'"
            method="post">
            '. @csrf_field().' '. method_field('DELETE') . '
                <button type="submit" class="btn btn-warning">Hapus</button>
            </form>';

            return '<div class="d-flex justify-content-center align-items-center align-items-center
            gap-2">' . $btnEdit. $btnDelete. '</div>';
        })

        // rawColumns -> mendaftarkan column yang baru dibuat pada addColumn
        ->rawColumns(['name', 'location', 'action'])
        ->make(true);

    }

    public function cinemaList() {
        $cinemas = Cinema::all();
        return view('schedule.cinemas', compact('cinemas'));
    }

    // whereHas mau ngambil data yang punya relasi
    // whereHas('nameRelasi', function($q) {..} : argumen 1 (nama relasi) wajib, argumen 2 (function untuk filter pada relasi) optional)
    // whereHas('namerelasi')->Movie::whereHas('schedules') mengambil data film yang hanya memiliki relasi (memiliki data) schedules
    // whereHas ('namarelasi', function($q) {..})->Schedule::whereHas('movie', function($q) {$q->where('actived', 1)}) mengambil data schedule hanya yang memiliki relasi (memiliki data) movie dan nilai actived pada movienya 1
    public function cinemaSchedules($cinema_id){
        $schedules =  Schedule::where('cinema_id', $cinema_id)->with('movie')
        ->whereHas('movie', function($q){
            $q->where('actived', 1);
        })->get();
        return view('schedule.cinema-schedules', compact('schedules'));
    }



}
