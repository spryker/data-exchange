<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerTest\Zed\DataExchange\Communication\Builder;

use Codeception\Test\Unit;
use Spryker\Zed\DataExchange\Communication\Builder\ContentDispositionBuilder;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Zed
 * @group DataExchange
 * @group Communication
 * @group Builder
 * @group ContentDispositionBuilderTest
 * Add your own group annotations below this line
 */
class ContentDispositionBuilderTest extends Unit
{
    /**
     * @dataProvider provideFileNamesWithTheirAttachmentDisposition
     */
    public function testBuildAttachmentDispositionEncodesTheFileNameIntoAValidHeader(string $fileName, string $expectedContentDisposition): void
    {
        // Act
        $contentDisposition = (new ContentDispositionBuilder())->buildAttachmentDisposition($fileName);

        // Assert
        $this->assertSame($expectedContentDisposition, $contentDisposition);
    }

    /**
     * @return array<string, array<string>>
     */
    public static function provideFileNamesWithTheirAttachmentDisposition(): array
    {
        return [
            'plain name' => ['prices.csv', 'attachment; filename=prices.csv'],
            'name with a space' => ['my prices.csv', 'attachment; filename="my prices.csv"'],
            'name with umlauts' => ['Preise Größe.csv', "attachment; filename=\"Preise Gr__e.csv\"; filename*=utf-8''Preise%20Gr%C3%B6%C3%9Fe.csv"],
            'name with double quotes' => ['say "hi".csv', "attachment; filename=\"say _hi_.csv\"; filename*=utf-8''say%20%22hi%22.csv"],
            'name with a percent sign' => ['100%.csv', "attachment; filename=100_.csv; filename*=utf-8''100%25.csv"],
            'name with path separators' => ['a/b\\c.csv', 'attachment; filename=a_b_c.csv'],
            'name with a line break' => ["a\r\nb.csv", "attachment; filename=a__b.csv; filename*=utf-8''a%0D%0Ab.csv"],
            'name with invalid UTF-8' => ["Pr\xE9ise.csv", 'attachment; filename="Pr?ise.csv"'],
            'empty name' => ['', 'attachment; filename=""'],
        ];
    }
}
