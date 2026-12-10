<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\DataExchange\Business\ImportJobRun\Validator;

use Generated\Shared\Transfer\ImportCsvHeaderMapTransfer;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ImportSchemaPluginInterface;

class CsvHeaderValidator implements CsvHeaderValidatorInterface
{
    /**
     * @var array<string>
     */
    protected const array WRONG_SEPARATORS = [';', "\t"];

    protected const int FIRST_HEADER_INDEX = 0;

    protected const string PLACEHOLDER_NAME_WORD_SEPARATOR = '_';

    protected const string MESSAGE_WORD_SEPARATOR = ' ';

    protected const string SCHEMA_KEY_PROPERTY_NAME_IN_FILE = 'property_name_in_file';

    protected const string SCHEMA_KEY_IS_REQUIRED = 'is_required';

    protected const string ERROR_MESSAGE_WRONG_SEPARATOR = 'This CSV file is not using comma as column separation. Update the file to use comma \',\' as column separation and try again.';

    protected const string ERROR_MESSAGE_EMPTY_COLUMN_NAME = 'One or more of the column are empty. All columns should have names defined in the first row of the file.';

    protected const string ERROR_MESSAGE_UNKNOWN_COLUMN = '\'%s\' is not a valid column name.';

    protected const string ERROR_MESSAGE_UNKNOWN_PLACEHOLDER_VALUE = '\'%s\' is not a valid column name: \'%s\' is not a known %s.';

    protected const string ERROR_MESSAGE_PLACEHOLDER_VALUE_NOT_A_NUMBER = '\'%s\' is not a valid column name: \'%s\' is not a whole number.';

    protected const string ERROR_MESSAGE_REQUIRED_COLUMN_MISSING = 'The \'%s\' column is missing. Add it to the header row.';

    /**
     * {@inheritDoc}
     */
    public function validateHeaders(array $headers, ImportCsvHeaderMapTransfer $importCsvHeaderMapTransfer, ImportSchemaPluginInterface $schemaPlugin): array
    {
        if ($this->isNotSeparatedByCommas($headers)) {
            return [static::ERROR_MESSAGE_WRONG_SEPARATOR];
        }

        $errorMessages = $this->findEmptyColumnNameErrors($headers);
        $errorMessages = [...$errorMessages, ...$this->findColumnNameErrors($headers, $importCsvHeaderMapTransfer)];

        return [...$errorMessages, ...$this->findMissingRequiredColumnErrors($headers, $schemaPlugin)];
    }

    /**
     * @param array<string> $headers
     */
    protected function isNotSeparatedByCommas(array $headers): bool
    {
        if (count($headers) !== 1) {
            return false;
        }

        foreach (static::WRONG_SEPARATORS as $separator) {
            if (str_contains($headers[static::FIRST_HEADER_INDEX], $separator)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<string> $headers
     *
     * @return array<string>
     */
    protected function findEmptyColumnNameErrors(array $headers): array
    {
        foreach ($headers as $header) {
            if (trim($header) === '') {
                return [static::ERROR_MESSAGE_EMPTY_COLUMN_NAME];
            }
        }

        return [];
    }

    /**
     * @param array<string> $headers
     *
     * @return array<string>
     */
    protected function findColumnNameErrors(array $headers, ImportCsvHeaderMapTransfer $importCsvHeaderMapTransfer): array
    {
        $unknownColumns = $importCsvHeaderMapTransfer->getUnknownColumns();
        $errorMessages = [];

        foreach ($headers as $header) {
            if (trim($header) === '') {
                continue;
            }

            $errorMessage = in_array($header, $unknownColumns, true)
                ? sprintf(static::ERROR_MESSAGE_UNKNOWN_COLUMN, $header)
                : $this->findPlaceholderValueError($header, $importCsvHeaderMapTransfer);

            if ($errorMessage !== null) {
                $errorMessages[] = $errorMessage;
            }
        }

        return $errorMessages;
    }

    protected function findPlaceholderValueError(string $header, ImportCsvHeaderMapTransfer $importCsvHeaderMapTransfer): ?string
    {
        $systemPlaceholderValues = $importCsvHeaderMapTransfer->getSystemPlaceholderValues()[$header] ?? [];
        $allowedPlaceholderValues = $importCsvHeaderMapTransfer->getAllowedPlaceholderValues();

        foreach ($importCsvHeaderMapTransfer->getPlaceholderValues()[$header] ?? [] as $placeholderName => $value) {
            $allowedValues = $allowedPlaceholderValues[$placeholderName] ?? [];
            $errorMessage = $this->isWholeNumberPlaceholder($allowedValues)
                ? $this->findNotWholeNumberError($header, $value)
                : $this->findNotAllowedValueError($header, $placeholderName, $value, $systemPlaceholderValues[$placeholderName], $allowedValues);

            if ($errorMessage !== null) {
                return $errorMessage;
            }
        }

        return null;
    }

    /**
     * @param array<string> $allowedValues
     */
    protected function isWholeNumberPlaceholder(array $allowedValues): bool
    {
        if ($allowedValues === []) {
            return false;
        }

        foreach ($allowedValues as $allowedValue) {
            if (!ctype_digit($allowedValue)) {
                return false;
            }
        }

        return true;
    }

    protected function findNotWholeNumberError(string $header, string $value): ?string
    {
        if (ctype_digit($value)) {
            return null;
        }

        return sprintf(static::ERROR_MESSAGE_PLACEHOLDER_VALUE_NOT_A_NUMBER, $header, $value);
    }

    /**
     * @param array<string> $allowedValues
     */
    protected function findNotAllowedValueError(string $header, string $placeholderName, string $value, string $systemValue, array $allowedValues): ?string
    {
        if (in_array($systemValue, $allowedValues, true)) {
            return null;
        }

        return sprintf(static::ERROR_MESSAGE_UNKNOWN_PLACEHOLDER_VALUE, $header, $value, str_replace(static::PLACEHOLDER_NAME_WORD_SEPARATOR, static::MESSAGE_WORD_SEPARATOR, $placeholderName));
    }

    /**
     * @param array<string> $headers
     *
     * @return array<string>
     */
    protected function findMissingRequiredColumnErrors(array $headers, ImportSchemaPluginInterface $schemaPlugin): array
    {
        $errorMessages = [];

        foreach ($schemaPlugin->getSchema() as $schemaEntry) {
            $columnName = $schemaEntry[static::SCHEMA_KEY_PROPERTY_NAME_IN_FILE];

            if (($schemaEntry[static::SCHEMA_KEY_IS_REQUIRED] ?? false) && !in_array($columnName, $headers, true)) {
                $errorMessages[] = sprintf(static::ERROR_MESSAGE_REQUIRED_COLUMN_MISSING, $columnName);
            }
        }

        return $errorMessages;
    }
}
