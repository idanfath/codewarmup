<?php

namespace App\Services\Generation;

/**
 * One test in a draft: a literal input, or a Python script that prints the
 * input (for cases too large to write out).
 */
final readonly class DraftTest
{
    public function __construct(
        public ?string $input,
        public ?string $generator,
        public bool $small,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            input: isset($data['input']) && is_string($data['input']) ? $data['input'] : null,
            generator: isset($data['generator']) && is_string($data['generator']) && trim($data['generator']) !== '' ? $data['generator'] : null,
            small: (bool) ($data['small'] ?? false),
        );
    }

    /**
     * @return array{input: string|null, generator: string|null, small: bool}
     */
    public function toArray(): array
    {
        return ['input' => $this->input, 'generator' => $this->generator, 'small' => $this->small];
    }
}
