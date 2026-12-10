<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\DataExchange\Communication\Builder;

use Symfony\Component\HttpFoundation\HeaderUtils;

class ContentDispositionBuilder implements ContentDispositionBuilderInterface
{
    protected const string ENCODING = 'UTF-8';

    protected const string REPLACEMENT_CHARACTER = '_';

    protected const int FIRST_PRINTABLE_ASCII_CODE = 0x20;

    protected const int LAST_PRINTABLE_ASCII_CODE = 0x7E;

    /**
     * @var list<string>
     */
    protected const array PATH_SEPARATORS = ['/', '\\'];

    /**
     * @var list<string>
     */
    protected const array CHARACTERS_UNSAFE_IN_FALLBACK = ['%', '"'];

    public function buildAttachmentDisposition(string $fileName): string
    {
        $safeFileName = str_replace(static::PATH_SEPARATORS, static::REPLACEMENT_CHARACTER, mb_scrub($fileName, static::ENCODING));

        return HeaderUtils::makeDisposition(
            HeaderUtils::DISPOSITION_ATTACHMENT,
            $safeFileName,
            $this->buildAsciiFallback($safeFileName),
        );
    }

    protected function buildAsciiFallback(string $fileName): string
    {
        $asciiFallback = '';

        foreach (mb_str_split($fileName, 1, static::ENCODING) as $character) {
            $asciiFallback .= $this->isSafeFallbackCharacter($character) ? $character : static::REPLACEMENT_CHARACTER;
        }

        return $asciiFallback;
    }

    protected function isSafeFallbackCharacter(string $character): bool
    {
        if (strlen($character) !== 1 || in_array($character, static::CHARACTERS_UNSAFE_IN_FALLBACK, true)) {
            return false;
        }

        $characterCode = ord($character);

        return $characterCode >= static::FIRST_PRINTABLE_ASCII_CODE && $characterCode <= static::LAST_PRINTABLE_ASCII_CODE;
    }
}
