<?php

namespace Tests\Unit;

use App\Support\VideoProbe;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Support\FakeVideo;

class VideoProbeTest extends TestCase
{
    /** @var list<string> */
    private array $files = [];

    protected function tearDown(): void
    {
        array_map('unlink', array_filter($this->files, 'is_file'));

        parent::tearDown();
    }

    private function write(string $bytes): string
    {
        $path = tempnam(sys_get_temp_dir(), 'dv-probe-');
        file_put_contents($path, $bytes);

        return $this->files[] = $path;
    }

    /**
     * @return array<string, array{string, string, float}>
     */
    public static function readableVideos(): array
    {
        return [
            'mp4' => [FakeVideo::mp4(125.5), 'video/mp4', 125.5],
            'mp4 with the movie header after the media' => [FakeVideo::mp4(61, moovAtEnd: true), 'video/mp4', 61.0],
            'quicktime' => [FakeVideo::mp4(30, brand: 'qt  '), 'video/quicktime', 30.0],
            'webm' => [FakeVideo::webm(42.25), 'video/webm', 42.25],
            'fragmented mp4 (browser / live recorder)' => [FakeVideo::fragmentedMp4(125.5), 'video/mp4', 125.5],
            'webm without a duration (browser recording)' => [FakeVideo::liveWebm(42.3), 'video/webm', 42.2],
            'long webm without a duration' => [FakeVideo::liveWebm(14 * 60), 'video/webm', 14 * 60 - 0.1],
        ];
    }

    /**
     * Real files recorded by Microsoft Edge's MediaRecorder (4 seconds each).
     *
     * @return array<string, array{string, string}>
     */
    public static function browserRecordings(): array
    {
        return [
            'mp4 (H.264, fragmented)' => ['browser-recording.mp4', 'video/mp4'],
            'webm (no duration header)' => ['browser-recording.webm', 'video/webm'],
        ];
    }

    #[DataProvider('browserRecordings')]
    public function test_it_reads_real_browser_recordings(string $file, string $mime): void
    {
        $this->assertEqualsWithDelta(4.0, VideoProbe::duration(__DIR__.'/../Fixtures/videos/'.$file, $mime), 0.1);
    }

    #[DataProvider('readableVideos')]
    public function test_it_reads_the_duration_from_the_container_header(string $bytes, string $mime, float $expected): void
    {
        $this->assertEqualsWithDelta($expected, VideoProbe::duration($this->write($bytes), $mime), 0.01);
    }

    public function test_it_returns_null_when_a_webm_has_neither_a_duration_nor_frames(): void
    {
        $this->assertNull(VideoProbe::duration($this->write(FakeVideo::webm(null)), 'video/webm'));
    }

    public function test_it_returns_null_for_files_that_are_not_videos(): void
    {
        $this->assertNull(VideoProbe::duration($this->write(str_repeat('not a video ', 200)), 'video/mp4'));
        $this->assertNull(VideoProbe::duration($this->write(''), 'video/webm'));
    }
}
