<?php

declare(strict_types=1);

/*
 * This file is part of the composer package buepro/typo3-easyconf.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace Buepro\Easyconf\Form\Element;

use TYPO3\CMS\Backend\Form\Element\AbstractFormElement;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Renders a header and a text. Both are defined in TCA by integrators and may be `LLL:` references. The text may
 * contain HTML, the header and its attributes are escaped.
 */
class StaticTextElement extends AbstractFormElement
{
    protected const ALLOWED_HEADER_TAGS = ['h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'div', 'strong'];

    public function render(): array
    {
        $resultArray = $this->initializeResultArray();
        $config = $this->data['parameterArray']['fieldConf'] ?? [];
        $html = '';

        $header = $this->getLanguageService()->sL((string)($config['helpHeader'] ?? ''));
        if ($header !== '') {
            $headerTag = strtolower((string)($config['headerTag'] ?? 'h3'));
            $headerTag = in_array($headerTag, self::ALLOWED_HEADER_TAGS, true) ? $headerTag : 'h3';
            $attributes = is_array($config['headerTagAttributes'] ?? null) ? $config['headerTagAttributes'] : [];
            $attributeString = GeneralUtility::implodeAttributes($attributes, true);
            $html .= sprintf(
                '<%1$s%2$s>%3$s</%1$s>',
                $headerTag,
                $attributeString !== '' ? ' ' . $attributeString : '',
                htmlspecialchars($header)
            );
        }

        $text = $this->getLanguageService()->sL((string)($config['helpText'] ?? ''));
        if ($text !== '') {
            // Map the width (0-100) to bootstrap columns (0-12)
            $width = max(0, min(100, (int)($config['width'] ?? 100)));
            $html .= sprintf('<div class="col-md-%d">%s</div>', (int)round($width / 100 * 12), $text);
        }

        $resultArray['html'] = $html;
        $resultArray['labelHasBeenHandled'] = true;
        return $resultArray;
    }
}
