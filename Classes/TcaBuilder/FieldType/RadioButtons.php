<?php

declare(strict_types=1);

/*
 * This file is part of the composer package buepro/typo3-easyconf.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace Buepro\Easyconf\TcaBuilder\FieldType;

class RadioButtons extends AbstractFieldType
{
    public function options(array $data): self
    {
        $items = $this->convertOptionsToItemsArray($data);
        $config = [
            'type' => 'radio',
//            'renderType' => 'selectSingle',
            'items' => $items,
        ];
        $this->setConfig($config);
        return $this;
    }
}
