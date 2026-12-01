<?php

declare(strict_types=1);

namespace Oro\Bundle\CookieConsentBundle\Tests\Functional\ImportExport;

use Oro\Bundle\ConfigBundle\Tests\Functional\ImportExport\AbstractStoredShapeCoverageTestCase;
use Oro\Bundle\LocaleBundle\Entity\Localization;

/**
 * The banner text and title are stored as one map holding the default under an empty key, while their
 * field keeps the default and the localizations in two children.
 *
 * A localized entry carries the risk the default does not: the default is read by the entry type itself,
 * while each localization is wrapped in a FallbackValueType reading it under a child of its own.
 *
 * @dbIsolationPerTest
 */
class LocalizedBannerStoredShapeCoverageTest extends AbstractStoredShapeCoverageTestCase
{
    #[\Override]
    protected function storedShapes(): array
    {
        $value = [
            '' => 'The text an operator would read in the file.',
            $this->someLocalizationId() => 'The text of one localization.',
        ];

        return [
            'oro_cookie_consent.localized_banner_title' => $value,
            'oro_cookie_consent.localized_banner_text' => $value,
        ];
    }

    private function someLocalizationId(): int
    {
        $localization = self::getContainer()->get('doctrine')
            ->getRepository(Localization::class)
            ->findOneBy([]);

        self::assertNotNull($localization, 'No localization to state a localized entry with.');

        return $localization->getId();
    }
}
