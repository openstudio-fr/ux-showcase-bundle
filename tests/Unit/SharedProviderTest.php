<?php

declare(strict_types=1);

/*
 * This file is part of the openstudio/ux-showcase-bundle package.
 *
 * (c) OpenStudio
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace OpenStudio\UxShowcaseBundle\Tests\Unit;

use OpenStudio\UxShowcaseBundle\Example\Example;
use OpenStudio\UxShowcaseBundle\Example\ExampleProviderInterface;
use OpenStudio\UxShowcaseBundle\Example\PreviewOptions;
use OpenStudio\UxShowcaseBundle\Exception\DuplicateExampleException;
use OpenStudio\UxShowcaseBundle\Exception\ShowcaseException;
use OpenStudio\UxShowcaseBundle\Exception\UnknownComponentException;
use OpenStudio\UxShowcaseBundle\Library\ComponentLibraryInterface;
use OpenStudio\UxShowcaseBundle\ShowcaseRegistry;
use OpenStudio\UxShowcaseBundle\Tests\Fixtures\Library\ServiceLibrary;
use PHPUnit\Framework\TestCase;

final class SharedProviderTest extends TestCase
{
    public function testASharedProviderExampleForAComponentNoLibraryListsFails(): void
    {
        $registry = new ShowcaseRegistry([new ServiceLibrary()], [$this->provider(new Example('Nope:Thing', 'one'))]);

        $this->expectException(UnknownComponentException::class);
        $this->expectExceptionMessage('The example "one" targets the component "Nope:Thing", which no library lists.');
        $registry->libraries();
    }

    public function testASharedProviderFeedsEveryLibraryThatListsTheComponent(): void
    {
        $registry = new ShowcaseRegistry([new ServiceLibrary()], [$this->provider(new Example('Other:Note', 'extra', props: ['text' => 'More']))]);

        self::assertSame(['hello', 'extra'], array_map(static fn ($example): string => $example->slug, $registry->examples('other', 'Other:Note')));
    }

    public function testASharedDocumentationPageThatNamesNoLibraryFails(): void
    {
        $registry = new ShowcaseRegistry([new ServiceLibrary()], [$this->provider(new Example(null, 'sections', source: '<p>x</p>', group: 'CMS'))]);

        $this->expectException(ShowcaseException::class);
        $this->expectExceptionMessage('The documentation page "sections" comes from a shared provider and names no library: pass the name of its library (library: \'…\'), or declare it in the provider of that library.');
        $registry->libraries();
    }

    public function testASharedDocumentationPageIsListedInTheLibraryItNames(): void
    {
        $registry = new ShowcaseRegistry([new ServiceLibrary()], [$this->provider(new Example(null, 'sections', source: '<p>x</p>', group: 'CMS', library: 'other'))]);

        self::assertSame(['sections'], array_map(static fn (Example $page): string => $page->slug, $registry->docPages('other')));
        self::assertSame(['Notes', 'CMS'], array_map(static fn ($group): string => $group->name, $registry->groups('other')));
        self::assertNotNull($registry->findExample('other', null, 'sections'));
    }

    public function testASharedDocumentationPageOfALibraryTheSiteDoesNotHaveIsLeftOut(): void
    {
        $registry = new ShowcaseRegistry([new ServiceLibrary()], [$this->provider(new Example(null, 'sections', source: '<p>x</p>', group: 'CMS', library: 'flexy'))]);

        self::assertSame(['other'], array_map(static fn ($library): string => $library->getName(), $registry->libraries()));
        self::assertSame([], $registry->docPages('other'));
    }

    public function testASharedDocumentationPageCannotReuseTheSlugOfAPageOfItsLibrary(): void
    {
        $registry = new ShowcaseRegistry([new ServiceLibrary()], [
            $this->provider(new Example(null, 'sections', source: '<p>x</p>', group: 'CMS', library: 'other')),
            $this->provider(new Example(null, 'sections', source: '<p>y</p>', group: 'CMS', library: 'other')),
        ]);

        $this->expectException(DuplicateExampleException::class);
        $registry->libraries();
    }

    public function testADocumentationPageOfALibraryProviderCannotNameAnotherLibrary(): void
    {
        $registry = new ShowcaseRegistry([$this->libraryFedBy($this->provider(new Example(null, 'sections', source: '<p>x</p>', group: 'CMS', library: 'flexy')))], []);

        $this->expectException(ShowcaseException::class);
        $this->expectExceptionMessage('The documentation page "sections" names the library "flexy" but comes from a provider of the library "other".');
        $registry->libraries();
    }

    public function testADocumentationPageOfALibraryProviderMayNameItsOwnLibrary(): void
    {
        $registry = new ShowcaseRegistry([$this->libraryFedBy($this->provider(new Example(null, 'sections', source: '<p>x</p>', group: 'CMS', library: 'other')))], []);

        self::assertSame(['sections'], array_map(static fn (Example $page): string => $page->slug, $registry->docPages('other')));
    }

    private function libraryFedBy(ExampleProviderInterface $provider): ComponentLibraryInterface
    {
        return new class($provider) implements ComponentLibraryInterface {
            public function __construct(private readonly ExampleProviderInterface $provider)
            {
            }

            public function getName(): string
            {
                return 'other';
            }

            public function getLabel(): string
            {
                return 'Other';
            }

            public function getComponents(): array
            {
                return [];
            }

            public function getGroups(): array
            {
                return [];
            }

            public function getExampleProviders(): iterable
            {
                yield $this->provider;
            }

            public function getWrapperTemplate(): ?string
            {
                return null;
            }

            public function getBareTemplate(): ?string
            {
                return null;
            }

            public function getPreviewOptions(): PreviewOptions
            {
                return new PreviewOptions();
            }
        };
    }

    private function provider(Example $example): ExampleProviderInterface
    {
        return new class($example) implements ExampleProviderInterface {
            public function __construct(private readonly Example $example)
            {
            }

            public function getExamples(): iterable
            {
                yield $this->example;
            }
        };
    }
}
