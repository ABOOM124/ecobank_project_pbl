{{-- Halaman papan peringkat bulanan bersama (PeringkatController) untuk admin dan anggota. --}}
@extends('layouts.app')

@section('title', 'Peringkat — EcoBank')
@section('description', 'Papan peringkat kontributor dan jenis sampah EcoBank bulan ini.')
@section('page-id', $adalahTampilanAnggota ? 'user-ranking' : 'ranking')
@section('main-class', 'app-main ranking-page')
@section('footer-tagline', 'Mengubah sampah menjadi harapan.')

@section('content')
    <div class="page-intro ranking-intro">
        <div>
            <h1>Peringkat bulan ini</h1>
            <p>{{ $adalahTampilanAnggota ? (auth()->user()->kecamatan ?: 'Semua wilayah') : 'Semua wilayah' }}</p>
            <p class="ranking-period-note">Dihitung dari setoran sampah yang telah ditimbang dan disetujui bulan ini.</p>
        </div>
    </div>

    @if ($adalahTampilanAnggota)
        <section class="ranking-self-summary" aria-label="Posisi Anda bulan ini">
            <div>
                <p class="eyebrow eyebrow-green">Peringkat Anda</p>
                <strong>{{ $penggunaSaatIni['peringkat'] ? '#' . $penggunaSaatIni['peringkat'] : ($penggunaSaatIni['adaKontribusi'] ? 'Di luar 100 besar' : 'Belum setor') }}</strong>
            </div>
            <p>
                Kontribusi disetujui bulan ini: <strong>{{ $penggunaSaatIni['labelBerat'] }} kg</strong>
            </p>
        </section>
    @endif

    {{-- Podium 3 besar dan daftar hingga 100 kontributor dengan setoran disetujui bulan ini. --}}
    <section class="ranking-overview" aria-label="Peringkat kontribusi bulan ini">
        <article class="ranking-board" aria-label="Papan peringkat kontributor">
            <div class="ranking-mini-podium" aria-label="Tiga kontributor teratas">
                @if ($daftarPeringkat->isEmpty())
                    <p class="ranking-empty-podium">Belum ada setoran disetujui bulan ini.</p>
                @else
                    <div class="ranking-podium">
                        @foreach ([2 => 'second', 1 => 'first', 3 => 'third'] as $urutan => $kelasPosisi)
                            @if (isset($podiumTeratas[$urutan]))
                                <div class="mini-podium-place mini-podium-{{ $kelasPosisi }}" title="Setoran disetujui">
                                    <span class="mini-avatar">{{ $podiumTeratas[$urutan]['inisial'] }}</span>
                                    <span class="ranking-podium-step">{{ $urutan }}</span>
                                </div>
                            @endif
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="ranking-table">
                <div class="ranking-table-heading">
                    <span>Peringkat</span>
                    <span>{{ $daftarPeringkat->count() }} dari 100</span>
                </div>
                <div class="ranking-list-scroll" tabindex="0" aria-label="Daftar hingga 100 peringkat kontributor">
                    <ol class="ranking-list">
                        @forelse ($daftarPeringkat as $baris)
                            <li class="{{ $baris['peringkat'] <= 3 ? 'top-rank-row' : 'rank-row' }}{{ $adalahTampilanAnggota && $baris['id'] === auth()->user()->id_pengguna ? ' current-user-rank' : '' }}">
                                <span class="list-rank">#{{ $baris['peringkat'] }}</span>
                                <span class="list-avatar">{{ $baris['inisial'] }}</span>
                                <span class="list-name">
                                    <strong>{{ $baris['nama'] }}{{ $adalahTampilanAnggota && $baris['id'] === auth()->user()->id_pengguna ? ' (Anda)' : '' }}</strong>
                                </span>
                                <strong class="list-score">{{ $baris['labelBerat'] }} kg</strong>
                            </li>
                        @empty
                            <li class="ranking-empty">Belum ada kontributor bulan ini.</li>
                        @endforelse
                    </ol>
                </div>
            </div>
        </article>

        {{-- 4 material sampah terbanyak yang terkumpul pada bulan berjalan. --}}
        <article class="ranking-waste-panel" aria-labelledby="waste-ranking-title">
            <div class="waste-ranking-copy">
                <h2 id="waste-ranking-title">Jenis sampah<br />bulan ini</h2>
                <p>Berdasarkan setoran yang telah ditimbang dan disetujui.</p>
                <a class="button button-light"
                    href="{{ $adalahTampilanAnggota ? route('user.deposit') . '#prices-title' : route('admin.prices') }}">
                    {{ $adalahTampilanAnggota ? 'Lihat harga' : 'Lihat semua' }} <span aria-hidden="true">→</span>
                </a>
            </div>
            <ol class="waste-ranking-list" aria-label="Berat berdasarkan jenis sampah">
                @forelse ($peringkatSampah as $sampah)
                    <li>
                        <div class="waste-rank-label">
                            <strong>{{ $sampah['nama'] }}</strong><b>{{ $sampah['labelBerat'] }} kg</b>
                        </div>
                        <div class="ranking-meter">
                            <span style="--rank-width: {{ $peringkatSampah->first()['berat'] > 0 ? round(($sampah['berat'] / $peringkatSampah->first()['berat']) * 100) : 0 }}%"></span>
                        </div>
                    </li>
                @empty
                    <li class="waste-ranking-empty">Belum ada setoran material bulan ini.</li>
                @endforelse
            </ol>
        </article>
    </section>

    <section class="ranking-impact" aria-label="Dampak EcoBank bulan ini">
        <div class="ranking-impact-copy">
            <p class="eyebrow eyebrow-green">Setoran bulan ini</p>
            <h2>Kontribusi bersama.</h2>
            <p>Total kontribusi dari seluruh setoran yang sudah disetujui bulan ini.</p>
        </div>
        <div class="ranking-impact-stats">
            <div class="ranking-impact-stat"><strong>{{ $labelTotalBerat }} <span>kg</span></strong><span>Total disetujui</span></div>
            <div class="ranking-impact-stat"><strong>{{ $labelBeratTertinggi }} <span>kg</span></strong><span>Setoran tertinggi</span></div>
            <div class="ranking-impact-stat"><strong>{{ $jumlahMaterial }}</strong><span>Jenis material</span></div>
        </div>
    </section>
@endsection
