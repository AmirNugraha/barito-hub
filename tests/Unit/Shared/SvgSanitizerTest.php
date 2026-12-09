<?php

use App\Shared\Files\SvgSanitizer;

/*
| Sanitasi SVG unggahan (BSSN kategori k): skrip, event handler, rujukan luar,
| dan entitas XML dibuang atau ditolak; gambar bersih tetap utuh.
*/

function sanitizeSvg(string $svg): string
{
    return (new SvgSanitizer)->sanitize($svg);
}

it('mempertahankan SVG bersih', function () {
    $clean = sanitizeSvg('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"><title>Logo</title><g fill="#047857"><circle cx="5" cy="5" r="4"/><path d="M0 0L10 10"/></g></svg>');

    expect($clean)->toContain('<circle cx="5" cy="5" r="4"/>')
        ->toContain('viewBox="0 0 10 10"')
        ->toContain('<title>Logo</title>')
        ->toContain('fill="#047857"');
});

it('membuang elemen skrip dan foreignObject', function () {
    $clean = sanitizeSvg('<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script><foreignObject><body xmlns="http://www.w3.org/1999/xhtml"><iframe src="https://contoh.invalid"/></body></foreignObject><rect width="1" height="1"/></svg>');

    expect($clean)->not->toContain('script')
        ->not->toContain('alert')
        ->not->toContain('foreignObject')
        ->not->toContain('iframe')
        ->toContain('<rect');
});

it('membuang atribut on* dan atribut di luar daftar izin', function () {
    $clean = sanitizeSvg('<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"><rect onclick="x()" ONMOUSEOVER="y()" width="1" data-x="1" formaction="z"/></svg>');

    expect(strtolower($clean))->not->toContain('onload')
        ->not->toContain('onclick')
        ->not->toContain('onmouseover')
        ->not->toContain('data-x')
        ->not->toContain('formaction');
});

it('membuang tautan javascript, data html, dan rujukan luar', function () {
    $clean = sanitizeSvg('<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink">'
        .'<a href="javascript:alert(1)"><rect width="1"/></a>'
        .'<use xlink:href="https://contoh.invalid/x.svg#a"/>'
        .'<use href="data:text/html;base64,PHNjcmlwdD4="/>'
        .'<use href="#lokal"/>'
        .'<rect fill="url(https://contoh.invalid/a)" style="background:url(//contoh.invalid/b)" stroke="url(#grad)"/>'
        .'</svg>');

    expect($clean)->not->toContain('javascript')
        ->not->toContain('contoh.invalid')
        ->not->toContain('data:text/html')
        ->not->toContain('<a ')
        ->toContain('href="#lokal"')
        ->toContain('stroke="url(#grad)"');
});

it('menolak DOCTYPE dan entitas (XXE)', function () {
    sanitizeSvg('<?xml version="1.0"?><!DOCTYPE svg [<!ENTITY xxe SYSTEM "file:///etc/passwd">]><svg xmlns="http://www.w3.org/2000/svg"><text>&xxe;</text></svg>');
})->throws(InvalidArgumentException::class);

it('menolak berkas yang bukan SVG atau tidak dapat diurai', function (string $content) {
    sanitizeSvg($content);
})->with([
    'html' => '<html><body><script>alert(1)</script></body></html>',
    'rusak' => '<svg xmlns="http://www.w3.org/2000/svg"><rect></svg>',
    'teks' => 'bukan svg',
])->throws(InvalidArgumentException::class);
