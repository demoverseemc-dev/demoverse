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

    /**
     * A fragmented MP4 like browsers (MediaRecorder) and live recorders write: the movie header says 0, the
     * track header covers only the first fragment, and the real length lives in the fragments.
     */
    public static function fragmentedMp4(float $seconds, int $fragments = 4): string
    {
        $timescale = 30000;
        $frameTicks = 1000; // 30 fps
        $frames = (int) round($seconds * $timescale / $frameTicks);
        $perFragment = (int) ceil($frames / $fragments);

        $ftyp = self::box('ftyp', 'isom'."\x00\x00\x02\x00".'isomiso6mp41');
        $mvhd = self::box('mvhd', "\x00\x00\x00\x00".pack('NNNN', 0, 0, 1000, 0).str_repeat("\x00", 80));
        $tkhd = self::box('tkhd', "\x00\x00\x00\x03".pack('NNN', 0, 0, 1).str_repeat("\x00", 68));
        $mdhd = self::box('mdhd', "\x00\x00\x00\x00".pack('NNNN', 0, 0, $timescale, $perFragment * $frameTicks / 10)."\x55\xC4\x00\x00");
        $hdlr = self::box('hdlr', "\x00\x00\x00\x00".pack('N', 0).'vide'.str_repeat("\x00", 12)."VideoHandler\x00");
        $trak = self::box('trak', $tkhd.self::box('mdia', $mdhd.$hdlr));
        $trex = self::box('trex', "\x00\x00\x00\x00".pack('NNNNN', 1, 1, 0, 0, 0));
        $moov = self::box('moov', $mvhd.$trak.self::box('mvex', $trex));

        $body = '';
        $decodeTime = 0;
        for ($fragment = 0; $fragment < $fragments && $frames > 0; $fragment++) {
            $count = min($perFragment, $frames);
            $frames -= $count;
            $tfhd = self::box('tfhd', "\x00\x02\x00\x00".pack('N', 1));
            $tfdt = self::box('tfdt', "\x01\x00\x00\x00".pack('J', $decodeTime));
            // Flags 0x000301: data offset, then a duration and a size per sample.
            $trun = self::box('trun', "\x00\x00\x03\x01".pack('NN', $count, 0).str_repeat(pack('NN', $frameTicks, 16), $count));
            $body .= self::box('moof', self::box('mfhd', "\x00\x00\x00\x00".pack('N', $fragment + 1)).self::box('traf', $tfhd.$tfdt.$trun));
            $body .= self::box('mdat', str_repeat("\x00", 16 * $count));
            $decodeTime += $count * $frameTicks;
        }

        return $ftyp.$moov.$body;
    }

    /**
     * A WebM file as browser MediaRecorder writes it: no Duration in Info, and a Segment and Clusters of
     * "unknown" size. The length is only known from the last frame's timestamp.
     */
    public static function liveWebm(float $seconds, int $clusters = 3): string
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
        $info = self::element("\x15\x49\xA9\x66", self::element("\x2A\xD7\xB1", "\x0F\x42\x40"));
        $unknownSize = "\x01\xFF\xFF\xFF\xFF\xFF\xFF\xFF";

        $totalMs = (int) round($seconds * 1000);
        // Block timestamps are 16-bit offsets, so (like real encoders) start a new cluster at least every 30 s.
        $perCluster = (int) ceil($totalMs / max($clusters, (int) ceil($seconds / 30)));
        $body = '';
        for ($start = 0; $start < $totalMs; $start += $perCluster) {
            $cluster = self::element("\xE7", pack('N', $start));
            for ($offset = 0; $offset < $perCluster && $start + $offset <= $totalMs; $offset += 100) {
                $cluster .= self::element("\xA3", "\x81".pack('n', $offset)."\x80".str_repeat("\x00", 8));
            }
            $body .= "\x1F\x43\xB6\x75".$unknownSize.$cluster;
        }

        return $ebml."\x18\x53\x80\x67".$unknownSize.$info.$body;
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
