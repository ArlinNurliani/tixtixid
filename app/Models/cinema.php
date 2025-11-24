<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\softDeletes;

class cinema extends Model
{
    //mendaftarkan softdeletes
    use softDeletes;

    //mendaftarkan column yang akan diisi oleh pengguna (column migration selain id dan timstamps)
    protected $fillable = ['name', 'location'];

    //karena cinema pegang posisi pertama (one to many: cinema dan schedules mendaftarkan jenis relasinya nya
    //nama relasi tunggal/jamak tergantung jenis nya. schedules(many) jamak

    public function schedules() {
        //one to one : hasOne
        //one to many : hasMany
        return $this->hasMany(Schedule::class);
    }
}
