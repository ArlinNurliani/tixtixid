<?php

namespace App\Http\Controllers;

use App\Models\Schedule;
use App\Models\Cinema;
use App\Models\Movie;
use App\Models\Ticket;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\ScheduleExport;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Facades\Auth;

class ScheduleController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
        $cinemas = Cinema::all();
        $movies = Movie::all();

        // with() : memanggil detail relasi, tidak hanya angka id nya
        $schedules = Schedule::with(['cinema', 'movie'])->get();

        return view('staff.schedule.index', compact('cinemas', 'movies', 'schedules'));

    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
        $request->validate([
            'cinema_id' => 'required',
            'movie_id' => 'required',
            'price' => 'required|numeric',
            // karna hours array, yg divalidasi isi itemnya meggunakan (.*)
            // date_format: bentuk item arraynya berupa format waktu H:i
            'hours.*' => 'required|date_format:H:i',
        ],[
            'cinema_id.required' => 'Bioskop harus dipilih.',
            'movie_id.required' => 'Film harus diisi.',
            'price.required' => 'Harga harus diisi.',
            'price.numeric' => 'Harga harus berupa angka.',
            'hours.*.required' => 'Jam tayang diisi minimal 1 data.',
            'hours.*.date_format' => 'Jam tayang diisi dengan jam:menit.',
        ]);

        // cek apakah data bioskop dan film yang dpilih sudah ada, kalo ada ambil jamnya
        $hours = Schedule::where('cinema_id', $request->cinema_id)->where('movie_id',
        $request->movie_id)->value('hours');
        // value('hours') : dr schedule cuman diambil bagian hours
        // jika belum ada data bioskop dan film, hours akan NULL ubah menjadi []
        $hoursBefore = $hours ??[];
        // gabungkan hours sebelumnya dengan hours yang baru akan ditambahkan
        $mergeHours = array_merge($hoursBefore, $request->hours);
        // jika ada jam duplikat ambil salah satu
        $newHours = array_unique($mergeHours);

        // UpdateOrCreate([1])
        $createData = Schedule::updateOrCreate([
            'cinema_id' =>$request->cinema_id,
            'movie_id' =>$request->movie_id,
        ], [
            'price' => $request->price,
            // jam penggabungan sebelum
            'hours' =>$newHours
        ]);

        if($createData){
            return redirect()->route('staff.schedules.index')->with('success', 'Berhasil menambahkan data!');
        } else {
            return redirect()->back()->with('error', 'gagal! coba lagi');
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Schedule $schedule)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Schedule $schedule, $id)
    {
        $schedule = Schedule::where('id', $id)->with(['cinema', 'movie'])->first();
        return view('staff.schedule.edit', compact('schedule'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Schedule $schedule, $id)
    {
        $request->validate([
            'price' => 'required|numeric',
            'hours.*' => 'required|date_format:H:i'
        ], [
            'price.required' => 'Harga harus diisi',
            'price.numeric' => 'Harga harus diisi dengan angka',
            'hours.*.required' => 'Jam tayang harus diisi',
            'hours.*.date_format' => 'Jam tayang harus diisi'
        ]);

        $updateData = Schedule::where('id', $id)->update([
            'price' => $request->price,
            'hours' =>$request->hours
        ]);

        if($updateData) {
            return redirect()->route('staff.schedules.index')->with('success', 'Berhasil mengubah data!');
        } else {
            return redirect()->back()->with('error', 'Gagal! coba lagi');
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Schedule $schedule, $id)
    {
        Schedule::where('id', $id)->delete();
        return redirect()->route('staff.schedules.index')->with('success', 'Berhasil menghapus data!');

    }

    public function trash()
    {
        // onlyTrashed() -> filter data yang sudah dihapus, delete_at bukan NULL
        $scheduleTrash = Schedule::with(['cinema', 'movie'])->onlyTrashed()->get();
        return view('staff.schedule.trash', compact('scheduleTrash'));
    }

    public function restore($id)
    {
        $schedule = Schedule::onlyTrashed()->find($id);
        // restore() -> mengembalikan data yang sudah dihapua (menghapus nilai tanggal p)
        $schedule->restore();
        return redirect()->route('staff.schedules.index')->with('success', 'Berhasil mengembalikan data!');
    }

    public function deletePermanent($id)
    {
        $schedule = Schedule::onlyTrashed()->find($id);
        // forceDelete() -> menghapus data secara permanen, data hilang bahk
        $schedule->forceDelete();
        return redirect()->back()->with('success', 'Berhasil menghapus seutuhnya!');
    }

    public function export() {
        //nama file yang akan di download
        //ekstensi antara xlsx/csv
        $fileName = "data.schedule.xlsx";
        //proses download
        return Excel::download(new ScheduleExport, $fileName);
    }

    public function datatables ()
    {
        $schedules = Schedule::with(['cinema', 'movie'])->select('schedules.*');
        // DataTable::of($schdules) -> mengambil data dari query model movie, keseluruhan field
        return DataTables::of($schedules)
        // addIndexColumn -> mengambil index data, mulai dari 1
        ->addIndexColumn()
        // addColumn -> untuk menambahkan column yang bukan bagian dari field promos, biasanya digunakan untuk button atau field yang nilainya akan diolah/manipulasi
        // ->addColumn('cinema_name', function ($schedule) {
        //     return $schedule->cinema->name ?? '-';
        // })

        // ->addColumn('movie_title', function ($schedule) {
        //     return $schedule->movie->title ?? '-';
        // })

        ->addColumn('hours', function ($schedule) {
            $content = '<ul>';
            foreach ($schedule->hours as $hours) {
                $content .= '<li>' . $hours. '</li>';
            }
                $content .= '<ul>';
                return $content;
        })

        ->addColumn('price', function ($schedule) {
            return '<td> Rp. '. number_format($schedule['price'], 0, ',', '.'). '</td>';
        })

        ->addColumn('action', function ($schedule) {
            $btnEdit = '<a href="' . route('staff.schedules.edit', $schedule->id) . '"
            class="btn btn-primary me-2">Edit</a>';

            $btnDelete = '
            <form class="me-2" action="' . route('staff.schedules.delete', $schedule->id) .'"
            method="post">
            '. @csrf_field() . method_field('DELETE') .'
                <button type="submit" class="btn btn-warning">Hapus</button>
            </form>';
            return '<div class="d-flex justify-content-center align-items-center align-items-center
            gap-2">'. $btnEdit . $btnDelete. '</div>';
        })

        //rawColumns -> mendaftarkan column yang baru dibuat pada addColumn
        ->rawColumns(['cinema_id','movie_id', 'price', 'hours', 'action'])
        ->make(true);

    }

    public function showSeats($scheduleId, $hourId)
    {
        $schedule = Schedule::where('id', $scheduleId)->with('cinema')->first();
        // kenapa pake kurung kotak nya 2 kali? kurung kotak ['hours'] untuk menampilkan jam yanng banyak, sedangkan [$hourId] untuk menampilkan jam berdasarkan id yang dipilih
        $hour = $schedule['hours'][$hourId];
        // ambil data kursi dengan kriteria
        // 1. udah dibayar (Ada paid_date di ticket payment)
        // 2. tiket dibeli di tanggal dan jam yang sesuai di klik
        $seat = Ticket::where('schedule_id', $scheduleId)->whereHas('ticketPayment',
        function($q) {
            // ambil tanggal sekarang
            $date = now()->format('Y-m-d');
            // whereDate : mencari berdasarkan tanggal
            $q->whereDate('paid_date', $date);
        })->whereTime('hour', $hour)->pluck('rows_of_seats');
        // pluck() : mengambil data hanya satu column
        // mengganti array dua dimensi menjadi satu dimensi
        $seatsFormat = array_merge(...$seat);
        // ... : spread operator, mengeluarkan isi array, array_merge() menggabungkan isi array, jadi mengeluarkan dari dimensi kedua, digabungkan ke dimensi pertama
        // dd($seatsFormat);
        return view('schedule.show-seats', compact('schedule', 'hour', 'seatsFormat'));
    }
}
