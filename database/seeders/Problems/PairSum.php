<?php

namespace Database\Seeders\Problems;

use App\Enums\Difficulty;

class PairSum extends SeedProblem
{
    public function attributes(): array
    {
        return [
            'title' => 'Pasangan Berjumlah K',
            'difficulty' => Difficulty::Medium,
            'topics' => ['Hashing', 'Array'],
            'idea_summary' => 'Hitung banyak pasangan indeks i < j dengan a_i + a_j = k.',
            'statement_md' => <<<'MD'
Diberikan **n** bilangan bulat a₁, …, aₙ dan bilangan bulat **k**. Hitung banyak pasangan indeks **(i, j)** dengan **i < j** dan **aᵢ + aⱼ = k**.

Dua pasangan dianggap berbeda bila indeksnya berbeda, walaupun nilainya sama.

## Format Input
- Baris pertama: dua bilangan bulat **n** dan **k**.
- Baris kedua: **n** bilangan bulat a₁, …, aₙ.

## Format Output
Satu bilangan bulat: banyak pasangan.

## Batasan
- 1 ≤ n ≤ 10⁵
- −10⁹ ≤ aᵢ, k ≤ 10⁹
MD,
            'hints' => [
                'Mencoba semua pasangan butuh sekitar n²/2 operasi. Untuk n = 10⁵ itu terlalu lambat.',
                'Saat membaca aⱼ, pasangannya harus bernilai k − aⱼ. Berapa kali nilai itu sudah muncul sebelumnya?',
                'Simpan jumlah kemunculan tiap nilai di hash map. Jawabannya bisa sampai sekitar 5·10⁹, jadi pakai tipe 64-bit.',
            ],
            'editorial_md' => <<<'MD'
Cara langsung mengecek semua pasangan (i, j) butuh **O(n²)**, sekitar 5·10⁹ operasi untuk n = 10⁵. Terlalu lambat.

Lebih cepat: telusuri dari kiri. Saat berada di **aⱼ**, semua pasangan yang valid adalah indeks i sebelumnya dengan **aᵢ = k − aⱼ**. Jadi simpan `hitung[nilai]` di hash map:

1. `jawaban += hitung[k − aⱼ]`
2. `hitung[aⱼ] += 1`

Urutan dua langkah itu penting: kalau dibalik, aⱼ bisa dipasangkan dengan dirinya sendiri saat aⱼ = k/2.

Kompleksitas **O(n)**. Jawaban terbesar terjadi bila semua bilangan sama dan 2·aᵢ = k: n(n−1)/2 ≈ 5·10⁹, melebihi `int` 32-bit.
MD,
            'reference_solution' => "n, k = map(int, input().split())\na = list(map(int, input().split()))\nseen = {}\ntotal = 0\nfor x in a:\n    total += seen.get(k - x, 0)\n    seen[x] = seen.get(x, 0) + 1\nprint(total)\n",
            'brute_force_solution' => "n, k = map(int, input().split())\na = list(map(int, input().split()))\nprint(sum(1 for i in range(n) for j in range(i + 1, n) if a[i] + a[j] == k))\n",
            'time_limit_ms' => 1000,
        ];
    }

    public function smallInputs(): array
    {
        return [
            "5 6\n1 5 3 3 2\n",
            "4 10\n1 2 3 4\n",
            "1 2\n1\n",
            "4 4\n2 2 2 2\n",
            "6 0\n-3 3 0 0 5 -5\n",
            "3 -2000000000\n-1000000000 -1000000000 7\n",
        ];
    }

    public function largeInputs(): array
    {
        return [
            "100000 2\n".self::line(array_fill(0, 100000, 1)),
            "100000 100\n".self::line(self::randomInts(31, 100000, 0, 100)),
            "100000 7\n".self::line(self::randomInts(32, 100000, -1000000000, 1000000000)),
        ];
    }

    public function solve(string $input): string
    {
        $numbers = self::ints($input);
        $k = $numbers[1];
        $seen = [];
        $total = 0;

        foreach (array_slice($numbers, 2) as $x) {
            $total += $seen[$k - $x] ?? 0;
            $seen[$x] = ($seen[$x] ?? 0) + 1;
        }

        return $total."\n";
    }
}
