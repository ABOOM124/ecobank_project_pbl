{{-- Halaman Direktori Anggota Admin (AnggotaController@index) dengan pencarian dan pagination. --}}
@extends('layouts.app')

@section('title', 'Anggota — EcoBank')
@section('description', 'Direktori anggota dan ringkasan setoran EcoBank.')
@section('page-id', 'members')
@section('main-class', 'app-main admin-directory-page')
@section('footer-tagline', 'Mengubah sampah menjadi harapan.')

@section('content')
    <div class="page-intro">
        <div>
            <p class="eyebrow eyebrow-green">Data anggota</p>
            <h1>Anggota bank sampah</h1>
            <p>{{ number_format($daftarAnggota->total(), 0, ',', '.') }} anggota terdaftar</p>
        </div>
        <a class="button button-primary" href="{{ route('admin.history') }}">
            Lihat riwayat <span aria-hidden="true">→</span>
        </a>
    </div>

    {{-- Tabel ringkasan aktivitas transaksi dan total setoran disetujui per anggota. --}}
    <section class="panel directory-panel" aria-label="Direktori anggota">
        <form class="directory-toolbar" method="get" action="{{ route('admin.members') }}">
            <label class="search-field directory-search">
                <span aria-hidden="true">⌕</span>
                <input type="search" name="q" value="{{ $pencarian }}"
                    placeholder="Cari nama, email, telepon, atau wilayah" aria-label="Cari anggota" />
            </label>
            <button class="button button-primary" type="submit">Cari anggota</button>
            @if ($pencarian !== '')
                <a class="button button-secondary" href="{{ route('admin.members') }}">Hapus filter</a>
            @endif
        </form>

        <div class="table-scroll">
            <table class="transaction-table member-table">
                <thead>
                    <tr>
                        <th>Anggota</th>
                        <th>Telepon</th>
                        <th>Wilayah</th>
                        <th>Transaksi</th>
                        <th>Menunggu</th>
                        <th>Berat disetujui</th>
                        <th>Nilai disetujui</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($daftarAnggota as $anggota)
                        <tr>
                            <td>
                                <strong>{{ $anggota->nama }}</strong>
                                <small class="member-email">{{ $anggota->email }}</small>
                            </td>
                            <td>{{ $anggota->telepon }}</td>
                            <td>{{ $anggota->kecamatan ?: '—' }}</td>
                            <td>{{ number_format($anggota->jumlah_transaksi, 0, ',', '.') }}</td>
                            <td>{{ number_format($anggota->jumlah_menunggu, 0, ',', '.') }}</td>
                            <td>{{ number_format((float) $anggota->berat_disetujui, 2, ',', '.') }} kg</td>
                            <td>Rp {{ number_format((int) $anggota->nilai_disetujui, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="directory-empty">
                                {{ $pencarian !== '' ? 'Anggota tidak ditemukan.' : 'Belum ada anggota terdaftar.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($daftarAnggota->hasPages())
            <div class="directory-pagination">
                <span>Menampilkan {{ $daftarAnggota->firstItem() }}–{{ $daftarAnggota->lastItem() }} dari {{ $daftarAnggota->total() }}</span>
                <div>{{ $daftarAnggota->links() }}</div>
            </div>
        @endif
    </section>
@endsection
