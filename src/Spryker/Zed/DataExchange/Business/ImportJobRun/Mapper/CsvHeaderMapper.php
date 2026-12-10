<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\DataExchange\Business\ImportJobRun\Mapper;

use Generated\Shared\Transfer\ImportCsvHeaderMapTransfer;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ImportSchemaPluginInterface;

class CsvHeaderMapper implements CsvHeaderMapperInterface
{
    protected const string FILE_VALUE_SEPARATOR = '-';

    protected const string SYSTEM_VALUE_SEPARATOR = '_';

    protected const string PLACEHOLDER_FORMAT = '{%s}';

    protected const string SCHEMA_KEY_PROPERTY_NAME_IN_FILE = 'property_name_in_file';

    protected const string SCHEMA_KEY_SYSTEM_PROPERTY_NAME = 'system_property_name';

    public const string ROW_KEY_PROPERTY_NAMES_IN_FILE = '_property_names_in_file';

    /**
     * {@inheritDoc}
     *
     * @param array<string> $fileHeaders
     */
    public function mapColumns(ImportSchemaPluginInterface $schemaPlugin, array $fileHeaders): ImportCsvHeaderMapTransfer
    {
        $schema = $schemaPlugin->getSchema();
        $systemPropertyNamesIndexedByPropertyNameInFile = $this->getSystemPropertyNamesIndexedByPropertyNameInFile($schema);
        $patternRules = $this->getPatternRules($schema);
        $importCsvHeaderMapTransfer = new ImportCsvHeaderMapTransfer();
        $systemPropertyNames = [];
        $propertyNamesInFile = [];
        $placeholderValues = [];
        $systemPlaceholderValues = [];

        foreach ($fileHeaders as $header) {
            $mapping = $this->resolveMapping($header, $systemPropertyNamesIndexedByPropertyNameInFile, $patternRules);

            if ($mapping === null) {
                $importCsvHeaderMapTransfer->addUnknownColumn($header);

                continue;
            }

            [$systemPropertyName, $columnPlaceholderValues] = $mapping;
            $systemPropertyNames[$header] = $systemPropertyName;
            $propertyNamesInFile[$systemPropertyName] = $header;

            if ($columnPlaceholderValues !== []) {
                $placeholderValues[$header] = $columnPlaceholderValues;
                $systemPlaceholderValues[$header] = array_map($this->convertPlaceholderValueToSystemFormat(...), $columnPlaceholderValues);
            }
        }

        $allowedPlaceholderValues = $placeholderValues === []
            ? []
            : $this->getAllowedPlaceholderValues($schemaPlugin);

        return $importCsvHeaderMapTransfer
            ->setSystemPropertyNames($systemPropertyNames)
            ->setPropertyNamesInFile($propertyNamesInFile)
            ->setPlaceholderValues($placeholderValues)
            ->setSystemPlaceholderValues($systemPlaceholderValues)
            ->setAllowedPlaceholderValues($allowedPlaceholderValues);
    }

    /**
     * {@inheritDoc}
     *
     * @param array<string, string> $row
     *
     * @return array<string, string>
     */
    public function mapRow(array $row, ImportCsvHeaderMapTransfer $importCsvHeaderMapTransfer): array
    {
        $systemPropertyNames = $importCsvHeaderMapTransfer->getSystemPropertyNames();
        $valuesIndexedBySystemPropertyName = [];

        foreach ($row as $fileHeader => $value) {
            if (!isset($systemPropertyNames[$fileHeader])) {
                continue;
            }

            $valuesIndexedBySystemPropertyName[$systemPropertyNames[$fileHeader]] = $value;
        }

        return $valuesIndexedBySystemPropertyName;
    }

    /**
     * @return array<string, array<string>>
     */
    protected function getAllowedPlaceholderValues(ImportSchemaPluginInterface $schemaPlugin): array
    {
        $allowedPlaceholderValues = [];

        foreach ($schemaPlugin->getPlaceholderProvider()->getPlaceholderValues() as $placeholderName => $allowedValues) {
            $allowedPlaceholderValues[$placeholderName] = array_map($this->convertPlaceholderValueToSystemFormat(...), $allowedValues);
        }

        return $allowedPlaceholderValues;
    }

    protected function convertPlaceholderValueToSystemFormat(string $value): string
    {
        return strtolower(str_replace(static::FILE_VALUE_SEPARATOR, static::SYSTEM_VALUE_SEPARATOR, $value));
    }

    /**
     * @param array<int, array<string, mixed>> $schema
     *
     * @return array<string, string>
     */
    protected function getSystemPropertyNamesIndexedByPropertyNameInFile(array $schema): array
    {
        $systemPropertyNamesIndexedByPropertyNameInFile = [];

        foreach ($schema as $entry) {
            $nameInFile = $entry[static::SCHEMA_KEY_PROPERTY_NAME_IN_FILE];

            if (!str_contains($nameInFile, '{')) {
                $systemPropertyNamesIndexedByPropertyNameInFile[$nameInFile] = $entry[static::SCHEMA_KEY_SYSTEM_PROPERTY_NAME];
            }
        }

        return $systemPropertyNamesIndexedByPropertyNameInFile;
    }

    /**
     * @param array<int, array<string, mixed>> $schema
     *
     * @return array<int, array{regex: string, placeholders: array<string>, systemTemplate: string}>
     */
    protected function getPatternRules(array $schema): array
    {
        $patternRules = [];

        foreach ($schema as $entry) {
            $nameInFile = $entry[static::SCHEMA_KEY_PROPERTY_NAME_IN_FILE];

            if (!str_contains($nameInFile, '{')) {
                continue;
            }

            preg_match_all('/\{(\w+)\}/', $nameInFile, $matches);
            $regex = preg_replace('/\\\{(\w+)\\\}/', '(.+)', preg_quote($nameInFile, '/'));

            $patternRules[] = [
                CsvHeaderMapperInterface::PATTERN_RULE_KEY_REGEX => sprintf('/^%s$/', $regex),
                CsvHeaderMapperInterface::PATTERN_RULE_KEY_PLACEHOLDERS => $matches[1],
                CsvHeaderMapperInterface::PATTERN_RULE_KEY_SYSTEM_TEMPLATE => $entry[static::SCHEMA_KEY_SYSTEM_PROPERTY_NAME],
            ];
        }

        return $patternRules;
    }

    /**
     * @param array<string, string> $systemPropertyNamesIndexedByPropertyNameInFile
     * @param array<int, array{regex: string, placeholders: array<string>, systemTemplate: string}> $patternRules
     *
     * @return array{0: string, 1: array<string, string>}|null
     */
    protected function resolveMapping(string $fileHeaderName, array $systemPropertyNamesIndexedByPropertyNameInFile, array $patternRules): ?array
    {
        if (isset($systemPropertyNamesIndexedByPropertyNameInFile[$fileHeaderName])) {
            return [$systemPropertyNamesIndexedByPropertyNameInFile[$fileHeaderName], []];
        }

        foreach ($patternRules as $patternRule) {
            if (!preg_match($patternRule[CsvHeaderMapperInterface::PATTERN_RULE_KEY_REGEX], $fileHeaderName, $capturedValues)) {
                continue;
            }

            array_shift($capturedValues);
            $placeholderReplacements = [];
            $placeholderValues = [];

            foreach ($patternRule[CsvHeaderMapperInterface::PATTERN_RULE_KEY_PLACEHOLDERS] as $index => $placeholderName) {
                $placeholderValues[$placeholderName] = $capturedValues[$index];
                $placeholderReplacements[sprintf(static::PLACEHOLDER_FORMAT, $placeholderName)] = $this->convertPlaceholderValueToSystemFormat($capturedValues[$index]);
            }

            return [strtr($patternRule[CsvHeaderMapperInterface::PATTERN_RULE_KEY_SYSTEM_TEMPLATE], $placeholderReplacements), $placeholderValues];
        }

        return null;
    }
}
