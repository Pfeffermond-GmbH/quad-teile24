<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\DocumentUtils\Pdf;

use setasign\Fpdi\PdfParser\Filter\Flate;
use setasign\Fpdi\PdfParser\Filter\FlateException;

/**
 * Rewrites a PDF that uses cross-reference streams and object streams (PDF 1.5) into one with a classic
 * cross-reference table, which the free FPDI parser can read.
 *
 * phpcs:disable Generic.PHP.ForbiddenFunctions.FoundWithAlternative
 */
class PdfCrossReferenceStreamExpander
{
    private const ENTRY_TYPE_FREE = 0;
    private const ENTRY_TYPE_UNCOMPRESSED = 1;
    private const ENTRY_TYPE_COMPRESSED = 2;

    public function expand(string $pdf): string
    {
        $crossReference = $this->readCrossReferenceChain($pdf, $this->findLastStartXrefOffset($pdf));
        if (isset($crossReference['trailer']['Encrypt'])) {
            throw PdfCrossReferenceStreamExpanderException::encryptedPdf();
        }

        $entries = $crossReference['entries'];
        $uncompressedObjectSpans = $this->determineUncompressedObjectSpans($pdf, $entries, $crossReference['sectionOffsets']);
        $objectStreamNumbers = array_unique(array_map(
            fn(array $entry) => $entry['objectStreamNumber'],
            array_filter($entries, fn(array $entry) => $entry['type'] === self::ENTRY_TYPE_COMPRESSED),
        ));
        $objectStreams = [];
        foreach ($objectStreamNumbers as $objectStreamNumber) {
            $objectStreams[$objectStreamNumber] = $this->readObjectStream($uncompressedObjectSpans[$objectStreamNumber] ?? throw PdfCrossReferenceStreamExpanderException::objectNotFound($objectStreamNumber));
        }

        $output = $this->readHeader($pdf);
        $offsets = [];
        ksort($entries);
        foreach ($entries as $objectNumber => $entry) {
            if ($entry['type'] === self::ENTRY_TYPE_UNCOMPRESSED) {
                if (in_array($objectNumber, $objectStreamNumbers, true) || in_array($objectNumber, $crossReference['xrefStreamObjectNumbers'], true)) {
                    continue;
                }
                $offsets[$objectNumber] = [
                    strlen($output),
                    $entry['generation'],
                ];
                $output .= $uncompressedObjectSpans[$objectNumber] . "\n";
            } elseif ($entry['type'] === self::ENTRY_TYPE_COMPRESSED) {
                $object = $objectStreams[$entry['objectStreamNumber']][$objectNumber] ?? throw PdfCrossReferenceStreamExpanderException::objectNotFound($objectNumber);
                $offsets[$objectNumber] = [
                    strlen($output),
                    0,
                ];
                $output .= sprintf("%d 0 obj\n%s\nendobj\n", $objectNumber, $object);
            }
        }

        return $output . $this->buildCrossReferenceTableAndTrailer($offsets, $crossReference['trailer'], strlen($output));
    }

    private function findLastStartXrefOffset(string $pdf): int
    {
        if (!preg_match_all('/startxref\\s+(\\d+)/', $pdf, $matches)) {
            throw PdfCrossReferenceStreamExpanderException::noStartXref();
        }

        return (int) end($matches[1]);
    }

    private function readHeader(string $pdf): string
    {
        if (!preg_match('/%PDF-\\d\\.\\d/', $pdf, $matches)) {
            throw PdfCrossReferenceStreamExpanderException::noPdfHeader();
        }

        return $matches[0] . "\n%\xE2\xE3\xCF\xD3\n";
    }

    /**
     * @return array{
     *     entries: array<int, array{type: 0}|array{type: 1, offset: int, generation: int}|array{type: 2, objectStreamNumber: int}>,
     *     trailer: array<string, string>,
     *     sectionOffsets: list<int>,
     *     xrefStreamObjectNumbers: list<int>,
     * }
     */
    private function readCrossReferenceChain(string $pdf, int $offset): array
    {
        $entries = [];
        $trailer = [];
        $sectionOffsets = [];
        $xrefStreamObjectNumbers = [];
        $pendingOffsets = [$offset];
        while ($pendingOffsets !== []) {
            $sectionOffset = array_shift($pendingOffsets);
            if (in_array($sectionOffset, $sectionOffsets, true)) {
                continue;
            }
            $sectionOffsets[] = $sectionOffset;

            if (preg_match('/\\G\\s*xref\\s/', $pdf, $matches, 0, $sectionOffset)) {
                $section = $this->readCrossReferenceTable($pdf, $sectionOffset);
            } else {
                $section = $this->readCrossReferenceStream($pdf, $sectionOffset);
                $xrefStreamObjectNumbers[] = $section['objectNumber'];
            }

            // Sections are read from newest to oldest, so an entry that is already known must not be overwritten.
            $entries += $section['entries'];
            $trailer += $section['dictionary'];
            if (isset($section['dictionary']['XRefStm'])) {
                $pendingOffsets[] = (int) $section['dictionary']['XRefStm'];
            }
            if (isset($section['dictionary']['Prev'])) {
                $pendingOffsets[] = (int) $section['dictionary']['Prev'];
            }
        }

        return [
            'entries' => $entries,
            'trailer' => $trailer,
            'sectionOffsets' => $sectionOffsets,
            'xrefStreamObjectNumbers' => $xrefStreamObjectNumbers,
        ];
    }

    /**
     * @return array{entries: array<int, array{type: 0}|array{type: 1, offset: int, generation: int}>, dictionary: array<string, string>}
     */
    private function readCrossReferenceTable(string $pdf, int $offset): array
    {
        $trailerPosition = strpos($pdf, 'trailer', $offset);
        if ($trailerPosition === false) {
            throw PdfCrossReferenceStreamExpanderException::invalidCrossReferenceSection($offset);
        }
        $table = substr($pdf, $offset, $trailerPosition - $offset);
        $entries = [];
        $objectNumber = 0;
        foreach (explode("\n", str_replace(["\r\n", "\r"], "\n", $table)) as $line) {
            if (preg_match('/^\\s*(\\d+)\\s+(\\d+)\\s*$/', $line, $matches)) {
                $objectNumber = (int) $matches[1];
            } elseif (preg_match('/^\\s*(\\d{10})\\s+(\\d{5})\\s+([nf])/', $line, $matches)) {
                $entries[$objectNumber] = $matches[3] === 'n' ? [
                    'type' => self::ENTRY_TYPE_UNCOMPRESSED,
                    'offset' => (int) $matches[1],
                    'generation' => (int) $matches[2],
                ] : ['type' => self::ENTRY_TYPE_FREE];
                $objectNumber++;
            }
        }

        return [
            'entries' => $entries,
            'dictionary' => $this->parseTrailerDictionary($this->extractDictionary($pdf, $trailerPosition)),
        ];
    }

    /**
     * @return array{
     *     entries: array<int, array{type: 0}|array{type: 1, offset: int, generation: int}|array{type: 2, objectStreamNumber: int}>,
     *     dictionary: array<string, string>,
     *     objectNumber: int,
     * }
     */
    private function readCrossReferenceStream(string $pdf, int $offset): array
    {
        if (!preg_match('/\\G\\s*(\\d+)\\s+\\d+\\s+obj/', $pdf, $matches, 0, $offset)) {
            throw PdfCrossReferenceStreamExpanderException::invalidCrossReferenceSection($offset);
        }
        $dictionary = $this->extractDictionary($pdf, $offset);
        if (!preg_match('/\\/Type\\s*\\/XRef\\b/', $dictionary)) {
            throw PdfCrossReferenceStreamExpanderException::invalidCrossReferenceSection($offset);
        }
        $data = $this->decodeStream($dictionary, $this->extractStreamData($pdf, $offset));

        if (!preg_match('/\\/W\\s*\\[\\s*(\\d+)\\s+(\\d+)\\s+(\\d+)\\s*\\]/', $dictionary, $widthMatches)) {
            throw PdfCrossReferenceStreamExpanderException::invalidCrossReferenceSection($offset);
        }
        $widths = [
            (int) $widthMatches[1],
            (int) $widthMatches[2],
            (int) $widthMatches[3],
        ];
        $entryLength = array_sum($widths);
        if ($entryLength === 0) {
            throw PdfCrossReferenceStreamExpanderException::invalidCrossReferenceSection($offset);
        }
        $size = (int) $this->readDictionaryValue($dictionary, 'Size');
        $index = [
            0,
            $size,
        ];
        if (preg_match('/\\/Index\\s*\\[([\\d\\s]*)\\]/', $dictionary, $indexMatches)) {
            preg_match_all('/\\d+/', $indexMatches[1], $indexNumberMatches);
            $index = array_map('intval', $indexNumberMatches[0]);
        }

        $entries = [];
        $position = 0;
        for ($i = 0; $i + 1 < count($index); $i += 2) {
            for ($objectNumber = $index[$i]; $objectNumber < $index[$i] + $index[$i + 1]; $objectNumber++) {
                if ($position + $entryLength > strlen($data)) {
                    throw PdfCrossReferenceStreamExpanderException::invalidCrossReferenceSection($offset);
                }
                $fields = [];
                $fieldPosition = $position;
                foreach ($widths as $width) {
                    $fields[] = $this->readBigEndianInteger($data, $fieldPosition, $width);
                    $fieldPosition += $width;
                }
                $position += $entryLength;
                $type = $widths[0] === 0 ? self::ENTRY_TYPE_UNCOMPRESSED : $fields[0];
                $entries[$objectNumber] = match ($type) {
                    self::ENTRY_TYPE_UNCOMPRESSED => [
                        'type' => $type,
                        'offset' => $fields[1],
                        'generation' => $fields[2],
                    ],
                    self::ENTRY_TYPE_COMPRESSED => [
                        'type' => $type,
                        'objectStreamNumber' => $fields[1],
                    ],
                    default => ['type' => self::ENTRY_TYPE_FREE],
                };
            }
        }

        return [
            'entries' => $entries,
            'dictionary' => $this->parseTrailerDictionary($dictionary),
            'objectNumber' => (int) $matches[1],
        ];
    }

    /**
     * Each uncompressed object is cut out between its own offset and the next known offset, so binary stream data
     * that happens to contain "endobj" cannot end an object early.
     *
     * @param array<int, array{type: 0}|array{type: 1, offset: int, generation: int}|array{type: 2, objectStreamNumber: int}> $entries
     * @param list<int> $sectionOffsets
     * @return array<int, string>
     */
    private function determineUncompressedObjectSpans(string $pdf, array $entries, array $sectionOffsets): array
    {
        $boundaries = $sectionOffsets;
        $boundaries[] = strlen($pdf);
        $objectOffsets = [];
        foreach ($entries as $objectNumber => $entry) {
            if ($entry['type'] === self::ENTRY_TYPE_UNCOMPRESSED) {
                $objectOffsets[$objectNumber] = $entry['offset'];
                $boundaries[] = $entry['offset'];
            }
        }
        $boundaries = array_values(array_unique($boundaries));
        sort($boundaries);

        $spans = [];
        foreach ($objectOffsets as $objectNumber => $offset) {
            $nextBoundary = $boundaries[array_search($offset, $boundaries, true) + 1];
            $span = substr($pdf, $offset, $nextBoundary - $offset);
            $endPosition = strrpos($span, 'endobj');
            if (!preg_match('/^\\s*' . $objectNumber . '\\s+\\d+\\s+obj\\b/', $span) || $endPosition === false) {
                throw PdfCrossReferenceStreamExpanderException::objectNotFound($objectNumber);
            }
            $spans[$objectNumber] = ltrim(substr($span, 0, $endPosition + strlen('endobj')));
        }

        return $spans;
    }

    /**
     * @return array<int, string>
     */
    private function readObjectStream(string $objectSpan): array
    {
        $dictionary = $this->extractDictionary($objectSpan, 0);
        $data = $this->decodeStream($dictionary, $this->extractStreamData($objectSpan, 0));
        $objectCount = (int) $this->readDictionaryValue($dictionary, 'N');
        $first = (int) $this->readDictionaryValue($dictionary, 'First');

        preg_match_all('/\\d+/', substr($data, 0, $first), $headerMatches);
        $header = $headerMatches[0];
        $objects = [];
        for ($i = 0; $i < $objectCount; $i++) {
            $objectNumber = (int) $header[2 * $i];
            $start = $first + (int) $header[2 * $i + 1];
            $end = $i + 1 < $objectCount ? $first + (int) $header[2 * $i + 3] : strlen($data);
            $objects[$objectNumber] = trim(substr($data, $start, $end - $start));
        }

        return $objects;
    }

    private function extractDictionary(string $pdf, int $offset): string
    {
        $start = strpos($pdf, '<<', $offset);
        if ($start === false) {
            throw PdfCrossReferenceStreamExpanderException::invalidDictionary($offset);
        }
        $depth = 0;
        $length = strlen($pdf);
        for ($position = $start; $position < $length - 1; $position++) {
            $twoBytes = substr($pdf, $position, 2);
            if ($twoBytes === '<<') {
                $depth++;
                $position++;
            } elseif ($twoBytes === '>>') {
                $depth--;
                $position++;
                if ($depth === 0) {
                    return substr($pdf, $start, $position + 1 - $start);
                }
            }
        }

        throw PdfCrossReferenceStreamExpanderException::invalidDictionary($offset);
    }

    private function extractStreamData(string $pdf, int $objectOffset): string
    {
        $dictionary = $this->extractDictionary($pdf, $objectOffset);
        $dictionaryEnd = strpos($pdf, $dictionary, $objectOffset) + strlen($dictionary);
        if (!preg_match('/\\G\\s*stream(\\r\\n|\\n|\\r)/', $pdf, $matches, PREG_OFFSET_CAPTURE, $dictionaryEnd)) {
            throw PdfCrossReferenceStreamExpanderException::invalidStream($objectOffset);
        }
        $dataStart = $matches[0][1] + strlen($matches[0][0]);

        $length = $this->readDictionaryValue($dictionary, 'Length');
        if ($length !== null && ctype_digit($length) && preg_match('/^\\s*endstream/', substr($pdf, $dataStart + (int) $length, 30))) {
            return substr($pdf, $dataStart, (int) $length);
        }

        $dataEnd = strpos($pdf, 'endstream', $dataStart);
        if ($dataEnd === false) {
            throw PdfCrossReferenceStreamExpanderException::invalidStream($objectOffset);
        }

        return preg_replace('/(\\r\\n|\\n|\\r)$/', '', substr($pdf, $dataStart, $dataEnd - $dataStart));
    }

    private function decodeStream(string $dictionary, string $data): string
    {
        if (preg_match('/\\/Filter\\s*\\[?\\s*\\/(\\w+)\\s*\\]?/', $this->removeNestedDictionaries($dictionary), $filterMatches)) {
            if ($filterMatches[1] !== 'FlateDecode') {
                throw PdfCrossReferenceStreamExpanderException::unsupportedFilter($filterMatches[1]);
            }
            try {
                $data = (new Flate())->decode($data);
            } catch (FlateException $exception) {
                throw PdfCrossReferenceStreamExpanderException::undecodableStream($exception);
            }
        }

        $predictor = (int) ($this->readDictionaryValue($dictionary, 'Predictor') ?? 1);
        if ($predictor >= 10) {
            $columns = (int) ($this->readDictionaryValue($dictionary, 'Columns') ?? 1);
            $data = $this->reversePngPredictor($data, $columns);
        } elseif ($predictor !== 1) {
            throw PdfCrossReferenceStreamExpanderException::unsupportedPredictor($predictor);
        }

        return $data;
    }

    private function reversePngPredictor(string $data, int $columns): string
    {
        $rowLength = $columns + 1;
        $previousRow = array_fill(0, $columns, 0);
        $output = '';
        for ($rowStart = 0; $rowStart + $rowLength <= strlen($data); $rowStart += $rowLength) {
            $filterType = ord($data[$rowStart]);
            $row = [];
            for ($i = 0; $i < $columns; $i++) {
                $raw = ord($data[$rowStart + 1 + $i]);
                $left = $i > 0 ? $row[$i - 1] : 0;
                $up = $previousRow[$i];
                $upLeft = $i > 0 ? $previousRow[$i - 1] : 0;
                $row[$i] = ($raw + match ($filterType) {
                    0 => 0,
                    1 => $left,
                    2 => $up,
                    3 => intdiv($left + $up, 2),
                    4 => $this->paethPredictor($left, $up, $upLeft),
                    default => throw PdfCrossReferenceStreamExpanderException::unsupportedPredictor($filterType),
                }) & 0xFF;
            }
            $output .= pack('C*', ...$row);
            $previousRow = $row;
        }

        return $output;
    }

    private function paethPredictor(int $left, int $up, int $upLeft): int
    {
        $estimate = $left + $up - $upLeft;
        $distanceLeft = abs($estimate - $left);
        $distanceUp = abs($estimate - $up);
        $distanceUpLeft = abs($estimate - $upLeft);
        if ($distanceLeft <= $distanceUp && $distanceLeft <= $distanceUpLeft) {
            return $left;
        }

        return $distanceUp <= $distanceUpLeft ? $up : $upLeft;
    }

    private function readBigEndianInteger(string $data, int $position, int $width): int
    {
        $value = 0;
        for ($i = 0; $i < $width; $i++) {
            $value = ($value << 8) | ord($data[$position + $i] ?? "\0");
        }

        return $value;
    }

    private function removeNestedDictionaries(string $dictionary): string
    {
        $inner = substr($dictionary, 2, -2);
        do {
            $inner = preg_replace('/<<(?:(?!<<|>>).)*>>/s', '', $inner, -1, $replacementCount);
        } while ($replacementCount > 0);

        return $inner;
    }

    private function readDictionaryValue(string $dictionary, string $key): ?string
    {
        if (!preg_match('/\\/' . $key . '\\s*(\\d+\\s+\\d+\\s+R|\\d+)/', $dictionary, $matches)) {
            return null;
        }

        return $matches[1];
    }

    /**
     * @return array<string, string>
     */
    private function parseTrailerDictionary(string $dictionary): array
    {
        $trailer = [];
        if (preg_match('/\\/Encrypt\\b/', $dictionary)) {
            $trailer['Encrypt'] = '';
        }
        foreach (['Root', 'Info'] as $key) {
            if (preg_match('/\\/' . $key . '\\s*(\\d+\\s+\\d+\\s+R)/', $dictionary, $matches)) {
                $trailer[$key] = $matches[1];
            }
        }
        foreach (['Prev', 'XRefStm', 'Size'] as $key) {
            if (preg_match('/\\/' . $key . '\\s+(\\d+)/', $dictionary, $matches)) {
                $trailer[$key] = $matches[1];
            }
        }
        if (preg_match('/\\/ID\\s*(\\[[^\\]]*\\])/', $dictionary, $matches)) {
            $trailer['ID'] = $matches[1];
        }

        return $trailer;
    }

    /**
     * @param array<int, array{int, int}> $offsets
     * @param array<string, string> $trailer
     */
    private function buildCrossReferenceTableAndTrailer(array $offsets, array $trailer, int $crossReferenceOffset): string
    {
        if ($offsets === []) {
            throw PdfCrossReferenceStreamExpanderException::noObjects();
        }
        $size = max(array_keys($offsets)) + 1;
        $table = sprintf("xref\n0 %d\n", $size);
        for ($objectNumber = 0; $objectNumber < $size; $objectNumber++) {
            $table .= isset($offsets[$objectNumber]) ? sprintf("%010d %05d n \n", $offsets[$objectNumber][0], $offsets[$objectNumber][1]) : "0000000000 65535 f \n";
        }

        $trailerDictionary = sprintf('/Size %d /Root %s', $size, $trailer['Root'] ?? throw PdfCrossReferenceStreamExpanderException::noRoot());
        if (isset($trailer['Info'])) {
            $trailerDictionary .= ' /Info ' . $trailer['Info'];
        }
        if (isset($trailer['ID'])) {
            $trailerDictionary .= ' /ID ' . $trailer['ID'];
        }

        return sprintf("%strailer\n<< %s >>\nstartxref\n%d\n%%%%EOF\n", $table, $trailerDictionary, $crossReferenceOffset);
    }
}
