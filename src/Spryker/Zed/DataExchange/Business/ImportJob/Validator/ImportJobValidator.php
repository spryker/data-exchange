<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\DataExchange\Business\ImportJob\Validator;

use Generated\Shared\Transfer\ErrorTransfer;
use Generated\Shared\Transfer\ImportJobConditionsTransfer;
use Generated\Shared\Transfer\ImportJobCriteriaTransfer;
use Generated\Shared\Transfer\ImportJobTransfer;
use Spryker\Zed\DataExchange\Persistence\DataExchangeRepositoryInterface;

class ImportJobValidator implements ImportJobValidatorInterface
{
    protected const string ENTITY_IDENTIFIER_REFERENCE = 'reference';

    protected const string ERROR_MESSAGE_REFERENCE_TAKEN = 'An import job with the reference "%s" already exists. Choose a different name.';

    protected const string ERROR_MESSAGE_SCHEMA_NOT_FOUND = 'No schema found for job type "%s".';

    public function __construct(
        protected DataExchangeRepositoryInterface $repository,
        protected ImportJobConfigurationValidatorInterface $importJobConfigurationValidator,
    ) {
    }

    /**
     * @param array<string> $requestedReferences
     *
     * @return array<\Generated\Shared\Transfer\ErrorTransfer>
     */
    public function validate(
        ImportJobTransfer $importJobTransfer,
        array $requestedReferences,
        bool $isMissingRequiredConfigurationAllowed = false
    ): array {
        $reference = $importJobTransfer->getReferenceOrFail();

        if (in_array($reference, $requestedReferences, true) || $this->isReferenceTaken($reference)) {
            return [$this->createErrorTransfer(sprintf(static::ERROR_MESSAGE_REFERENCE_TAKEN, $reference), static::ENTITY_IDENTIFIER_REFERENCE)];
        }

        if (!$importJobTransfer->getDefinition()) {
            return [$this->createErrorTransfer(sprintf(static::ERROR_MESSAGE_SCHEMA_NOT_FOUND, $importJobTransfer->getType()))];
        }

        return $this->importJobConfigurationValidator->validate($importJobTransfer, $isMissingRequiredConfigurationAllowed);
    }

    protected function isReferenceTaken(string $reference): bool
    {
        $importJobCriteriaTransfer = (new ImportJobCriteriaTransfer())
            ->setImportJobConditions((new ImportJobConditionsTransfer())->addReference($reference));

        return $this->repository->getImportJobCollection($importJobCriteriaTransfer)->getImportJobs()->count() > 0;
    }

    protected function createErrorTransfer(string $message, ?string $entityIdentifier = null): ErrorTransfer
    {
        return (new ErrorTransfer())
            ->setEntityIdentifier($entityIdentifier)
            ->setMessage($message);
    }
}
