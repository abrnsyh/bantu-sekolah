<div class="space-y-6 text-sm">
    <section>
        <h3 class="mb-2 text-base font-semibold">Data Siswa</h3>
        <dl class="grid grid-cols-2 gap-2">
            <div><dt class="text-gray-500">Nama</dt><dd>{{ $application->student?->name }}</dd></div>
            <div><dt class="text-gray-500">NISN</dt><dd>{{ $application->student?->nisn }}</dd></div>
            <div><dt class="text-gray-500">NIK</dt><dd>{{ $application->student?->nik }}</dd></div>
            <div><dt class="text-gray-500">Kelas</dt><dd>{{ $application->student?->class_name }}</dd></div>
            <div><dt class="text-gray-500">Jenis Kelamin</dt><dd>{{ $application->student?->gender }}</dd></div>
            <div><dt class="text-gray-500">Tanggal Lahir</dt><dd>{{ $application->student?->birth_date?->format('Y-m-d') }}</dd></div>
            <div class="col-span-2"><dt class="text-gray-500">Alamat</dt><dd>{{ $application->student?->address }}</dd></div>
        </dl>
    </section>

    <section>
        <h3 class="mb-2 text-base font-semibold">Data Keluarga</h3>
        <dl class="grid grid-cols-2 gap-2">
            <div><dt class="text-gray-500">Tahun Ajaran</dt><dd>{{ $application->academic_year }}</dd></div>
            <div><dt class="text-gray-500">Penghasilan</dt><dd>{{ number_format((int) $application->total_income, 0, ',', '.') }}</dd></div>
            <div><dt class="text-gray-500">Anggota Keluarga</dt><dd>{{ $application->family_members }}</dd></div>
            <div><dt class="text-gray-500">Anak Sekolah</dt><dd>{{ $application->school_children }}</dd></div>
            <div><dt class="text-gray-500">Status Orang Tua</dt><dd>{{ $application->parent_status?->value }}</dd></div>
            <div><dt class="text-gray-500">Pekerjaan Ayah</dt><dd>{{ $application->father_job?->value }}</dd></div>
            <div><dt class="text-gray-500">Status Rumah</dt><dd>{{ $application->house_status?->value }}</dd></div>
            <div><dt class="text-gray-500">Jenis Bangunan</dt><dd>{{ $application->building_type?->value }}</dd></div>
            <div><dt class="text-gray-500">Daya Listrik</dt><dd>{{ $application->electricity?->value }}</dd></div>
        </dl>
    </section>

    <section>
        <h3 class="mb-2 text-base font-semibold">Rincian Skor</h3>
        <div class="space-y-1">
            @foreach (($application->scoreResult?->breakdown ?? []) as $key => $value)
                <div class="flex justify-between gap-4">
                    <span class="text-gray-500">{{ ucfirst(str_replace('_', ' ', $key)) }}</span>
                    <span>{{ $value[0] }} / {{ $value[1] }}</span>
                </div>
            @endforeach
            <div class="flex justify-between gap-4 border-t pt-1 font-semibold">
                <span>Total</span>
                <span>{{ $application->scoreResult?->total_score }}</span>
            </div>
        </div>
    </section>

    <section>
        <h3 class="mb-2 text-base font-semibold">Flag</h3>
        <div class="flex flex-wrap gap-1">
            @forelse (($application->scoreResult?->flags ?? []) as $flag)
                <span @class([
                    'rounded px-2 py-0.5 text-xs font-medium',
                    'bg-danger-100 text-danger-700' => ($flagColors[$flag] ?? 'warning') === 'danger',
                    'bg-warning-100 text-warning-700' => ($flagColors[$flag] ?? 'warning') !== 'danger',
                ])>
                    {{ $flagLabels[$flag] ?? $flag }}
                </span>
            @empty
                <span class="text-gray-500">Tidak ada</span>
            @endforelse
        </div>
    </section>

    <section>
        <h3 class="mb-2 text-base font-semibold">Dokumen</h3>
        <div class="space-y-1">
            @forelse ($application->documents as $document)
                <a
                    class="underline"
                    href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($document->file_path) }}"
                    target="_blank"
                >
                    {{ basename($document->file_path) }}
                </a>
                <span class="text-gray-500">({{ $document->type?->value }})</span>
            @empty
                <span class="text-gray-500">Belum ada dokumen</span>
            @endforelse
        </div>
    </section>
</div>
