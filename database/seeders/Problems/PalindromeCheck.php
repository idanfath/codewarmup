<?php

namespace Database\Seeders\Problems;

use App\Enums\Difficulty;

class PalindromeCheck extends SeedProblem
{
    public function attributes(): array
    {
        return [
            'title' => 'Cek Palindrom',
            'difficulty' => Difficulty::Easy,
            'topics' => ['Implementasi', 'Palindrom'],
            'idea_summary' => 'Periksa apakah sebuah baris teks membentuk palindrom bila hanya huruf yang dihitung dan huruf besar/kecil dianggap sama.',
            'statement_md' => <<<'MD'
Diberikan satu baris teks **s**. Tentukan apakah **s** merupakan **palindrom** (dibaca sama dari depan maupun belakang) jika kamu **hanya mempertimbangkan huruf** (`a–z`, `A–Z`) dan **mengabaikan perbedaan huruf besar dan kecil**.

Semua karakter selain huruf (seperti spasi, angka, dan tanda baca) diabaikan. Jika setelah disaring tidak ada huruf yang tersisa, anggap teks tersebut palindrom.

## Format Input
Satu baris teks **s**.

## Format Output
Cetak `YA` jika teks tersebut merupakan palindrom, atau `TIDAK` jika bukan.

## Batasan
- 1 ≤ panjang s ≤ 10⁵
- s hanya berisi karakter ASCII yang dapat dicetak (huruf, angka, spasi, dan tanda baca) dan tidak diawali atau diakhiri spasi.
MD,
            'hints' => [
                'Saring karakter bukan huruf terlebih dahulu, lalu ubah semua huruf ke huruf kecil (atau gunakan dua penunjuk dari ujung kiri dan kanan).',
                'Dengan dua penunjuk l = 0 dan r = |s| − 1, geser l ke kanan melewati karakter bukan huruf dan r ke kiri melewati karakter bukan huruf.',
                'Bandingkan huruf kecil di posisi l dan r. Jika berbeda, langsung cetak TIDAK. Jika kedua penunjuk bertemu tanpa perbedaan, cetak YA.',
            ],
            'editorial_md' => <<<'MD'
Pendekatan paling langsung adalah membuat string baru `t` berisi seluruh huruf dari **s** yang sudah diubah ke huruf kecil, lalu membalikkan `t` dan membandingkannya. Hati-hati dengan penggabungan string di dalam perulangan (misalnya `rev = c + rev`), karena pada banyak bahasa hal itu menyalin string berulang kali sehingga memakan waktu **O(|s|²)**.

Cara yang lebih hemat memori dan tetap **O(|s|)** adalah metode **dua penunjuk** langsung pada **s**:

1. Mulai dengan `l = 0` di awal string dan `r = |s| − 1` di akhir string.
2. Selama `l < r`:
   - Jika `s[l]` bukan huruf, naikkan `l`.
   - Jika `s[r]` bukan huruf, turunkan `r`.
   - Jika keduanya huruf, ubah ke huruf kecil dan bandingkan. Bila berbeda, jawabannya `TIDAK`. Bila sama, naikkan `l` dan turunkan `r`.
3. Jika perulangan selesai tanpa perbedaan, jawabannya `YA`.

Kompleksitas waktu **O(|s|)** dan memori tambahan **O(1)**.
MD,
            'reference_solution' => "s = input()\nl, r = 0, len(s) - 1\nok = True\nwhile l < r:\n    if not s[l].isalpha():\n        l += 1\n    elif not s[r].isalpha():\n        r -= 1\n    elif s[l].lower() != s[r].lower():\n        ok = False\n        break\n    else:\n        l += 1\n        r -= 1\nprint('YA' if ok else 'TIDAK')\n",
            'brute_force_solution' => "s = input()\nletters = ''\nfor c in s:\n    if c.isalpha():\n        letters = letters + c.lower()\nrev = ''\nfor c in letters:\n    rev = c + rev\nprint('YA' if letters == rev else 'TIDAK')\n",
            'time_limit_ms' => 1000,
        ];
    }

    public function smallInputs(): array
    {
        return [
            "Kasur ini rusak\n",
            "A man, a plan, a canal: Panama!\n",
            "Belajar koding\n",
            "a\n",
            "12345!?\n",
            "AbBa\n",
            "abca\n",
        ];
    }

    public function largeInputs(): array
    {
        mt_srand(41);
        $letters = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $noise = '0123456789 ,.!?:-';
        $half = [];

        for ($i = 0; $i < 40000; $i++) {
            $half[] = $letters[mt_rand(0, strlen($letters) - 1)];
        }

        $palindrome = '';
        $mirrored = array_merge($half, array_reverse($half));

        foreach ($mirrored as $i => $ch) {
            if ($i > 0 && mt_rand(0, 4) === 0) {
                $palindrome .= $noise[mt_rand(0, strlen($noise) - 1)];
            }

            $palindrome .= mt_rand(0, 1) === 0 ? strtolower($ch) : strtoupper($ch);
        }

        $palindrome = 'A'.substr($palindrome, 0, 99998).'a';

        $almostPalindrome = $palindrome;
        $mid = intdiv(strlen($almostPalindrome), 2);

        while (! ctype_alpha($almostPalindrome[$mid])) {
            $mid++;
        }

        $almostPalindrome[$mid] = strtolower($almostPalindrome[$mid]) === 'z' ? 'y' : 'z';

        $alphabet = $letters.$noise;
        $randomText = '';

        for ($i = 0; $i < 99998; $i++) {
            $randomText .= $alphabet[mt_rand(0, strlen($alphabet) - 1)];
        }

        mt_srand();

        return [
            $palindrome."\n",
            $almostPalindrome."\n",
            'X'.$randomText."Y\n",
        ];
    }

    public function solve(string $input): string
    {
        $clean = preg_replace('/[^a-z]/', '', strtolower(rtrim($input, "\r\n")));

        return ($clean === strrev($clean) ? 'YA' : 'TIDAK')."\n";
    }
}
