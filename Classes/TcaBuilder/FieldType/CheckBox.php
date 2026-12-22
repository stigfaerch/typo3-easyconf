<?php

declare(strict_types=1);

/*
 * This file is part of the composer package buepro/typo3-easyconf.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace Buepro\Easyconf\TcaBuilder\FieldType;

class CheckBox extends AbstractFieldType
{
    protected string|int $cols = 1;
    /** @var array<mixed> */
    protected array $options = [];
    protected null|array|bool $invertStateDisplay = null;

    public function setCols(int|string $cols): self
    {
        $this->cols = $cols;
        return $this;
    }

    public function setInvertStateDisplay(bool|array $invertStateDisplay = true): self
    {
        $this->invertStateDisplay = $invertStateDisplay;
        return $this;
    }

    public function options(array $data): self
    {
        $this->options = $data;
        return $this;
    }

    protected function generateConfig(): array
    {
        if ($this->options === []) {
            $this->options = [1 => ''];
        }
        $items = $this->convertOptionsToItemsArray($this->options, 'value', 'label', $this->invertStateDisplay);
        return [
            'type' => 'check',
            'items' => $items,
            'cols' => $this->cols
        ];
    }

    protected function addProperties(): array
    {
        if ($this->options !== []) {
            return ['colClass' => 'col col-sm-auto col-md-auto'];
        }
        return [];
    }
}
