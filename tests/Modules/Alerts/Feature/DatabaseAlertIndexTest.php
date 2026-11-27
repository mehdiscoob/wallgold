<?php

namespace Tests\Modules\Alerts\Feature;

use App\Modules\Alerts\Contracts\AlertIndex;
use App\Modules\Alerts\Indexes\DatabaseAlertIndex;

final class DatabaseAlertIndexTest extends AlertIndexTestCase
{
    protected function index(): AlertIndex
    {
        return $this->app->make(DatabaseAlertIndex::class);
    }
}
