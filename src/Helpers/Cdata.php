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

        return '<![CDATA[' . str_replace(array_keys($replace), array_values($replace), $data) . ']]>';
    }
}
