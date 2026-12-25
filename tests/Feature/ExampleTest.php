<?php

test('the front page leads to the home page', function () {
    $this->get('/')->assertRedirect('/beranda');
});
