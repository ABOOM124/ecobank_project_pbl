@extends('layouts.app')

@section('title', 'Peringkat — EcoBank')
@section('description', 'Papan peringkat kontributor dan jenis sampah EcoBank bulan ini.')
@section('page-id', $isUserView ? 'user-ranking' : 'ranking')
@section('main-class', 'app-main ranking-page')
@section('footer-tagline', 'Mengubah sampah menjadi harapan.')

@section('content')
    <div class="page-intro ranking-intro">
        <div>
            <h1>Peringkat bulan ini</h1>
            <p>{{ $isUserView ? (auth()->user()->kecamatan ?: 'Semua wilayah') : 'Semua wilayah' }}</p>
            <p class="ranking-period-note">Setoran menunggu verifikasi dihitung sementara.</p>
        </div>
    </div>

    @if ($isUserView)
        <section class="ranking-self-summary" aria-label="Posisi Anda bulan ini">
            <div>
                <p class="eyebrow eyebrow-green">Peringkat Anda</p>
                <strong>{{ $currentUser['rank'] ? '#' . $currentUser['rank'] : ($currentUser['hasContribution'] ? 'Di luar 100 besar' : 'Belum setor') }}</strong>
            </div>
            <p>
                Kontribusi bulan ini: <strong>{{ $currentUser['weight_label'] }} kg</strong>
                @if ($currentUser['hasPending'])
                    <span>· termasuk setoran menunggu verifikasi</span>
                @endif
            </p>
        </section>
    @endif

    <section class="ranking-overview" aria-label="Peringkat kontribusi bulan ini">
        <article class="ranking-board" aria-label="Papan peringkat kontributor">
            <div class="ranking-mini-podium" aria-label="Tiga kontributor teratas">
                @if ($rankings->isEmpty())
                    <p class="ranking-empty-podium">Belum ada setoran masuk bulan ini.</p>
                @else
                    <div class="ranking-podium">
                        @foreach ([2 => 'second', 1 => 'first', 3 => 'third'] as $rank => $place)
                            @if (isset($topRankings[$rank]))
                                <div class="mini-podium-place mini-podium-{{ $place }}"
                                    title="{{ $topRankings[$rank]['has_pending'] ? 'Termasuk setoran menunggu verifikasi' : 'Setoran disetujui' }}">
                                    <span class="mini-avatar">{{ $topRankings[$rank]['initials'] }}</span>
                                    <span class="ranking-podium-step">{{ $rank }}</span>
                                </div>
                            @endif
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="ranking-table">
                <div class="ranking-table-heading">
                    <span>Peringkat</span>
                    <span>{{ $rankings->count() }} dari 100</span>
                </div>
                <div class="ranking-list-scroll" tabindex="0" aria-label="Daftar hingga 100 peringkat kontributor">
                    <ol class="ranking-list">
                        @forelse ($rankings as $entry)
                            <li class="{{ $entry['rank'] <= 3 ? 'top-rank-row' : 'rank-row' }}{{ $isUserView && $entry['id'] === auth()->user()->id_pengguna ? ' current-user-rank' : '' }}">
                                <span class="list-rank">#{{ $entry['rank'] }}</span>
                                <span class="list-avatar">{{ $entry['initials'] }}</span>
                                <span class="list-name">
                                    <strong>{{ $entry['name'] }}{{ $isUserView && $entry['id'] === auth()->user()->id_pengguna ? ' (Anda)' : '' }}</strong>
                                    @if ($entry['has_pending'])
                                        <small class="ranking-pending-note">{{ $entry['pending_weight_label'] }} kg menunggu verifikasi</small>
                                    @endif
                                </span>
                                <strong class="list-score">{{ $entry['weight_label'] }} kg</strong>
                            </li>
                        @empty
                            <li class="ranking-empty">Belum ada kontributor bulan ini.</li>
                        @endforelse
                    </ol>
                </div>
            </div>
        </article>

        <article class="ranking-waste-panel" aria-labelledby="waste-ranking-title">
            <div class="waste-ranking-copy">
                <h2 id="waste-ranking-title">Jenis sampah<br />bulan ini</h2>
                <p>Termasuk setoran yang masih menunggu verifikasi.</p>
                <a class="button button-light"
                    href="{{ $isUserView ? route('user.deposit') . '#prices-title' : route('admin.prices') }}">
                    {{ $isUserView ? 'Lihat harga' : 'Lihat semua' }} <span aria-hidden="true">→</span>
                </a>
            </div>
            <ol class="waste-ranking-list" aria-label="Berat berdasarkan jenis sampah">
                @forelse ($wasteRankings as $waste)
                    <li>
                        <div class="waste-rank-label">
                            <strong>{{ $waste['name'] }}</strong><b>{{ $waste['weight_label'] }} kg</b>
                        </div>
                        <div class="ranking-meter">
                            <span style="--rank-width: {{ $wasteRankings->first()['weight'] > 0 ? round(($waste['weight'] / $wasteRankings->first()['weight']) * 100) : 0 }}%"></span>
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
            <p>Jumlah sementara, termasuk setoran menunggu verifikasi.</p>
        </div>
        <div class="ranking-impact-stats">
            <div class="ranking-impact-stat"><strong>{{ $totalWeightLabel }} <span>kg</span></strong><span>Total masuk</span></div>
            <div class="ranking-impact-stat"><strong>{{ $highestWeightLabel }} <span>kg</span></strong><span>Setoran tertinggi</span></div>
            <div class="ranking-impact-stat"><strong>{{ $materialCount }}</strong><span>Jenis material</span></div>
        </div>
    </section>
@endsection
