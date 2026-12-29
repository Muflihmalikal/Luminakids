<?php

namespace App\Support;

class HtmlSoal
{
    private const TAG = 'p|br|strong|em|u|s|ol|ul|li|sub|sup';

    // Semua di-escape, lalu hanya tag di daftar (tanpa atribut apa pun) yang dipulihkan
    public static function bersih(?string $html): string
    {
        $html = str_replace('&nbsp;', ' ', (string) $html);
        $html = strip_tags($html, '<'.str_replace('|', '><', self::TAG).'>');
        $aman = htmlspecialchars($html, ENT_NOQUOTES, 'UTF-8', false);

        return preg_replace('/&lt;(\/?)('.self::TAG.')\b(?:(?!&gt;).)*&gt;/is', '<$1$2>', $aman);
    }
}