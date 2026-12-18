<?php

it('keeps the files every page downloads within budget', function () {
    $manifest = json_decode(file_get_contents(public_path('build/manifest.json')), true);
    $gzipped = fn (string $file) => strlen(gzencode(file_get_contents(public_path('build/'.$file)), 6));

    expect($gzipped($manifest['resources/js/app.js']['file']))->toBeLessThan(60 * 1024)
        ->and($gzipped($manifest['resources/css/app.css']['file']))->toBeLessThan(20 * 1024);
});
