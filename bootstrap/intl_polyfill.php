<?php

/**
 * Polyfill for environments where PHP was built without ext-intl (e.g. CLI development environments).
 * Polyfills NumberFormatter and Illuminate\Support\extension_loaded to ensure Laravel & Filament
 * number and currency formatting functions smoothly without crashing.
 */

namespace Illuminate\Support {
    if (! function_exists('Illuminate\Support\extension_loaded')) {
        function extension_loaded($name): bool
        {
            if ($name === 'intl') {
                return true;
            }

            return \extension_loaded($name);
        }
    }
}

namespace {
    if (! class_exists('NumberFormatter')) {
        class NumberFormatter
        {
            public const DECIMAL = 1;

            public const CURRENCY = 2;

            public const PERCENT = 3;

            public const SCIENTIFIC = 4;

            public const SPELLOUT = 5;

            public const ORDINAL = 6;

            public const DURATION = 7;

            public const NUMBERING_SYSTEM = 8;

            public const PATTERN_DECIMAL = 9;

            public const CURRENCY_CODE = 10;

            public const DEFAULT_STYLE = 1;

            public const PARSE_INT_ONLY = 0;

            public const GROUPING_USED = 1;

            public const DECIMAL_ALWAYS_SHOWN = 2;

            public const MAX_INTEGER_DIGITS = 3;

            public const MIN_INTEGER_DIGITS = 4;

            public const INTEGER_DIGITS = 5;

            public const MAX_FRACTION_DIGITS = 6;

            public const MIN_FRACTION_DIGITS = 7;

            public const FRACTION_DIGITS = 8;

            public const MULTIPLIER = 9;

            public const GROUPING_SIZE = 10;

            public const ROUNDING_MODE = 11;

            public const ROUNDING_INCREMENT = 12;

            public const FORMAT_WIDTH = 13;

            public const PADDING_POSITION = 14;

            public const SECONDARY_GROUPING_SIZE = 15;

            public const SIGNIFICANT_DIGITS_USED = 16;

            public const MIN_SIGNIFICANT_DIGITS = 17;

            public const MAX_SIGNIFICANT_DIGITS = 18;

            public const LENIENT_PARSE = 19;

            public const TYPE_DEFAULT = 1;

            public const TYPE_INT32 = 1;

            public const TYPE_INT64 = 2;

            public const TYPE_DOUBLE = 3;

            public const TYPE_CURRENCY = 4;

            protected string $locale;

            protected int $style;

            protected array $attributes = [];

            protected array $textAttributes = [];

            public function __construct(string $locale, int $style = self::DECIMAL, string $pattern = '')
            {
                $this->locale = $locale;
                $this->style = $style;
            }

            public static function create(string $locale, int $style = self::DECIMAL, string $pattern = ''): static
            {
                return new static($locale, $style, $pattern);
            }

            public function setAttribute(int $attribute, int|float $value): bool
            {
                $this->attributes[$attribute] = $value;

                return true;
            }

            public function getAttribute(int $attribute): int|float|false
            {
                return $this->attributes[$attribute] ?? false;
            }

            public function setTextAttribute(int $attribute, string $value): bool
            {
                $this->textAttributes[$attribute] = $value;

                return true;
            }

            public function getTextAttribute(int $attribute): string|false
            {
                return $this->textAttributes[$attribute] ?? false;
            }

            public function setSymbol(int $symbol, string $value): bool
            {
                return true;
            }

            public function getSymbol(int $symbol): string|false
            {
                return '';
            }

            public function format(int|float $num, int $type = self::TYPE_DEFAULT): string|false
            {
                $precision = $this->attributes[self::FRACTION_DIGITS] ?? ($this->attributes[self::MAX_FRACTION_DIGITS] ?? 0);
                $isIndonesian = str_starts_with(strtolower($this->locale), 'id');
                $decPoint = $isIndonesian ? ',' : '.';
                $thousandsSep = $isIndonesian ? '.' : ',';

                $formatted = number_format($num, (int) $precision, $decPoint, $thousandsSep);

                if ($this->style === self::CURRENCY) {
                    $currency = $this->textAttributes[self::CURRENCY_CODE] ?? 'IDR';
                    if ($currency === 'IDR' || $isIndonesian) {
                        return 'Rp '.$formatted;
                    }

                    return $currency.' '.$formatted;
                }

                if ($this->style === self::PERCENT) {
                    return $formatted.'%';
                }

                return $formatted;
            }

            public function formatCurrency(float $num, string $currency): string|false
            {
                $this->textAttributes[self::CURRENCY_CODE] = $currency;
                $previousStyle = $this->style;
                $this->style = self::CURRENCY;
                $result = $this->format($num);
                $this->style = $previousStyle;

                return $result;
            }

            public function parse(string $string, int $type = self::TYPE_DOUBLE, int &$offset = 0): int|float|false
            {
                $cleaned = preg_replace('/[^\d.,-]/', '', $string);
                if (str_contains($cleaned, ',') && ! str_contains($cleaned, '.')) {
                    $cleaned = str_replace(',', '.', $cleaned);
                } else {
                    $cleaned = str_replace(',', '', $cleaned);
                }

                return is_numeric($cleaned) ? (float) $cleaned : false;
            }
        }
    }
}
