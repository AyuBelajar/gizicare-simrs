<div class="space-y-5">
    @if (session()->has('success'))
        <div class="p-4 rounded-2xl bg-emerald-100 border border-emerald-300 text-emerald-900 text-sm font-medium">
            {{ session('success') }}
        </div>
    @endif

    {{-- Tab Pilihan Instrumen --}}
    <div class="flex flex-wrap items-center gap-4">
        <div class="bg-white border border-[#EFE6D5] rounded-2xl p-1.5 inline-flex gap-1">
            @foreach(['MST' => 'Dewasa, cepat', 'NRS-2002' => 'Dewasa', 'STRONGkids' => 'Anak'] as $kode => $ket)
                <button type="button" wire:click="$set('instrumen', '{{ $kode }}')"
                    class="px-4 py-2 rounded-xl text-left transition cursor-pointer {{ $instrumen === $kode ? 'bg-[#FADCE4] text-[#7A2841] font-semibold' : 'hover:bg-slate-50 text-slate-600' }}">
                    <div class="text-sm font-bold">{{ $kode }}</div>
                    <div class="text-[11px] opacity-80">{{ $ket }}</div>
                </button>
            @endforeach
        </div>
        <span class="text-xs text-slate-500">Instrumen dipilih otomatis dari usia pasien (≥18 th → NRS-2002, &lt;18 th → STRONGkids)</span>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-5">
            @if($instrumen === 'NRS-2002')
                <div class="bg-white border border-[#EFE6D5] rounded-2xl p-6">
                    <h3 class="font-bold text-base text-slate-900">Tahap 1 · Skrining awal</h3>
                    <p class="text-xs text-slate-500 mb-4">Jika ada satu jawaban "Ya", lanjut ke tahap 2.</p>

                    @foreach([
                        'q1' => 'IMT pasien < 20,5 kg/m²?',
                        'q2' => 'BB pasien turun dalam 3 bulan terakhir?',
                        'q3' => 'Asupan makan berkurang dalam 1 minggu terakhir?',
                        'q4' => 'Pasien sakit berat (mis. dirawat di ICU)?'
                    ] as $field => $tanya)
                        <div class="flex items-center justify-between py-3.5 border-b border-[#EFE6D5] last:border-0">
                            <div class="flex items-center gap-3">
                                <span class="w-6 h-6 rounded-md bg-[#F9EED7] text-amber-950 text-xs font-bold flex items-center justify-center">{{ $loop->iteration }}</span>
                                <span class="text-sm text-slate-800">{{ $tanya }}</span>
                            </div>
                            <div class="flex gap-2 shrink-0">
                                <button type="button" wire:click="$set('{{ $field }}', true)"
                                    class="px-4 py-1.5 rounded-xl text-xs font-semibold border transition cursor-pointer {{ $this->$field ? 'bg-[#4A2B40] text-white border-[#4A2B40]' : 'bg-white border-[#EFE6D5] text-slate-700' }}">Ya</button>
                                <button type="button" wire:click="$set('{{ $field }}', false)"
                                    class="px-4 py-1.5 rounded-xl text-xs font-semibold border transition cursor-pointer {{ !$this->$field ? 'bg-[#4A2B40] text-white border-[#4A2B40]' : 'bg-white border-[#EFE6D5] text-slate-700' }}">Tidak</button>
                            </div>
                        </div>
                    @endforeach
                </div>

                @if($q1 || $q2 || $q3 || $q4)
                    <div class="bg-white border border-[#EFE6D5] rounded-2xl p-6 space-y-5">
                        <div>
                            <h3 class="font-bold text-base text-slate-900">Tahap 2 · Skrining lanjutan</h3>
                            <p class="text-xs text-slate-500">Pilih satu kondisi yang paling sesuai di setiap bagian.</p>
                        </div>

                        <div>
                            <p class="text-sm font-semibold mb-2">Gangguan status gizi</p>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                @foreach([
                                    0 => 'Status gizi normal',
                                    1 => 'BB turun >5% dalam 3 bulan, atau asupan 50–75% kebutuhan',
                                    2 => 'BB turun >5% dalam 2 bulan, IMT 18,5–20,5 + KU lemah, atau asupan 25–60%',
                                    3 => 'BB turun >5% dalam 1 bulan, IMT <18,5 + KU lemah, atau asupan 0–25%'
                                ] as $val => $desc)
                                    <div wire:click="$set('skor_status_gizi', {{ $val }})"
                                        class="p-3.5 rounded-xl border cursor-pointer transition {{ $skor_status_gizi == $val ? 'bg-[#F9EED7] border-[#4A2B40]' : 'border-[#EFE6D5] hover:bg-slate-50' }}">
                                        <div class="font-bold text-xs mb-1">Skor {{ $val }}</div>
                                        <div class="text-xs text-slate-600">{{ $desc }}</div>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div>
                            <p class="text-sm font-semibold mb-2">Keparahan penyakit</p>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                @foreach([
                                    0 => 'Kebutuhan gizi normal',
                                    1 => 'Penyakit kronis dengan komplikasi, DM, fraktur panggul, hemodialisis',
                                    2 => 'Bedah mayor abdomen, stroke, pneumonia berat, keganasan hematologi',
                                    3 => 'Cedera kepala, transplantasi sumsum tulang, pasien ICU (APACHE >10)'
                                ] as $val => $desc)
                                    <div wire:click="$set('skor_penyakit', {{ $val }})"
                                        class="p-3.5 rounded-xl border cursor-pointer transition {{ $skor_penyakit == $val ? 'bg-[#F9EED7] border-[#4A2B40]' : 'border-[#EFE6D5] hover:bg-slate-50' }}">
                                        <div class="font-bold text-xs mb-1">Skor {{ $val }}</div>
                                        <div class="text-xs text-slate-600">{{ $desc }}</div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endif

            @elseif($instrumen === 'MST')
                <div class="bg-white border border-[#EFE6D5] rounded-2xl p-6 space-y-4">
                    <h3 class="font-bold text-base">Malnutrition Screening Tool (MST)</h3>
                    <div>
                        <label class="text-sm font-semibold block mb-1.5">1. Apakah pasien mengalami penurunan berat badan yang tidak direncanakan?</label>
                        <select wire:model.live="mst_turun_bb" class="select select-bordered w-full border-[#EFE6D5] rounded-xl">
                            <option value="0">Tidak ada penurunan berat badan (Skor 0)</option>
                            <option value="2">Tidak yakin / baju terasa longgar (Skor 2)</option>
                            <option value="1">Ya, turun 1–5 kg (Skor 1)</option>
                            <option value="2">Ya, turun 6–10 kg (Skor 2)</option>
                            <option value="3">Ya, turun 11–15 kg (Skor 3)</option>
                            <option value="4">Ya, turun >15 kg (Skor 4)</option>
                        </select>
                    </div>
                    <div class="flex items-center justify-between pt-2">
                        <span class="text-sm font-semibold">2. Apakah asupan makan berkurang karena nafsu makan menurun?</span>
                        <div class="flex gap-2 shrink-0">
                            <button type="button" wire:click="$set('mst_nafsu_makan', 1)"
                                class="px-4 py-1.5 rounded-xl text-xs font-semibold border cursor-pointer {{ $mst_nafsu_makan == 1 ? 'bg-[#4A2B40] text-white border-[#4A2B40]' : 'bg-white border-[#EFE6D5] text-slate-700' }}">Ya</button>
                            <button type="button" wire:click="$set('mst_nafsu_makan', 0)"
                                class="px-4 py-1.5 rounded-xl text-xs font-semibold border cursor-pointer {{ $mst_nafsu_makan == 0 ? 'bg-[#4A2B40] text-white border-[#4A2B40]' : 'bg-white border-[#EFE6D5] text-slate-700' }}">Tidak</button>
                        </div>
                    </div>
                </div>

            @else
                <div class="bg-white border border-[#EFE6D5] rounded-2xl p-6">
                    <h3 class="font-bold text-base text-slate-900">Skrining Anak (STRONGkids)</h3>
                    <p class="text-xs text-slate-500 mb-4">Pilih "Ya" atau "Tidak" sesuai kondisi klinis pasien anak.</p>

                    @foreach([
                        'sk_kurus' => ['Apakah pasien tampak kurus secara klinis?', 1],
                        'sk_penyakit' => ['Terdapat penyakit dengan risiko malnutrisi atau pembedahan mayor?', 2],
                        'sk_asupan' => ['Terdapat diare ≥5x/hari, muntah >3x/hari, atau penurunan asupan beberapa hari terakhir?', 1],
                        'sk_turun_bb' => ['Terdapat penurunan berat badan atau tidak ada kenaikan BB dalam beberapa minggu/bulan terakhir?', 1],
                    ] as $field => [$tanya, $poin])
                        <div class="flex items-center justify-between py-3.5 border-b border-[#EFE6D5] last:border-0">
                            <div class="flex items-center gap-3 pr-4">
                                <span class="w-6 h-6 rounded-md bg-[#F9EED7] text-amber-950 text-xs font-bold flex items-center justify-center shrink-0">{{ $loop->iteration }}</span>
                                <span class="text-sm text-slate-800">{{ $tanya }}</span>
                            </div>
                            <div class="flex gap-2 shrink-0">
                                <button type="button" wire:click="$set('{{ $field }}', {{ $poin }})"
                                    class="px-4 py-1.5 rounded-xl text-xs font-semibold border transition cursor-pointer {{ $this->$field > 0 ? 'bg-[#4A2B40] text-white border-[#4A2B40]' : 'bg-white border-[#EFE6D5] text-slate-700' }}">Ya</button>
                                <button type="button" wire:click="$set('{{ $field }}', 0)"
                                    class="px-4 py-1.5 rounded-xl text-xs font-semibold border transition cursor-pointer {{ $this->$field == 0 ? 'bg-[#4A2B40] text-white border-[#4A2B40]' : 'bg-white border-[#EFE6D5] text-slate-700' }}">Tidak</button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Panel Ringkasan Kanan --}}
        <div class="space-y-4">
            <div class="rounded-2xl p-5 {{ $this->statusRisiko === 'berisiko' ? 'bg-[#FADCE4] text-[#4A2B40]' : 'bg-[#D4EFFC] text-[#1E4E68]' }}">
                <p class="text-xs font-semibold mb-1">Total skor {{ $instrumen }}</p>
                <div class="text-4xl font-extrabold mb-2">
                    {{ $this->totalSkor }} <span class="text-base font-normal opacity-75">/ {{ $instrumen === 'NRS-2002' ? 7 : 5 }}</span>
                </div>
                <span class="inline-block px-3 py-1 rounded-full text-xs font-bold {{ $this->statusRisiko === 'berisiko' ? 'bg-[#F9EED7] text-amber-950' : 'bg-white/80' }} mb-3">
                    {{ $this->labelKategoriRisiko }}
                </span>
                <p class="text-xs leading-relaxed">
                    @if($this->statusRisiko === 'berisiko')
                        Skor ≥{{ $instrumen === 'NRS-2002' ? 3 : ($instrumen === 'MST' ? 2 : 1) }}: lanjutkan ke asesmen gizi (ADIME) dan susun rencana terapi diet. Pasien masuk daftar to-do Ahli Gizi.
                    @else
                        Tidak berisiko saat ini. Sistem otomatis menjadwalkan re-skrining pada <strong>{{ now()->addDays(7)->format('d M Y') }}</strong>.
                    @endif
                </p>
            </div>

            <div class="bg-white border border-[#EFE6D5] rounded-2xl p-5 text-xs space-y-2">
                <p class="font-bold text-sm text-slate-800 mb-2">Rincian</p>
                @if($instrumen === 'NRS-2002')
                    <div class="flex justify-between"><span>Status gizi</span><span class="font-bold">{{ $skor_status_gizi }}</span></div>
                    <div class="flex justify-between"><span>Keparahan penyakit</span><span class="font-bold">{{ $skor_penyakit }}</span></div>
                    <div class="flex justify-between"><span>Usia ≥70 th</span><span class="font-bold">{{ $this->skorUsia }}</span></div>
                @endif
                <div class="pt-2 border-t border-[#EFE6D5] text-slate-500">
                    Re-skrining otomatis: <strong>{{ $this->statusRisiko === 'berisiko' ? 'Tidak perlu (lanjut ADIME)' : now()->addDays(7)->format('d M Y') }}</strong>
                </div>
            </div>

            <button type="button" wire:click="simpan"
                class="w-full py-3 px-4 rounded-xl bg-[#4A2B40] text-white font-semibold text-sm hover:opacity-95 cursor-pointer">
                ✓ Simpan skrining
            </button>
        </div>
    </div>
</div>