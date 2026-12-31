<?php

namespace App\Support;

use App\Models\Village;

class TenantContext
{
    private ?Village $village = null;

    public function setVillage(?Village $village): void
    {
        $this->village = $village;
    }

    public function village(): ?Village
    {
        return $this->village;
    }

    public function id(): ?int
    {
        return $this->village?->id;
    }

    public function check(): bool
    {
        return $this->village !== null;
    }

    public function clear(): void
    {
        $this->village = null;
    }
}
