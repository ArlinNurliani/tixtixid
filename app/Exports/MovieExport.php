<?php

namespace App\Exports;

use App\Models\Movie;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
//proses manipulasi tanggal dan waktu
use carbon\Carbon;


class MovieExport implements FromCollection, WithHeadings, WithMapping
{
    private $key = 0;
    /**
    * @return \Illuminate\Support\Collection
    */
    //collection mengambil data

    //memunculkan data movie
    public function collection()
    {
        //menentukan data yang akan di munculkan di excel
        //semua data movie
        return Movie::orderBy('created_at', 'DESC')->get();
    }

    //menentukan th heading/kolom pada excel
    public function headings(): array
    {
        return ["No", 'Judul', 'Durasi', 'Genre', 'Sutradara', 'Usia Minimal', 'Poster',
        'Sinopsis', 'Status Aktif'];
    }

    //menentukan td
    public function map($movie): array
    {
        return [
            $this->key++ + 1, // nomor urut
            $movie->title,
            //format ("H") mengambil jam dari duraisi
            //format ("i") mengambil menit dari durasi
            Carbon::parse($movie->duration)->format("H") . ' Jam ' . Carbon::parse
            ($movie->duration)->format("i") . ' Menit',
            $movie->genre,
            $movie->director,
            $movie->age_rating . ' +',
            asset('storage/') . "/".
            $movie->poster,
            $movie->description,
            $movie->is_actived == 1 ? 'Aktif' : 'Non-Aktif',
        ];
    }
}
