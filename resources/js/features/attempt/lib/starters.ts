import type { LanguageId } from '@/components/brand/languages';

/**
 * Fixed starter per language for problems (SRS 6.3): reads the whole input
 * and leaves the solution to the user. Not written by AI.
 */
export const problemStarters: Record<LanguageId, string> = {
    python: `import sys

def main():
    data = sys.stdin.read().split()
    # Tulis solusimu di sini.


main()
`,
    cpp: `#include <bits/stdc++.h>
using namespace std;

int main() {
    ios::sync_with_stdio(false);
    cin.tie(nullptr);

    // Tulis solusimu di sini.

    return 0;
}
`,
    c: `#include <stdio.h>

int main(void) {
    /* Tulis solusimu di sini. */

    return 0;
}
`,
    java: `import java.io.*;
import java.util.*;

public class Main {
    public static void main(String[] args) throws IOException {
        BufferedReader in = new BufferedReader(new InputStreamReader(System.in));
        // Tulis solusimu di sini.
    }
}
`,
    javascript: `const data = require('fs').readFileSync(0, 'utf8').trim().split(/\\s+/);

// Tulis solusimu di sini.
`,
    go: `package main

import (
	"bufio"
	"fmt"
	"os"
)

func main() {
	in := bufio.NewReader(os.Stdin)
	out := bufio.NewWriter(os.Stdout)
	defer out.Flush()

	// Tulis solusimu di sini.
	_ = in
	fmt.Fprint(out, "")
}
`,
};
