{{--
    Halaman login GiziCare
    Foto latar: simpan di public/images/login-bg.jpg
    (kalau file belum ada, latar otomatis memakai gradasi hijau)
--}}
<div class="login-gc min-h-screen relative text-base-content"
     style="--foto: url('{{ asset('images/login-bg.jpg') }}');">

    <style>
        /* Foto latar dipakai bersama oleh latar halaman, panel kiri, lekukan kartu, dan tombol.
           background-attachment: fixed membuat semuanya tampak seperti satu foto yang sama. */
        .login-gc .foto {
            background-color: #3f5a3a;
            background-image: var(--foto), linear-gradient(135deg, #4d6b3f 0%, #2f4a35 55%, #5B3550 100%);
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
        }

        /* Efek kaca bergaris vertikal di panel kiri (seperti referensi) */
        .login-gc .kaca-garis {
            background-image: repeating-linear-gradient(90deg,
                rgba(255,255,255,.10) 0px, rgba(255,255,255,.02) 9px,
                rgba(0,0,0,.06) 10px, rgba(255,255,255,.10) 18px);
        }

        /* Satu animasi: kartu login masuk perlahan saat halaman dibuka */
        @keyframes gc-masuk { from { opacity: 0; } to { opacity: 1; } }
        .login-gc .kartu { animation: gc-masuk .7s cubic-bezier(.2,.7,.2,1) both .1s; }
        @media (prefers-reduced-motion: reduce) { .login-gc .kartu { animation: none; } }

        [x-cloak] { display: none !important; }
    </style>

    {{-- Latar penuh --}}
    <div class="foto absolute inset-0" aria-hidden="true"></div>
    <div class="absolute inset-0 bg-black/20" aria-hidden="true"></div>

    <div class="relative min-h-screen flex items-center justify-center p-4 sm:p-8 lg:p-12">
        <div class="w-full max-w-[1280px] grid lg:grid-cols-[1fr_1fr] items-stretch">

            {{-- ================= KIRI: panel foto berbingkai ================= --}}
            <section class="hidden lg:block bg-base-100 rounded-l-[28px] p-5">
                <div class="foto relative h-full min-h-[640px] rounded-[22px] overflow-hidden">
                    <div class="kaca-garis absolute inset-0" aria-hidden="true"></div>
                    <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-black/10 to-black/30" aria-hidden="true"></div>

                    <div class="relative h-full flex flex-col justify-between p-10 text-white">

                        {{-- Tumpukan inisial role --}}
                        <div class="flex items-center gap-4">
                            <div class="flex -space-x-3">
                                @foreach ([['AG', 'bg-accent text-accent-content'], ['PD', 'bg-warning text-warning-content'], ['A', 'bg-secondary text-secondary-content']] as [$ini, $warna])
                                    <span class="w-12 h-12 rounded-full ring-2 ring-white flex items-center justify-center text-sm font-bold {{ $warna }}">{{ $ini }}</span>
                                @endforeach
                                <span class="w-12 h-12 rounded-full ring-2 ring-white bg-primary text-primary-content flex items-center justify-center text-sm font-extrabold">KI</span>
                            </div>
                            <div class="leading-snug">
                                <div class="font-bold text-[15px]">Satu akun untuk 4 role petugas</div>
                                <div class="text-sm text-white/80">Ahli Gizi, Petugas Dapur, Admin, dan Kepala Instalasi</div>
                            </div>
                        </div>

                        {{-- Judul besar + fitur --}}
                        <div>
                            <h1 class="text-primary font-extrabold tracking-[-0.045em] leading-[0.95] text-[56px] xl:text-[68px] max-w-[12ch]
                                       drop-shadow-[0_2px_18px_rgba(0,0,0,.25)]">
                                Asuhan gizi rawat inap, dari skrining sampai baki makan.
                            </h1>

                            <ul class="mt-7 flex flex-wrap gap-2 max-w-[520px]">
                                @foreach ([
                                    ['Skrining NRS-2002 & STRONGkids', 'o-clipboard-document-list'],
                                    ['Order diet & riwayat',           'o-queue-list'],
                                    ['Rekap porsi dapur otomatis',     'o-table-cells'],
                                    ['Monitoring sisa makanan',        'o-chart-pie'],
                                ] as [$fitur, $ikon])
                                    <li class="inline-flex items-center gap-2 rounded-full bg-white/15 backdrop-blur-md ring-1 ring-white/25 px-3.5 py-2 text-sm font-semibold">
                                        <x-icon :name="$ikon" class="w-4 h-4" />
                                        {{ $fitur }}
                                    </li>
                                @endforeach
                            </ul>

                            <p class="mt-6 text-[13px] text-white/70">SIMRS C · Kelompok 2 · 2026</p>
                        </div>
                    </div>
                </div>
            </section>

            {{-- ================= KANAN: kartu login dengan lekukan ================= --}}
            <section class="kartu relative">

                {{-- Lekukan: lingkaran berisi foto yang sama, seolah kartu "tergigit" --}}
                <span class="foto hidden lg:block absolute -left-12 top-[150px] w-24 h-24 rounded-full z-10" aria-hidden="true"></span>
                <span class="foto hidden lg:block absolute -right-10 -top-10 w-28 h-28 rounded-full z-10" aria-hidden="true"></span>
                <span class="foto hidden lg:block absolute -right-8 bottom-24 w-16 h-16 rounded-full z-10" aria-hidden="true"></span>

                <div class="relative h-full bg-base-100 rounded-[28px] lg:rounded-l-none lg:rounded-r-[44px]
                            px-7 py-10 sm:px-14 sm:py-12 flex flex-col justify-center">

                    {{-- Logo --}}
                    <div class="flex flex-col items-center text-center">
                        <span class="w-14 h-14 rounded-2xl bg-primary text-primary-content flex items-center justify-center">
                            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                                 stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M5 19c0-8 5-14 15-14 0 10-6 15-14 15"></path>
                                <path d="M5 19l7-7"></path>
                            </svg>
                        </span>
                        <div class="mt-2 text-lg font-extrabold">GiziCare</div>

                        <h2 class="mt-6 text-[34px] font-extrabold tracking-tight leading-none">Masuk</h2>
                        <p class="mt-3 text-[15px] text-base-content/60">Gunakan akun petugas yang diberikan admin.</p>
                    </div>

                    <form wire:submit="login" class="mt-9 flex flex-col gap-7 w-full max-w-[420px] mx-auto" novalidate>

                        {{-- Email --}}
                        <div>
                            <label for="email" class="sr-only">Email</label>
                            <input id="email" type="email" autocomplete="username" autofocus
                                   wire:model.live.debounce.500ms="email" placeholder="Email"
                                   @class([
                                       'w-full bg-transparent border-0 border-b py-3 text-lg outline-none transition-colors placeholder:text-base-content/45',
                                       'border-base-content/20 focus:border-neutral' => ! $errors->has('email'),
                                       'border-error' => $errors->has('email'),
                                   ])>
                            @error('email')
                                <p class="mt-2 text-sm text-error">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Kata sandi --}}
                        <div x-data="{ lihat: false }">
                            <label for="password" class="sr-only">Kata sandi</label>
                            <div class="relative">
                                <input id="password" :type="lihat ? 'text' : 'password'" autocomplete="current-password"
                                       wire:model="password" placeholder="Kata sandi"
                                       @class([
                                           'w-full bg-transparent border-0 border-b py-3 pr-12 text-lg outline-none transition-colors placeholder:text-base-content/45',
                                           'border-base-content/20 focus:border-neutral' => ! $errors->has('password'),
                                           'border-error' => $errors->has('password'),
                                       ])>
                                <button type="button" @click="lihat = !lihat"
                                        class="absolute right-0 top-1/2 -translate-y-1/2 p-2 rounded-lg opacity-55 hover:opacity-100 focus-visible:outline-2 focus-visible:outline-neutral"
                                        :aria-label="lihat ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'">
                                    <span x-show="!lihat"><x-icon name="o-eye" class="w-5 h-5" /></span>
                                    <span x-show="lihat" x-cloak><x-icon name="o-eye-slash" class="w-5 h-5" /></span>
                                </button>
                            </div>
                            @error('password')
                                <p class="mt-2 text-sm text-error">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Baris: masuk sebagai + lupa kata sandi --}}
                        <div class="flex items-center justify-between gap-3 -mt-2">
                            <span class="text-[15px]">Masuk sebagai</span>
                            <button type="button" wire:click="$set('modalLupa', true)"
                                    class="text-[15px] font-semibold underline underline-offset-4 hover:text-neutral focus-visible:outline-2 focus-visible:outline-neutral rounded">
                                Lupa kata sandi?
                            </button>
                        </div>

                        {{-- Role: tersorot otomatis dari email --}}
                        <div class="-mt-3">
                            <div class="grid grid-cols-2 gap-2">
                                @foreach (\App\Models\User::ROLE_LABEL as $kode => $label)
                                    <span @class([
                                        'min-h-11 rounded-full flex items-center justify-center gap-1.5 text-sm transition-colors',
                                        'bg-primary text-primary-content font-bold'                    => $roleTerdeteksi === $kode,
                                        'ring-1 ring-base-content/15 text-base-content/55 font-medium' => $roleTerdeteksi !== $kode,
                                    ])>
                                        @if ($roleTerdeteksi === $kode)
                                            <x-icon name="o-check-circle" class="w-4 h-4" />
                                        @endif
                                        {{ $label }}
                                    </span>
                                @endforeach
                            </div>
                            <p class="mt-3 text-[13px] text-base-content/60">
                                @if ($roleTerdeteksi)
                                    Akun ini terdaftar sebagai <b class="text-base-content">{{ \App\Models\User::ROLE_LABEL[$roleTerdeteksi] }}</b>.
                                @else
                                    Role diambil dari akun; tampilan ini hanya penanda menu yang akan muncul.
                                @endif
                            </p>
                        </div>

                        {{-- Tombol masuk: berlatar foto yang sama, lingkaran panah di kanan --}}
                        <button type="submit" wire:loading.attr="disabled" wire:target="login"
                                class="foto group relative overflow-hidden w-full flex items-center justify-between rounded-full
                                       pl-7 pr-1.5 py-1.5 text-white text-lg font-bold disabled:opacity-75
                                       focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-neutral">
                            <span class="absolute inset-0 bg-neutral/55 group-hover:bg-neutral/40 transition-colors" aria-hidden="true"></span>
                            <span class="relative">
                                <span wire:loading.remove wire:target="login">Masuk</span>
                                <span wire:loading wire:target="login">Memeriksa akun…</span>
                            </span>
                            <span class="relative w-12 h-12 rounded-full bg-primary text-primary-content flex items-center justify-center
                                         transition-transform group-hover:rotate-45">
                                <span wire:loading.remove wire:target="login"><x-icon name="o-arrow-up-right" class="w-5 h-5" /></span>
                                <span class="loading loading-spinner loading-sm" wire:loading wire:target="login"></span>
                            </span>
                        </button>
                    </form>

                    <p class="lg:hidden mt-8 text-center text-[13px] text-base-content/55">SIMRS C · Kelompok 2 · 2026</p>
                </div>
            </section>
        </div>
    </div>

    {{-- ================= Modal lupa kata sandi ================= --}}
    <x-modal wire:model="modalLupa" title="Lupa kata sandi?" separator>
        <p class="mb-3">
            Kata sandi akun petugas diatur oleh <b>Admin</b> SIMRS. Hubungi Admin atau Instalasi Gizi
            untuk meminta kata sandi baru.
        </p>
        <p class="text-sm opacity-70">
            Admin dapat mengganti kata sandi melalui menu <b>Kelola Akun &amp; Role</b>.
        </p>
        <x-slot:actions>
            <x-button label="Mengerti" class="btn-neutral" type="button" @click="$wire.modalLupa = false" />
        </x-slot:actions>
    </x-modal>
</div>