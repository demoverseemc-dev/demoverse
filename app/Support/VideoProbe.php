<?php

namespace App\Support;

/**
 * Reads a video's real duration from its container headers, without ffmpeg.
 *
 * - MP4 / QuickTime (ISO base media): the movie header box (moov → mvhd) holds a timescale and a duration.
 * - WebM / Matroska (EBML): Segment → Info holds TimecodeScale and Duration.
 *
 * Only headers are read (seeking past media data), so this is fast even for large files. Returns null when
 * the duration cannot be found, e.g. a corrupt file or a WebM recording that never wrote its duration.
 */
class VideoProbe
{
    private const MAX_BOXES = 4096;

    /**
     * Duration in seconds, or null when it cannot be read.
     */
    public static function duration(string $path, string $mime): ?float
    {
        $handle = @fopen($path, 'rb');

        if ($handle === false) {
            return null;
        }

        try {
            $seconds = $mime === 'video/webm' ? self::matroskaDuration($handle) : self::isoDuration($handle, 0, self::fileSize($path));
        } finally {
            fclose($handle);
        }

        return $seconds !== null && is_finite($seconds) && $seconds > 0 ? $seconds : null;
    }

    private static function fileSize(string $path): int
    {
        return (int) (@filesize($path) ?: 0);
    }

    /**
     * Walk ISO boxes in [$start, $end) looking for moov → mvhd.
     *
     * @param  resource  $handle
     */
    private static function isoDuration($handle, int $start, int $end, int $depth = 0): ?float
    {
        $offset = $start;
        $boxes = 0;

        while ($offset + 8 <= $end && $boxes++ < self::MAX_BOXES) {
            fseek($handle, $offset);
            $header = fread($handle, 8);

            if ($header === false || strlen($header) < 8) {
                return null;
            }

            $size = unpack('N', substr($header, 0, 4))[1];
            $type = substr($header, 4, 4);
            $headerLength = 8;

            if ($size === 1) {
                $large = fread($handle, 8);

                if ($large === false || strlen($large) < 8) {
                    return null;
                }

                $size = self::uint64($large);
                $headerLength = 16;
            } elseif ($size === 0) {
                $size = $end - $offset;
            }

            if ($size < $headerLength || $offset + $size > $end) {
                return null;
            }

            if ($type === 'moov' && $depth === 0) {
                return self::isoDuration($handle, $offset + $headerLength, $offset + $size, 1);
            }

            if ($type === 'mvhd' && $depth === 1) {
                return self::readMvhd($handle, $offset + $headerLength, $size - $headerLength);
            }

            $offset += $size;
        }

        return null;
    }

    /**
     * @param  resource  $handle
     */
    private static function readMvhd($handle, int $offset, int $length): ?float
    {
        fseek($handle, $offset);
        $data = fread($handle, min($length, 32));

        if ($data === false || strlen($data) < 20) {
            return null;
        }

        $version = ord($data[0]);

        if ($version === 1) {
            if (strlen($data) < 32) {
                return null;
            }

            $timescale = unpack('N', substr($data, 20, 4))[1];
            $duration = self::uint64(substr($data, 24, 8));
        } else {
            $timescale = unpack('N', substr($data, 12, 4))[1];
            $duration = unpack('N', substr($data, 16, 4))[1];
        }

        // All-ones means "unknown" in QuickTime files.
        if ($timescale === 0 || $duration === 0xFFFFFFFF) {
            return null;
        }

        return $duration / $timescale;
    }

    /**
     * EBML: header, then Segment → Info → (TimecodeScale, Duration).
     *
     * @param  resource  $handle
     */
    private static function matroskaDuration($handle): ?float
    {
        $header = self::readElementHeader($handle);

        if ($header === null || $header['id'] !== 0x1A45DFA3) {
            return null;
        }

        fseek($handle, $header['data'] + $header['size']);
        $segment = self::readElementHeader($handle);

        if ($segment === null || $segment['id'] !== 0x18538067) {
            return null;
        }

        $offset = $segment['data'];
        $elements = 0;

        while ($elements++ < self::MAX_BOXES) {
            fseek($handle, $offset);
            $element = self::readElementHeader($handle);

            if ($element === null || $element['size'] === null) {
                return null;
            }

            if ($element['id'] === 0x1549A966) {
                return self::readMatroskaInfo($handle, $element['data'], $element['size']);
            }

            // Media clusters come after Info; reaching one means Info was missing.
            if ($element['id'] === 0x1F43B675) {
                return null;
            }

            $offset = $element['data'] + $element['size'];
        }

        return null;
    }

    /**
     * @param  resource  $handle
     */
    private static function readMatroskaInfo($handle, int $start, int $length): ?float
    {
        $scale = 1_000_000;
        $duration = null;
        $offset = $start;
        $end = $start + $length;

        while ($offset < $end) {
            fseek($handle, $offset);
            $element = self::readElementHeader($handle);

            if ($element === null || $element['size'] === null || $element['size'] > 64) {
                if ($element !== null && $element['size'] !== null) {
                    $offset = $element['data'] + $element['size'];

                    continue;
                }

                break;
            }

            $value = $element['size'] > 0 ? fread($handle, $element['size']) : '';

            if ($value === false) {
                break;
            }

            if ($element['id'] === 0x2AD7B1 && $value !== '') {
                $scale = (int) hexdec(bin2hex($value));
            } elseif ($element['id'] === 0x4489) {
                $duration = match (strlen($value)) {
                    4 => unpack('G', $value)[1],
                    8 => unpack('E', $value)[1],
                    default => null,
                };
            }

            $offset = $element['data'] + $element['size'];
        }

        return $duration !== null && $scale > 0 ? $duration * $scale / 1_000_000_000 : null;
    }

    /**
     * Read an EBML element id (marker bits kept) and data size (null when "unknown").
     *
     * @param  resource  $handle
     * @return array{id: int, size: int|null, data: int}|null
     */
    private static function readElementHeader($handle): ?array
    {
        $id = self::readVint($handle, keepMarker: true, maxLength: 4);
        $size = $id === null ? null : self::readVint($handle, keepMarker: false, maxLength: 8);

        if ($id === null || $size === null) {
            return null;
        }

        return ['id' => $id['value'], 'size' => $size['unknown'] ? null : $size['value'], 'data' => (int) ftell($handle)];
    }

    /**
     * @param  resource  $handle
     * @return array{value: int, unknown: bool}|null
     */
    private static function readVint($handle, bool $keepMarker, int $maxLength): ?array
    {
        $first = fread($handle, 1);

        if ($first === false || $first === '') {
            return null;
        }

        $byte = ord($first);
        $length = 1;

        while ($length <= $maxLength && ($byte & (0x80 >> ($length - 1))) === 0) {
            $length++;
        }

        if ($length > $maxLength) {
            return null;
        }

        $rest = $length > 1 ? fread($handle, $length - 1) : '';

        if ($rest === false || strlen($rest) !== $length - 1) {
            return null;
        }

        $value = $keepMarker ? $byte : $byte & ((0xFF >> $length));
        $allOnes = ($byte & (0xFF >> $length)) === (0xFF >> $length);

        foreach ($rest === '' ? [] : str_split($rest) as $char) {
            $value = ($value << 8) | ord($char);
            $allOnes = $allOnes && ord($char) === 0xFF;
        }

        return ['value' => $value, 'unknown' => ! $keepMarker && $allOnes];
    }

    private static function uint64(string $bytes): int
    {
        $parts = unpack('N2', $bytes);

        return ($parts[1] << 32) | $parts[2];
    }
}
