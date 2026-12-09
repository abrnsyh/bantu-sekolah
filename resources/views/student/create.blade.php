@extends('student.layout')

@section('title', 'Formulir Pendaftaran Bantuan Sekolah')

@push('styles')
    <style>
        .page-back {
            display: inline-block;
            margin-bottom: 1rem;
            color: #1d4ed8;
            font-size: 0.9rem;
            font-weight: 600;
            text-decoration: none;
        }

        .page-back:hover {
            text-decoration: underline;
        }

        .page-back:focus-visible {
            outline: 3px solid #93c5fd;
            outline-offset: 2px;
        }

        .form-intro {
            margin-bottom: 1.25rem;
        }

        .form-intro h1 {
            margin-bottom: 0.5rem;
        }

        .form-intro p {
            margin: 0;
            color: #52606d;
            line-height: 1.6;
        }

        .form-section {
            margin-top: 1rem;
            padding: 1.25rem;
            border: 1px solid #e4e7eb;
            border-radius: 8px;
            background: #fbfcfd;
        }

        .form-section h2 {
            margin-top: 0;
            padding-bottom: 0;
            border-bottom: 0;
        }

        .section-note {
            margin: 0.35rem 0 0;
            color: #616e7c;
            font-size: 0.9rem;
            line-height: 1.5;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 0 1rem;
        }

        .field {
            min-width: 0;
        }

        .field-full {
            grid-column: 1 / -1;
        }

        .form-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 1rem;
            margin-top: 1.5rem;
        }

        .form-actions button {
            margin-top: 0;
        }

        .form-actions .back-link {
            color: #1d4ed8;
            font-size: 0.9rem;
            font-weight: 600;
            text-decoration: none;
        }

        .form-actions .back-link:hover {
            text-decoration: underline;
        }
    </style>
@endpush

@section('content')
    <a class="page-back" href="{{ route('home') }}">Kembali ke beranda</a>

    <header class="form-intro">
        <h1>Formulir Pendaftaran Bantuan Sekolah</h1>
        <p>Lengkapi data siswa dan keluarga. Unggah dokumen pendukung bila tersedia.</p>
    </header>

    <form method="POST" action="{{ route('student.store') }}" enctype="multipart/form-data">
        @csrf

        <div class="honeypot" aria-hidden="true">
            <label for="website">Website</label>
            <input type="text" name="website" id="website" tabindex="-1" autocomplete="off">
        </div>

        <section class="form-section">
            <h2>Data Siswa</h2>
            <p class="section-note">Isi sesuai dokumen resmi siswa.</p>

            <div class="form-grid">
                <div class="field">
                    <label for="nisn">NISN</label>
                    <input type="text" name="nisn" id="nisn" value="{{ old('nisn') }}" inputmode="numeric" maxlength="10">
                    @error('nisn')
                        <span class="error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="field">
                    <label for="nik">NIK</label>
                    <input type="text" name="nik" id="nik" value="{{ old('nik') }}" inputmode="numeric" maxlength="16">
                    @error('nik')
                        <span class="error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="field">
                    <label for="name">Nama Lengkap</label>
                    <input type="text" name="name" id="name" value="{{ old('name') }}">
                    @error('name')
                        <span class="error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="field">
                    <label for="class_name">Kelas</label>
                    <input type="text" name="class_name" id="class_name" value="{{ old('class_name') }}">
                    @error('class_name')
                        <span class="error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="field">
                    <label for="gender">Jenis Kelamin</label>
                    <select name="gender" id="gender">
                        <option value="">Pilih</option>
                        <option value="L" @selected(old('gender') === 'L')>Laki-laki</option>
                        <option value="P" @selected(old('gender') === 'P')>Perempuan</option>
                    </select>
                    @error('gender')
                        <span class="error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="field">
                    <label for="birth_date">Tanggal Lahir</label>
                    <input type="date" name="birth_date" id="birth_date" value="{{ old('birth_date') }}">
                    @error('birth_date')
                        <span class="error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="field field-full">
                    <label for="address">Alamat</label>
                    <input type="text" name="address" id="address" value="{{ old('address') }}">
                    @error('address')
                        <span class="error">{{ $message }}</span>
                    @enderror
                </div>
            </div>
        </section>

        <section class="form-section">
            <h2>Data Keluarga</h2>
            <p class="section-note">Data ini dipakai untuk menghitung skor awal pengajuan.</p>

            <div class="form-grid">
                <div class="field">
                    <label for="total_income">Penghasilan Total per Bulan (Rp)</label>
                    <input type="number" name="total_income" id="total_income" value="{{ old('total_income') }}" min="0">
                    @error('total_income')
                        <span class="error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="field">
                    <label for="family_members">Jumlah Anggota Keluarga</label>
                    <input type="number" name="family_members" id="family_members" value="{{ old('family_members') }}" min="1">
                    @error('family_members')
                        <span class="error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="field">
                    <label for="school_children">Jumlah Anak Sekolah</label>
                    <input type="number" name="school_children" id="school_children" value="{{ old('school_children') }}" min="1">
                    @error('school_children')
                        <span class="error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="field">
                    <label for="parent_status">Status Orang Tua</label>
                    <select name="parent_status" id="parent_status">
                        <option value="">Pilih</option>
                        @foreach ([
                            'lengkap' => 'Lengkap',
                            'yatim' => 'Yatim',
                            'piatu' => 'Piatu',
                            'yatim_piatu' => 'Yatim Piatu',
                            'cerai' => 'Cerai',
                        ] as $value => $label)
                            <option value="{{ $value }}" @selected(old('parent_status') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('parent_status')
                        <span class="error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="field">
                    <label for="father_job">Pekerjaan Ayah</label>
                    <select name="father_job" id="father_job" @disabled(in_array(old('parent_status'), ['yatim', 'yatim_piatu'], true))>
                        <option value="">Pilih</option>
                        @foreach ([
                            'tidak_bekerja' => 'Tidak Bekerja',
                            'buruh_harian' => 'Buruh Harian',
                            'informal' => 'Informal',
                            'wiraswasta' => 'Wiraswasta',
                            'pns' => 'PNS',
                        ] as $value => $label)
                            <option value="{{ $value }}" @selected(old('father_job') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <p class="hint" id="father_job_hint" @if (! in_array(old('parent_status'), ['yatim', 'yatim_piatu'], true)) hidden @endif>
                        Pekerjaan ayah tidak diperlukan karena ayah sudah meninggal. Nilai otomatis: Tidak Bekerja.
                    </p>
                    @error('father_job')
                        <span class="error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="field">
                    <label for="house_status">Status Rumah</label>
                    <select name="house_status" id="house_status">
                        <option value="">Pilih</option>
                        @foreach ([
                            'menumpang' => 'Menumpang',
                            'sewa' => 'Sewa',
                            'milik' => 'Milik',
                        ] as $value => $label)
                            <option value="{{ $value }}" @selected(old('house_status') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('house_status')
                        <span class="error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="field">
                    <label for="building_type">Jenis Bangunan</label>
                    <select name="building_type" id="building_type">
                        <option value="">Pilih</option>
                        @foreach ([
                            'tanah_bambu' => 'Tanah dan Bambu',
                            'semen_papan' => 'Semen dan Papan',
                            'keramik_tembok' => 'Keramik dan Tembok',
                        ] as $value => $label)
                            <option value="{{ $value }}" @selected(old('building_type') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('building_type')
                        <span class="error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="field">
                    <label for="electricity">Daya Listrik</label>
                    <select name="electricity" id="electricity">
                        <option value="">Pilih</option>
                        @foreach ([
                            'tidak_ada' => 'Tidak Ada',
                            '450' => '450 VA',
                            '900' => '900 VA',
                            '1300_plus' => '1300 VA ke Atas',
                        ] as $value => $label)
                            <option value="{{ $value }}" @selected(old('electricity') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('electricity')
                        <span class="error">{{ $message }}</span>
                    @enderror
                </div>
            </div>
        </section>

        <section class="form-section">
            <h2>Dokumen Pendukung</h2>
            <p class="section-note">Opsional. Format PDF, JPG, atau PNG, maksimal 2 MB per berkas.</p>

            <div class="form-grid">
                <div class="field">
                    <label for="sktm">Surat Keterangan Tidak Mampu (SKTM)</label>
                    <input type="file" name="sktm" id="sktm" accept=".pdf,.jpg,.jpeg,.png">
                    @error('sktm')
                        <span class="error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="field">
                    <label for="kk">Kartu Keluarga (KK)</label>
                    <input type="file" name="kk" id="kk" accept=".pdf,.jpg,.jpeg,.png">
                    @error('kk')
                        <span class="error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="field">
                    <label for="surat_penghasilan">Surat Penghasilan</label>
                    <input type="file" name="surat_penghasilan" id="surat_penghasilan" accept=".pdf,.jpg,.jpeg,.png">
                    @error('surat_penghasilan')
                        <span class="error">{{ $message }}</span>
                    @enderror
                </div>
            </div>
        </section>

        <div class="form-actions">
            <button type="submit">Kirim Pendaftaran</button>
            <a class="back-link" href="{{ route('home') }}">Kembali ke beranda</a>
        </div>
    </form>

    <script>
        (() => {
            const parentStatus = document.getElementById('parent_status');
            const fatherJob = document.getElementById('father_job');
            const hint = document.getElementById('father_job_hint');
            const fatherlessStatuses = ['yatim', 'yatim_piatu'];
            let autoSelected = false;

            const syncFatherJob = () => {
                const isFatherless = fatherlessStatuses.includes(parentStatus.value);

                fatherJob.disabled = isFatherless;
                hint.hidden = ! isFatherless;

                if (isFatherless) {
                    fatherJob.value = 'tidak_bekerja';
                    autoSelected = true;
                } else if (autoSelected) {
                    fatherJob.value = '';
                    autoSelected = false;
                }
            };

            parentStatus.addEventListener('change', syncFatherJob);
            syncFatherJob();
        })();
    </script>
@endsection
