<?php

it('shows the sign-in page on a phone', function () {
    visit('/login')
        ->on()->mobile()
        ->assertSee('Log in')
        ->assertNoJavaScriptErrors();
});
