<?php

declare(strict_types=1);

/*
 * This file is part of the composer package buepro/typo3-easyconf.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace Buepro\Easyconf\Mapper;

use Buepro\Easyconf\Mapper\Service\TypoScriptService;
use Buepro\Easyconf\Mapper\Utility\TypoScriptConstantMapperUtility;
use Buepro\Easyconf\Service\FileService;
use Buepro\Easyconf\Utility\GeneralUtility as EasyconfGeneralUtility;
use Buepro\Easyconf\Utility\TcaUtility;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\SingletonInterface;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\Utility\PathUtility;

class TypoScriptConstantMapper extends AbstractMapper implements SingletonInterface
{
    public const string RELATIVE_STORAGE_TS_PATH = 'module.tx_easyconf.persistence.storageRelativeTypoScriptPath';
    public const string IMPORT_STATEMENT_HANDLING_TS_PATH = 'module.tx_easyconf.settings.typoScriptConstantMapper.importStatementHandling';
    public const string FILE_NAME = 'EasyconfConstantsP%dT%d.typoscript';
    public const string TEMPLATE_TOKEN = '# The following line has been added automatically by the extension easyconf';
    public const string PROPERTY_BUFFER_KEY = 'properties';
    public const string SCRIPT_BUFFER_KEY = 'scripts';

    protected array $buffer = [self::PROPERTY_BUFFER_KEY => [], self::SCRIPT_BUFFER_KEY => []];
    protected string $storage = 'fileadmin/easyconf/Configuration/TypoScript/';
    protected string $importStatementHandling = 'maintainAtEnd';
    protected TypoScriptService $typoScriptService;
    protected FileService $fileService;

    public function __construct(
        TypoScriptService $typoScriptService,
        FileService $fileService
    ) {
        parent::__construct();
        $this->typoScriptService = $typoScriptService;
        $this->fileService = $fileService;
        $this->initializeStorage()->initializeImportStatementHandling();
    }

    protected function initializeStorage(): self
    {
        if (($storage = $this->fileService->getFullPath(self::RELATIVE_STORAGE_TS_PATH)) !== '') {
            $this->storage = $storage;
        }
        return $this;
    }

    protected function getFileContents(): array
    {
        $lines = @file($this->getFileWithAbsolutePath(), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $lines = is_array($lines) ? $lines : [];
        $content = [];
        foreach ($lines as $line) {
            if (!str_starts_with($line, '#') && str_contains($line, '=')) {
                list($key, $value) = GeneralUtility::trimExplode('=', $line, false, 2);
                $content[$key] = $value;
            }
        }
        return $content;
    }

    protected function initializeImportStatementHandling(): self
    {
        $importStatementHandling = trim($this->typoScriptService->getConstantByPath(
            self::IMPORT_STATEMENT_HANDLING_TS_PATH
        ));
        if (in_array($importStatementHandling, ['addOnce', 'maintainAtEnd'], true)) {
            $this->importStatementHandling = $importStatementHandling;
        }
        return $this;
    }

    public function getProperty(string $path): string
    {
        return $this->buffer[self::PROPERTY_BUFFER_KEY][$path] ?? $this->typoScriptService->getConstantByPath($path);
    }

    public function getBufferedProperty(string $path): ?string
    {
        return $this->buffer[self::PROPERTY_BUFFER_KEY][$path] ?? null;
    }

    public function getInheritedProperty(string $path): string
    {
        return $this->typoScriptService->getInheritedConstantByPath($path);
    }

    public function bufferProperty(string $path, $value): MapperInterface
    {
        $this->removePropertyFromBuffer($path);
        $mapAlways = ($fieldName = $this->getPropertyFieldMap()->getFieldName($path)) !== null &&
            (bool)(TcaUtility::getColumnConfiguration($fieldName)['mapAlways'] ?? false);
        if ($mapAlways || $this->getProperty($path) !== $value) {
            $this->buffer[self::PROPERTY_BUFFER_KEY][$path] = $value;
        }
        return $this;
    }

    public function removePropertyFromBuffer(string $path): MapperInterface
    {
        unset($this->buffer[self::PROPERTY_BUFFER_KEY][$path]);
        return $this;
    }

    public function bufferScript(string $script): MapperInterface
    {
        $this->buffer[self::SCRIPT_BUFFER_KEY][md5($script)] = $script;
        return $this;
    }

    public function persistBuffer(): MapperInterface
    {
        EasyconfGeneralUtility::writeTextFile($this->getFileWithAbsolutePath(), $this->getBufferContent());
        $this->addImportStatementToTemplateRecord();
        return $this;
    }

    protected function getFileWithRelativePath(): ?string
    {
        $targetDir = PathUtility::dirname($this->getFileWithAbsolutePath());
        $fileName = PathUtility::basename($this->getFileWithAbsolutePath());
        $relativePath = PathUtility::getRelativePath(Environment::getPublicPath(), $targetDir);
        return $relativePath . $fileName;
    }

    protected function getStorage(): string
    {
        $config = GeneralUtility::makeInstance(ExtensionConfiguration::class)->get('easyconf');
        $site = $this->typoScriptService->getSite();
        if ($site !== null && is_array($config) && ($config['useSiteIdentifierAsStorageSubfolder'] ?? false)) {
            return $this->storage . $site->getIdentifier() . '/';
        } else {
            return $this->storage;
        }
    }

    protected function getFileWithAbsolutePath(): string
    {
        return GeneralUtility::getFileAbsFileName(
            $this->getStorage() . $this->fileService->getTemplateFileName(self::FILE_NAME)
        );
    }

    protected function getBufferContent(): string
    {
        $content = [];
        $content[] = sprintf(
            '# Generated by easyconf for page %d with template %d',
            $this->typoScriptService->getTemplateRow()['pid'],
            $this->typoScriptService->getTemplateRow()['uid']
        );
        ksort($this->buffer[self::PROPERTY_BUFFER_KEY]);
        $constants = array_merge($this->getFileContents(), $this->buffer[self::PROPERTY_BUFFER_KEY]);
        foreach ($constants as $path => $value) {
            if ($value !== '??' && $this->getInheritedProperty($path) !== $value) {
                $content[] = sprintf('%s = %s', $path, $value);
            }
        }
        foreach ($this->buffer[self::SCRIPT_BUFFER_KEY] as $value) {
            $content[] = $value;
        }
        return implode("\r\n", $content);
    }

    protected function addImportStatementToTemplateRecord(): void
    {
        $recData = [];
        $fileName = $this->getFileWithRelativePath();
        if ($fileName === null) {
            return;
        }
        $constants = $this->typoScriptService->getTemplateRow()['constants'] ?? '';
        $constants = TypoScriptConstantMapperUtility::removeUnusedImportStatements(
            $constants,
            $this->typoScriptService->getTemplateRow()['pid'],
            $this->typoScriptService->getTemplateRow()['uid'],
        );
        $tokenAndImportStatement = sprintf("%s\r\n@import '%s'", self::TEMPLATE_TOKEN, $fileName);
        $constantsContainsToken = str_contains($constants, self::TEMPLATE_TOKEN);
        if ($constantsContainsToken && $this->importStatementHandling !== 'maintainAtEnd') {
            return;
        }
        if ($constantsContainsToken && $this->importStatementHandling === 'maintainAtEnd') {
            // Remove token with import statement
            $parts = GeneralUtility::trimExplode($tokenAndImportStatement, $constants, true);
            $constants = implode("\r\n", $parts);
        }
        $constants .= sprintf("\r\n\r\n%s", $tokenAndImportStatement);
        // `sys_template` can only be modified by admins. To add the import statement an admin copy of the current
        // user is used for this operation only, the current user is not modified.
        $adminUser = clone $GLOBALS['BE_USER'];
        $adminUser->user['admin'] = 1;
        /** @var DataHandler $dataHandler */
        $dataHandler = GeneralUtility::makeInstance(DataHandler::class);
        $recData['sys_template'][(int)$this->typoScriptService->getTemplateRow()['uid']]['constants'] = $constants;
        $dataHandler->start($recData, [], $adminUser);
        $dataHandler->process_datamap();
    }
}
