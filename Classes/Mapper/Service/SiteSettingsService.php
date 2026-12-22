<?php

declare(strict_types=1);

/*
 * This file is part of the composer package buepro/typo3-easyconf.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace Buepro\Easyconf\Mapper\Service;

use TYPO3\CMS\Core\Configuration\Exception\SiteConfigurationWriteException;
use TYPO3\CMS\Core\Configuration\Loader\Exception\YamlPlaceholderException;
use TYPO3\CMS\Core\Configuration\Loader\YamlFileLoader;
use TYPO3\CMS\Core\Configuration\Loader\YamlPlaceholderGuard;
use TYPO3\CMS\Core\Utility\GeneralUtility;

class SiteSettingsService extends AbstractSiteConfigurationService
{

    /**
     * Returns the effective settings (imports, placeholders and set defaults resolved) to show them in the form.
     */
    public function load(): array
    {
        if ($this->getSite() !== null) {
            $site = $this->siteConfiguration->resolveAllExistingSites(false)[$this->getSite()->getIdentifier()] ?? null;
            if ($site !== null) {
                return $site->getSettings()->getAll();
            }
        }
        return [];
    }

    /**
     * Returns the content of settings.yaml without resolving imports and placeholders.
     */
    public function loadRaw(): array
    {
        if ($this->getSite() === null) {
            return [];
        }
        $fileName = $this->configPath . '/' . $this->getSite()->getIdentifier() . '/settings.yaml';
        if (!is_file($fileName)) {
            return [];
        }
        return GeneralUtility::makeInstance(YamlFileLoader::class)
            ->load(GeneralUtility::fixWindowsFilePath($fileName), YamlFileLoader::ALLOW_EMPTY_FILE);
    }

    public function write(array $siteData): void
    {
        if ($this->getSite() !== null) {
            // Placeholders are resolved when loading settings.yaml. Prevent introducing new ones (e.g. `%env(...)%`).
            try {
                GeneralUtility::makeInstance(YamlPlaceholderGuard::class, $this->loadRaw())->process($siteData);
            } catch (YamlPlaceholderException $exception) {
                throw new SiteConfigurationWriteException($exception->getMessage(), 1766400001, $exception);
            }
            $this->siteWriter->writeSettings($this->getSite()->getIdentifier(), $siteData);

            // Invalidate the specific cache entry for this site's settings
            $this->invalidateSiteSettingsCache();
        }
    }

    private function invalidateSiteSettingsCache(): void
    {
        $site = $this->getSite();
        if ($site === null) {
            return;
        }

        // Get the cache and cache identifier generator
        $cacheManager = \TYPO3\CMS\Core\Utility\GeneralUtility::makeInstance(\TYPO3\CMS\Core\Cache\CacheManager::class);
        $cache = $cacheManager->getCache('core');
        $packageDependentCacheIdentifier = \TYPO3\CMS\Core\Utility\GeneralUtility::makeInstance(
            \TYPO3\CMS\Core\Package\Cache\PackageDependentCacheIdentifier::class
        )->withPrefix('SiteSettings');

        // Get the site configuration to generate the correct cache identifier
        $siteConfiguration = $site->getConfiguration();
        unset($siteConfiguration['settings'], $siteConfiguration['contentSecurityPolicies']);
        $cacheIdentifier = $packageDependentCacheIdentifier->withAdditionalHashedIdentifier(
            $site->getIdentifier() . '_' . json_encode($siteConfiguration)
        )->toString();

        // Remove only this specific cache entry
        $cache->remove($cacheIdentifier);
    }
}
