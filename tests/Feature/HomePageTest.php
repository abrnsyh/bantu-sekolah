<?php

test('a guest sees the Indonesian home page', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('Bantuan untuk siswa yang membutuhkan')
        ->assertSee('Daftar Bantuan Pendidikan')
        ->assertSee('Cek Status Pengajuan')
        ->assertSee('Masuk Panel Staf')
        ->assertSee('Alur pengajuan');
});

test('the home page links to the student form and staff login', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('href="'.route('student.create').'"', false)
        ->assertSee('href="'.route('student.status').'"', false)
        ->assertSee('href="'.route('filament.admin.auth.login').'"', false);
});
