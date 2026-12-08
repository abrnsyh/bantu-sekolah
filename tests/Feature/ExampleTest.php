<?php

test('the panel redirects guests to the login page', function () {
    $this->get('/admin')->assertRedirect('/admin/login');
});

test('the panel exposes no registration route', function () {
    $this->get('/admin/register')->assertNotFound();
});
