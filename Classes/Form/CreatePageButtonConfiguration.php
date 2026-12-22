<?php

declare(strict_types=1);

/*
 * This file is part of the composer package buepro/typo3-easyconf.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace Buepro\Easyconf\Form;

use TYPO3\CMS\Core\Exception\SiteNotFoundException;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Utility\ArrayUtility;
use TYPO3\CMS\Core\Utility\Exception\MissingArrayPathException;

/**
 * Resolves the configuration of a `createPageButton` field from TCA.
 *
 * Used by the form element (to render the button) and by the ajax controller (to execute the action), so the
 * values used to create a page always originate from TCA and never from the request.
 */
final class CreatePageButtonConfiguration
{
    public const RENDER_TYPE = 'createPageButton';
    private const TABLE = 'tx_easyconf_configuration';

    public function __construct(private readonly SiteFinder $siteFinder)
    {
    }

    /**
     * @return array<string, mixed>|null The field config or null if the field isn't a create page button
     */
    public function getFieldConfig(string $field): ?array
    {
        $config = $GLOBALS['TCA'][self::TABLE]['columns'][$field]['config'] ?? null;
        if (!is_array($config) || ($config['renderType'] ?? '') !== self::RENDER_TYPE) {
            return null;
        }
        return $config;
    }

    /**
     * @param array<string, mixed> $config
     * @return array{label: string, targetPid: int, copySourcePid: int, newPageTitle: string, newPageType: int, newPidSettingPath: string}
     */
    public function resolve(array $config, int $pageId): array
    {
        return [
            'label' => $this->resolveString($config, 'label', $pageId),
            'targetPid' => $this->resolveInt($config, 'targetPid', $pageId),
            'copySourcePid' => $this->resolveInt($config, 'copySourcePid', $pageId),
            'newPageTitle' => $this->resolveString($config, 'newPageTitle', $pageId),
            'newPageType' => $this->resolveInt($config, 'newPageType', $pageId),
            // The setting path is used as is (e.g. `site-settings:pids.storage`) and is not resolved
            'newPidSettingPath' => is_string($config['newPidSettingPath'] ?? null) ? $config['newPidSettingPath'] : '',
        ];
    }

    /** @param array<string, mixed> $config */
    private function resolveInt(array $config, string $key, int $pageId): int
    {
        $value = $this->resolveValue($config[$key] ?? '', $pageId);
        return is_numeric($value) ? (int)$value : 0;
    }

    /** @param array<string, mixed> $config */
    private function resolveString(array $config, string $key, int $pageId): string
    {
        $value = $this->resolveValue($config[$key] ?? '', $pageId);
        return is_scalar($value) ? (string)$value : '';
    }

    private function resolveValue(mixed $value, int $pageId): mixed
    {
        if (!is_string($value)) {
            return $value;
        }
        try {
            if (str_starts_with($value, 'site-settings:')) {
                $path = substr($value, strlen('site-settings:'));
                return $this->siteFinder->getSiteByPageId($pageId)->getSettings()->getAllFlat()[$path] ?? '';
            }
            if (str_starts_with($value, 'site-configuration:')) {
                $path = substr($value, strlen('site-configuration:'));
                return ArrayUtility::getValueByPath(
                    $this->siteFinder->getSiteByPageId($pageId)->getConfiguration(),
                    $path,
                    '.'
                );
            }
        } catch (SiteNotFoundException|MissingArrayPathException) {
            return '';
        }
        return $value;
    }
}
