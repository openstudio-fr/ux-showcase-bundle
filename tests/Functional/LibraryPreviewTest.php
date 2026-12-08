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
use OpenStudio\UxShowcaseBundle\Tests\Fixtures\Library\Preview\DemoPreviewUrls;
use OpenStudio\UxShowcaseBundle\Tests\Fixtures\TestKernel;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

/**
 * A module decorates the address of the preview for its own library: its components are tried on its preview, the other
 * libraries keep the signed one.
 */
final class LibraryPreviewTest extends TestCase
{
    private ?TestKernel $kernel = null;
    private ?KernelBrowser $client = null;

    protected function tearDown(): void
    {
        $this->kernel?->shutdown();
        $this->kernel = null;
        $this->client = null;
    }

    public function testTheLibraryOfTheModuleIsTriedOnItsOwnPreview(): void
    {
        $form = $this->client()->request('GET', '/_showcase/demo/Demo:Button')->filterXPath('//*[@id="example-primary"]//form[contains(@class, "showcase-try-form")]');
        self::assertSame(200, $this->code());
        self::assertSame(DemoPreviewUrls::PATH.'Demo:Button/primary?locale=en', $form->attr('action'));

        self::assertSame(DemoPreviewUrls::PATH.'Demo:Button/primary?locale=en', $this->link('demo', 'Demo:Button', 'primary')[0]);
    }

    public function testTheOtherLibrariesKeepTheSignedPreview(): void
    {
        $form = $this->client()->request('GET', '/_showcase/props/Props:Listing')->filterXPath('//*[@id="example-default"]//form[contains(@class, "showcase-try-form")]');
        self::assertStringStartsWith('/_showcase/props/Props:Listing/default/preview?', (string) $form->attr('action'));

        [$url, $token] = $this->link('props', 'Props:Listing', 'default');
        self::assertStringStartsWith('/_showcase/props/Props:Listing/default/preview?', $url);

        $this->client()->request('POST', $url, [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_SEC_FETCH_SITE' => 'same-origin', 'HTTP_X_CSRF_TOKEN' => $token], '{}');
        self::assertSame(200, $this->code());
        self::assertStringContainsString('Golf', (string) $this->client()->getResponse()->getContent());
    }

    /**
     * @return array{string, string} the address of the preview and the CSRF token, as the renewal endpoint gives them
     */
    private function link(string $library, string $component, string $slug): array
    {
        $this->client()->request('GET', \sprintf('/_showcase/%s/%s/%s/preview-link', $library, $component, $slug));
        self::assertSame(200, $this->code(), (string) $this->client()->getResponse()->getContent());
        $json = json_decode((string) $this->client()->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($json);
        self::assertIsString($json['url']);
        self::assertIsString($json['token']);

        return [$json['url'], $json['token']];
    }

    private function client(): KernelBrowser
    {
        if (null === $this->client) {
            $this->kernel = new TestKernel(true, Configuration::props(), withLibrary: true, extraServices: [DemoPreviewUrls::class]);
            $this->kernel->boot();
            $client = $this->kernel->getContainer()->get('test.client');
            self::assertInstanceOf(KernelBrowser::class, $client);
            $this->client = $client;
        }

        return $this->client;
    }

    private function code(): int
    {
        return $this->client()->getResponse()->getStatusCode();
    }
}
