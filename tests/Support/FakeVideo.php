<?php

namespace Tests\Support;

/**
 * Builds tiny but structurally real video files for tests: the container headers a real encoder writes
 * (so type sniffing and duration reading work), followed by filler instead of encoded frames.
 */
class FakeVideo
{
    /**
     * An MP4 (or QuickTime with $brand "qt  ") whose movie header says it lasts $seconds.
     */
    public static function mp4(float $seconds, int $padBytes = 2048, string $brand = 'isom', bool $moovAtEnd = false): string
    {
        $ftyp = self::box('ftyp', $brand."\x00\x00\x02\x00".$brand.'iso2mp41');
        $timescale = 1000;
        $mvhd = self::box('mvhd', "\x00\x00\x00\x00".pack('NNNN', 0, 0, $timescale, (int) round($seconds * $timescale)).str_repeat("\x00", 80));
        $moov = self::box('moov', $mvhd);
        $mdat = self::box('mdat', str_repeat("\x00", $padBytes));

        return $moovAtEnd ? $ftyp.$mdat.$moov : $ftyp.$moov.$mdat;
    }

    /**
     * A WebM file whose Segment → Info says it lasts $seconds. Without a duration (like many browser
     * recordings) when $seconds is null.
     */
    public static function webm(?float $seconds, int $padBytes = 2048): string
    {
        $ebml = self::element("\x1A\x45\xDF\xA3",
            self::element("\x42\x86", "\x01").
            self::element("\x42\xF7", "\x01").
            self::element("\x42\xF2", "\x04").
            self::element("\x42\xF3", "\x08").
            self::element("\x42\x82", 'webm').
            self::element("\x42\x87", "\x04").
            self::element("\x42\x85", "\x02")
        );

        $info = self::element("\x2A\xD7\xB1", "\x0F\x42\x40");
        if ($seconds !== null) {
            $info .= self::element("\x44\x89", pack('E', $seconds * 1000));
        }

        $segment = self::element("\x15\x49\xA9\x66", $info).self::element("\x1F\x43\xB6\x75", str_repeat("\x00", $padBytes));

        return $ebml.self::element("\x18\x53\x80\x67", $segment);
    }

    private static function box(string $type, string $payload): string
    {
        return pack('N', strlen($payload) + 8).$type.$payload;
    }

    private static function element(string $id, string $payload): string
    {
        $length = strlen($payload);

        // Small elements use a 1-byte size (as encoders write them, and as type sniffing expects); larger
        // ones an 8-byte size (0x01 marker then 7 bytes of length).
        $size = $length < 0x7F ? chr(0x80 | $length) : "\x01".substr(pack('J', $length), 1);

        return $id.$size.$payload;
    }
}
