<?php

declare(strict_types=1);

namespace Sherotree\Mp3CoverAdder\Tests;

use PHPUnit\Framework\TestCase;
use Sherotree\Mp3CoverAdder\Mp3CoverAdder;

class Mp3CoverAdderTest extends TestCase
{
    private string $testMp3;
    private string $testCoverJpg;
    private string $testCoverPng;
    private string $outputMp3;

    protected function setUp(): void
    {
        $this->testMp3 = __DIR__ . '/fixtures/test.mp3';
        $this->testCoverJpg = __DIR__ . '/fixtures/cover.jpg';
        $this->testCoverPng = __DIR__ . '/fixtures/cover.png';
        $this->outputMp3 = sys_get_temp_dir() . '/test_output_' . uniqid() . '.mp3';

        copy($this->testMp3, $this->outputMp3);
    }

    protected function tearDown(): void
    {
        if (file_exists($this->outputMp3)) {
            unlink($this->outputMp3);
        }
    }

    public function testConstructorWithValidFile(): void
    {
        $mp3 = new Mp3CoverAdder($this->testMp3);
        $this->assertInstanceOf(Mp3CoverAdder::class, $mp3);
    }

    public function testConstructorWithNonExistentFile(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('File does not exist');
        new Mp3CoverAdder('/nonexistent/file.mp3');
    }

    public function testGetMetadataFromFreshMp3(): void
    {
        $mp3 = new Mp3CoverAdder($this->testMp3);
        
        $this->assertIsString($mp3->getTitle());
        $this->assertIsString($mp3->getArtist());
        $this->assertIsString($mp3->getAlbum());
    }

    public function testSetTitle(): void
    {
        $mp3 = new Mp3CoverAdder($this->outputMp3);
        $mp3->setTitle('Test Title');
        $mp3->save();

        $mp3Reloaded = new Mp3CoverAdder($this->outputMp3);
        $this->assertSame('Test Title', $mp3Reloaded->getTitle());
    }

    public function testSetArtist(): void
    {
        $mp3 = new Mp3CoverAdder($this->outputMp3);
        $mp3->setArtist('Test Artist');
        $mp3->save();

        $mp3Reloaded = new Mp3CoverAdder($this->outputMp3);
        $this->assertSame('Test Artist', $mp3Reloaded->getArtist());
    }

    public function testSetAlbum(): void
    {
        $mp3 = new Mp3CoverAdder($this->outputMp3);
        $mp3->setAlbum('Test Album');
        $mp3->save();

        $mp3Reloaded = new Mp3CoverAdder($this->outputMp3);
        $this->assertSame('Test Album', $mp3Reloaded->getAlbum());
    }

    public function testSetAllMetadata(): void
    {
        $mp3 = new Mp3CoverAdder($this->outputMp3);
        $mp3->setTitle('My Song')
            ->setArtist('My Artist')
            ->setAlbum('My Album')
            ->save();

        $mp3Reloaded = new Mp3CoverAdder($this->outputMp3);
        $this->assertSame('My Song', $mp3Reloaded->getTitle());
        $this->assertSame('My Artist', $mp3Reloaded->getArtist());
        $this->assertSame('My Album', $mp3Reloaded->getAlbum());
    }

    public function testHasNoCoverInitially(): void
    {
        $mp3 = new Mp3CoverAdder($this->testMp3);
        $this->assertFalse($mp3->hasCover());
        $this->assertNull($mp3->getCoverData());
        $this->assertNull($mp3->getCoverMime());
    }

    public function testSetCoverFromFile(): void
    {
        $mp3 = new Mp3CoverAdder($this->outputMp3);
        $mp3->setCoverFromFile($this->testCoverJpg);
        $mp3->save();

        $mp3Reloaded = new Mp3CoverAdder($this->outputMp3);
        $this->assertTrue($mp3Reloaded->hasCover());
        $this->assertNotNull($mp3Reloaded->getCoverData());
        $this->assertSame('image/jpeg', $mp3Reloaded->getCoverMime());
    }

    public function testSetCoverFromFileWithPng(): void
    {
        $mp3 = new Mp3CoverAdder($this->outputMp3);
        $mp3->setCoverFromFile($this->testCoverPng);
        $mp3->save();

        $mp3Reloaded = new Mp3CoverAdder($this->outputMp3);
        $this->assertTrue($mp3Reloaded->hasCover());
        $this->assertSame('image/png', $mp3Reloaded->getCoverMime());
    }

    public function testSetCoverFromData(): void
    {
        $imageData = file_get_contents($this->testCoverJpg);
        
        $mp3 = new Mp3CoverAdder($this->outputMp3);
        $mp3->setCover($imageData);
        $mp3->save();

        $mp3Reloaded = new Mp3CoverAdder($this->outputMp3);
        $this->assertTrue($mp3Reloaded->hasCover());
        $this->assertNotEmpty($mp3Reloaded->getCoverData());
    }

    public function testRemoveCover(): void
    {
        $mp3 = new Mp3CoverAdder($this->outputMp3);
        $mp3->setCoverFromFile($this->testCoverJpg);
        $mp3->save();

        $mp3WithCover = new Mp3CoverAdder($this->outputMp3);
        $this->assertTrue($mp3WithCover->hasCover());

        $mp3WithCover->removeCover();
        $mp3WithCover->save();

        $mp3NoCover = new Mp3CoverAdder($this->outputMp3);
        $this->assertFalse($mp3NoCover->hasCover());
        $this->assertNull($mp3NoCover->getCoverData());
    }

    public function testGetBytes(): void
    {
        $mp3 = new Mp3CoverAdder($this->testMp3);
        $mp3->setTitle('Test Song');
        $mp3->setCoverFromFile($this->testCoverJpg);

        $bytes = $mp3->getBytes();
        
        $this->assertNotEmpty($bytes);
        $this->assertIsString($bytes);
    }

    public function testSaveToNewFile(): void
    {
        $newFile = sys_get_temp_dir() . '/test_new_' . uniqid() . '.mp3';
        
        try {
            copy($this->testMp3, $newFile);
            
            $mp3 = new Mp3CoverAdder($newFile);
            $mp3->setTitle('New Title');
            $mp3->save();

            $mp3Reloaded = new Mp3CoverAdder($newFile);
            $this->assertSame('New Title', $mp3Reloaded->getTitle());
        } finally {
            if (file_exists($newFile)) {
                unlink($newFile);
            }
        }
    }

    public function testChainableInterface(): void
    {
        $mp3 = new Mp3CoverAdder($this->outputMp3);
        
        $result = $mp3->setTitle('Title')
                      ->setArtist('Artist')
                      ->setAlbum('Album')
                      ->setCoverFromFile($this->testCoverJpg);

        $this->assertInstanceOf(Mp3CoverAdder::class, $result);
        $this->assertTrue($mp3->save());
    }

    public function testSetCoverFromFileWithNonExistentFile(): void
    {
        $mp3 = new Mp3CoverAdder($this->outputMp3);
        
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Image file does not exist');
        $mp3->setCoverFromFile('/nonexistent/image.jpg');
    }
}
