<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Shared\Application\Log\Processor;

use Propel\Runtime\ActiveRecord\ActiveRecordInterface;
use Spryker\Service\UtilSanitize\UtilSanitizeServiceInterface;

/**
 * @deprecated Use {@link \Spryker\Zed\Propel\Communication\Plugin\Log\EntityProcessorPlugin} instead.
 */
class EntitySanitizerProcessor
{
    public const string EXTRA = 'entity';

    public const string CONTEXT_KEY = 'entity';

    public const string RECORD_CONTEXT = 'context';

    public const string RECORD_EXTRA = 'extra';

    /**
     * @param array<string> $sanitizeKeys
     */
    public function __construct(
        protected UtilSanitizeServiceInterface $utilSanitizeService,
        protected array $sanitizeKeys,
        protected string $sanitizedValue,
    ) {
    }

    /**
     * @param \Monolog\LogRecord|array $record
     *
     * @return \Monolog\LogRecord|array
     */
    public function __invoke($record)
    {
        $entity = $this->findEntity((array)$record[static::RECORD_CONTEXT]);
        if (!($entity instanceof ActiveRecordInterface)) {
            return $record;
        }

        $contextData = $entity->toArray();
        $contextData['class'] = get_class($entity);
        $sanitizedData = $this->utilSanitizeService->sanitizeArray($contextData, $this->sanitizeKeys, $this->sanitizedValue);

        if (is_array($record)) {
            $record[static::RECORD_EXTRA][static::EXTRA] = $sanitizedData;

            return $record;
        }

        $record->extra[static::EXTRA] = $sanitizedData;

        return $record;
    }

    /**
     * @param array $context
     *
     * @return \Propel\Runtime\ActiveRecord\ActiveRecordInterface|null
     */
    protected function findEntity(array $context)
    {
        if (!empty($context[static::CONTEXT_KEY])) {
            return $context[static::CONTEXT_KEY];
        }
        if (current($context) instanceof ActiveRecordInterface) {
            return current($context);
        }

        return null;
    }
}
