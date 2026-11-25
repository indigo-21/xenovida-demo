<x-app-layout>
    <x-slot name="header">
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0">Profilees</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item">
                                <a href="{{ route('dashboard') }}">Dashboard</a>
                            </li>
                            <li class="breadcrumb-item active">Profilees</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
    </x-slot>

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-user-injured mr-1"></i> List of Profilees
                    </h3>
                    <div class="card-tools">
                        <a href="{{ route('profilee.create') }}" class="btn btn-primary btn-sm">
                            <i class="fas fa-plus mr-1"></i> Add Profilee
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <table id="profileeTbl" class="table table-bordered table-striped table-hover">
                        <thead class="thead-dark">
                            <tr>
                                <th style="width:5%;">#</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Date of Birth</th>
                                <th>Gender</th>
                                <th>Postcode</th>
                                <th>Mobile</th>
                                <th style="width:12%;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($profilees as $profilee)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $profilee->firstname }} {{ $profilee->lastname }}</td>
                                    <td>{{ $profilee->email }}</td>
                                    <td>{{ optional($profilee->dob)->format('Y-m-d') ?? '—' }}</td>
                                    <td>{{ $profilee->gender ?? '—' }}</td>
                                    <td>{{ $profilee->postcode ?? '—' }}</td>
                                    <td>{{ $profilee->mobile ?? '—' }}</td>
                                    <td class="text-center">
                                        <a href="{{ route('profilee.show', $profilee->id) }}"
                                           class="btn btn-sm btn-secondary" title="Open assessment">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="{{ route('profilee.edit', $profilee->id) }}"
                                           class="btn btn-sm btn-info" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="{{ route('profilee.destroy', $profilee->id) }}"
                                           landto="{{ route('profilee.index') }}"
                                           class="btn btn-sm btn-danger delete-data-btn" title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <x-slot name="script">
        <script>
            $(function () {
                $('#profileeTbl').DataTable({
                    responsive: true,
                    lengthChange: false,
                    autoWidth: false,
                    buttons: ['copy', 'csv', 'excel', 'pdf', 'print'],
                }).buttons().container().appendTo('#profileeTbl_wrapper .col-md-6:eq(0)');
            });
        </script>

        @if (session('success'))
            <x-alert type="success" :message="session('success')" />
        @endif
        @if (session('error'))
            <x-alert type="error" :message="session('error')" />
        @endif
    </x-slot>
</x-app-layout>
