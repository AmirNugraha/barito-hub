<?php

/*
|--------------------------------------------------------------------------
| Larangan global
|--------------------------------------------------------------------------
|
| Fungsi debug tidak boleh tertinggal di kode. env() hanya boleh dipanggil
| di folder config/ (yang tidak dipindai sebagai namespace kelas), karena
| setelah config:cache nilai env() di luar config menjadi null.
|
*/

arch('tidak ada fungsi debug')
    ->expect(['dd', 'dump', 'ddd', 'ray', 'var_dump', 'print_r', 'die', 'exit'])
    ->not->toBeUsed();

arch('env() hanya dipakai di config')
    ->expect('env')
    ->not->toBeUsed();

arch('preset keamanan PHP')
    ->preset()->security();

arch('enum aplikasi berupa backed enum')
    ->expect('App\Shared\Enums')
    ->toBeStringBackedEnums();
