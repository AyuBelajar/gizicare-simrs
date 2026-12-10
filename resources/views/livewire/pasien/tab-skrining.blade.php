<div class="space-y-5"
    x-data="{
        instrumen: @entangle('instrumen'),
        q1: @entangle('nrs_imt_kurang'),
        q2: @entangle('nrs_bb_turun'),
        q3: @entangle('nrs_asupan_kurang'),
        q4: @entangle('nrs_sakit_berat'),
        gizi: @entangle('nrs_status_gizi'),
        parah: @entangle('nrs_keparahan'),
        mst1: @entangle('mst_turun_bb'),
        mst2: @entangle('mst_naik_turun_bb'),
        mst3: @entangle('mst_nafsu_makan'),
        sk1: @entangle('sk_klinis'),
        sk2: @entangle('sk_risiko_tinggi'),
        sk3: @entangle('sk_asupan_diare'),
        sk4: @entangle('sk_bb_turun'),
        usia: {{ $this->usia }},
        get perluTahap2() {
            return this.q1 === true || this.q2 === true || this.q3 === true || this.q4 === true;
        },
        get skorTotal() {
            if (this.instrumen === 'MST') {
                return Number(this.mst1 || 0) + Number(this.mst2 || 0) + Number(this.mst3 || 0);
            }
            if (this.instrumen === 'STRONGkids') {
                return Number(this.sk1 || 0) + Number(this.sk2 || 0) + Number(this.sk3 || 0) + Number(this.sk4 || 0);
            }
            if (!this.perluTahap2) return 0;
            return Number(this.gizi || 0) + Number(this.parah || 0) + (this.usia >= 70 ? 1 : 0);
        },
        get maxSkor() {
            if (this.instrumen === 'MST') return 5;
            if (this.instrumen === 'STRONGkids') return 5;
            return 7;
        },
        get berisiko() {
            if (this.instrumen === 'MST') return this.skorTotal >= 2;
            if (this.instrumen === 'STRONGkids') return this.skorTotal >= 1;
            return this.skorTotal >= 3;
        }
    }">

    {{-- BANNER KONFIRMASI SIMPAN + TOMBOL AKSI LANGSUNG --}}
    @if($tersimpan)
        <div class="rounded-2xl bg-emerald-50 border border-emerald-300 px-4 py-3.5 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2.5 text-emerald-900 text-xs font-semibold">
                <span class="w-6 h-6 rounded-full bg-emerald-200 text-emerald-900 flex items-center justify-center font-bold">✓</span>
                <span>{{ $pesanSimpan }}</span>
            </div>
            @if($hasilBerisiko)
                <a href="/gizi/asesmen/{{ $idRawat }}"
                    class="px-4 py-2 rounded-xl bg-[#4A2B40] text-white text-xs font-bold hover:opacity-95 transition">
                    Lanjut ke Asesmen ADIME →
                </a>
            @endif
        </div>
    @endif

    {{-- PILIHAN INSTRUMEN (INSTAN KLIK) --}}
    <div class="bg-white border border-[#EFE6D5] rounded-2xl p-3 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2">
            @foreach([
                ['MST', 'Dewasa, cepat'],
                ['NRS-2002', 'Dewasa'],
                ['STRONGkids', 'Anak'],
            ] as [$kode, $ket])
                <button type="button" @click="instrumen = '{{ $kode }}'"
                    :class="instrumen === '{{ $kode }}' ? 'bg-[#FADCE4] text-[#7A2841] font-bold' : 'bg-slate-50 text-slate-600 hover:bg-slate-100'"
                    class="px-4 py-2 rounded-xl text-left transition cursor-pointer">
                    <div class="text-xs font-bold">{{ $kode }}</div>
                    <div class="text-[11px] opacity-80">{{ $ket }}</div>
                </button>
            @endforeach
        </div>
        <span class="text-[11px] text-slate-500">Instrumen dipilih otomatis dari usia pasien (≥18 th → NRS-2002, &lt;18 th → STRONGkids)</span>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 items-start">
        {{-- KOLOM KIRI: PERTANYAAN SKRINING --}}
        <div class="lg:col-span-2 space-y-5">

            {{-- FORM NRS-2002 --}}
            <div x-show="instrumen === 'NRS-2002'" class="space-y-5">
                <div class="bg-white border border-[#EFE6D5] rounded-2xl p-5 space-y-3">
                    <div>
                        <h3 class="font-bold text-sm text-slate-900">Tahap 1 · Skrining awal</h3>
                        <p class="text-xs text-slate-500">Jika ada satu jawaban "Ya", lanjut ke tahap 2.</p>
                    </div>

                    @foreach([
                        ['q1', 1, 'IMT pasien < 20,5 kg/m²?'],
                        ['q2', 2, 'BB pasien turun dalam 3 bulan terakhir?'],
                        ['q3', 3, 'Asupan makan berkurang dalam 1 minggu terakhir?'],
                        ['q4', 4, 'Pasien sakit berat (mis. dirawat di ICU)?'],
                    ] as [$model, $no, $tanya])
                        <div class="flex items-center justify-between gap-3 p-3 rounded-xl bg-[#FBF5E8]/60 border border-[#EFE6D5]/70">
                            <div class="flex items-center gap-3 text-xs font-medium text-slate-800">
                                <span class="w-6 h-6 rounded-lg bg-[#F9EED7] text-amber-950 font-bold flex items-center justify-center shrink-0">{{ $no }}</span>
                                <span>{{ $tanya }}</span>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0">
                                <button type="button" @click="{{ $model }} = true"
                                    :class="{{ $model }} === true ? 'bg-[#4A2B40] text-white' : 'bg-white border border-[#EFE6D5] text-slate-600 hover:bg-slate-50'"
                                    class="px-4 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer">
                                    Ya
                                </button>
                                <button type="button" @click="{{ $model }} = false"
                                    :class="{{ $model }} === false ? 'bg-[#4A2B40] text-white' : 'bg-white border border-[#EFE6D5] text-slate-600 hover:bg-slate-50'"
                                    class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer">
                                    Tidak
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- TAHAP 2 NRS-2002 --}}
                <div x-show="perluTahap2" x-transition class="bg-white border border-[#EFE6D5] rounded-2xl p-5 space-y-4">
                    <div>
                        <h3 class="font-bold text-sm text-slate-900">Tahap 2 · Skrining lanjutan</h3>
                        <p class="text-xs text-slate-500">Pilih satu kondisi yang paling sesuai di setiap bagian.</p>
                    </div>

                    <div class="space-y-2">
                        <div class="text-xs font-bold text-slate-800">Gangguan status gizi</div>
                        @foreach([
                            [0, 'Normal (skor 0)', 'Status gizi normal, tidak ada penurunan berat badan bermakna.'],
                            [1, 'Ringan (skor 1)', 'BB turun >5% dalam 3 bulan atau asupan makan 50–75% dari kebutuhan normal.'],
                            [2, 'Sedang (skor 2)', 'BB turun >5% dalam 2 bulan, IMT 18,5–20,5 disertai kondisi menurun, atau asupan 25–50%.'],
                            [3, 'Berat (skor 3)', 'BB turun >5% dalam 1 bulan (>15% dalam 3 bulan), IMT <18,5, atau asupan <25%.'],
                        ] as [$val, $judul, $desc])
                            <button type="button" @click="gizi = {{ $val }}"
                                :class="Number(gizi) === {{ $val }} ? 'bg-[#FADCE4]/50 border-[#7A2841] text-slate-900' : 'bg-white border-[#EFE6D5] text-slate-700 hover:bg-slate-50'"
                                class="w-full text-left p-3 rounded-xl border transition cursor-pointer">
                                <div class="text-xs font-bold">{{ $judul }}</div>
                                <div class="text-[11px] text-slate-500">{{ $desc }}</div>
                            </button>
                        @endforeach
                    </div>

                    <div class="space-y-2 pt-2">
                        <div class="text-xs font-bold text-slate-800">Keparahan penyakit</div>
                        @foreach([
                            [0, 'Normal (skor 0)', 'Kebutuhan gizi normal.'],
                            [1, 'Ringan (skor 1)', 'Fraktur pinggul, penyakit kronis dengan komplikasi akut (sirosis, PPOK, hemodialisis, DM).'],
                            [2, 'Sedang (skor 2)', 'Bedah mayor abdomen, stroke, pneumonia berat, keganasan hematologi.'],
                            [3, 'Berat (skor 3)', 'Cedera kepala berat, transplantasi sumsum tulang, pasien perawatan intensif (ICU).'],
                        ] as [$val, $judul, $desc])
                            <button type="button" @click="parah = {{ $val }}"
                                :class="Number(parah) === {{ $val }} ? 'bg-[#FADCE4]/50 border-[#7A2841] text-slate-900' : 'bg-white border-[#EFE6D5] text-slate-700 hover:bg-slate-50'"
                                class="w-full text-left p-3 rounded-xl border transition cursor-pointer">
                                <div class="text-xs font-bold">{{ $judul }}</div>
                                <div class="text-[11px] text-slate-500">{{ $desc }}</div>
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- FORM MST --}}
            <div x-show="instrumen === 'MST'" class="bg-white border border-[#EFE6D5] rounded-2xl p-5 space-y-4">
                <h3 class="font-bold text-sm text-slate-900">Malnutrition Screening Tool (MST)</h3>
                <div class="space-y-2">
                    <div class="text-xs font-bold text-slate-700">1. Apakah pasien mengalami penurunan berat badan yang tidak direncanakan?</div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        @foreach([[0, 'Tidak ada penurunan BB (0)'], [2, 'Tidak yakin / baju terasa longgar (2)'], [1, 'Ya, turun 1–5 kg (1)'], [2, 'Ya, turun 6–10 kg (2)'], [3, 'Ya, turun 11–15 kg (3)'], [4, 'Ya, turun >15 kg (4)']] as [$v, $lbl])
                            <button type="button" @click="mst1 = {{ $v }}"
                                :class="Number(mst1) === {{ $v }} ? 'bg-[#4A2B40] text-white' : 'bg-slate-50 text-slate-700 border border-[#EFE6D5]'"
                                class="p-2.5 rounded-xl text-xs font-semibold text-left cursor-pointer">{{ $lbl }}</button>
                        @endforeach
                    </div>
                </div>
                <div class="space-y-2">
                    <div class="text-xs font-bold text-slate-700">2. Apakah asupan makan pasien berkurang karena penurunan nafsu makan?</div>
                    <div class="flex gap-2">
                        <button type="button" @click="mst3 = 0" :class="Number(mst3) === 0 ? 'bg-[#4A2B40] text-white' : 'bg-slate-50 border border-[#EFE6D5] text-slate-700'" class="px-4 py-2 rounded-xl text-xs font-bold cursor-pointer">Tidak (0)</button>
                        <button type="button" @click="mst3 = 1" :class="Number(mst3) === 1 ? 'bg-[#4A2B40] text-white' : 'bg-slate-50 border border-[#EFE6D5] text-slate-700'" class="px-4 py-2 rounded-xl text-xs font-bold cursor-pointer">Ya (1)</button>
                    </div>
                </div>
            </div>

            {{-- FORM STRONGkids --}}
            <div x-show="instrumen === 'STRONGkids'" class="bg-white border border-[#EFE6D5] rounded-2xl p-5 space-y-3">
                <h3 class="font-bold text-sm text-slate-900">STRONGkids (Skrining Gizi Anak)</h3>
                @foreach([
                    ['sk1', 1, 'Apakah pasien tampak kurus / status gizi kurang secara klinis?', 1],
                    ['sk2', 2, 'Apakah terdapat penyakit dengan risiko malnutrisi tinggi atau rencana bedah mayor?', 2],
                    ['sk3', 3, 'Apakah terdapat diare ≥5×/hari, muntah >3×/hari, atau asupan berkurang dalam beberapa hari terakhir?', 1],
                    ['sk4', 4, 'Apakah terdapat penurunan berat badan atau tidak ada kenaikan BB pada bayi <1 tahun?', 1],
                ] as [$m, $n, $t, $poin])
                    <div class="flex items-center justify-between gap-3 p-3 rounded-xl bg-[#FBF5E8]/60 border border-[#EFE6D5]/70">
                        <div class="flex items-center gap-3 text-xs font-medium text-slate-800">
                            <span class="w-6 h-6 rounded-lg bg-[#F9EED7] text-amber-950 font-bold flex items-center justify-center shrink-0">{{ $n }}</span>
                            <span>{{ $t }}</span>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <button type="button" @click="{{ $m }} = {{ $poin }}"
                                :class="Number({{ $m }}) === {{ $poin }} ? 'bg-[#4A2B40] text-white' : 'bg-white border border-[#EFE6D5] text-slate-600'"
                                class="px-3.5 py-1.5 rounded-lg text-xs font-bold cursor-pointer">Ya (+{{ $poin }})</button>
                            <button type="button" @click="{{ $m }} = 0"
                                :class="Number({{ $m }}) === 0 ? 'bg-[#4A2B40] text-white' : 'bg-white border border-[#EFE6D5] text-slate-600'"
                                class="px-3.5 py-1.5 rounded-lg text-xs font-bold cursor-pointer">Tidak</button>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- KOLOM KANAN: RINGKASAN SKOR REAL-TIME & TOMBOL SIMPAN --}}
        <div class="space-y-4">
            <div :class="berisiko ? 'bg-[#FADCE4]/60 border-[#7A2841]/30' : 'bg-[#D4EFFC]/60 border-[#1E4E68]/30'"
                class="border rounded-2xl p-5 space-y-3 transition">
                <div class="text-xs font-semibold text-slate-600">Total skor <span x-text="instrumen"></span></div>
                <div class="flex items-baseline gap-1">
                    <span class="text-4xl font-extrabold text-slate-900" x-text="skorTotal"></span>
                    <span class="text-sm text-slate-500">/ <span x-text="maxSkor"></span></span>
                </div>
                <div>
                    <span :class="berisiko ? 'bg-[#FADCE4] text-[#7A2841]' : 'bg-[#D4EFFC] text-[#1E4E68]'"
                        class="inline-block px-3 py-1 rounded-lg text-xs font-bold"
                        x-text="berisiko ? 'Berisiko malnutrisi' : 'Tidak berisiko malnutrisi'">
                    </span>
                </div>
                <p class="text-[11px] text-slate-600 leading-relaxed"
                    x-text="berisiko ? 'Lanjutkan ke asesmen gizi (ADIME) dan susun rencana terapi diet. Pasien masuk daftar prioritas Ahli Gizi.' : 'Tidak perlu asesmen ADIME segera. Jadwalkan re-skrining ulang 7 hari lagi.'">
                </p>
            </div>

            <div x-show="instrumen === 'NRS-2002'" class="bg-white border border-[#EFE6D5] rounded-2xl p-4 space-y-2 text-xs">
                <div class="font-bold text-slate-800">Rincian</div>
                <div class="flex justify-between text-slate-600"><span>Status gizi</span><span class="font-bold" x-text="perluTahap2 ? gizi : 0"></span></div>
                <div class="flex justify-between text-slate-600"><span>Keparahan penyakit</span><span class="font-bold" x-text="perluTahap2 ? parah : 0"></span></div>
                <div class="flex justify-between text-slate-600"><span>Usia ≥70 th</span><span class="font-bold" x-text="(perluTahap2 && usia >= 70) ? 1 : 0"></span></div>
                <div class="pt-2 border-t border-[#EFE6D5] text-[11px] text-slate-500">
                    Re-skrining otomatis: <strong x-text="berisiko ? 'Tidak perlu (lanjut ADIME)' : '7 hari lagi'"></strong>
                </div>
            </div>

            <button type="button" wire:click="simpan" wire:loading.attr="disabled"
                class="w-full py-3.5 rounded-2xl bg-[#4A2B40] text-white text-xs font-bold hover:opacity-95 transition cursor-pointer flex items-center justify-center gap-2 shadow-sm disabled:opacity-60">
                <span wire:loading.remove wire:target="simpan">✓ Simpan skrining</span>
                <span wire:loading wire:target="simpan">Menyimpan data...</span>
            </button>
        </div>
    </div>
</div>