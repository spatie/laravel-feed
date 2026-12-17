<?php

namespace Spatie\Feed\Helpers;

class Cdata
{
    public static function out(string $data): string
    {
        // See https://www.w3.org/TR/REC-xml/#dt-cdsection
        $replace = [
            '<!CDATA[' => '', // CDATA cannot be nested.
            ']]>' => ']]]]><![CDATA[>', // CDEnd can't occur inside a section, and entities aren't decoded there: end the section before its '>' and start a new one.
        ];

        // XML 1.0 doesn't allow these control characters anywhere, not even in a CDATA section,
        // so a single one (a vertical tab pasted from Word, say) makes the whole feed unreadable.
        $data = (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $data);

        return '<![CDATA[' . str_replace(array_keys($replace), array_values($replace), $data) . ']]>';
    }
}
