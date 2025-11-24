@extends('templates.app')

@section('content')
    <div class="container my-5">
        <div class="d-flex justify-content-end">
            <a href="{{ route('staff.promos.export') }}" class="btn btn-secondary me-2">Export (.xlsx)</a>
             <a href="{{ route('staff.promos.trash')}}" class="btn btn-secondary me-2">Data Sampah</a>
            <a href="{{ route('staff.promos.create') }}" class="btn btn-success">Tambah Data</a>
        </div>

        @if (Session::get('success'))
            <div class="alert alert-success">{{ Session::get('success') }}</div>
        @endif

        <h5 class="mb-3">Data Promo</h5>
        <table class="table table-bordered" id="promosTable">
            <tr>
                <th>#</th>
                <th>Kode Promo</th>
                <th>Total Potongan</th>
                <th>Aksi</th>
            </tr>
            {{-- @foreach ($promos as $index => $item)
                <tr class="text-center">
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $item['promo_code'] }}</td>
                    <td>
                        @if ($item['type'] == 'percent')
                            <p>{{ $item['discount'] }}%</p>
                        @else
                            <p>Rp {{ number_format($item['discount'], 0, ',', '.') }}</p>
                        @endif
                    </td>
                    <td class="d-flex justify-content-center">
                        <a href="{{ route('staff.promos.edit', $item['id']) }}" class="btn btn-info mx-2">Edit</a>
                        <form action="{{ route('staff.promos.delete', $item['id']) }}" method="POST">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger">Hapus</button>
                        </form>
                    </td>
                </tr>
            @endforeach --}}
        </table>
    </div>

@endsection

@push('scripts')
    <script>
        $(function () {
            $('#promosTable').DataTable({
                processing: true,

                serverSide: true,

                ajax: "{{ route('staff.promos.datatables') }}",

                columns: [
                    {data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false},
                    {data: 'promo_code', name: 'promo_code', orderable: true, searchable: true},
                    {data: 'type', name: 'type', orderable: false, searchable: false},
                    {data: 'action', name: 'action', orderable: false, searchable: false},
                ]
            });
        });
    </script>
@endpush
