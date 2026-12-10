<div class="space-y-5">
    {{-- BANNER KONFIRMASI SIMPAN + TOMBOL PINTASAN LANGSUNG --}}
    @if($tersimpan)
        <div class="rounded-2xl bg-emerald-50 border border-emerald-300 px-4 py-3.5 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2.5 text-emerald-900 text-xs font-semibold">
                <span class="w-6 h-6 rounded-full bg-emerald-200 text-emerald-900 flex items-center justify-center font-bold shrink-0">✓</span>
                <span>{{ $pesanSimpan }}</span>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="/gizi/order-diet"
                    class="px-3.5 py-2 rounded-xl bg-[#4A2B40] text-white text-xs font-bold hover:opacity-95 transition">
                    Lanjut Order Diet →
                </a>
                <a href="/gizi/monitoring/{{ $idRawat }}"
                    class="px-3.5 py-2 rounded-xl bg-[#FADCE4] text-[#7A2841] text-xs font-bold hover:bg-pink-200/80 transition">
                    Monitoring & Edukasi →
                </a>
            </div>
        </div>
    @endif

    {{-- 4 Kartu Progress Indikator A - D - I - M --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="bg-white border border-[#EFE6D5] rounded-2xl p-3.5 flex items-center gap-3">
            <span class="w-9 h-9 rounded-xl bg-[#FADCE4] text-[#7A2841] font-extrabold flex items-center justify-center shrink-0">A</span>
            <div>
                <div class="text-sm font-bold text-slate-900">Asesmen</div>
                <div class="text-[11px] text-slate-500">Antropometri & parameter klinis</div>
            </div>
        </div>
        <div class="bg-white border border-[#EFE6D5] rounded-2xl p-3.5 flex items-center gap-3">
            <span class="w-9 h-9 rounded-xl bg-[#F9EED7] text-amber-950 font-extrabold flex items-center justify-center shrink-0">D</span>
            <div>
                <div class="text-sm font-bold text-slate-900">Diagnosis</div>
                <div class="text-[11px] text-slate-500">{{ count($diagnosis_terpilih) }} PES terpilih</div>
            </div>
        </div>
        <div class="bg-white border border-[#EFE6D5] rounded-2xl p-3.5 flex items-center gap-3">
            <span class="w-9 h-9 rounded-xl bg-[#D4EFFC] text-[#1E4E68] font-extrabold flex items-center justify-center shrink-0">I</span>
            <div>
                <div class="text-sm font-bold text-slate-900">Intervensi</div>
                <div class="text-[11px] text-slate-500">Preskripsi diet & edukasi</div>
            </div>
        </div>
        <div class="bg-white border border-[#EFE6D5] rounded-2xl p-3.5 flex items-center gap-3">
            <span class="w-9 h-9 rounded-xl bg-indigo-100 text-indigo-800 font-extrabold flex items-center justify-center shrink-0">M</span>
            <div>
                <div class="text-sm font-bold text-slate-900">Monitoring & Evaluasi</div>
                <div class="text-[11px] text-slate-500">Target & jadwal pantau</div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            {{-- BAGIAN A: ANTROPOMETRI --}}
            <div class="bg-white border border-[#EFE6D5] rounded-2xl p-6 space-y-5">
                <div class="flex items-center gap-3">
                    <span class="w-9 h-9 rounded-xl bg-[#FADCE4] text-[#7A2841] font-extrabold flex items-center justify-center">A</span>
                    <div>
                        <h3 class="font-bold text-base text-slate-900">Asesmen gizi</h3>
                        <p class="text-xs text-slate-500">Antropometri & data klinis dasar (tekan Tab / klik luar kolom untuk hitung otomatis)</p>
                    </div>
                </div>

                <div>
                    <p class="text-xs font-bold tracking-wider text-slate-500 uppercase mb-3">ANTROPOMETRI</p>
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-4">
                        <div>
                            <label class="text-xs text-slate-600 block mb-1">Berat badan *</label>
                            <div class="relative">
                                <input type="number" step="0.1" wire:model.blur="bb" class="input input-bordered w-full rounded-xl border-[#EFE6D5] pr-9 font-bold">
                                <span class="absolute right-3 top-3 text-xs text-slate-400">kg</span>
                            </div>
                            @error('bb') <span class="text-[11px] text-rose-600">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="text-xs text-slate-600 block mb-1">Tinggi badan *</label>
                            <div class="relative">
                                <input type="number" step="0.1" wire:model.blur="tb" class="input input-bordered w-full rounded-xl border-[#EFE6D5] pr-9 font-bold">
                                <span class="absolute right-3 top-3 text-xs text-slate-400">cm</span>
                            </div>
                            @error('tb') <span class="text-[11px] text-rose-600">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="text-xs text-slate-600 block mb-1">BB biasa (3 bln lalu)</label>
                            <div class="relative">
                                <input type="number" step="0.1" wire:model.blur="bb_biasa" class="input input-bordered w-full rounded-xl border-[#EFE6D5] pr-9 font-bold">
                                <span class="absolute right-3 top-3 text-xs text-slate-400">kg</span>
                            </div>
                        </div>
                        <div>
                            <label class="text-xs text-slate-600 block mb-1">LiLA</label>
                            <div class="relative">
                                <input type="number" step="0.1" wire:model="lila" class="input input-bordered w-full rounded-xl border-[#EFE6D5] pr-9 font-bold">
                                <span class="absolute right-3 top-3 text-xs text-slate-400">cm</span>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <div class="bg-[#F9EED7] rounded-2xl p-4">
                            <p class="text-xs text-amber-950/75">IMT (otomatis)</p>
                            <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $this->imt }} <span class="text-xs font-normal">kg/m²</span></p>
                            <span class="inline-block mt-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#FADCE4] text-[#7A2841]">{{ $this->kategoriImt }}</span>
                        </div>
                        <div class="bg-[#F9EED7] rounded-2xl p-4">
                            <p class="text-xs text-amber-950/75">Penurunan BB</p>
                            <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $this->penurunanBbPersen }}%</p>
                            <p class="text-[11px] text-amber-950/70 mt-1.5">dalam 3 bulan terakhir</p>
                        </div>
                        <div class="bg-[#F9EED7] rounded-2xl p-4">
                            <p class="text-xs text-amber-950/75">BB ideal (Broca)</p>
                            <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $this->bbIdeal }} <span class="text-xs font-normal">kg</span></p>
                            <p class="text-[11px] text-amber-950/70 mt-1.5">(TB − 100) − 10%</p>
                        </div>
                    </div>
                </div>
            </div>

            {{-- BAGIAN D: DIAGNOSIS GIZI --}}
            <div class="bg-white border border-[#EFE6D5] rounded-2xl p-6 space-y-4">
                <div class="flex items-center gap-3">
                    <span class="w-9 h-9 rounded-xl bg-[#F9EED7] text-amber-950 font-extrabold flex items-center justify-center">D</span>
                    <div>
                        <h3 class="font-bold text-base text-slate-900">Diagnosis gizi</h3>
                        <p class="text-xs text-slate-500">Pilih dari daftar terminologi; pernyataan PES tersusun otomatis</p>
                    </div>
                </div>

                <div class="flex flex-wrap gap-2">
                    @foreach($this->kamusDiagnosis as $kode => $item)
                        @php $aktif = in_array($kode, $diagnosis_terpilih); @endphp
                        <button type="button" wire:click="toggleDiagnosis('{{ $kode }}')"
                            class="px-3.5 py-2 rounded-xl text-xs font-semibold border transition cursor-pointer {{ $aktif ? 'bg-[#F9EED7] border-[#4A2B40] text-amber-950' : 'bg-white border-[#EFE6D5] text-slate-700 hover:bg-slate-50' }}">
                            {{ $item['judul'] }}
                        </button>
                    @endforeach
                </div>

                <div class="space-y-3">
                    @foreach($diagnosis_terpilih as $kode)
                        @if(isset($this->kamusDiagnosis[$kode]))
                            @php $d = $this->kamusDiagnosis[$kode]; @endphp
                            <div class="rounded-2xl border border-[#EFE6D5] overflow-hidden">
                                <div class="bg-[#F9EED7] px-4 py-2 text-xs font-bold text-amber-950">
                                    {{ str_replace(' ', ' · ', $d['judul']) }}
                                </div>
                                <div class="grid grid-cols-1 md:grid-cols-3 divide-y md:divide-y-0 md:divide-x divide-[#EFE6D5] bg-white">
                                    <div class="p-3.5">
                                        <div class="text-[10px] font-bold text-slate-400 uppercase mb-1">PROBLEM</div>
                                        <div class="text-xs text-slate-800">{{ $d['problem'] }}</div>
                                    </div>
                                    <div class="p-3.5">
                                        <div class="text-[10px] font-bold text-slate-400 uppercase mb-1">ETIOLOGI (berkaitan dengan)</div>
                                        <div class="text-xs text-slate-800">{{ $d['etiology'] }}</div>
                                    </div>
                                    <div class="p-3.5">
                                        <div class="text-[10px] font-bold text-slate-400 uppercase mb-1">SIGN / SYMPTOM (ditandai dengan)</div>
                                        <div class="text-xs text-slate-800">{{ $d['signs'] }}</div>
                                    </div>
                                </div>
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>

            {{-- BAGIAN I & M: INTERVENSI GIZI & PRESKRIPSI DIET --}}
            <div class="bg-white border border-[#EFE6D5] rounded-2xl p-6 space-y-5">
                <div class="flex items-center gap-3">
                    <span class="w-9 h-9 rounded-xl bg-[#D4EFFC] text-[#1E4E68] font-extrabold flex items-center justify-center">I</span>
                    <div>
                        <h3 class="font-bold text-base text-slate-900">Intervensi gizi</h3>
                        <p class="text-xs text-slate-500">Preskripsi diet dihitung dari antropometri</p>
                    </div>
                </div>

                <div class="space-y-4">
                    <p class="text-xs font-bold tracking-wider text-slate-500 uppercase">KEBUTUHAN ENERGI (HARRIS-BENEDICT)</p>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <p class="text-xs font-semibold mb-2">Faktor aktivitas</p>
                            <div class="flex flex-wrap gap-2">
                                @foreach(['1.1' => '1,1 · tirah baring', '1.2' => '1,2 · aktivitas ringan di bed', '1.3' => '1,3 · bisa berjalan'] as $val => $lbl)
                                    <button type="button" wire:click="$set('faktor_aktivitas', {{ $val }})"
                                        class="px-3.5 py-2 rounded-full text-xs font-semibold border cursor-pointer {{ (string)$faktor_aktivitas === $val ? 'bg-[#4A2B40] text-white border-[#4A2B40]' : 'bg-white border-[#EFE6D5] text-slate-700' }}">
                                        {{ $lbl }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                        <div>
                            <p class="text-xs font-semibold mb-2">Faktor stres</p>
                            <div class="flex flex-wrap gap-2">
                                @foreach(['1.0' => '1,0', '1.1' => '1,1 · infeksi ringan', '1.2' => '1,2 · luka/operasi', '1.3' => '1,3 · sepsis'] as $val => $lbl)
                                    <button type="button" wire:click="$set('faktor_stres', {{ $val }})"
                                        class="px-3.5 py-2 rounded-full text-xs font-semibold border cursor-pointer {{ (string)$faktor_stres === $val ? 'bg-[#4A2B40] text-white border-[#4A2B40]' : 'bg-white border-[#EFE6D5] text-slate-700' }}">
                                        {{ $lbl }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="bg-[#F9EED7] rounded-2xl p-4 text-xs space-y-1 text-amber-950">
                        <div>
                            @if($jenis_kelamin === 'L')
                                BMR = 66 + (13,7 × {{ $bb }}) + (5 × {{ $tb }}) − (6,8 × {{ $usia }}) = <strong>{{ $this->bmr }} kkal</strong>
                            @else
                                BMR = 655 + (9,6 × {{ $bb }}) + (1,8 × {{ $tb }}) − (4,7 × {{ $usia }}) = <strong>{{ $this->bmr }} kkal</strong>
                            @endif
                        </div>
                        <div>
                            Total = {{ $this->bmr }} × {{ $faktor_aktivitas }} × {{ $faktor_stres }} = <strong>{{ $this->kebutuhanEnergi }} kkal</strong> → standar diet terdekat <strong>{{ $jenis_diet }} {{ $this->standarDietEnergi }} kkal</strong>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                        <div class="border border-[#EFE6D5] rounded-2xl p-3.5">
                            <div class="text-xs text-slate-500">Energi</div>
                            <div class="text-xl font-extrabold text-slate-900 mt-1">{{ $this->standarDietEnergi }} <span class="text-xs font-normal">kkal</span></div>
                        </div>
                        <div class="border border-[#EFE6D5] rounded-2xl p-3.5">
                            <div class="text-xs text-slate-500">Protein 15%</div>
                            <div class="text-xl font-extrabold text-slate-900 mt-1">{{ $this->kebutuhanProtein }} <span class="text-xs font-normal">g</span></div>
                        </div>
                        <div class="border border-[#EFE6D5] rounded-2xl p-3.5">
                            <div class="text-xs text-slate-500">Lemak 25%</div>
                            <div class="text-xl font-extrabold text-slate-900 mt-1">{{ $this->kebutuhanLemak }} <span class="text-xs font-normal">g</span></div>
                        </div>
                        <div class="border border-[#EFE6D5] rounded-2xl p-3.5">
                            <div class="text-xs text-slate-500">Karbohidrat 60%</div>
                            <div class="text-xl font-extrabold text-slate-900 mt-1">{{ $this->kebutuhanKarbohidrat }} <span class="text-xs font-normal">g</span></div>
                        </div>
                    </div>
                </div>

                <div class="space-y-3 pt-2 border-t border-[#EFE6D5]">
                    <p class="text-xs font-bold tracking-wider text-slate-500 uppercase">PRESKRIPSI DIET</p>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <div>
                            <label class="text-xs text-slate-600 block mb-1">Jenis diet</label>
                            <select wire:model="jenis_diet" class="select select-bordered w-full rounded-xl border-[#EFE6D5]">
                                <option>Diet Biasa</option>
                                <option>Diet DM</option>
                                <option>Diet Rendah Garam</option>
                                <option>Diet Rendah Protein</option>
                                <option>Diet Tinggi Kalori Tinggi Protein</option>
                            </select>
                        </div>
                        <div>
                            <label class="text-xs text-slate-600 block mb-1">Bentuk makanan</label>
                            <select wire:model="bentuk_makanan" class="select select-bordered w-full rounded-xl border-[#EFE6D5]">
                                <option>Biasa</option>
                                <option>Lunak</option>
                                <option>Saring</option>
                                <option>Cair</option>
                            </select>
                        </div>
                        <div>
                            <label class="text-xs text-slate-600 block mb-1">Frekuensi</label>
                            <select wire:model="frekuensi" class="select select-bordered w-full rounded-xl border-[#EFE6D5]">
                                <option>3x utama + 2x selingan</option>
                                <option>3x utama + 1x selingan</option>
                                <option>6x porsi kecil</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="text-xs text-slate-600 block mb-1">Tujuan intervensi & Rencana monitoring (M&E)</label>
                        <textarea wire:model="rencana_monitor" rows="2" class="textarea textarea-bordered w-full rounded-xl border-[#EFE6D5] text-sm"></textarea>
                    </div>
                </div>
            </div>
        </div>

        {{-- Kolom Kanan --}}
        <div class="space-y-4">
            <div class="bg-[#D4EFFC] rounded-2xl p-5 space-y-2.5 text-[#1E4E68]">
                <h3 class="font-bold text-sm mb-3">Ringkasan otomatis</h3>
                <div class="flex justify-between text-xs"><span>IMT</span><span class="font-bold">{{ $this->imt }} · {{ $this->kategoriImt }}</span></div>
                <div class="flex justify-between text-xs"><span>Kebutuhan energi</span><span class="font-bold">{{ $this->kebutuhanEnergi }} kkal</span></div>
                <div class="flex justify-between text-xs"><span>Preskripsi</span><span class="font-bold">{{ $jenis_diet }} {{ $this->standarDietEnergi }} · {{ strtolower($bentuk_makanan) }}</span></div>
                <div class="flex justify-between text-xs"><span>Protein</span><span class="font-bold">{{ $this->kebutuhanProtein }} g</span></div>
                <div class="flex justify-between text-xs"><span>Diagnosis gizi</span><span class="font-bold">{{ count($diagnosis_terpilih) }} dipilih</span></div>
            </div>

            @if($riwayat->isNotEmpty())
                <div class="bg-white border border-[#EFE6D5] rounded-2xl p-5 text-xs space-y-2.5">
                    <p class="font-bold text-sm text-slate-900">Riwayat asesmen</p>
                    @foreach($riwayat as $a)
                        <div class="flex items-center justify-between py-2 border-b border-[#EFE6D5] last:border-0">
                            <div>
                                <div class="font-bold text-slate-800">IMT {{ $a->imt }} · {{ number_format($a->kebutuhan_energi, 0) }} kkal</div>
                                <div class="text-slate-400">{{ \Carbon\Carbon::parse($a->tanggal)->format('d M Y') }}</div>
                            </div>
                            <span class="px-2.5 py-1 rounded-full bg-[#F9EED7] text-amber-950 font-semibold">Final</span>
                        </div>
                    @endforeach
                </div>
            @endif

            {{-- TOMBOL SIMPAN ANTI-SPAM & INDIKATOR LOADING --}}
            <button type="button" wire:click="simpan" wire:loading.attr="disabled" wire:target="simpan"
                class="w-full py-3.5 px-4 rounded-xl bg-[#4A2B40] text-white font-semibold text-sm hover:opacity-95 cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed flex items-center justify-center gap-2 transition">
                <span wire:loading.remove wire:target="simpan">✓ Simpan asesmen ADIME</span>
                <span wire:loading wire:target="simpan" class="inline-flex items-center gap-2">
                    <span class="loading loading-spinner loading-xs"></span> Menyimpan asesmen...
                </span>
            </button>
        </div>
    </div>
</div>