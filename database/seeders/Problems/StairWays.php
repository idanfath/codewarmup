<?php

namespace Database\Seeders\Problems;

use App\Enums\Difficulty;

class StairWays extends SeedProblem
{
    private const MOD = 1000000007;

    public function attributes(): array
    {
        return [
            'title' => 'Naik Tangga',
            'difficulty' => Difficulty::Medium,
            'topics' => ['Dynamic programming'],
            'idea_summary' => 'Hitung banyak cara naik n anak tangga bila setiap langkah naik 1 atau 2 anak tangga, modulo 10^9+7.',
            'statement_md' => <<<'MD'
Rina menaiki tangga dengan **n** anak tangga. Setiap langkah ia naik **1** atau **2** anak tangga. Ada berapa banyak urutan langkah berbeda supaya ia tepat sampai di anak tangga ke-n?

Contoh untuk n = 3, ada 3 cara:

```mermaid
graph LR
    A0((0)) -->|1| A1((1))
    A0 -->|2| A2((2))
    A1 -->|1| A2
    A1 -->|2| A3((3))
    A2 -->|1| A3
```

Cara-caranya: 1+1+1, 1+2, dan 2+1.

Jawabannya bisa sangat besar, jadi cetak sisa baginya terhadap **1 000 000 007**.

## Format Input
Satu bilangan bulat **n**.

## Format Output
Satu bilangan bulat: banyak cara, modulo 1 000 000 007.

## Batasan
- 1 ≤ n ≤ 10⁶
MD,
            'hints' => [
                'Langkah terakhir untuk sampai di anak tangga ke-n datang dari anak tangga n−1 atau n−2.',
                'Misalkan cara(i) = banyak cara sampai di anak tangga i. Maka cara(i) = cara(i−1) + cara(i−2).',
                'Rekursi tanpa menyimpan hasil akan terlalu lambat. Hitung dari bawah ke atas dengan perulangan, dan ambil modulo di setiap langkah.',
            ],
            'editorial_md' => <<<'MD'
Untuk sampai di anak tangga **i**, langkah terakhirnya pasti dari **i−1** (naik 1) atau dari **i−2** (naik 2). Jadi:

`cara(i) = cara(i−1) + cara(i−2)`, dengan `cara(0) = 1` dan `cara(1) = 1`.

Ini barisan Fibonacci yang bergeser satu.

```mermaid
graph LR
    C1["cara(1) = 1"] --> C2["cara(2) = 2"]
    C0["cara(0) = 1"] --> C2
    C1 --> C3["cara(3) = 3"]
    C2 --> C3
```

Rekursi langsung butuh waktu eksponensial karena nilai yang sama dihitung berulang kali. Dengan perulangan dari bawah ke atas dan dua variabel saja, kompleksitasnya **O(n)** waktu dan **O(1)** memori. Ambil modulo 10⁹+7 setiap penjumlahan supaya angkanya tidak meluap.
MD,
            'reference_solution' => "n = int(input())\na, b = 1, 1\nfor _ in range(n - 1):\n    a, b = b, (a + b) % 1000000007\nprint(b)\n",
            'brute_force_solution' => "import sys\nsys.setrecursionlimit(10000)\ndef ways(i):\n    if i <= 1:\n        return 1\n    return ways(i - 1) + ways(i - 2)\nprint(ways(int(input())) % 1000000007)\n",
            'time_limit_ms' => 1000,
        ];
    }

    public function smallInputs(): array
    {
        return ["3\n", "5\n", "1\n", "2\n", "10\n", "20\n"];
    }

    public function largeInputs(): array
    {
        return ["1000\n", "123456\n", "1000000\n"];
    }

    public function solve(string $input): string
    {
        $n = (int) trim($input);
        [$a, $b] = [1, 1];

        for ($i = 1; $i < $n; $i++) {
            [$a, $b] = [$b, ($a + $b) % self::MOD];
        }

        return $b."\n";
    }
}
