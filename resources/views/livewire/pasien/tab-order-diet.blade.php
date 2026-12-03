<div class="bg-white border border-[#EFE6D5] rounded-2xl p-6 space-y-5">

    <div class="flex items-center justify-between gap-3 flex-wrap">
        <div class="flex items-center gap-3">
            <h3 class="font-bold text-base text-slate-900">Order diet</h3>
            <button type="button" wire:click="salinDietKemarin"
                class="text-xs font-semibold px-3 py-1.5 rounded-lg border border-[#EFE6D5] text-slate-700 hover:bg-[#FBF5E8] cursor-pointer">
                Salin diet kemarin
            </button>
        </div>
        @if ($this->dietAktif)
            <span class="px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 text-xs font-bold">Diet aktif</span>
        @else
            <span class="px-3 py-1 rounded-full bg-[#F9EED7] text-amber-950 text-xs font-bold">Belum ada order diet</span>
        @endif
    </div>

    {{-- Ringkasan diet yang sedang berjalan --}}
    @if ($this->dietAktif)
        <div class="p-4 rounded-2xl bg-[#FBF5E8] border border-[#EFE6D5]">
            <p class="text-[11px] font-bold tracking-wide text-slate-500 uppercase">Sedang berjalan</p>
            <p class="text-sm font-bold text-slate-900 mt-1.5">
                {{ $this->dietAktif->jenisDiet?->nama_diet }} · {{ $this->dietAktif->bentukMakanan?->nama_bentuk }}
            </p>
            <p class="text-xs text-slate-500 mt-1">
                Mulai {{ $this->dietAktif->tgl_mulai?->format('d M Y') }}
                · {{ $this->dietAktif->tgl_selesai ? 'sampai ' . $this->dietAktif->tgl_selesai->format('d M Y') : 'belum ditentukan selesai' }}
                @if ($this->dietAktif->ahliGizi) · oleh {{ $this->dietAktif->ahliGizi->name }} @endif
            </p>
            @if ($this->dietAktif->catatan)
                <p class="text-xs text-slate-600 mt-2 italic">“{{ $this->dietAktif->catatan }}”</p>
            @endif
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">

        {{-- Kiri: form --}}
        <div class="space-y-4">
            <p class="text-xs font-bold text-slate-700">
                {{ $this->dietAktif ? 'Ubah order diet' : 'Buat order diet' }}
            </p>

            <div>
                <label class="text-xs text-slate-600 block mb-1">Jenis diet <span class="text-rose-600">*</span></label>
                <select wire:model.live="id_diet" class="select select-bordered w-full rounded-xl border-[#EFE6D5] text-sm">
                    <option value="">— pilih jenis diet —</option>
                    @foreach ($opsiDiet as $d)
                        <option value="{{ $d->id_diet }}">{{ $d->nama_diet }} ({{ $d->kode }})</option>
                    @endforeach
                </select>
                @error('id_diet') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror

                @if ($this->bentrok)
                    <div role="alert" class="mt-3 flex gap-3 p-3.5 rounded-xl bg-rose-50 border border-rose-200">
                        <span class="text-rose-700 font-bold leading-none mt-0.5">!</span>
                        <div>
                            <p class="text-xs font-bold text-rose-900">Bentrok alergi terdeteksi</p>
                            <ul class="mt-1 space-y-1">
                                @foreach ($this->bentrok as $b)
                                    <li class="text-xs text-rose-800 leading-relaxed">
                                        Hari ke-{{ $b['hari_ke'] }}, {{ $b['waktu'] }}:
                                        <span class="font-semibold">{{ $b['menu'] }}</span> —
                                        pasien alergi {{ $b['alergen'] }}.
                                    </li>
                                @endforeach
                            </ul>
                            <p class="text-[11px] text-rose-700 mt-2">
                                Masih boleh disimpan, tapi tulis lauk pengganti di catatan dapur.
                                Peringatan otomatis tercatat untuk ahli gizi dan dapur.
                            </p>
                        </div>
                    </div>
                @endif
            </div>

            <div>
                <label class="text-xs text-slate-600 block mb-1.5">Bentuk makanan <span class="text-rose-600">*</span></label>
                <div class="flex flex-wrap gap-2">
                    @foreach ($opsiBentuk as $b)
                        <label class="flex items-center gap-2 cursor-pointer text-sm px-3 py-2 rounded-xl border
                            {{ (int) $id_bentuk === (int) $b->id_bentuk ? 'border-[#7A2841] bg-[#FADCE4]' : 'border-[#EFE6D5] bg-white' }}">
                            <input type="radio" wire:model.live="id_bentuk" value="{{ $b->id_bentuk }}"
                                class="radio radio-xs border-[#EFE6D5]">
                            <span>{{ $b->nama_bentuk }}</span>
                        </label>
                    @endforeach
                </div>
                @error('id_bentuk') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="text-xs text-slate-600 block mb-1">Tanggal mulai <span class="text-rose-600">*</span></label>
                    <input type="date" wire:model="tgl_mulai"
                        class="input input-bordered w-full rounded-xl border-[#EFE6D5] text-sm">
                    @error('tgl_mulai') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="text-xs text-slate-600 block mb-1">Tanggal selesai</label>
                    <input type="date" wire:model="tgl_selesai"
                        class="input input-bordered w-full rounded-xl border-[#EFE6D5] text-sm">
                    <p class="text-[11px] text-slate-400 mt-1">Kosong = sampai diubah</p>
                    @error('tgl_selesai') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label class="text-xs text-slate-600 block mb-1">Catatan untuk dapur</label>
                <textarea wire:model="catatan" rows="3" placeholder="mis. tanpa udang · buah dipotong"
                    class="textarea textarea-bordered w-full rounded-xl border-[#EFE6D5] text-sm"></textarea>
                @error('catatan') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
            </div>
        </div>

        {{-- Kanan: riwayat perubahan --}}
        <div>
            <p class="text-xs font-bold text-slate-700 mb-3">
                Riwayat perubahan <span class="font-normal text-slate-400">(riwayat_order_diet)</span>
            </p>

            @if ($riwayat->isEmpty())
                <div class="p-6 rounded-2xl bg-[#FBF5E8] text-xs text-slate-400 text-center">
                    Belum ada perubahan diet tercatat untuk pasien ini.
                </div>
            @else
                <ol class="space-y-4">
                    @foreach ($riwayat as $r)
                        <li class="border-l-2 border-[#FADCE4] pl-3">
                            <p class="text-[11px] text-slate-400">{{ $r->waktu?->format('d M Y · H.i') }}</p>
                            <p class="text-xs font-semibold text-slate-800 mt-0.5">{{ $r->perubahan }}</p>
                            <p class="text-[11px] text-slate-500 mt-0.5">oleh {{ $r->ahliGizi?->name ?? '—' }}</p>
                        </li>
                    @endforeach
                </ol>
            @endif
        </div>
    </div>

    <div class="pt-4 border-t border-[#EFE6D5] flex flex-wrap items-center justify-between gap-3">
        <span class="text-xs text-slate-500">
            Saat disimpan, order lama ditutup otomatis dan perubahannya dicatat di riwayat.
        </span>
        <button type="button" wire:click="simpan" wire:loading.attr="disabled"
            class="py-2.5 px-6 rounded-xl bg-[#4A2B40] text-white font-semibold text-sm hover:opacity-95 cursor-pointer disabled:opacity-60">
            <span wire:loading.remove wire:target="simpan">Simpan order diet</span>
            <span wire:loading wire:target="simpan">Menyimpan…</span>
        </button>
    </div>
</div>
