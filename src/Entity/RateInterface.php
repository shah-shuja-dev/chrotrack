<?php

/*
 * This file is part of ChroTrack.
 * Copyright (c) Shuja S. — see NOTICE for the full attribution.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Entity;

/**
 * @internal
 */
interface RateInterface
{
    public function getUser(): ?User;

    public function getRate(): float;

    public function getInternalRate(): ?float;

    public function isFixed(): bool;

    public function getScore(): int;
}
