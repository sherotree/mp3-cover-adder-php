<?php

declare(strict_types=1);

namespace Sherotree\Mp3CoverAdder;

use getID3;
use getid3_writetags;

class Mp3CoverAdder
{
    private string $filePath;
    private array $metadata;
    private ?string $coverData = null;
    private ?string $coverMime = null;

    public function __construct(string $filePath)
    {
        if (!file_exists($filePath)) {
            throw new \InvalidArgumentException("File does not exist: {$filePath}");
        }

        if (!is_readable($filePath)) {
            throw new \InvalidArgumentException("File is not readable: {$filePath}");
        }

        $this->filePath = $filePath;
        $this->loadMetadata();
    }

    private function loadMetadata(): void
    {
        $getID3 = new getID3();
        $fileInfo = $getID3->analyze($this->filePath);

        $this->metadata = [
            'title' => $fileInfo['tags']['id3v2']['title'][0] ?? $fileInfo['tags']['id3v1']['title'][0] ?? '',
            'artist' => $fileInfo['tags']['id3v2']['artist'][0] ?? $fileInfo['tags']['id3v1']['artist'][0] ?? '',
            'album' => $fileInfo['tags']['id3v2']['album'][0] ?? $fileInfo['tags']['id3v1']['album'][0] ?? '',
        ];

        if (isset($fileInfo['comments']['picture'][0])) {
            $picture = $fileInfo['comments']['picture'][0];
            $this->coverData = $picture['data'];
            $this->coverMime = $picture['image_mime'];
        }
    }

    public function getTitle(): string
    {
        return $this->metadata['title'];
    }

    public function getArtist(): string
    {
        return $this->metadata['artist'];
    }

    public function getAlbum(): string
    {
        return $this->metadata['album'];
    }

    public function getCoverData(): ?string
    {
        return $this->coverData;
    }

    public function getCoverMime(): ?string
    {
        return $this->coverMime;
    }

    public function hasCover(): bool
    {
        return $this->coverData !== null;
    }

    public function setTitle(string $title): self
    {
        $this->metadata['title'] = $title;
        return $this;
    }

    public function setArtist(string $artist): self
    {
        $this->metadata['artist'] = $artist;
        return $this;
    }

    public function setAlbum(string $album): self
    {
        $this->metadata['album'] = $album;
        return $this;
    }

    public function setCover(string $imageData, ?string $mimeType = null): self
    {
        if ($mimeType === null) {
            $mimeType = $this->detectMimeType($imageData);
        }

        if (!in_array($mimeType, ['image/jpeg', 'image/png', 'image/gif'])) {
            throw new \InvalidArgumentException("Unsupported image type: {$mimeType}");
        }

        $this->coverData = $imageData;
        $this->coverMime = $mimeType;
        return $this;
    }

    public function setCoverFromFile(string $imagePath): self
    {
        if (!file_exists($imagePath)) {
            throw new \InvalidArgumentException("Image file does not exist: {$imagePath}");
        }

        $imageData = file_get_contents($imagePath);
        if ($imageData === false) {
            throw new \RuntimeException("Failed to read image file: {$imagePath}");
        }

        return $this->setCover($imageData);
    }

    public function removeCover(): self
    {
        $this->coverData = null;
        $this->coverMime = null;
        return $this;
    }

    public function save(?string $outputPath = null): bool
    {
        $outputPath = $outputPath ?? $this->filePath;

        $tagData = [
            'title' => [$this->metadata['title']],
            'artist' => [$this->metadata['artist']],
            'album' => [$this->metadata['album']],
        ];

        if ($this->coverData !== null) {
            $tagData['attached_picture'] = [[
                'data' => $this->coverData,
                'picturetypeid' => 3,
                'description' => 'Cover',
                'mime' => $this->coverMime,
            ]];
        }

        $tagWriter = new getid3_writetags();
        $tagWriter->filename = $outputPath;
        $tagWriter->tagformats = ['id3v2.3'];
        $tagWriter->tag_data = $tagData;

        $tagWriter->remove_other_tags = true;
        $tagWriter->tag_encoding = 'UTF-8';

        if ($tagWriter->WriteTags()) {
            return true;
        }

        $errors = implode('; ', $tagWriter->errors ?? ['Unknown error']);
        throw new \RuntimeException("Failed to write tags: {$errors}");
    }

    public function getBytes(): string
    {
        $tempFile = tempnam(sys_get_temp_dir(), 'mp3_');
        if ($tempFile === false) {
            throw new \RuntimeException("Failed to create temporary file");
        }

        try {
            copy($this->filePath, $tempFile);

            $this->save($tempFile);

            $data = file_get_contents($tempFile);
            if ($data === false) {
                throw new \RuntimeException("Failed to read temporary file");
            }

            return $data;
        } finally {
            if (file_exists($tempFile)) {
                unlink($tempFile);
            }
        }
    }

    private function detectMimeType(string $imageData): string
    {
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->buffer($imageData);

        if ($mimeType === false) {
            throw new \RuntimeException("Failed to detect image MIME type");
        }

        return $mimeType;
    }
}
