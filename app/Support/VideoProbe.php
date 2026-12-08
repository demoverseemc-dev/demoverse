<?php

namespace App\Support;

/**
 * Reads a video's real duration from its container, without ffmpeg.
 *
 * MP4 / QuickTime (ISO base media):
 * - the movie header (moov → mvhd) when it has a duration (regular files from cameras, phones and editors);
 * - otherwise the fragment duration (moov → mvex → mehd) or the longest track header (mdhd);
 * - otherwise, for fragmented MP4 written by browsers and live recorders (header duration 0), the end time of
 *   the last fragment, summed from the fragments' sample durations (moof → traf → tfdt / trun).
 *
 * WebM / Matroska (EBML):
 * - Segment → Info → Duration when present;
 * - otherwise (browser MediaRecorder files never write it) the timestamp of the last frame, from the Cluster
 *   timecodes and their block offsets.
 *
 * Only headers and small index boxes are read (media data is skipped), so this stays fast for large files.
 * Returns null when the duration cannot be found, e.g. a corrupt or non-video file.
 */
class VideoProbe
{
    /** Upper bound on boxes/elements visited, so a malformed file can never loop for long. */
    private const MAX_ITEMS = 2_000_000;

    private const EBML = 0x1A45DFA3;

    private const SEGMENT = 0x18538067;

    private const INFO = 0x1549A966;

    private const CLUSTER = 0x1F43B675;

    /** Segment-level element ids: one of these ends a Cluster whose size is "unknown" (live recordings). */
    private const SEGMENT_CHILDREN = [0x114D9B74, 0x1549A966, 0x1654AE6B, 0x1F43B675, 0x1C53BB6B, 0x1941A469, 0x1043A770, 0x1254C367];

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
            $size = (int) (@filesize($path) ?: 0);
            $seconds = $mime === 'video/webm' ? self::matroskaDuration($handle, $size) : self::isoDuration($handle, $size);
        } finally {
            fclose($handle);
        }

        return $seconds !== null && is_finite($seconds) && $seconds > 0 ? $seconds : null;
    }

    /*
    |--------------------------------------------------------------------------
    | MP4 / QuickTime
    |--------------------------------------------------------------------------
    */

    /**
     * @param  resource  $handle
     */
    private static function isoDuration($handle, int $fileSize): ?float
    {
        $movie = null;
        /** @var array<int, array{end: int}> $fragmentEnds track id => end time (track timescale) */
        $fragmentEnds = [];

        foreach (self::boxes($handle, 0, $fileSize) as $box) {
            if ($box['type'] === 'moov') {
                $movie = self::readMoov($handle, $box['data'], $box['end']);

                if ($movie['seconds'] !== null) {
                    return $movie['seconds'];
                }
            } elseif ($box['type'] === 'moof' && $movie !== null) {
                self::readMoof($handle, $box['data'], $box['end'], $movie['defaults'], $fragmentEnds);
            }
        }

        if ($movie === null) {
            return null;
        }

        if ($fragmentEnds === []) {
            return $movie['longestTrack'] > 0 ? $movie['longestTrack'] : null;
        }

        // Prefer the video track; otherwise the longest track.
        $seconds = [];
        foreach ($fragmentEnds as $trackId => $end) {
            $timescale = $movie['timescales'][$trackId] ?? 0;
            if ($timescale > 0) {
                $seconds[$trackId] = $end / $timescale;
            }
        }

        if ($seconds === []) {
            return $movie['longestTrack'] > 0 ? $movie['longestTrack'] : null;
        }

        $fromFragments = $movie['video'] !== null && isset($seconds[$movie['video']]) ? $seconds[$movie['video']] : max($seconds);

        return max($fromFragments, $movie['longestTrack']);
    }

    /**
     * Movie-level information: a ready answer when the header has one, plus what fragments need.
     *
     * @param  resource  $handle
     * @return array{seconds: float|null, longestTrack: float, timescales: array<int, int>, defaults: array<int, int>, video: int|null}
     */
    private static function readMoov($handle, int $start, int $end): array
    {
        $movieTimescale = 0;
        $movieDuration = 0;
        $fragmentDuration = 0;
        $timescales = [];
        $defaults = [];
        $video = null;
        $longestTrack = 0.0;
        $fragmented = false;

        foreach (self::boxes($handle, $start, $end) as $box) {
            if ($box['type'] === 'mvhd') {
                [$movieTimescale, $movieDuration] = self::readTimescaleAndDuration($handle, $box['data'], 12, 20);
            } elseif ($box['type'] === 'mvex') {
                $fragmented = true;
                foreach (self::boxes($handle, $box['data'], $box['end']) as $child) {
                    if ($child['type'] === 'mehd') {
                        $fragmentDuration = self::readVersionedValue($handle, $child['data']);
                    } elseif ($child['type'] === 'trex') {
                        // version/flags(4) track_ID(4) default_sample_description_index(4) default_sample_duration(4)
                        $data = self::read($handle, $child['data'] + 4, 12);
                        if (strlen($data) === 12) {
                            $defaults[unpack('N', substr($data, 0, 4))[1]] = unpack('N', substr($data, 8, 4))[1];
                        }
                    }
                }
            } elseif ($box['type'] === 'trak') {
                $track = self::readTrak($handle, $box['data'], $box['end']);
                if ($track['id'] !== null && $track['timescale'] > 0) {
                    $timescales[$track['id']] = $track['timescale'];
                    if ($track['duration'] > 0) {
                        $longestTrack = max($longestTrack, $track['duration'] / $track['timescale']);
                    }
                    if ($track['video'] && $video === null) {
                        $video = $track['id'];
                    }
                }
            }
        }

        $seconds = null;

        // All-ones means "unknown" in QuickTime files.
        if ($movieTimescale > 0 && $movieDuration > 0 && $movieDuration !== 0xFFFFFFFF && $movieDuration !== PHP_INT_MAX) {
            $seconds = $movieDuration / $movieTimescale;
        } elseif ($movieTimescale > 0 && $fragmentDuration > 0) {
            $seconds = $fragmentDuration / $movieTimescale;
        } elseif ($longestTrack > 0 && ! $fragmented) {
            // In fragmented files the track headers only cover the first fragment; the fragments decide.
            $seconds = $longestTrack;
        }

        return ['seconds' => $seconds, 'longestTrack' => $longestTrack, 'timescales' => $timescales, 'defaults' => $defaults, 'video' => $video];
    }

    /**
     * @param  resource  $handle
     * @return array{id: int|null, timescale: int, duration: int, video: bool}
     */
    private static function readTrak($handle, int $start, int $end): array
    {
        $track = ['id' => null, 'timescale' => 0, 'duration' => 0, 'video' => false];

        foreach (self::boxes($handle, $start, $end) as $box) {
            if ($box['type'] === 'tkhd') {
                // version 1: version/flags(4) created(8) modified(8) track_ID(4); version 0: 4 + 4 + 4 then track_ID.
                $version = ord(self::read($handle, $box['data'], 1) ?: "\0");
                $id = self::read($handle, $box['data'] + ($version === 1 ? 20 : 12), 4);
                $track['id'] = strlen($id) === 4 ? unpack('N', $id)[1] : null;
            } elseif ($box['type'] === 'mdia') {
                foreach (self::boxes($handle, $box['data'], $box['end']) as $child) {
                    if ($child['type'] === 'mdhd') {
                        [$track['timescale'], $track['duration']] = self::readTimescaleAndDuration($handle, $child['data'], 12, 20);
                    } elseif ($child['type'] === 'hdlr') {
                        $track['video'] = self::read($handle, $child['data'] + 8, 4) === 'vide';
                    }
                }
            }
        }

        return $track;
    }

    /**
     * Add each track fragment's end time (decode time + sample durations) to $ends.
     *
     * @param  resource  $handle
     * @param  array<int, int>  $defaults  track id => default sample duration (trex)
     * @param  array<int, int>  $ends
     */
    private static function readMoof($handle, int $start, int $end, array $defaults, array &$ends): void
    {
        foreach (self::boxes($handle, $start, $end) as $traf) {
            if ($traf['type'] !== 'traf') {
                continue;
            }

            $trackId = null;
            $defaultDuration = 0;
            $baseTime = null;
            $total = 0;

            foreach (self::boxes($handle, $traf['data'], $traf['end']) as $box) {
                if ($box['type'] === 'tfhd') {
                    $head = self::read($handle, $box['data'], 8);
                    if (strlen($head) < 8) {
                        continue;
                    }
                    $flags = unpack('N', $head)[1] & 0xFFFFFF;
                    $trackId = unpack('N', substr($head, 4, 4))[1];
                    $defaultDuration = $defaults[$trackId] ?? 0;
                    $offset = $box['data'] + 8 + ($flags & 0x01 ? 8 : 0) + ($flags & 0x02 ? 4 : 0);
                    if ($flags & 0x08) {
                        $value = self::read($handle, $offset, 4);
                        $defaultDuration = strlen($value) === 4 ? unpack('N', $value)[1] : $defaultDuration;
                    }
                } elseif ($box['type'] === 'tfdt') {
                    $baseTime = self::readVersionedValue($handle, $box['data']);
                } elseif ($box['type'] === 'trun') {
                    $total += self::readTrunDuration($handle, $box['data'], $box['end'], $defaultDuration);
                }
            }

            if ($trackId === null) {
                continue;
            }

            $fragmentEnd = ($baseTime ?? ($ends[$trackId] ?? 0)) + $total;
            $ends[$trackId] = max($ends[$trackId] ?? 0, $fragmentEnd);
        }
    }

    /**
     * Sum of a track run's sample durations.
     *
     * @param  resource  $handle
     */
    private static function readTrunDuration($handle, int $start, int $end, int $defaultDuration): int
    {
        $head = self::read($handle, $start, 8);

        if (strlen($head) < 8) {
            return 0;
        }

        $flags = unpack('N', $head)[1] & 0xFFFFFF;
        $count = unpack('N', substr($head, 4, 4))[1];
        $offset = $start + 8 + ($flags & 0x001 ? 4 : 0) + ($flags & 0x004 ? 4 : 0);

        if (! ($flags & 0x100)) {
            return $count * $defaultDuration;
        }

        $entrySize = 4 * (1 + (int) (bool) ($flags & 0x200) + (int) (bool) ($flags & 0x400) + (int) (bool) ($flags & 0x800));
        $count = min($count, intdiv(max(0, $end - $offset), $entrySize));
        $entries = self::read($handle, $offset, $count * $entrySize);
        $total = 0;

        for ($i = 0; $i + 4 <= strlen($entries); $i += $entrySize) {
            $total += unpack('N', substr($entries, $i, 4))[1];
        }

        return $total;
    }

    /**
     * Timescale and duration of a full box laid out like mvhd / mdhd (version 0: 32-bit fields, version 1:
     * 64-bit times). $timescaleV0 / $timescaleV1 are the timescale offsets for each version.
     *
     * @param  resource  $handle
     * @return array{0: int, 1: int}
     */
    private static function readTimescaleAndDuration($handle, int $offset, int $timescaleV0, int $timescaleV1): array
    {
        $data = self::read($handle, $offset, 32);

        if (strlen($data) < 20) {
            return [0, 0];
        }

        if (ord($data[0]) === 1) {
            return strlen($data) < 32 ? [0, 0] : [unpack('N', substr($data, $timescaleV1, 4))[1], self::uint64(substr($data, $timescaleV1 + 4, 8))];
        }

        return [unpack('N', substr($data, $timescaleV0, 4))[1], unpack('N', substr($data, $timescaleV0 + 4, 4))[1]];
    }

    /**
     * A full box's single value: 32-bit for version 0, 64-bit for version 1 (mehd, tfdt).
     *
     * @param  resource  $handle
     */
    private static function readVersionedValue($handle, int $offset): int
    {
        $data = self::read($handle, $offset, 12);

        if (strlen($data) < 8) {
            return 0;
        }

        return ord($data[0]) === 1 && strlen($data) === 12 ? self::uint64(substr($data, 4, 8)) : unpack('N', substr($data, 4, 4))[1];
    }

    /**
     * The ISO boxes in [$start, $end).
     *
     * @param  resource  $handle
     * @return \Generator<int, array{type: string, data: int, end: int}>
     */
    private static function boxes($handle, int $start, int $end): \Generator
    {
        $offset = $start;
        $count = 0;

        while ($offset + 8 <= $end && $count++ < self::MAX_ITEMS) {
            $header = self::read($handle, $offset, 8);

            if (strlen($header) < 8) {
                return;
            }

            $size = unpack('N', substr($header, 0, 4))[1];
            $headerLength = 8;

            if ($size === 1) {
                $large = self::read($handle, $offset + 8, 8);
                if (strlen($large) < 8) {
                    return;
                }
                $size = self::uint64($large);
                $headerLength = 16;
            } elseif ($size === 0) {
                $size = $end - $offset;
            }

            if ($size < $headerLength || $offset + $size > $end) {
                return;
            }

            yield ['type' => substr($header, 4, 4), 'data' => $offset + $headerLength, 'end' => $offset + $size];

            $offset += $size;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | WebM / Matroska
    |--------------------------------------------------------------------------
    */

    /**
     * @param  resource  $handle
     */
    private static function matroskaDuration($handle, int $fileSize): ?float
    {
        fseek($handle, 0);
        $header = self::readElementHeader($handle);

        if ($header === null || $header['id'] !== self::EBML || $header['size'] === null) {
            return null;
        }

        fseek($handle, $header['data'] + $header['size']);
        $segment = self::readElementHeader($handle);

        if ($segment === null || $segment['id'] !== self::SEGMENT) {
            return null;
        }

        $segmentEnd = $segment['size'] === null ? $fileSize : min($fileSize, $segment['data'] + $segment['size']);
        $scale = 1_000_000;
        $lastTimestamp = null;
        $offset = $segment['data'];
        $count = 0;

        while ($offset < $segmentEnd && $count++ < self::MAX_ITEMS) {
            fseek($handle, $offset);
            $element = self::readElementHeader($handle);

            if ($element === null) {
                break;
            }

            if ($element['id'] === self::INFO && $element['size'] !== null) {
                $info = self::readMatroskaInfo($handle, $element['data'], $element['size']);
                $scale = $info['scale'];

                if ($info['duration'] !== null) {
                    return $info['duration'] * $scale / 1_000_000_000;
                }

                $offset = $element['data'] + $element['size'];
            } elseif ($element['id'] === self::CLUSTER) {
                $cluster = self::readCluster($handle, $element['data'], $element['size'] === null ? $segmentEnd : min($segmentEnd, $element['data'] + $element['size']));
                if ($cluster['last'] !== null) {
                    $lastTimestamp = max($lastTimestamp ?? 0, $cluster['last']);
                }
                $offset = $cluster['end'];
            } elseif ($element['size'] !== null) {
                $offset = $element['data'] + $element['size'];
            } else {
                break;
            }
        }

        return $lastTimestamp !== null ? $lastTimestamp * $scale / 1_000_000_000 : null;
    }

    /**
     * Latest frame timestamp in a cluster (cluster timecode + block offset), and where the cluster ends.
     *
     * @param  resource  $handle
     * @return array{last: int|null, end: int}
     */
    private static function readCluster($handle, int $start, int $end): array
    {
        $clusterTime = 0;
        $last = null;
        $offset = $start;
        $count = 0;

        while ($offset < $end && $count++ < self::MAX_ITEMS) {
            fseek($handle, $offset);
            $element = self::readElementHeader($handle);

            if ($element === null || in_array($element['id'], self::SEGMENT_CHILDREN, true)) {
                return ['last' => $last, 'end' => $offset];
            }

            if ($element['size'] === null) {
                // BlockGroup of unknown size is not valid; stop here rather than guess.
                return ['last' => $last, 'end' => $end];
            }

            if ($element['id'] === 0xE7) {
                $clusterTime = self::uintValue(self::read($handle, $element['data'], min(8, $element['size'])));
            } elseif ($element['id'] === 0xA3) {
                $last = max($last ?? 0, $clusterTime + self::blockOffset($handle, $element['data']));
            } elseif ($element['id'] === 0xA0) {
                // BlockGroup → Block (0xA1) (+ BlockDuration 0x9B)
                $inner = $element['data'];
                $groupEnd = $element['data'] + $element['size'];
                $blockTime = null;
                $blockDuration = 0;
                while ($inner < $groupEnd) {
                    fseek($handle, $inner);
                    $child = self::readElementHeader($handle);
                    if ($child === null || $child['size'] === null) {
                        break;
                    }
                    if ($child['id'] === 0xA1) {
                        $blockTime = $clusterTime + self::blockOffset($handle, $child['data']);
                    } elseif ($child['id'] === 0x9B) {
                        $blockDuration = self::uintValue(self::read($handle, $child['data'], min(8, $child['size'])));
                    }
                    $inner = $child['data'] + $child['size'];
                }
                if ($blockTime !== null) {
                    $last = max($last ?? 0, $blockTime + $blockDuration);
                }
            }

            $offset = $element['data'] + $element['size'];
        }

        return ['last' => $last, 'end' => min($offset, $end)];
    }

    /**
     * A (Simple)Block's signed 16-bit timestamp relative to its cluster.
     *
     * @param  resource  $handle
     */
    private static function blockOffset($handle, int $offset): int
    {
        fseek($handle, $offset);
        $track = self::readVint($handle, keepMarker: false, maxLength: 8);
        $time = $track === null ? '' : fread($handle, 2);

        if ($time === false || strlen($time) !== 2) {
            return 0;
        }

        $value = unpack('n', $time)[1];

        return $value >= 0x8000 ? $value - 0x10000 : $value;
    }

    /**
     * @param  resource  $handle
     * @return array{scale: int, duration: float|null}
     */
    private static function readMatroskaInfo($handle, int $start, int $length): array
    {
        $scale = 1_000_000;
        $duration = null;
        $offset = $start;
        $end = $start + $length;

        while ($offset < $end) {
            fseek($handle, $offset);
            $element = self::readElementHeader($handle);

            if ($element === null || $element['size'] === null) {
                break;
            }

            if ($element['size'] <= 8) {
                $value = $element['size'] > 0 ? self::read($handle, $element['data'], $element['size']) : '';

                if ($element['id'] === 0x2AD7B1 && $value !== '') {
                    $scale = self::uintValue($value) ?: $scale;
                } elseif ($element['id'] === 0x4489) {
                    $duration = match (strlen($value)) {
                        4 => unpack('G', $value)[1],
                        8 => unpack('E', $value)[1],
                        default => null,
                    };
                }
            }

            $offset = $element['data'] + $element['size'];
        }

        return ['scale' => $scale, 'duration' => $duration !== null && $duration > 0 ? $duration : null];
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

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    /**
     * @param  resource  $handle
     */
    private static function read($handle, int $offset, int $length): string
    {
        if ($length <= 0 || fseek($handle, $offset) !== 0) {
            return '';
        }

        $data = fread($handle, $length);

        return $data === false ? '' : $data;
    }

    private static function uintValue(string $bytes): int
    {
        $value = 0;

        foreach ($bytes === '' ? [] : str_split($bytes) as $char) {
            $value = ($value << 8) | ord($char);
        }

        return $value;
    }

    private static function uint64(string $bytes): int
    {
        $parts = unpack('N2', $bytes);

        return ($parts[1] << 32) | $parts[2];
    }
}
