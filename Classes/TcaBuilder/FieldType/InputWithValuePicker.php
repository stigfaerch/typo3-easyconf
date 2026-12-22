<?php

declare(strict_types=1);

/*
 * This file is part of the composer package buepro/typo3-easyconf.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace Buepro\Easyconf\TcaBuilder\FieldType;

class InputWithValuePicker extends AbstractFieldType
{
    protected string|int $size = 10;
    protected array $options = [];

    public function setSize(int|string $size): self
    {
        $this->size = $size;
        return $this;
    }

    public function options(array $data): self
    {
        $this->options = $data;
        return $this;
    }

    protected function generateConfig(): array
    {
        $items = $this->convertOptionsToItemsArray($this->options, 1, 0);
        return [
            'type' => 'input',
            'valuePicker' => ['items' => $items],
            'size' => $this->size,
        ];
    }
}
