import type { LanguageId } from '@/components/brand/languages';

/** Sample stdin that works with every starter below. */
export const STARTER_STDIN = '3 4\n';

/**
 * Starter code per language: read two numbers from stdin, print their sum.
 * Each one shows the usual way to read input in that language.
 */
export const starters: Record<LanguageId, string> = {
    python: `# Baca dua angka dari input, lalu cetak jumlahnya.
a, b = map(int, input().split())
print(a + b)
`,
    cpp: `#include <iostream>
using namespace std;

int main() {
    // Baca dua angka dari input, lalu cetak jumlahnya.
    int a, b;
    cin >> a >> b;
    cout << a + b << "\\n";
    return 0;
}
`,
    c: `#include <stdio.h>

int main(void) {
    /* Baca dua angka dari input, lalu cetak jumlahnya. */
    int a, b;
    scanf("%d %d", &a, &b);
    printf("%d\\n", a + b);
    return 0;
}
`,
    java: `import java.util.Scanner;

public class Main {
    public static void main(String[] args) {
        // Baca dua angka dari input, lalu cetak jumlahnya.
        Scanner in = new Scanner(System.in);
        int a = in.nextInt();
        int b = in.nextInt();
        System.out.println(a + b);
    }
}
`,
    javascript: `// Baca dua angka dari input, lalu cetak jumlahnya.
const input = require('fs').readFileSync(0, 'utf8').trim();
const [a, b] = input.split(/\\s+/).map(Number);
console.log(a + b);
`,
    go: `package main

import "fmt"

func main() {
	// Baca dua angka dari input, lalu cetak jumlahnya.
	var a, b int
	fmt.Scan(&a, &b)
	fmt.Println(a + b)
}
`,
};
