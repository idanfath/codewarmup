<?php

namespace Database\Seeders\Problems;

use App\Enums\Difficulty;

class LongestSubarraySumAtMostS extends SeedProblem
{
    public function attributes(): array
    {
        return [
            'title' => 'Subarray Terpanjang',
            'difficulty' => Difficulty::Medium,
            'topics' => ['Sliding window', 'Two pointers'],
            'idea_summary' => 'Cari panjang subarray berurutan terpanjang dengan jumlah elemen paling banyak s pada array bilangan tak negatif.',
            'statement_md' => <<<'MD'
Diberikan **n** bilangan bulat tak negatif a₁, a₂, …, aₙ dan sebuah bilangan bulat **s**. Cari panjang maksimum dari **subarray berurutan** (segmen aₗ, aₗ₊₁, …, aᵣ) yang jumlah seluruh elemennya **tidak melebihi s**.

Jika tidak ada subarray tidak kosong yang memenuhi, cetak `0`.

## Format Input
- Baris pertama: dua bilangan bulat **n** dan **s**.
- Baris kedua: **n** bilangan bulat tak negatif a₁, a₂, …, aₙ.

## Format Output
Satu bilangan bulat: panjang maksimum subarray berurutan dengan jumlah ≤ **s** (atau `0` jika tidak ada).

## Batasan
- 1 ≤ n ≤ 10⁵
- 0 ≤ s ≤ 10¹⁴
- 0 ≤ aᵢ ≤ 10⁹
MD,
            'hints' => [
                'Mencoba semua pasangan (l, r) butuh O(n²). Bisakah kita memanfaatkan fakta bahwa semua aᵢ ≥ 0?',
                'Karena semua elemen tak negatif, memperpanjang jendela ke kanan hanya menambah (atau mempertahankan) jumlahnya, sedangkan menggeser batas kiri ke kanan hanya mengurangi (atau mempertahankan) jumlahnya.',
                'Gunakan sliding window (two pointers): majukan batas kanan satu per satu, dan selama jumlah jendela > s, geser batas kiri ke kanan. Simpan panjang maksimum r − l + 1.',
            ],
            'editorial_md' => <<<'MD'
Pendekatan naif memeriksa setiap indeks awal **l** dan memperpanjang indeks akhir **r** selama jumlahnya masih `≤ s` (atau mencoba semua pasangan `(l, r)`), yang memakan waktu **O(n²)** pada kasus terburuk.

Karena seluruh elemen bernilai **tak negatif** (`aᵢ ≥ 0`), jumlah subarray bersifat monoton saat kita memperlebar atau mempersempit segmen. Ini memungkinkan teknik **sliding window** (two pointers) dalam **O(n)**:

1. Mulai dengan `l = 0`, `jumlah = 0`, dan `terbaik = 0`.
2. Untuk setiap `r` dari `0` sampai `n − 1`:
   - Tambahkan `a[r]` ke `jumlah`.
   - Selama `jumlah > s`, kurangi `a[l]` dari `jumlah` dan naikkan `l`.
   - Perbarui `terbaik = max(terbaik, r − l + 1)`.

Jika `a[r] > s`, perulangan `while` akan menggeser `l` hingga `l = r + 1` dan `jumlah = 0 ≤ s`, sehingga `r − l + 1 = 0` — otomatis menangani kasus elemen tunggal yang sudah melebihi **s**.

Setiap indeks masuk dan keluar dari jendela paling banyak satu kali, jadi kompleksitas waktu **O(n)** dan memori tambahan **O(1)** (di luar array input). Gunakan tipe 64-bit untuk `s` dan `jumlah`.
MD,
            'reference_solution' => "import sys\ndata = sys.stdin.buffer.read().split()\nn = int(data[0])\ns = int(data[1])\na = [int(x) for x in data[2 : 2 + n]]\nleft = 0\ncur = 0\nbest = 0\nfor right, val in enumerate(a):\n    cur += val\n    while cur > s:\n        cur -= a[left]\n        left += 1\n    length = right - left + 1\n    if length > best:\n        best = length\nprint(best)\n",
            'brute_force_solution' => "n, s = map(int, input().split())\na = list(map(int, input().split()))\nbest = 0\nfor i in range(n):\n    cur = 0\n    for j in range(i, n):\n        cur += a[j]\n        if cur > s:\n            break\n        best = max(best, j - i + 1)\nprint(best)\n",
            'time_limit_ms' => 1000,
        ];
    }

    public function smallInputs(): array
    {
        return [
            "6 7\n2 1 5 1 3 2\n",
            "5 4\n5 1 2 1 4\n",
            "4 0\n5 0 0 3\n",
            "3 2\n5 6 7\n",
            "1 10\n10\n",
            "5 1000000000000\n1000000000 1000000000 1000000000 1000000000 1000000000\n",
        ];
    }

    public function largeInputs(): array
    {
        return [
            "100000 50000000\n".self::line(self::randomInts(61, 100000, 0, 2000)),
            "100000 100000000000000\n".self::line(self::randomInts(62, 100000, 0, 1000000000)),
            "100000 0\n".self::line(self::randomInts(63, 100000, 0, 1)),
        ];
    }

    public function solve(string $input): string
    {
        $numbers = self::ints($input);
        $n = $numbers[0];
        $s = $numbers[1];
        $a = array_slice($numbers, 2, $n);
        $left = 0;
        $cur = 0;
        $best = 0;

        for ($right = 0; $right < $n; $right++) {
            $cur += $a[$right];

            while ($cur > $s) {
                $cur -= $a[$left];
                $left++;
            }

            $length = $right - $left + 1;

            if ($length > $best) {
                $best = $length;
            }
        }

        return $best."\n";
    }
}
