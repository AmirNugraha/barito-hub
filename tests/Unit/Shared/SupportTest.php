<?php

use App\Shared\Support\IdentifierHasher;
use App\Shared\Support\MetadataSanitizer;

describe('IdentifierHasher', function () {
    it('menghasilkan HMAC-SHA256 yang stabil dan tidak memuat nilai asli', function () {
        $hasher = new IdentifierHasher('kunci-uji');

        $hash = $hasher->hash('192.168.1.10');

        expect($hash)->toHaveLength(64)
            ->and($hash)->toBe($hasher->hash('192.168.1.10'))
            ->and($hash)->toBe(hash_hmac('sha256', '192.168.1.10', 'kunci-uji'))
            ->and($hash)->not->toContain('192.168');
    });

    it('menormalkan huruf besar dan spasi', function () {
        $hasher = new IdentifierHasher('kunci-uji');

        expect($hasher->hash('  Admin@Example.TEST '))->toBe($hasher->hash('admin@example.test'));
    });

    it('bergantung pada kunci', function () {
        expect((new IdentifierHasher('a'))->hash('10.0.0.1'))
            ->not->toBe((new IdentifierHasher('b'))->hash('10.0.0.1'));
    });

    it('mengembalikan null untuk nilai kosong', function (?string $value) {
        expect((new IdentifierHasher('kunci'))->hash($value))->toBeNull();
    })->with([null, '']);
});

describe('MetadataSanitizer', function () {
    it('membuang kunci sensitif termasuk yang bersarang', function () {
        $clean = (new MetadataSanitizer)->sanitize([
            'password' => 'x',
            'new_password' => 'x',
            'access_token' => 'x',
            'client_secret' => 'x',
            'apiKey' => 'x',
            'remember_token' => 'x',
            'recovery_codes' => ['x'],
            'guard' => 'web',
            'context' => ['secret' => 'x', 'module' => 'hub'],
            0 => 'nilai berindeks',
        ]);

        expect($clean)->toBe([
            'guard' => 'web',
            'context' => ['module' => 'hub'],
            0 => 'nilai berindeks',
        ]);
    });
});
