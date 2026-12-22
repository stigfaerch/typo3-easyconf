<?php

declare(strict_types=1);

/*
 * This file is part of the composer package buepro/typo3-easyconf.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace Buepro\Easyconf\Mapper\Service;

use Buepro\Easyconf\Mapper\RecordMapper;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\SingletonInterface;
use TYPO3\CMS\Core\Type\Bitmask\Permission;
use TYPO3\CMS\Core\Utility\ArrayUtility;
use TYPO3\CMS\Core\Utility\GeneralUtility;

class RecordService implements SingletonInterface, MapperServiceInterface
{
    /** @var array<string, array<string, mixed>> Column configurations indexed by property path */
    protected array $configuration = [];
    protected array $fields = [];
    protected int $pageUid = 0;

    public function init(int $pageUid): self
    {
        $this->pageUid = $pageUid;
        // Find all columns where mapper is RecordMapper and get the value from the database
        foreach ($GLOBALS['TCA']['tx_easyconf_configuration']['columns'] as $columnKey => $columnData) {
            if (($columnData['tx_easyconf']['mapper'] ?? false) === RecordMapper::class) {
                $pid = \Buepro\Easyconf\Utility\GeneralUtility::getValue($pageUid, $columnData['RecordMapper']['pageId']);
                $pid = is_numeric($pid) ? (int)$pid : 0;
                if ($pid > 0) {
                    $columnData['RecordMapper']['pageId'] = $pid;
                    $record = BackendUtility::getRecord($columnData['RecordMapper']['table'], $pid, $columnData['RecordMapper']['field']);
                    $value = $record[$columnData['RecordMapper']['field']] ?? '';
                    $this->fields = ArrayUtility::setValueByPath($this->fields, $columnData['tx_easyconf']['path'], (string)$value, '.');
                    $this->configuration[$columnData['tx_easyconf']['path']] = $columnData;
                }
            }
        }
        return $this;
    }

    public function getFields(): array
    {
        return $this->fields;
    }

    public function setFields(array $fields): self
    {
        $this->fields = $fields;
        return $this;
    }

    public function getFieldByPath(string $path): string
    {
        $result = '';
        if (ArrayUtility::isValidPath($this->getFields(), $path, '.')) {
            $result = ArrayUtility::getValueByPath($this->getFields(), $path, '.');
        }
        return is_string($result) ? $result : '';
    }

    public function persistFields(): self
    {
        $data = [];
        foreach (ArrayUtility::flatten($this->fields) as $key => $value) {
            $config = $this->configuration[$key]['RecordMapper'] ?? null;
            if (!is_array($config)) {
                continue;
            }
            $table = (string)($config['table'] ?? '');
            $field = (string)($config['field'] ?? '');
            $uid = (int)($config['pageId'] ?? 0);
            if ($table === '' || $field === '' || $uid <= 0 || !$this->userMayEditRecord($table, $uid)) {
                continue;
            }
            $data[$table][$uid][$field] = $value;
        }
        if ($data !== []) {
            // The table and field are defined in TCA by an integrator, access to the record itself has been checked.
            // The admin copy of the user allows updating fields the user might not have access to (exclude fields).
            $adminUser = clone $this->getBackendUser();
            $adminUser->user['admin'] = 1;
            $dataHandler = GeneralUtility::makeInstance(DataHandler::class);
            $dataHandler->start($data, [], $adminUser);
            $dataHandler->process_datamap();
        }
        /** @extensionScannerIgnoreLine */
        $this->init($this->pageUid);
        return $this;
    }

    private function userMayEditRecord(string $table, int $uid): bool
    {
        $backendUser = $this->getBackendUser();
        if ($table === 'pages') {
            $page = BackendUtility::getRecord('pages', $uid);
            return $page !== null && $backendUser->doesUserHaveAccess($page, Permission::PAGE_EDIT);
        }
        $record = BackendUtility::getRecord($table, $uid, 'pid');
        $page = $record !== null ? BackendUtility::getRecord('pages', (int)$record['pid']) : null;
        return $page !== null &&
            $backendUser->check('tables_modify', $table) &&
            $backendUser->doesUserHaveAccess($page, Permission::CONTENT_EDIT);
    }

    private function getBackendUser(): BackendUserAuthentication
    {
        return $GLOBALS['BE_USER'];
    }
}
