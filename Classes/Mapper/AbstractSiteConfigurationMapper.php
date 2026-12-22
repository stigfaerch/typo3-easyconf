<?php

declare(strict_types=1);

/*
 * This file is part of the composer package buepro/typo3-easyconf.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace Buepro\Easyconf\Mapper;

use Buepro\Easyconf\Mapper\Service\AbstractSiteConfigurationService;
use TYPO3\CMS\Core\SingletonInterface;

abstract class AbstractSiteConfigurationMapper extends AbstractMapper implements SingletonInterface
{
    protected AbstractSiteConfigurationService $siteConfigurationService;

    public function getProperty(string $path): string|int|float
    {
        $result = $this->buffer[$path] ?? $this->siteConfigurationService->getPropertyByPath($path);
        if (is_string($result) || is_int($result) || is_float($result)) {
            return $result;
        }
        return '';
    }

    public function persistBuffer(): MapperInterface
    {
        if (count($this->buffer) === 0) {
            return $this;
        }
        $this->siteConfigurationService->persistValues($this->buffer);
        return $this;
    }
}
