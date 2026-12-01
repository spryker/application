<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Shared\Application\Log\Processor;

use Spryker\Service\UtilNetwork\UtilNetworkService;
use Spryker\Service\UtilSanitize\UtilSanitizeServiceInterface;
use Symfony\Component\HttpFoundation\Request;

/**
 * @deprecated Use `RequestProcessorPlugin`s from Log module instead.
 */
class RequestProcessor
{
    public const string EXTRA = 'request';

    public const string CONTEXT_KEY = 'request';

    public const string REQUEST_PARAMS = 'request_params';

    public const string REQUEST_ID = 'requestId';

    public const string SESSION_ID = 'sessionId';

    public const string USERNAME = 'username';

    public const string REQUEST_TYPE = 'type';

    public const string RECORD_CONTEXT = 'context';

    public const string SESSION_KEY_USER = 'user:currentUser';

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
        if (is_array($record)) {
            $record[static::RECORD_EXTRA][static::EXTRA] = $this->getData($record);

            if (isset($record[static::RECORD_CONTEXT][static::CONTEXT_KEY])) {
                unset($record[static::RECORD_CONTEXT][static::CONTEXT_KEY]);
            }

            return $record;
        }

        $record->extra[static::EXTRA] = $this->getData($record);

        return $record;
    }

    /**
     * @param \Monolog\LogRecord|array $record
     *
     * @return array
     */
    public function getData($record)
    {
        $utilNetworkService = new UtilNetworkService();
        $fields = [
            static::REQUEST_ID => $utilNetworkService->getRequestId(),
            static::REQUEST_TYPE => $this->getSapi(),
            static::REQUEST_PARAMS => $this->getRequestParams(),
        ];

        /** @var \Symfony\Component\HttpFoundation\Request|null $request */
        $request = $this->findRequest((array)$record[static::RECORD_CONTEXT]);

        /** @phpstan-ignore notIdentical.alwaysTrue */
        if ($request && $request->getSession() !== null) {
            $sessionId = $request->getSession()->getId();
            $fields[static::SESSION_ID] = $sessionId;

            $userTransfer = $this->findUser($request);
            if ($userTransfer) {
                $fields[static::USERNAME] = $userTransfer->getUsername();
            }
        }

        return $fields;
    }

    /**
     * @return array
     */
    protected function getRequestParams()
    {
        return $this->utilSanitizeService->sanitizeArray($_REQUEST, $this->sanitizeKeys, $this->sanitizedValue);
    }

    /**
     * @return string
     */
    protected function getSapi()
    {
        return (PHP_SAPI === 'cli' || PHP_SAPI === 'phpdbg') ? 'CLI' : 'WEB';
    }

    /**
     * @param array $context
     *
     * @return \Symfony\Component\HttpFoundation\Request|bool|null
     */
    protected function findRequest(array $context)
    {
        if (!empty($context[static::CONTEXT_KEY])) {
            return $context[static::CONTEXT_KEY];
        }

        return null;
    }

    /**
     * @param \Symfony\Component\HttpFoundation\Request $request
     *
     * @return \Generated\Shared\Transfer\UserTransfer|null
     */
    protected function findUser(Request $request)
    {
        return $request->getSession()->get(static::SESSION_KEY_USER);
    }
}
