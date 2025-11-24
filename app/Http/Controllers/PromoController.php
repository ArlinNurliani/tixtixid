<?php

namespace App\Http\Controllers;

use App\Models\Promo;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\PromoExport;
use Yajra\DataTables\Facades\DataTables;


class PromoController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $promos = Promo::all();
        return view('staff.promo.index', compact('promos'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('staff.promo.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'promo_code' => 'required|string|max:255',
            'discount' => 'required',  // Bisa kamu sesuaikan sesuai tipe data, misal numeric, dll
            'type' => 'required|in:percent,rupiah', // contoh pilihan diskon antara persen dan rupiah
        ],[
            'promo_code.required' => 'Nama promo harus diisi.',
            'discount.required' => 'Jumlah Potongan harus diisi.',
            'type.required' => 'Tipe diskon harus dipilih.',
            'type.in' => 'Tipe diskon harus berupa % atau rupiah.',
        ]);

        $createData = Promo::create([
            'promo_code' => $request->promo_code,
            'discount' => $request->discount,
            'type' => $request->type,
            'actived' => 1, // atau false sesuai kebutuhan
        ]);

        if ($createData) {
            return redirect()->route('staff.promos.index')->with('success', 'Berhasil membuat promo baru!');
        } else {
            return redirect()->back()->with('error', 'Gagal membuat promo, silahkan coba lagi.');
        }
    }


    /**
     * Display the specified resource.
     */
    public function show(Promo $promo)
    {

    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        $promo = Promo::find($id);

        return view('staff.promo.edit', compact('promo'));

    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'promo_code' => 'required|string|max:255',
            'discount' => 'required',
            'type' => 'required|in:percent,rupiah',
        ],[
            'promo_code.required' => 'Nama promo harus diisi.',
            'discount.required' => 'Jumlah Potongan harus diisi.',
            'type.required' => 'Tipe diskon harus dipilih.',
            'type.in' => 'Tipe diskon harus berupa % atau rupiah.',
        ]);

        $updateData = Promo::where('id', $id)->update([
            'promo_code' => $request->promo_code,
            'discount' => $request->discount,
            'type' => $request->type,
            'actived' => 1,
        ]);

        if ($updateData) {
            return redirect()->route('staff.promos.index')->with('success', 'Berhasil mengubah data promo!');
        } else {
            return redirect()->back()->with('error', 'Gagal mengubah data, silahkan coba lagi.');
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        Promo::where('id', $id)->delete();
        return redirect()->route('staff.promos.index')->with('success', 'Berhasil menghapus data!');
    }

    public function trash()
    {
        $promoTrash = Promo::onlyTrashed()->get();

        return view('staff.promo.trash', compact('promoTrash'));
    }


    public function restore($id)
    {
        $promo = Promo::onlyTrashed()->find($id);
        // restore() -> mengembalikan data yang sudah dihapua (menghapus nilai tanggal p)
        $promo->restore();
        return redirect()->route('staff.promos.index')->with('success', 'Berhasil mengembalikan data!');
    }

    public function deletePermanent($id)
    {
        $promo = Promo::onlyTrashed()->find($id);
        // forceDelete() -> menghapus data secara permanen, data hilang bahk
        $promo->forceDelete();
        return redirect()->back()->with('success', 'Berhasil menghapus seutuhnya!');
    }

    public function export() {
        //nama file yang akan di download
        //ekstensi antara xlsx/csv
        $fileName = "data.promo.xlsx";
        //proses download
        return Excel::download(new PromoExport, $fileName);
    }

    public function datatables ()
    {
        $promos = Promo::query();
        // DataTable::of($movies) -> mengambil data dari query model movie, keseluruhan field
        return DataTables::of($promos)
        // addIndexColumn -> mengambil index data, mulai dari 1
        ->addIndexColumn()
        // addColumn -> untuk menambahkan column yang bukan bagian dari field movies, biasanya digunakan untuk button atau field yang nilainya akan diolah/manipulasi
        ->addColumn('promo_code', function ($promo){
            return  '<span class="badge badge-secondary">' . $promo->promo_code . '</span>';
        })

        ->addColumn('type', function ($promo) {
            if ($promo->type == 'percent') {
                return  '<span class="badge badge-success">' . $promo->discount . '%</span>';
            } else {
                return '<span class="badge badge-primary">Rp'. number_format($promo->discount, 0, ',', '.') . '</span>';
            }

        })

        ->addColumn('action', function ($promo){
            $btnEdit = '<a href="' . route('staff.promos.edit', $promo->id) . '"
            class="btn btn-primary me-2">Edit</a>';

            $btnDelete = '
            <form class="me-2" action="' . route('staff.promos.delete', $promo->id) .'"
            method="post">
            '. @csrf_field() . method_field('DELETE') . '
                <button type="submit" class="btn btn-warning">Hapus</button>
            </form>';

            return '<div class="d-flex justify-content-center align-items-center align-items-center
            gap-2">' . $btnEdit . $btnDelete. '</div>';
        })

        // rawColumns -> mendaftarkan column yang baru dibuat pada addColumn
        ->rawColumns(['promo_code', 'type', 'action'])
        ->make(true);

    }
}
