<?php

namespace App\Exports;

use App\Models\User;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use carbon\Carbon;

class UserExport implements FromCollection, WithHeadings, WithMapping
{
    private $key = 0;
    /**
    * @return \Illuminate\Support\Collection
    */
    public function collection()
    {
        return User::whereIn('role', ['admin', 'staff'])->get();
    }

    public function headings(): array
    {
        return ["No", 'Nama', 'Email', 'Role',
        'Tanggal Bergabung'];
    }

    public function map($user): array
    {
        return [
            $this->key++ +1,
            $user->name,
            $user->email,
            $user->role,
            Carbon::parse($user->datetime)->format('d-m-Y')
        ];
    }
}
