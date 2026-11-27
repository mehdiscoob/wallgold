<?php

namespace App\Modules\Alerts\Contracts;

use App\Modules\Alerts\Models\Alert;
use Illuminate\Database\Eloquent\Collection;

interface AlertIndex
{
    public function add(Alert $alert): void;

    /**
     * Claims up to $limit alerts crossed by $price and deletes them.
     * A claimed alert is never returned again.
     *
     * @return Collection<int, Alert>
     */
    public function claim(string $price, int $limit): Collection;

    public function rebuild(): void;
}
