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

namespace OpenStudio\UxShowcaseBundle\Tests\Fixtures\Library\Preview;

use OpenStudio\UxShowcaseBundle\Example\Example;
use OpenStudio\UxShowcaseBundle\Preview\PreviewUrlGeneratorInterface;
use Symfony\Component\DependencyInjection\Attribute\AsDecorator;
use Symfony\Component\DependencyInjection\Attribute\AutowireDecorated;

// The preview of a module for its own library, as the CMS draws its components through the theme; the others keep theirs.
#[AsDecorator(PreviewUrlGeneratorInterface::class)]
final readonly class DemoPreviewUrls implements PreviewUrlGeneratorInterface
{
    public const PATH = '/module-preview/';

    public function __construct(#[AutowireDecorated] private PreviewUrlGeneratorInterface $inner)
    {
    }

    public function generate(string $library, Example $example, string $locale): string
    {
        if ('demo' !== $library) {
            return $this->inner->generate($library, $example, $locale);
        }

        return self::PATH.$example->component.'/'.$example->slug.'?locale='.$locale;
    }
}
