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

namespace OpenStudio\UxShowcaseBundle\Tests\Fixtures\Library;

use OpenStudio\UxShowcaseBundle\Example\Example;
use OpenStudio\UxShowcaseBundle\Example\ExampleProviderInterface;

// The provider of a module, registered as a service: a page for the test library, and one for a library the site does not have.
final class ModuleDocPages implements ExampleProviderInterface
{
    public function getExamples(): iterable
    {
        yield new Example(null, 'module-sections', title: 'Module sections', source: '<p class="module-sections">Every section of the module</p>', group: 'Modules', library: 'demo');
        yield new Example(null, 'theme-sections', title: 'Theme sections', source: '<p>Sections for a theme</p>', group: 'Modules', library: 'flexy');
    }
}
