<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\PhpStandardLibrary\Text;

use LogicException;
use Transliterator;

class PdfPrintableText
{
    // dompdf prints characters beyond U+FFFF as boxes: fold them (𝗕 → B) or drop them with their emoji sequence
    private const FOLDING_RULES = <<<'RULES'
        $beyondPlane = [\U00010000-\U0010FFFF] ;
        $emojiJoiner = \u200D ;
        $presentationMark = [\uFE0E\uFE0F\u20E3] ;
        :: [\U00010000-\U0010FFFF] NFKC ;
        :: Null ;
        $beyondPlane $presentationMark* $emojiJoiner > ;
        $emojiJoiner } $beyondPlane > ;
        $beyondPlane > ;
        $presentationMark > ;
        RULES;

    private static ?Transliterator $foldingTransliterator = null;

    public static function fold(string $text): string
    {
        // Matches nothing in invalid UTF-8 as well, which is then left to the caller untouched
        if (preg_match('/[\\x{10000}-\\x{10FFFF}\\x{FE0E}\\x{FE0F}\\x{20E3}]/u', $text) !== 1) {
            return $text;
        }

        self::$foldingTransliterator ??= Transliterator::createFromRules(self::FOLDING_RULES) ?? throw new LogicException(
            sprintf('The ICU transliterator could not be created: %s', intl_get_error_message()),
        );
        $foldedText = self::$foldingTransliterator->transliterate($text);

        return $foldedText === false ? $text : $foldedText;
    }
}
