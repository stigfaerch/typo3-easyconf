<?php

declare(strict_types=1);

/*
 * This file is part of the composer package buepro/typo3-easyconf.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace Buepro\Easyconf\TcaBuilder\FieldType;

use Buepro\Easyconf\Utility\TcaBuilderUtility;

class HelpText extends AbstractFieldType
{
    protected string $header = '';
    protected string $text = '';
    protected string $headerTag = '';
    protected ?array $headerTagAttributes = null;
    protected string|int $width = 100;

    public function header(string $header): self
    {
        $this->header = $header;
        return $this;
    }

    public function text(string $text): self
    {
        $this->text = $text;
        return $this;
    }

    public function headerTag(string $headerTag): self
    {
        $this->headerTag = $headerTag;
        return $this;
    }

    public function headerTagAttributes(?array $headerTagAttributes): self
    {
        $this->headerTagAttributes = $headerTagAttributes;
        return $this;
    }

    public function width(int|string $width): self
    {
        $this->width = $width;
        return $this;
    }

    public function addProperties(): array
    {
        $this->headerTag = $this->headerTag !== '' ? $this->headerTag : (TcaBuilderUtility::getHeaderTagConfig()['tag'] ?? 'h3');
        $this->headerTagAttributes = $this->headerTagAttributes ??
            TcaBuilderUtility::getHeaderTagConfig()['additionalAttributes'] ??
            ['class' => 'form-section-headline'];
        $field = self::randomIdIfNull($this->field);
        return [
            'property' => 'staticText_' . $field,
            'helpText' => $this->text,
            'helpHeader' => $this->header,
            'headerTag' => $this->headerTag,
            'headerTagAttributes' => $this->headerTagAttributes,
            'width' => $this->width,
            'config' => [
                'type' => 'staticText',
            ],
        ];
    }

}
