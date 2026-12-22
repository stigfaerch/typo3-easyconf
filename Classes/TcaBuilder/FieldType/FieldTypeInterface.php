<?php

/*
 * This file is part of the composer package buepro/typo3-easyconf.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace Buepro\Easyconf\TcaBuilder\FieldType;

interface FieldTypeInterface
{
    public function __construct(?string $property = null);

    //    public function setConfig(array $config): void;

    public function getConfig(): array;

    public function getField(): ?string;

    public function getProperties(): array;
}
