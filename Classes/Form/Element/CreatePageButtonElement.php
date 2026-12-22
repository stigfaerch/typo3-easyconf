<?php

declare(strict_types=1);

/*
 * This file is part of the composer package buepro/typo3-easyconf.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace Buepro\Easyconf\Form\Element;

use Buepro\Easyconf\Form\CreatePageButtonConfiguration;
use TYPO3\CMS\Backend\Form\Element\AbstractFormElement;
use TYPO3\CMS\Core\Page\JavaScriptModuleInstruction;

class CreatePageButtonElement extends AbstractFormElement
{
    public function __construct(private readonly CreatePageButtonConfiguration $buttonConfiguration)
    {
    }

    public function render(): array
    {
        $result = $this->initializeResultArray();
        $config = $this->data['parameterArray']['fieldConf']['config'] ?? [];
        $resolved = $this->buttonConfiguration->resolve(is_array($config) ? $config : [], (int)$this->data['effectivePid']);

        $buttonId = 'btn-' . uniqid();
        $html = [];
        $html[] = '<div class="form-control-wrap">';
        $html[] = '<button type="button" id="' . htmlspecialchars($buttonId) . '" class="btn btn-default">';
        $html[] = htmlspecialchars($resolved['label']);
        $html[] = '</button>';
        $html[] = '</div>';
        $result['html'] = implode(PHP_EOL, $html);

        $result['additionalInlineLanguageLabelFiles'][] = 'EXT:easyconf/Resources/Private/Language/locallang.xlf';
        // Only identify the field: the parameters used to create the page are resolved server side from TCA.
        $result['javaScriptModules'][] = JavaScriptModuleInstruction::create(
            '@buepro/easyconf/form-engine/element/create-page-button.js'
        )->instance('#' . $buttonId, [
            'configurationUid' => (int)($this->data['databaseRow']['uid'] ?? 0),
            'field' => (string)$this->data['fieldName'],
        ]);
        return $result;
    }
}
