<?php

namespace App\Http\Controllers;

use App\Models\Movie;
use App\Models\Schedule;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\MovieExport;
use Yajra\DataTables\Facades\DataTables;

class MovieController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $movies = Movie::all();
        return view('admin.movie.index', compact('movies'));
    }

    public function chart()
    {
        $filmActive = Movie::where('actived', 1)->count(); //yang diperlukan hanya jumlah, count()
        $filmNonActive = Movie::where('actived', 0)->count();
        $data = [$filmActive, $filmNonActive];
        return response()->json([
            'data' => $data
        ]); 
    }

    public function home()
    {
        //where('field', 'operator', 'value') : mencari data
        //operator : = / < / > / <= /  >= / !=
        //orderBy('field', 'asc/desc') : mengurutkan data
        //ASC : a-z, 0-9, terlama-terbaru, DESC : z-a, 9-0, terbaru-terlama
        //get() : ambil data dengan filter
        //limit(angka) : mengambil hanya beberapa data
        $movies = Movie::where('actived', 1)->orderBy('created_at', 'DESC')->limit(3)->get();
        return view('home', compact('movies'));
    }

    public function homeMovies(Request $request)
    {
        // ambil request dari input search
        $nameMovie = $request->search_movie;
        // cek jika input name="search_movie" tidak kosong
        // kenapa harus menggunakan if? untuk pengecekan, if itu jika kita mencari dia bakal
        // memunculkan title yg dicari jika tidak kosong
        // LIKE adalah operator sql nya, pasangan nya %
        // kenapa % digabungkan nya menggunakan tanda "." bukan koma, karena ingin menggabungkan
        // where merupakan eloquent
        if($nameMovie != "")
        {
            // LIKE : mencari data yang mengandung teks tertentu
            // % didepan : mencari kata belakang,
            // % dibelakang : mencari data di depan, % depan belakang :mencari di tengah belakang
            $movies = Movie::where('title', 'LIKE', '%'.$nameMovie.'%')->where('actived', 1)->orderBy('created_at', 'DESC')->get();
        } else {
            $movies = Movie::where('actived', 1)->orderBy('created_at', 'DESC')->get();
        }

        $movies = Movie::where('actived', 1)->orderBy('created_at', 'DESC')->get();
        return view('movies', compact('movies'));
    }

    public function movieSchedule($movie_id, Request $request)
    {
        $sortPrice= $request->sort_price;

        if ($sortPrice) {
             $movie=Movie::where('id', $movie_id)->with(['schedules' =>function($q)
             use($sortPrice) {
                // karena mau mengurutkan price, price di schedules. schedules itu ada di rekasi jd gunakan fungsi anonim
                // $q: query eloquent, mewakilkan model relasi (model schedule)
                $q->orderBy('price', $sortPrice);
             }, 'schedules.cinema'])->first();
        }else {
            $movie=Movie::where('id', $movie_id)->with(['schedules', 'schedules.cinema'])->first();
        }

        $sortAlfabet = $request->sort_alfabet;
        if ($sortAlfabet == 'ASC') {
            // sort_alfabet akan mengurutkan dari nama yang ada di cinema. Pada $movie cinema ada di relasi 'schedules.cinema'
            // posisi cinema sebagai relasi kedua. gunakan collection $movie untuk melakukan filter di relasi kedua
            $movie->schedules = $movie->schedules->sortBy(function($schedules) {
                return $schedules->cinema->name;

            })-> values();
        } elseif ($sortAlfabet == 'DESC') {
            $movie->schedules = $movie->schedules->sortByDesc(function($schedules) {
                return $schedules       ->cinema->name;

            })-> values();
        }
        // ambil data movie bersama schedule dan cinema
        // karena cinema adanya relasi dengan schedule bukan movie jadi gunakan schedules.cinema
        // schedules = mengambil relasi schedules
        // schedules.cinema = ambil relasi cinema dari schedules
        // first() : karena mau ambil 1 film
        return view('schedule.detail', compact('movie'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.movie.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //dd($request->all());
        $request->validate([
            'title' => 'required',
            'duration' => 'required',
            'genre' => 'required',
            'director' => 'required',
            'age_rating' => 'required',
            //mimes : memastikan ekstensi (jenis file) yang di upload
            'poster' => 'required|mimes:jpg,jpeg,png,svg,webp',
            'description' => 'required|min:10',
        ], [
             'title.required' => 'Judul harus diisi',
            'duration.required' => 'Durasi harus diisi',
            'genre.required' => 'Genre harus diisi',
            'director.required' => 'Sutradara harus diisi',
            'age_rating.required' => 'Usia Minimal harus diisi',
            'poster.mimes' => 'Poster harus berupa file gambar (jpg, jpeg, png, svg, webp)',
            'description.required' => 'Sinopsis harus diisi',
            'description.required' => 'Sinopsis harus diisi minimal 10 karakter',
        ]);

        //ambil file dari input : $request->file('nama_file)
        $poster = $request->file('poster');
        //buat nama baru untuk file
        //format file baru yang diharapkan : <acak>-poster.jpg
        //getClientOriginalExtension() : mengambil ekstensi file yang di upload
        $namaFile = Str::random(10). "-poster." . $poster->getClientOriginalExtension();
        //simpan file folder storage : storeAs ("namasubfolder", "namafile", "visibility")
        $path = $poster->storeAs("poster", $namaFile, "public");
        $createData = Movie::create([
            'title' => $request->title,
            'duration' => $request->duration,
            'genre' => $request->genre,
            'director' => $request->director,
            'age_rating' => $request->age_rating,
            // poster diisi dengan hasil storeAs, hasil penyimpanan file di storage sebelumnya
            'poster' => $path,
            'description' => $request->description,
            'actived' =>   1,
        ]);

        if ($createData) {
            return redirect()->route('admin.movies.index')->with('success', 'Berhasil, menambah data!');
        } else {
            return redirect()->back()->with('error', 'Gagal, silahkan login lagi!');
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Movie $movie)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Movie $movie, $id)
    {
        $movie = Movie::find($id);
        return view('admin.movie.edit', compact('movie'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Movie $movie, $id)
    {
        $request->validate([
            'title' => 'required',
            'duration' => 'required',
            'genre' => 'required',
            'director' => 'required',
            'age_rating' => 'required',
            //mimes : memastikan ekstensi (jenis file) yang di upload
            'poster' => 'mimes:jpg,jpeg,png,svg,webp',
            'description' => 'required|min:10',
        ], [
            'title.required' => 'Judul harus diisi',
            'duration.required' => 'Durasi harus diisi',
            'genre.required' => 'Genre harus diisi',
            'director.required' => 'Sutradara harus diisi',
            'age_rating.required' => 'Usia Minimal harus diisi',
            'poster.mimes' => 'Poster harus berupa file gambar (jpg, jpeg, png, svg, webp)',
            'description.required' => 'Sinopsis harus diisi',
            'description.required' => 'Sinopsis harus diisi minimal 10 karakter',
        ]);

        //ambil data sebelumnya
        $movie = Movie::find($id);

        //jika input file poster diisi
        if ($request->hasFile('poster')) {
            $filePath = storage_path('app/public/' . $movie->poster);
            //jika file ada di storage path tersebut
            if (file_exists($filePath)) {
                //hapus file lama
                unlink($filePath);
            }
            $file = $request->file('poster');
            //buat nama baru untuk file
            $fileName = 'poster-' . Str::random(10) . '.' .
            $file->getClientOriginalExtension();
            $path = $file->storeAs('poster', $fileName, 'public');
        }

        $updateData = Movie::where('id', $id)->update([
            'title' => $request->title,
            'duration' => $request->duration,
            'genre' => $request->genre,
            'director' => $request->director,
            'age_rating' => $request->age_rating,
            //jika user mengupload file, maka gunakan nama file yang baru
            //jika tidak maka gunakan nama file yang lama
            'poster' => $request->hasFile('poster') ? $path : $movie->poster,
            'description' => $request->description,
            'actived' => 1,
        ]);

        if ($updateData) {
            return redirect()->route('admin.movies.index')->with('Success', 'Berhasil update data!');
        } else {
            return redirect()->back()->with('error', 'Gagal, silahkan coba lagi!');
        }
    }

    /**
     * Remove the specified resource from storage.
     */

    public function destroy($id) {
        $schedules = Schedule::where('movie_id', $id)->count();
        if($schedules) {
            return redirect()->route('admin.movies.index')->with('error', 'Tidak dapat menghapus data bioskop! Data tertaut dengan jadwal tayang');
        }

        $movie = Movie::find($id);
        $filePath = storage_path('app/public/' . $movie->poster);
        if (file_exists($filePath)) {
            unlink($filePath);
        }
        $deleteData = Movie::where('id', $id)->delete();
        if ($deleteData) {
            return redirect()->route('admin.movies.index')->with('success', 'Berhasil hapus data!');
        } else {
            return redirect()->back()->with('error', 'Gagal, silahkan coba lagi!');
        }
    }

    public function trash()
    {
        $movieTrash = Movie::onlyTrashed()->get();

        return view('admin.movie.trash', compact('movieTrash'));
    }

    public function restore($id)
    {
        $movie = Movie::onlyTrashed()->find($id);
        // restore() -> mengembalikan data yang sudah dihapua (menghapus nilai tanggal p)
        $movie->restore();
        return redirect()->route('admin.movies.index')->with('success', 'Berhasil mengembalikan data!');
    }

    public function deletePermanent($id)
    {
        $movie = Movie::onlyTrashed()->find($id);
        // forceDelete() -> menghapus data secara permanen, data hilang bahk
        $movie->forceDelete();
        return redirect()->back()->with('success', 'Berhasil menghapus seutuhnya!');
    }

    public function nonAktif($id) {
        $movie = Movie::findOrFail($id);

        $movie->actived = 0;
        $movie->save();
        return redirect()->route('admin.movies.index')->with('success', 'Film dinonaktifkan');

    }

    public function export() {
        //nama file yang akan di download
        //ekstensi antara xlsx/csv
        $fileName = "data.film.xlsx";
        //proses download
        return Excel::download(new MovieExport, $fileName);
    }

    public function datatables ()
    {
        $movies = Movie::query();
        // DataTable::of($movies) -> mengambil data dari query model movie, keseluruhan field
        return DataTables::of($movies)
        // addIndexColumn -> mengambil index data, mulai dari 1
        ->addIndexColumn()
        // addColumn -> untuk menambahkan column yang bukan bagian dari field movies, biasanya digunakan untuk button atau field yang nilainya akan diolah/manipulasi
        ->addColumn('poster_img', function ($movie){
            $url = asset('storage/'. $movie->poster);
            return '<img src="'.$url.'"width="70">';
        })
        ->addColumn('actived_badge', function ($movie) {
            if ($movie->actived) {
                return  '<span class="badge badge-success">Aktif</span>';
            } else {
                return '<span class="badge badge-danger">Non-Aktif</span>';
            }
        })
        ->addColumn('action', function ($movie){
            $btnDetail = '<button type="button" class="btn btn-secondary"
            onclick=\'showModal('. json_encode($movie) .')\'>Detail</button>';

            $btnEdit = '<a href="' . route('admin.movies.edit', $movie->id) . '"
            class="btn btn-primary me-2">Edit</a>';

            $btnDelete = '
            <form class="me-2" action="' . route('admin.movies.delete', $movie->id) .'"
            method="post">
            '. @csrf_field().' '. method_field('DELETE') . '
                <button type="submit" class="btn btn-warning">Hapus</button>
            </form>';

            $btnNonAktif = '';
            if($movie->actived) {
                $btnNonAktif = '
                <form action = "' . route('admin.movies.nonaktif', $movie->id) . '"
                method="POST" class="me-2">
                '. @csrf_field().' '. method_field('PATCH') . '
                <button type="submit" class="btn btn-warning">Non-Aktif</button>
                </form>';
            }
            return '<div class="d-flex justify-content-center align-items-center align-items-center
            gap-2">' . $btnDetail . $btnEdit . $btnNonAktif . $btnDelete. '</div>';
        })

        // rawColumns -> mendaftarkan column yang baru dibuat pada addColumn
        ->rawColumns(['poster_img', 'actived_badge', 'action'])
        ->make(true);

    }

}

