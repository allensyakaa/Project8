@extends('layouts.app')
@section('title', 'Kelola Staf')
@section('content')
  <h1 class="h2 mb-1">Kelola Staf</h1>
  <p class="text-secondary mb-6">Buat akun untuk kasir, petugas gudang, dan sopir.</p>
  <div class="row g-6">
    <div class="col-lg-8">
      <div class="card card-lg"><div class="card-body">
        <div class="table-responsive">
          <table class="table align-middle mb-0">
            <thead><tr><th>Nama</th><th>Email</th><th>Peran</th><th style="min-width:260px">Ganti password</th><th></th></tr></thead>
            <tbody>
              @forelse ($staf as $u)
                <tr>
                  <td>{{ $u->name }}</td>
                  <td>{{ $u->email }}</td>
                  <td><span class="badge bg-primary">{{ $u->roleLabel() }}</span></td>
                  <td>
                    <form method="POST" action="{{ route('owner.staf.password', $u) }}" class="d-flex gap-2">
                      @csrf @method('PATCH')
                      <input type="password" name="password" class="form-control form-control-sm" placeholder="Password baru (min. 8)" required>
                      <button class="btn btn-sm btn-outline-primary">Ganti</button>
                    </form>
                  </td>
                  <td class="text-end">
                    <form method="POST" action="{{ route('owner.staf.destroy', $u) }}" onsubmit="return confirm('Hapus akun ini?')">
                      @csrf @method('DELETE')
                      <button class="btn btn-sm btn-outline-danger">Hapus</button>
                    </form>
                  </td>
                </tr>
              @empty
                <tr><td colspan="5" class="text-center text-secondary py-5">Belum ada akun staf.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div></div>
    </div>
    <div class="col-lg-4">
      <div class="card card-lg"><div class="card-body">
        <h5 class="mb-3">Akun Baru</h5>
        <form method="POST" action="{{ route('owner.staf.store') }}">
          @csrf
          <input type="text" name="name" value="{{ old('name') }}" class="form-control mb-2" placeholder="Nama" required>
          <input type="email" name="email" value="{{ old('email') }}" class="form-control mb-2" placeholder="Email" required>
          <select name="role" class="form-select mb-2" required>
            @foreach (\App\Models\User::ROLE_STAF as $r)<option value="{{ $r }}" @selected(old('role') === $r)>{{ \App\Models\User::ROLE_LABELS[$r] }}</option>@endforeach
          </select>
          <input type="password" name="password" class="form-control mb-3" placeholder="Password (min. 8)" required>
          <button class="btn btn-primary w-100">Buat akun</button>
        </form>
      </div></div>
    </div>
  </div>
@endsection
