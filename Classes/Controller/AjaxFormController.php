<?php

declare(strict_types=1);

/*
 * This file is part of the composer package buepro/typo3-easyconf.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace Buepro\Easyconf\Controller;

use Buepro\Easyconf\Form\CreatePageButtonConfiguration;
use Buepro\Easyconf\Mapper\Service\SiteConfigurationService;
use Buepro\Easyconf\Mapper\Service\SiteSettingsService;
use Buepro\Easyconf\Utility\GeneralUtility as EasyconfGeneralUtility;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Http\JsonResponse;
use TYPO3\CMS\Core\Type\Bitmask\Permission;
use TYPO3\CMS\Core\Utility\GeneralUtility;

final class AjaxFormController
{
    private const CONFIGURATION_TABLE = 'tx_easyconf_configuration';

    public function __construct(
        private readonly CreatePageButtonConfiguration $buttonConfiguration,
        private readonly SiteSettingsService $siteSettingsService,
        private readonly SiteConfigurationService $siteConfigurationService,
    ) {
    }

    /**
     * Creates a page by copying a page tree as configured for a `createPageButton` field.
     *
     * The request only identifies the configuration record and the field. Source, target, title, type and the
     * setting path the new page uid is written to are taken from TCA.
     */
    public function createPage(ServerRequestInterface $request): ResponseInterface
    {
        $backendUser = $this->getBackendUser();
        $parsedBody = (array)$request->getParsedBody();
        $configurationUid = (int)($parsedBody['configurationUid'] ?? 0);
        $field = (string)($parsedBody['field'] ?? '');

        $fieldConfig = $this->buttonConfiguration->getFieldConfig($field);
        if ($fieldConfig === null || $configurationUid <= 0) {
            return $this->error('Invalid request.', 400);
        }
        if (!$backendUser->check('tables_modify', self::CONFIGURATION_TABLE)) {
            return $this->error('Access denied.', 403);
        }
        $configurationRecord = BackendUtility::getRecord(self::CONFIGURATION_TABLE, $configurationUid);
        $configurationPid = (int)($configurationRecord['pid'] ?? 0);
        if (
            $configurationPid <= 0 ||
            BackendUtility::readPageAccess($configurationPid, $backendUser->getPagePermsClause(Permission::PAGE_SHOW)) === false
        ) {
            return $this->error('Access denied.', 403);
        }

        $config = $this->buttonConfiguration->resolve($fieldConfig, $configurationPid);
        $targetPage = $config['targetPid'] > 0 ? BackendUtility::getRecord('pages', $config['targetPid']) : null;
        if (
            $targetPage === null ||
            $backendUser->isInWebMount($config['targetPid']) === null ||
            !$backendUser->doesUserHaveAccess($targetPage, Permission::PAGE_NEW)
        ) {
            return $this->error('Access denied to the target page.', 403);
        }
        if ($config['copySourcePid'] <= 0 || BackendUtility::getRecord('pages', $config['copySourcePid']) === null) {
            return $this->error('The source page does not exist.', 400);
        }
        $siteDataService = $this->getSiteDataService($config['newPidSettingPath']);
        if ($siteDataService === null) {
            return $this->error('Invalid newPidSettingPath configuration.', 500);
        }

        $newPageUid = $this->copyPage(
            $config['copySourcePid'],
            $config['targetPid'],
            $config['newPageTitle'],
            $config['newPageType']
        );
        if ($newPageUid <= 0) {
            return $this->error('The page could not be created.', 500);
        }
        [, $path] = explode(':', $config['newPidSettingPath'], 2);
        $siteDataService->init($newPageUid)->addAndSaveValue($path, $newPageUid);

        $backendUser->uc['easyconf_pagetree_refresh'] = true;
        $backendUser->writeUC();

        return new JsonResponse(['result' => $newPageUid]);
    }

    private function getSiteDataService(string $settingPath): SiteSettingsService|SiteConfigurationService|null
    {
        $parts = explode(':', $settingPath, 2);
        if (count($parts) !== 2 || $parts[1] === '') {
            return null;
        }
        return match ($parts[0]) {
            'site-settings' => $this->siteSettingsService,
            'site-configuration' => $this->siteConfigurationService,
            default => null,
        };
    }

    /**
     * The copy is executed with admin rights so the page tree is copied entirely, independent of the table and
     * field permissions of the current user. This is only done after the request has been validated: source and
     * target are defined in TCA and the user is allowed to create pages on the target page.
     */
    private function copyPage(int $sourcePid, int $targetPid, string $newTitle, int $newPageType): int
    {
        $adminUser = EasyconfGeneralUtility::initAdmin((int)($this->getBackendUser()->user['uid'] ?? 0));
        $dataHandler = GeneralUtility::makeInstance(DataHandler::class);
        $dataHandler->copyTree = 10;
        $dataHandler->start([], ['pages' => [$sourcePid => ['copy' => $targetPid]]], $adminUser);
        $dataHandler->process_cmdmap();
        if ($dataHandler->errorLog !== []) {
            return 0;
        }
        $newPageUid = (int)($dataHandler->copyMappingArray_merged['pages'][$sourcePid] ?? 0);
        if ($newPageUid <= 0) {
            return 0;
        }

        $data = [];
        if ($newTitle !== '') {
            $data['pages'][$newPageUid]['title'] = $newTitle;
        }
        if ($newPageType > 0) {
            $data['pages'][$newPageUid]['doktype'] = $newPageType;
        }
        if ($data !== []) {
            $dataHandler = GeneralUtility::makeInstance(DataHandler::class);
            $dataHandler->start($data, [], $adminUser);
            $dataHandler->process_datamap();
        }
        return $newPageUid;
    }

    private function error(string $message, int $status): ResponseInterface
    {
        return new JsonResponse(['error' => $message], $status);
    }

    private function getBackendUser(): BackendUserAuthentication
    {
        return $GLOBALS['BE_USER'];
    }
}
