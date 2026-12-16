<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\DataExchange\Business\ImportJobRun\Reader;

use Generated\Shared\Transfer\ImportCsvHeaderTransfer;

class CsvHeaderReader implements CsvHeaderReaderInterface
{
    protected const string BYTE_ORDER_MARK = "\u{FEFF}";

    protected const int FIRST_HEADER_INDEX = 0;

    /**
     * {@inheritDoc}
     */
    public function readHeader($stream): ImportCsvHeaderTransfer
    {
        while (!feof($stream)) {
            $rawRow = fgetcsv($stream);

            if ($rawRow === false || $rawRow === [null]) {
                continue;
            }

            return (new ImportCsvHeaderTransfer())->setHeader($this->stripByteOrderMark($rawRow));
        }

        return new ImportCsvHeaderTransfer();
    }

    /**
     * @param array<int, string|null> $rawRow
     *
     * @return array<string>
     */
    protected function stripByteOrderMark(array $rawRow): array
    {
        $headers = array_map(static fn (?string $value): string => (string)$value, $rawRow);

        if (str_starts_with($headers[static::FIRST_HEADER_INDEX], static::BYTE_ORDER_MARK)) {
            $headers[static::FIRST_HEADER_INDEX] = substr($headers[static::FIRST_HEADER_INDEX], strlen(static::BYTE_ORDER_MARK));
        }

        return $headers;
    }
}
