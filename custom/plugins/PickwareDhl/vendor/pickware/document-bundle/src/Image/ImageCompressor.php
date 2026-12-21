<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\DocumentBundle\Image;

use GdImage;

class ImageCompressor
{
    private const MAX_FILE_SIZE_IN_BYTES = 500 * 1024;
    private const MAX_LONGEST_EDGE_IN_PIXEL = 2000;
    private const MIN_LONGEST_EDGE_IN_PIXEL = 1000;
    private const DOWNSCALE_FACTOR = 0.8;
    private const JPEG_QUALITIES = [
        85,
        75,
        65,
    ];

    /** Decoding takes about four bytes per pixel, so a larger image could exceed the memory limit of the request. */
    private const MAX_SOURCE_PIXEL_COUNT = 50_000_000;

    private const EXIF_ORIENTATION_TAG = 0x0112;

    /**
     * @return string|null the contents of the image as a JPEG, or null when the image is to be stored as uploaded
     */
    public function compress(string $filePath): ?string
    {
        $imageSize = $this->withoutWarnings(fn() => getimagesize($filePath));
        if ($imageSize === false || $imageSize[0] * $imageSize[1] > self::MAX_SOURCE_PIXEL_COUNT) {
            return null;
        }
        $isJpeg = $imageSize[2] === IMAGETYPE_JPEG;
        if ($isJpeg && filesize($filePath) <= self::MAX_FILE_SIZE_IN_BYTES) {
            return null;
        }
        $contents = (string) file_get_contents($filePath);
        $image = $this->withoutWarnings(fn() => imagecreatefromstring($contents));
        if ($image === false) {
            return null;
        }
        if ($isJpeg) {
            $image = $this->rotateUpright($image, $contents);
        }

        $image = $this->scaleToLongestEdge($image, self::MAX_LONGEST_EDGE_IN_PIXEL);
        while (true) {
            foreach (self::JPEG_QUALITIES as $quality) {
                ob_start();
                imagejpeg($image, null, $quality);
                $jpeg = (string) ob_get_clean();
                if (mb_strlen($jpeg, '8bit') <= self::MAX_FILE_SIZE_IN_BYTES) {
                    return $jpeg;
                }
            }

            $longestEdge = max(imagesx($image), imagesy($image));
            if ($longestEdge <= self::MIN_LONGEST_EDGE_IN_PIXEL) {
                return $jpeg;
            }
            $image = $this->scaleToLongestEdge($image, (int) round($longestEdge * self::DOWNSCALE_FACTOR));
        }
    }

    /**
     * GD ignores the orientation a camera stores in the EXIF data, and encoding the image again drops that data.
     */
    private function rotateUpright(GdImage $image, string $jpeg): GdImage
    {
        $counterClockwiseAngle = match ($this->readExifOrientation($jpeg)) {
            3 => 180,
            6 => 270,
            8 => 90,
            default => 0,
        };
        if ($counterClockwiseAngle === 0) {
            return $image;
        }
        $rotatedImage = imagerotate($image, $counterClockwiseAngle, 0);

        return $rotatedImage === false ? $image : $rotatedImage;
    }

    /**
     * Reads the orientation from the bytes of the JPEG, because ext-exif is not installed on every server.
     */
    private function readExifOrientation(string $jpeg): ?int
    {
        $tiff = $this->findExifData($jpeg);
        if ($tiff === null) {
            return null;
        }
        $isLittleEndian = str_starts_with($tiff, 'II');
        $short = $isLittleEndian ? 'v' : 'n';
        $long = $isLittleEndian ? 'V' : 'N';
        $directoryOffset = $this->unpackAt($long . 'offset', $tiff, 4, 4)['offset'] ?? null;
        if ($directoryOffset === null) {
            return null;
        }
        $entryCount = $this->unpackAt($short . 'count', $tiff, $directoryOffset, 2)['count'] ?? 0;
        for ($entryIndex = 0; $entryIndex < $entryCount; $entryIndex++) {
            $entry = $this->unpackAt($short . 'tag/x6/' . $short . 'value', $tiff, $directoryOffset + 2 + $entryIndex * 12, 10);
            if ($entry === null) {
                return null;
            }
            if ($entry['tag'] === self::EXIF_ORIENTATION_TAG) {
                return $entry['value'];
            }
        }

        return null;
    }

    private function findExifData(string $jpeg): ?string
    {
        $segmentOffset = 2;
        while (true) {
            $segment = $this->unpackAt('nmarker/nlength', $jpeg, $segmentOffset, 4);
            if ($segment === null) {
                return null;
            }
            $marker = $segment['marker'];
            if ($marker === 0xFFFF) {
                // A marker may be preceded by any number of 0xFF fill bytes.
                $segmentOffset++;

                continue;
            }
            $isHeaderSegment = $marker >= 0xFFC0 && ($marker < 0xFFD0 || $marker > 0xFFDA);
            if (!$isHeaderSegment || $segment['length'] < 2) {
                return null;
            }
            if ($marker === 0xFFE1 && mb_substr($jpeg, $segmentOffset + 4, 6, '8bit') === "Exif\x00\x00") {
                return mb_substr($jpeg, $segmentOffset + 10, $segment['length'] - 8, '8bit');
            }
            $segmentOffset += 2 + $segment['length'];
        }
    }

    /**
     * @return array<string, int>|null null when the data ends before the given length
     */
    private function unpackAt(string $format, string $data, int $offset, int $length): ?array
    {
        $bytes = mb_substr($data, $offset, $length, '8bit');
        if (mb_strlen($bytes, '8bit') < $length) {
            return null;
        }
        $values = unpack($format, $bytes);

        return $values === false ? null : $values;
    }

    private function scaleToLongestEdge(GdImage $image, int $longestEdgeInPixel): GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $scaleFactor = $longestEdgeInPixel / max($width, $height);
        if ($scaleFactor >= 1) {
            return $image;
        }
        $scaledWidth = max(1, (int) round($width * $scaleFactor));
        $scaledHeight = max(1, (int) round($height * $scaleFactor));
        $scaledImage = imagecreatetruecolor($scaledWidth, $scaledHeight);
        imagecopyresampled($scaledImage, $image, 0, 0, 0, 0, $scaledWidth, $scaledHeight, $width, $height);

        return $scaledImage;
    }

    /**
     * @template T
     * @param callable(): T $callback
     * @return T
     */
    private function withoutWarnings(callable $callback): mixed
    {
        // The image functions emit a warning for data they cannot read on top of returning false.
        set_error_handler(fn() => true);
        try {
            return $callback();
        } finally {
            restore_error_handler();
        }
    }
}
