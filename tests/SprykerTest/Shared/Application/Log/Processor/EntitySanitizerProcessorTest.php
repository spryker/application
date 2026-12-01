<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Shared\Application\Log\Processor;

use Codeception\Test\Unit;
use Spryker\Service\UtilSanitize\UtilSanitizeService;
use Spryker\Shared\Application\Log\Processor\EntitySanitizerProcessor;
use SprykerTest\Shared\Application\Log\Processor\Fixtures\Entity;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Shared
 * @group Application
 * @group Log
 * @group Processor
 * @group EntitySanitizerProcessorTest
 * Add your own group annotations below this line
 */
class EntitySanitizerProcessorTest extends Unit
{
    /**
     * @dataProvider getContext
     *
     * @param array $context
     *
     * @return void
     */
    public function testInvokeShouldAddSanitizedEntityDataToRecordsExtra(array $context): void
    {
        $record = ['message' => 'message', 'context' => $context];
        $filterFields = [
            'first_name',
        ];
        $processor = new EntitySanitizerProcessor(new UtilSanitizeService(), $filterFields, '***');
        $result = $processor($record);

        $this->assertArrayHasKey(EntitySanitizerProcessor::EXTRA, $result['extra']);
    }

    public function getContext(): array
    {
        $entity = new Entity();

        return [
            [[$entity]],
            [['entity' => $entity]],
        ];
    }

    public function testIfContextDoesNotContainEntityDoNothing(): void
    {
        $record = ['message' => 'message', 'context' => ''];
        $processor = new EntitySanitizerProcessor(new UtilSanitizeService(), [], '***');
        $result = $processor($record);

        $this->assertSame($record, $result);
    }
}
