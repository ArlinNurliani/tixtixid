@extends('templates.app')
@section('content')
    <div class="container my-5">
        <div class="d-flex justify-content-end">
           <a href="{{ route('admin.movies.index')}}" class="btn btn-secondary">Kembali</a>
        </div>
        <h3 class="my-3">Data Sampah Bioskop</h3>
        @if (Session::get('success'))
            <div class="alert alert-success">{{ Session::get('success') }}</div>
        @endif
        <table class="table table-bordered">
            <tr>
                <th>#</th>
                <th>Poster</th>
                <th>Judul Film</th>
                <th>Status Aktif</th>
                <th>Aksi</th>
            </tr>
            @foreach ($movieTrash as $key => $movie)
                <tr>
                    <td>{{ $key+1}}</td>
                    <td>{{ $movie['poster'] ?? '.'}}</td>
                    <td>{{ $movie['title'] ?? '.'}}</td>
                    <td>
                         @if ($movie['actived'] == 1)
                            <span class="badge badge-success">Aktif</span>
                        @else
                            <span class="badge badge-danger">Non-Aktif</span>
                        @endif
                    </td>
                    <td class="d-flex">
                        <form action="{{ route('admin.movies.restore', $movie->id)}}" method="POST">
                            @csrf
                            @method('PATCH')
                        <button class="btn btn-success ms-2">Kembalikan</button>
                        </form>
                        <form action="{{ route('admin.movies.delete-permanent', $movie->id)}}" method="POST">
                            @csrf
                            @method('DELETE')
                        <button class="btn btn-danger ms-2">Hapus</button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </table>

    </div>
@endsection
