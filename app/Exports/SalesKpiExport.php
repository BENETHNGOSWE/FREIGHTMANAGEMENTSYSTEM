<?php

namespace App\Exports;

use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class SalesKpiExport implements FromArray, WithHeadings, WithStyles, WithTitle, ShouldAutoSize
{
    protected $rows;
    protected $month;
    protected $salesperson;
    protected $target;

    public function __construct(array $rows, Carbon $month, ?string $salesperson = null, float $target = 0)
    {
        $this->rows = $rows;
        $this->month = $month;
        $this->salesperson = $salesperson;
        $this->target = $target;
    }

    public function title(): string
    {
        return 'KPI ' . $this->month->format('Y-m');
    }

    public function headings(): array
    {
        return [
            'Salesperson',
            'Email',
            'Clients assigned',
            'New clients found',
            'Dormant → Low',
            'Low → Medium',
            'Medium → High',
            'Total moved up',
            'Moved down',
            'High (still active)',
            'Not moved',
            'Orders closed',
            'CBM',
            'KG',
            'Invoiced value',
            'Commission to pay',
            'Improvement %',
            'Orders per client %',
            $this->target > 0 ? 'CBM vs target % (target ' . number_format($this->target, 2) . ')' : 'CBM vs target %',
        ];
    }

    public function array(): array
    {
        $rows = [];

        foreach ($this->rows as $row) {
            $rows[] = [
                $row['name'],
                $row['email'],
                $row['assigned'],
                $row['new_clients'],
                $row['dormant_to_low'],
                $row['low_to_medium'],
                $row['medium_to_high'],
                $row['moved_up'],
                $row['moved_down'],
                $row['high_retained'],
                $row['not_moved'],
                $row['orders'],
                $row['cbm'],
                $row['kg'],
                $row['invoiced'],
                '', // commission: left blank on purpose, the manager writes it in
                $row['improvement_pct'],
                $row['orders_pct'],
                $row['cbm_pct'] === null ? '' : $row['cbm_pct'],
            ];
        }

        // totals row, so the sheet can be read without a calculator
        if (! empty($this->rows)) {
            $sum = function (string $key) {
                return round(array_sum(array_column($this->rows, $key)), 2);
            };

            $rows[] = [
                'TOTAL',
                '',
                $sum('assigned'),
                $sum('new_clients'),
                $sum('dormant_to_low'),
                $sum('low_to_medium'),
                $sum('medium_to_high'),
                $sum('moved_up'),
                $sum('moved_down'),
                $sum('high_retained'),
                $sum('not_moved'),
                $sum('orders'),
                $sum('cbm'),
                $sum('kg'),
                $sum('invoiced'),
                '',
                '',
                '',
                '',
            ];
        }

        return $rows;
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
