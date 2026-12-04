<?php

namespace Database\Seeders\Problems;

use App\Enums\Difficulty;

class CountVowels extends SeedProblem
{
    public function attributes(): array
    {
        return [
            'title' => 'Hitung Vokal',
            'difficulty' => Difficulty::Easy,
            'topics' => ['String'],
            'idea_summary' => 'Hitung jumlah huruf vokal (a, i, u, e, o; besar atau kecil) dalam satu baris teks.',
            'statement_md' => <<<'MD'
Diberikan satu baris teks. Hitung berapa banyak huruf vokal di dalamnya.

Huruf vokal adalah **a, i, u, e, o**, baik huruf kecil maupun huruf besar. Karakter lain (konsonan, angka, spasi, tanda baca) tidak dihitung.

## Format Input
Satu baris teks **s**.

## Format Output
Satu bilangan bulat: banyaknya huruf vokal di **s**.

## Batasan
- 1 ≤ panjang s ≤ 10⁵
- s hanya berisi huruf, angka, spasi, dan tanda baca. s tidak diawali atau diakhiri spasi.
MD,
            'hints' => [
                'Periksa karakter satu per satu.',
                'Ubah dulu karakternya ke huruf kecil, lalu cek apakah termasuk "aiueo".',
                'Baca satu baris penuh, bukan per kata, karena teksnya bisa berisi spasi.',
            ],
            'editorial_md' => <<<'MD'
Telusuri setiap karakter, ubah ke huruf kecil, lalu tambah penghitung bila karakternya ada di himpunan `{a, i, u, e, o}`. Kompleksitas **O(|s|)**.

Kesalahan yang sering terjadi: membaca input per kata (misalnya `cin >> s` di C++ atau `Scanner.next()` di Java), sehingga hanya kata pertama yang terhitung. Pakai `getline`, `nextLine`, atau `input()` untuk membaca satu baris penuh.
MD,
            'reference_solution' => "s = input()\nprint(sum(1 for c in s.lower() if c in 'aiueo'))\n",
            'brute_force_solution' => "s = input()\ncount = 0\nfor c in s:\n    if c in 'aiueoAIUEO':\n        count += 1\nprint(count)\n",
            'time_limit_ms' => 1000,
        ];
    }

    public function smallInputs(): array
    {
        return [
            "Belajar coding setiap hari\n",
            "AIUEO aiueo\n",
            "x\n",
            "Rhythm 2026!\n",
            "Satu, dua, TIGA... empat?\n",
            "a\n",
        ];
    }

    public function largeInputs(): array
    {
        mt_srand(21);
        $alphabet = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789 ,.!?';
        $text = '';

        for ($i = 0; $i < 100000; $i++) {
            $text .= $alphabet[mt_rand(0, strlen($alphabet) - 1)];
        }

        mt_srand();
        $text = 'X'.substr(trim($text), 1, 99998).'Y';

        return [
            $text."\n",
            str_repeat('Ou', 50000)."\n",
        ];
    }

    public function solve(string $input): string
    {
        return preg_match_all('/[aiueo]/i', rtrim($input, "\n"))."\n";
    }
}
