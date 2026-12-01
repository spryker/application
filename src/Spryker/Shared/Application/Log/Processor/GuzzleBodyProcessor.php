<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Shared\Application\Log\Processor;

use Spryker\Service\UtilEncoding\Model\Json;
use Spryker\Service\UtilSanitize\UtilSanitizeServiceInterface;

class GuzzleBodyProcessor
{
    public const string EXTRA = 'guzzle-body';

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
        if (!is_array($record)) {
            if (isset($record->context[static::EXTRA])) {
                $record->extra[static::EXTRA] = $this->prepareBody($record->context[static::EXTRA]);
            }

            return $record;
        }

        if (isset($record[static::RECORD_CONTEXT][static::EXTRA])) {
            $body = $record[static::RECORD_CONTEXT][static::EXTRA];
            $record[static::RECORD_EXTRA][static::EXTRA] = $this->prepareBody($body);

            unset($record[static::RECORD_CONTEXT][static::EXTRA]);
        }

        return $record;
    }

    /**
     * @param array|string $body
     *
     * @return array
     */
    protected function prepareBody($body)
    {
        if (is_string($body) && $this->isJson($body)) {
            $jsonUtil = new Json();
            $body = $jsonUtil->decode($body, true);
        }

        if (is_array($body)) {
            $body = $this->utilSanitizeService->sanitizeArray($body, $this->sanitizeKeys, $this->sanitizedValue);
        }

        if (is_string($body)) {
            $body = ['transfer-response' => $body];
        }

        $body = $this->prepareValues($body);

        return $body;
    }

    /**
     * @param array $body
     *
     * @return array
     */
    protected function prepareValues(array $body)
    {
        foreach ($body as $key => $value) {
            if (is_array($value)) {
                $body[$key] = $this->prepareValues($value);
            }
            if (is_bool($value)) {
                $body[$key] = (int)$value;
            }
        }

        return $body;
    }

    /**
     * @param string $data
     *
     * @return bool
     */
    protected function isJson($data)
    {
        json_decode($data);

        return (json_last_error() === JSON_ERROR_NONE);
    }
}
