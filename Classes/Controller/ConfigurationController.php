<?php

declare(strict_types=1);

/*
 * This file is part of the composer package buepro/typo3-easyconf.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace Buepro\Easyconf\Controller;

use Buepro\Easyconf\Domain\Repository\ConfigurationRepository;
use Buepro\Easyconf\Service\DatabaseService;
use Buepro\Easyconf\Service\UriService;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Backend\Attribute\AsController;
use TYPO3\CMS\Backend\Template\ModuleTemplateFactory;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Domain\Repository\PageRepository;
use TYPO3\CMS\Core\Exception;
use TYPO3\CMS\Core\Page\PageRenderer;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Utility\ArrayUtility;
use TYPO3\CMS\Core\Utility\Exception\MissingArrayPathException;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Mvc\Controller\ActionController;

#[AsController]
class ConfigurationController extends ActionController
{
    protected ?int $pageUid;
    protected ?int $templateUid;
    protected ?array $configuration;

    protected bool $hidePageNavigation = false;

    protected bool $multipleTypes = false;

    protected int $sharedConfigurationRootPageId = 0;

    public function __construct(
        protected readonly ModuleTemplateFactory $moduleTemplateFactory,
        protected readonly ConfigurationRepository $configurationRepository,
        protected readonly PageRepository $pageRepository,
        protected readonly DatabaseService $databaseService,
        protected readonly PageRenderer $pageRenderer,
        private readonly \TYPO3\CMS\Core\Site\SiteFinder $siteFinder,
    ) {}

    public function initializeAction(): void
    {
        parent::initializeAction();
        $this->pageRenderer->addCssFile('EXT:easyconf/Resources/Public/Css/Module.css');
        $extensionConfig = \TYPO3\CMS\Core\Utility\GeneralUtility::makeInstance(\TYPO3\CMS\Core\Configuration\ExtensionConfiguration::class)->get('easyconf');
        $moduleStylingFilepath = is_array($extensionConfig) ? ($extensionConfig['moduleStylingFilePath'] ?? null) : null;
        if (is_string($moduleStylingFilepath) && $moduleStylingFilepath !== '') {
            $this->pageRenderer->addCssFile($moduleStylingFilepath);
        }
        $this->hidePageNavigation = is_array($extensionConfig) ? (bool)($extensionConfig['hidePageNavigation'] ?? false) : false;
        $this->sharedConfigurationRootPageId = is_array($extensionConfig) ? (int)($extensionConfig['sharedConfigurationRootPageId'] ?? 0) : 0;
        $this->multipleTypes = count($GLOBALS['TCA']['tx_easyconf_configuration']['types']) > 1;
        $this->pageUid = (int)($this->request->getQueryParams()['id'] ?? 0);
        if($this->pageUid > 0) {
            $this->templateUid = intval($this->databaseService->getField('sys_template', 'uid', ['pid' => $this->pageUid]));
            $this->configuration = $this->databaseService->getRecord('tx_easyconf_configuration', ['pid' => $this->pageUid]);
            $this->hiddenPageNavigationHandling();
            if ($this->pageUid > 0 && $this->templateUid > 0 && $this->configuration === null) {
                $this->configuration = self::createConfiguration($this->pageUid);
            }
        }
    }

    public function infoAction(): ResponseInterface
    {
        $sites = $this->getSitesData();
        $sharedSite = null;
        foreach ($sites as $key => $site) {
            if ($this->isSharedConfigurationSite($site)) {
                $sharedSite = $site;
                unset($sites[$key]);
            }
        }
        $moduleTemplate = $this->moduleTemplateFactory->create($this->request);
        $moduleTemplate->assignMultiple([
            'pageUid' => $this->pageUid,
            'templateUid' => $this->templateUid ?? null,
            'queryParams' => $this->request->getQueryParams(),
            'sharedSite' => $sharedSite,
            'sites' => array_values($sites),
            'agency' => $this->getAgencyData(),
            'isAdmin' => $GLOBALS['BE_USER']->isAdmin(),
            'types' => $GLOBALS['TCA']['tx_easyconf_configuration']['types'],
            'multipleTypes' => $this->multipleTypes,
            'hidePageNavigation' => $this->hidePageNavigation,
        ]);
        return $moduleTemplate->renderResponse('Configuration/Info');
    }

    public function editAction(): ResponseInterface
    {
        if ($this->pageUid > 0 && $this->templateUid > 0 && $this->configuration !== null) {
            if ($this->multipleTypes) {
                return $this->redirect('info');
            } else {
                return $this->redirectToUri((new UriService())->getEditUri($this->configuration, false));
            }
        }
        return $this->redirect('info');
    }

    protected function getSitesData(): array
    {
        $configurationRepository = $this->configurationRepository;
        $pageRepository = $this->pageRepository;
        $hidePageNavigation = $this->hidePageNavigation;

        $sites = array_map(
            static function (Site $site) use ($configurationRepository, $pageRepository, $hidePageNavigation) {
                $configuration = $configurationRepository->getFirstByPid($site->getRootPageId());
                $configurationUid = (int)($configuration['uid'] ?? 0);
                if ($configurationUid === 0) {
                    if ($hidePageNavigation) {
                        $configurationUid = (int)self::createConfiguration($site->getRootPageId())['uid'];
                    } else {
                        return [];
                    }
                }
                if (!$GLOBALS['BE_USER']->isInWebMount($site->getRootPageId())) {
                    return [];
                }
                $page = $pageRepository->getPage($site->getRootPageId());
                $title = trim($page['title'] ?? $site->getIdentifier());
                $title = $title === '' ? $page['subtitle'] : $title;

                $typeToConfigurationUidMap = [];
                foreach ($GLOBALS['TCA']['tx_easyconf_configuration']['types'] as $key => $type) {
                    if ($type['pageUidFromSiteSetting'] ?? false) {
                        try {
                            $pid = ArrayUtility::getValueByPath($site->getSettings()->getAll(), $type['pageUidFromSiteSetting'], '.');
                            $validatedPid = filter_var($pid, FILTER_VALIDATE_INT);
                            if ($validatedPid !== false) {
                                $pid = $validatedPid;
                            } else {
                                throw new Exception('Invalid page UID: ' . (is_scalar($pid) ? $pid : get_debug_type($pid)));
                            }
                        } catch (MissingArrayPathException $e) {
                            $pid = null;
                        }
                        $typeToConfigurationUidMap[$key] = self::getConfigurationUid($pid) ?? $configurationUid;
                    } else {
                        $typeToConfigurationUidMap[$key] = $configurationUid;
                    }
                }

                return [
                    'configurationUid' => $configurationUid,
                    'typeToConfigurationUidMap' => $typeToConfigurationUidMap,
                    'rootPageTitle' => $title,
                    'rootPageUid' => $site->getRootPageId(),
                ];
            },
            $this->siteFinder->getAllSites()
        );
        $sites = array_filter($sites, static fn (array $site): bool => $site !== []);
        // The shared configuration affects multiple sites and is reserved for admins
        if (!$GLOBALS['BE_USER']->isAdmin()) {
            $sites = array_filter($sites, fn (array $site): bool => !$this->isSharedConfigurationSite($site));
        }
        return $sites;
    }

    protected function isSharedConfigurationSite(array $site): bool
    {
        return $this->sharedConfigurationRootPageId > 0
            && ($site['rootPageUid'] ?? 0) === $this->sharedConfigurationRootPageId;
    }

    public static function createConfiguration(int $pid): array
    {
        return GeneralUtility::makeInstance(DatabaseService::class)
            ->addRecord(
                'tx_easyconf_configuration',
                ['pid' => $pid],
                [Connection::PARAM_INT]
            );
    }

    public static function getConfigurationUid(?int $pageUid): ?int
    {
        if ($pageUid !== null) {
            try {
                $uid = GeneralUtility::makeInstance(DatabaseService::class)
                    ->getField('tx_easyconf_configuration', 'uid', ['pid' => $pageUid]);
            } catch (Exception $e) {
                $uid = '';
            }
            if ($uid !== '') {
                return (int)$uid;
            } else {
                $config = self::createConfiguration($pageUid);
                return (int)$config['uid'];
            }
        }
        return null;
    }

    /**
     * Hidden page navigation
     * If multiple pages accessible with root TS template, redirect to Info view
     * If one page accessible, set this as the active one
     * @return void
     */
    protected function hiddenPageNavigationHandling(): void
    {
        if ($this->hidePageNavigation) {
            $rootPageUids = array_column($this->getSitesData(), 'rootPageUid');
            if (count($rootPageUids) > 0 && !($this->templateUid !== null && $this->templateUid > 0 && in_array($this->pageUid, $rootPageUids, true))) {
                // if multiple pages with TS root accessible
                if (count($rootPageUids) > 1) {
                    $this->redirect('info');
                } elseif (count($rootPageUids) === 1) {
                    $this->pageUid = $rootPageUids[0];
                    $this->templateUid = intval($this->databaseService->getField('sys_template', 'uid', ['pid' => $this->pageUid]));
                    $this->configuration = $this->databaseService->getRecord('tx_easyconf_configuration', ['pid' => $this->pageUid]);
                }
            }
        }
    }

    protected function getAgencyData(): array
    {
        $agencyData = $this->getAgencyDataFromSite() ?? $this->settings['agency'] ?? null;
        if ($agencyData === null) {
            return [];
        }
        if (isset($agencyData['phone'])) {
            $agencyData['phone'] = preg_replace('#(\s|\.|\/|-|\(|\))#i', '', $agencyData['phone']) ?? '';
        }
        return $agencyData;
    }

    private function getAgencyDataFromSite(): ?array
    {
        $site = $this->request->getAttribute('site');
        if (
            $site instanceof Site &&
            is_array($settings = $site->getConfiguration()['easyconf'] ?? false) &&
            is_array($agency = $settings['data']['admin']['agency'] ?? false)
        ) {
            return $agency;
        }
        return null;
    }
}
