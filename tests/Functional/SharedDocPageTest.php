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

namespace OpenStudio\UxShowcaseBundle\Tests\Functional;

use OpenStudio\UxShowcaseBundle\Tests\Fixtures\Library\Configuration;
use OpenStudio\UxShowcaseBundle\Tests\Fixtures\Library\ModuleDocPages;
use OpenStudio\UxShowcaseBundle\Tests\Fixtures\TestKernel;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\DomCrawler\Crawler;

/**
 * A module registers a provider that gives documentation pages to a library it does not declare: the screens and the
 * check command show them as pages of that library, and leave out the ones of a library the site does not have.
 */
final class SharedDocPageTest extends TestCase
{
    private ?TestKernel $kernel = null;

    protected function tearDown(): void
    {
        $this->kernel?->shutdown();
        $this->kernel = null;
    }

    public function testThePageOfAModuleIsListedInTheGroupItNamesOfItsLibrary(): void
    {
        $crawler = $this->client()->request('GET', '/_showcase/');

        $demo = $crawler->filterXPath('//main//section[@aria-labelledby="library-demo"]');
        self::assertSame(['General', 'Form', 'Layout', 'Foundations', 'Experimental', 'Modules'], $this->texts($demo, '//h3'));
        self::assertSame('/_showcase/demo/_docs/module-sections', $demo->filterXPath('//a[normalize-space()="Module sections"]')->attr('href'));
        self::assertSame('/_showcase/demo/_docs/module-sections', $crawler->filterXPath('//nav[@id="showcase-menu"]//a[normalize-space()="Module sections"]')->attr('href'));
    }

    public function testThePageOfAModuleRendersLikeAPageOfTheLibrary(): void
    {
        $client = $this->client();
        $crawler = $client->request('GET', '/_showcase/demo/_docs/module-sections');

        self::assertSame(200, $client->getResponse()->getStatusCode());
        self::assertSame('Module sections', $crawler->filterXPath('//main//h2')->text());
        self::assertStringContainsString('<p class="module-sections">Every section of the module</p>', $crawler->filterXPath('//article//pre')->text());
        self::assertSame('/_showcase/demo/_docs/module-sections/preview', $crawler->filterXPath('//iframe')->attr('src'));

        $preview = $client->request('GET', '/_showcase/demo/_docs/module-sections/preview');
        self::assertSame(200, $client->getResponse()->getStatusCode());
        self::assertSame('Every section of the module', $preview->filterXPath('//p[@class="module-sections"]')->text());
    }

    public function testThePageOfALibraryTheSiteDoesNotHaveIsNowhere(): void
    {
        $client = $this->client();
        $client->request('GET', '/_showcase/');

        self::assertStringNotContainsString('Theme sections', (string) $client->getResponse()->getContent());
        $client->request('GET', '/_showcase/flexy/_docs/theme-sections');
        self::assertSame(404, $client->getResponse()->getStatusCode());
    }

    public function testTheCheckCommandRendersThePageOfAModule(): void
    {
        // Outside debug, as in a CI job.
        $this->kernel = new TestKernel(false, Configuration::demo(), withLibrary: true, extraServices: [ModuleDocPages::class]);
        $tester = new CommandTester((new Application($this->kernel))->find('ux-showcase:check'));
        $tester->execute(['--library' => ['demo']], ['verbosity' => OutputInterface::VERBOSITY_VERBOSE]);

        self::assertSame(0, $tester->getStatusCode(), $tester->getDisplay());
        self::assertMatchesRegularExpression('/OK\s+demo \/ _docs \/ module-sections$/m', $tester->getDisplay());
    }

    private function client(): KernelBrowser
    {
        $this->kernel = new TestKernel(true, Configuration::demo(), withLibrary: true, extraServices: [ModuleDocPages::class]);
        $this->kernel->boot();
        $client = $this->kernel->getContainer()->get('test.client');
        self::assertInstanceOf(KernelBrowser::class, $client);

        return $client;
    }

    /**
     * @return list<string>
     */
    private function texts(Crawler $crawler, string $xpath): array
    {
        return array_values(array_map(static fn (\DOMNode $node): string => trim($node->textContent), iterator_to_array($crawler->filterXPath($xpath))));
    }
}
