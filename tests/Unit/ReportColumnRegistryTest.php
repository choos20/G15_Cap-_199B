<?php

namespace Tests\Unit;

use App\Support\ReportColumnRegistry;
use Tests\TestCase;

class ReportColumnRegistryTest extends TestCase
{
    public function test_selected_columns_ignore_ids_that_are_not_in_the_report_config(): void
    {
        self::assertSame(
            ['organization', 'activity'],
            ReportColumnRegistry::selectedIds('csa.accomplishment', 'organization,missing,activity')
        );
    }

    public function test_csv_selection_reduces_columns_in_report_order(): void
    {
        [$headings, $rows] = ReportColumnRegistry::filterCsv(
            'csa.accomplishment',
            'activity,organization',
            ['Organization', 'Activity', 'Date conducted'],
            [['Partner', 'Cleanup drive', 'Nov 6, 2026']]
        );

        self::assertSame(['Organization', 'Activity'], $headings);
        self::assertSame([['Partner', 'Cleanup drive']], $rows);
    }

    public function test_empty_selection_keeps_the_existing_export_shape(): void
    {
        [$headings, $rows] = ReportColumnRegistry::filterCsv(
            'csa.accomplishment',
            null,
            ['Organization', 'Activity'],
            [['Partner', 'Cleanup drive']]
        );

        self::assertSame(['Organization', 'Activity'], $headings);
        self::assertSame([['Partner', 'Cleanup drive']], $rows);
    }
}
