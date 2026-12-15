<?php

namespace App\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Symfony\Component\HtmlSanitizer\Visitor\AttributeSanitizer\AttributeSanitizerInterface;

/**
 * Atribut style dari TinyMCE hanya boleh memuat properti format teks/tabel.
 * Properti lain (position, z-index, top, ...) bisa dipakai menutupi halaman
 * admin dengan overlay palsu, dan url()/expression() bisa memuat sumber luar.
 */
class StyleAttributeSanitizer implements AttributeSanitizerInterface
{
    private const ALLOWED = [
        'color', 'background-color', 'text-align', 'font-weight', 'font-style', 'text-decoration',
        'padding-left', 'list-style-type', 'width', 'height', 'border-collapse', 'vertical-align', 'float',
    ];

    private const FORBIDDEN_IN_VALUE = ['url(', 'expression', '\\', '/*', '@', '<'];

    public function getSupportedElements(): ?array
    {
        return null;
    }

    public function getSupportedAttributes(): ?array
    {
        return ['style'];
    }

    public function sanitizeAttribute(string $element, string $attribute, string $value, HtmlSanitizerConfig $config): ?string
    {
        $kept = [];

        foreach (explode(';', $value) as $declaration) {
            if (! str_contains($declaration, ':')) {
                continue;
            }

            [$property, $propertyValue] = array_map('trim', explode(':', $declaration, 2));
            $property = strtolower($property);

            if ($propertyValue === '' || ! $this->isAllowedProperty($property) || $this->hasForbiddenValue($propertyValue)) {
                continue;
            }

            $kept[] = $property . ': ' . $propertyValue;
        }

        return $kept === [] ? null : implode('; ', $kept) . ';';
    }

    private function isAllowedProperty(string $property): bool
    {
        return in_array($property, self::ALLOWED, true)
            || preg_match('/^border(-[a-z]+)*$/', $property) === 1;
    }

    private function hasForbiddenValue(string $value): bool
    {
        $lower = strtolower($value);

        foreach (self::FORBIDDEN_IN_VALUE as $needle) {
            if (str_contains($lower, $needle)) {
                return true;
            }
        }

        return false;
    }
}
