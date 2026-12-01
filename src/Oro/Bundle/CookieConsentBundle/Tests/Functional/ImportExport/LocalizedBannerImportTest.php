<?php

declare(strict_types=1);

namespace Oro\Bundle\CookieConsentBundle\Tests\Functional\ImportExport;

use Oro\Bundle\ConfigBundle\Entity\ConfigValue;
use Oro\Bundle\ConfigBundle\ImportExport\Reference\ReferenceType;
use Oro\Bundle\ConfigBundle\ImportExport\Strategy\ConfigValueImportStrategy;
use Oro\Bundle\ConfigBundle\Tests\Functional\Traits\ConfigManagerAwareTestTrait;
use Oro\Bundle\ImportExportBundle\Context\Context;
use Oro\Bundle\ImportExportBundle\Processor\ProcessorRegistry;
use Oro\Bundle\LocaleBundle\Entity\Localization;
use Oro\Bundle\LocaleBundle\Model\FallbackType;
use Oro\Bundle\TestFrameworkBundle\Test\WebTestCase;

/**
 * Covers the "keys" reference declared for the localized banner fields.
 *
 * The value is a map of localization ID to text, and an ID names a different localization elsewhere, so the
 * file's content is what has to be proven - a one-instance round trip returns the same IDs regardless.
 */
class LocalizedBannerImportTest extends WebTestCase
{
    use ConfigManagerAwareTestTrait;

    private const KEY = 'oro_cookie_consent.localized_banner_title';
    private const PROCESSOR_ALIAS = 'oro_config.config_value';

    #[\Override]
    protected function setUp(): void
    {
        $this->initClient([], self::generateBasicAuthHeader());
        $this->updateUserSecurityToken(self::AUTH_USER);
    }

    #[\Override]
    protected function tearDown(): void
    {
        $this->restoreConfigValues();
        parent::tearDown();
    }

    /**
     * The identifier must not reach the file at all: this is the assertion a same-instance round trip
     * cannot make.
     */
    public function testTheExportedCellNamesTheLocalizationRatherThanItsIdentifier(): void
    {
        $localization = $this->getSomeLocalization();
        $this->setConfigValue(self::KEY, ['' => 'Default banner', $localization->getId() => 'Localized banner']);

        $context = new Context([]);
        $processor = $this->getExportProcessor();
        $processor->setImportExportContext($context);

        $row = $processor->process($this->buildStoredRow(
            ['' => 'Default banner', $localization->getId() => 'Localized banner']
        ));

        self::assertSame([], $context->getErrors());
        self::assertSame(ReferenceType::compose(ConfigValue::FIELD_ARRAY_TYPE), $row['Type']);
        self::assertSame(
            sprintf('{"":"Default banner","%s":"Localized banner"}', $localization->getName()),
            $row['Value']
        );
        self::assertStringNotContainsString(
            sprintf('"%d"', $localization->getId()),
            $row['Value']
        );
    }

    /**
     * The back office stores a FallbackType for a localization that uses a fallback. JSON carries no class,
     * so the file writes the entry as {"fallback": "<type>"} under the name of the localization.
     */
    public function testAStoredFallbackIsExportedAsAFallbackEntry(): void
    {
        $localization = $this->getSomeLocalization();
        $this->setConfigValue(self::KEY, [
            '' => 'Default banner',
            $localization->getId() => new FallbackType(FallbackType::SYSTEM),
        ]);

        $context = new Context([]);
        $processor = $this->getExportProcessor();
        $processor->setImportExportContext($context);

        $row = $processor->process($this->buildStoredRow(self::getConfigManager()->get(self::KEY)));

        self::assertSame([], $context->getErrors());
        self::assertSame(ReferenceType::compose(ConfigValue::FIELD_ARRAY_TYPE), $row['Type']);
        self::assertSame(
            ['' => 'Default banner', $localization->getName() => ['fallback' => FallbackType::SYSTEM]],
            json_decode($row['Value'], true, 512, JSON_THROW_ON_ERROR)
        );
    }

    public function testAFallbackEntryIsImportedAsAFallback(): void
    {
        $localization = $this->getSomeLocalization();
        $this->setConfigValue(self::KEY, ['' => 'Stored banner', $localization->getId() => 'Stored localized']);

        $context = $this->import($this->buildPortableRow(
            ['' => 'Imported banner', $localization->getName() => ['fallback' => FallbackType::SYSTEM]]
        ));

        self::assertSame([], $context->getErrors());
        $stored = self::getConfigManager()->get(self::KEY);
        self::assertSame('Imported banner', $stored['']);
        self::assertInstanceOf(FallbackType::class, $stored[$localization->getId()] ?? null);
        self::assertSame(FallbackType::SYSTEM, $stored[$localization->getId()]->getType());
    }

    /**
     * The fallback form field gives the types that the localization can use, the same as in the back office:
     * a localization without a parent cannot fall back to its parent.
     *
     * @dataProvider unavailableFallbackTypeProvider
     */
    public function testAFallbackTypeThatTheLocalizationCannotUseIsRefused(string $type): void
    {
        $localization = $this->getSomeLocalization();
        $stored = ['' => 'Stored banner', $localization->getId() => 'Stored localized'];
        $this->setConfigValue(self::KEY, $stored);

        $context = $this->import($this->buildPortableRow(
            ['' => 'Imported banner', $localization->getName() => ['fallback' => $type]]
        ));

        self::assertNull($localization->getParentLocalization());
        self::assertCount(1, $context->getErrors());
        self::assertStringContainsString('The selected choice is invalid.', $context->getErrors()[0]);
        self::assertSame($stored, self::getConfigManager()->get(self::KEY));
    }

    /**
     * The default text has no fallback. A stored fallback there makes the storefront banner fall back to itself.
     */
    public function testAFallbackEntryInTheDefaultSlotIsRefused(): void
    {
        $stored = ['' => 'Stored banner'];
        $this->setConfigValue(self::KEY, $stored);

        $context = $this->import($this->buildPortableRow(['' => ['fallback' => FallbackType::SYSTEM]]));

        self::assertCount(1, $context->getErrors());
        self::assertSame($stored, self::getConfigManager()->get(self::KEY));
    }

    public function unavailableFallbackTypeProvider(): array
    {
        return [
            'parent localization of a localization without a parent' => [FallbackType::PARENT_LOCALIZATION],
            'unknown type' => ['unknown_fallback'],
        ];
    }

    public function testAnImportedCellNamingALocalizationIsStoredUnderItsLocalIdentifier(): void
    {
        $localization = $this->getSomeLocalization();
        $this->setConfigValue(self::KEY, ['' => 'Stored banner']);

        $context = new Context([]);
        /** @var ConfigValueImportStrategy $strategy */
        $strategy = self::getContainer()->get('oro_config.importexport.strategy.config_value_import');
        $strategy->setImportExportContext($context);
        $strategy->process($this->buildPortableRow(
            ['' => 'Imported banner', $localization->getName() => 'Imported localized banner']
        ));

        self::getContainer()->get('oro_config.importexport.writer.config_value')
            ->flush();

        self::assertSame([], $context->getErrors());
        self::assertSame(
            ['' => 'Imported banner', $localization->getId() => 'Imported localized banner'],
            self::getConfigManager()->get(self::KEY)
        );
    }

    public function testACellNamingNoLocalizationOfThisInstanceIsSkipped(): void
    {
        $this->setConfigValue(self::KEY, ['' => 'Stored banner']);

        $context = new Context([]);
        /** @var ConfigValueImportStrategy $strategy */
        $strategy = self::getContainer()->get('oro_config.importexport.strategy.config_value_import');
        $strategy->setImportExportContext($context);
        $strategy->process($this->buildPortableRow(['' => 'Imported banner', 'No Such Localization' => 'Text']));

        self::getContainer()->get('oro_config.importexport.writer.config_value')
            ->flush();

        self::assertStringContainsString(
            'refers to a Localization named "No Such Localization", which is not found on this instance',
            $context->getErrors()[0] ?? ''
        );
        self::assertSame(['' => 'Stored banner'], self::getConfigManager()->get(self::KEY));
    }

    /**
     * A value is applied whole or not at all, so a row that would drop an entry set here is skipped and
     * the operator sets what the file does not carry.
     */
    public function testARowOmittingAnEntrySetHereIsSkippedAndChangesNothing(): void
    {
        $localization = $this->getSomeLocalization();
        $stored = ['' => 'Stored', $localization->getId() => 'Stored localized'];
        $this->setConfigValue(self::KEY, $stored);

        $context = new Context([]);
        /** @var ConfigValueImportStrategy $strategy */
        $strategy = self::getContainer()->get('oro_config.importexport.strategy.config_value_import');
        $strategy->setImportExportContext($context);
        $strategy->process($this->buildPortableRow(['' => 'Imported']));

        self::getContainer()->get('oro_config.importexport.writer.config_value')
            ->flush();

        self::assertStringContainsString(
            sprintf('"%s" does not carry every entry that is set here.', self::KEY),
            $context->getErrors()[0] ?? ''
        );
        self::assertSame($stored, self::getConfigManager()->get(self::KEY));
    }

    /**
     * The names of the omitted entries stay out of the message: the job log is read more widely than
     * the configuration is.
     */
    public function testTheMessageDoesNotNameTheOmittedLocalization(): void
    {
        $localization = $this->getSomeLocalization();
        $this->setConfigValue(self::KEY, ['' => 'Stored', $localization->getId() => 'Stored localized']);

        $context = new Context([]);
        /** @var ConfigValueImportStrategy $strategy */
        $strategy = self::getContainer()->get('oro_config.importexport.strategy.config_value_import');
        $strategy->setImportExportContext($context);
        $strategy->process($this->buildPortableRow(['' => 'Imported']));

        self::assertStringNotContainsString($localization->getName(), $context->getErrors()[0] ?? '');
    }

    private function import(ConfigValue $row): Context
    {
        $context = new Context([]);
        /** @var ConfigValueImportStrategy $strategy */
        $strategy = self::getContainer()->get('oro_config.importexport.strategy.config_value_import');
        $strategy->setImportExportContext($context);
        $strategy->process($row);

        self::getContainer()->get('oro_config.importexport.writer.config_value')
            ->flush();
        self::getConfigManager()->reload();

        return $context;
    }

    private function buildStoredRow(array $value): ConfigValue
    {
        [$section, $name] = explode('.', self::KEY, 2);

        $configValue = new ConfigValue();
        $configValue->setSection($section);
        $configValue->setName($name);
        $configValue->setValue($value);
        $configValue->setUseDefault(false);

        return $configValue;
    }

    private function buildPortableRow(array $value): ConfigValue
    {
        $configValue = $this->buildStoredRow($value);
        $configValue->setPortableType(ReferenceType::compose($configValue->getType()));

        return $configValue;
    }

    private function getExportProcessor(): object
    {
        /** @var ProcessorRegistry $registry */
        $registry = self::getContainer()->get('oro_importexport.processor.registry');

        return $registry->getProcessor(ProcessorRegistry::TYPE_EXPORT, self::PROCESSOR_ALIAS);
    }

    private function getSomeLocalization(): Localization
    {
        $localization = self::getContainer()->get('doctrine')
            ->getRepository(Localization::class)
            ->findOneBy([], ['id' => 'ASC']);

        self::assertInstanceOf(Localization::class, $localization, 'The instance has no localization.');

        return $localization;
    }
}
