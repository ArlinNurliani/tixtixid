<?php

namespace App\Exports;

use App\Models\Schedule;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class ScheduleExport implements FromCollection, WithHeadings, WithMapping
{
    private $key = 0;

    public function collection()
    {
        return Schedule::orderBy('created_at', 'DESC')->get();
    }

    public function headings(): array
    {
        return ["No", "Nama Bioskop", "Judul Film", "Harga", "Jadwal Tayang"];
    }

    public function map($schedule): array
    {
        $movie = $schedule->movie;
        $cinema = $schedule->cinema;

        return [
            ++$this->key,
            $cinema->name,
            $movie->title,
            'Rp. ' . number_format($schedule->price, 0, ',', '.'),
            $schedule->hours
        ];
    }
}
