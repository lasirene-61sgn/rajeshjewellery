<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class CraftsmanAllExport implements FromCollection, ShouldAutoSize, WithColumnFormatting, WithHeadings, WithMapping, WithStyles
{
    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     */
    public function __construct(protected Collection $rows)
    {
    }

    public function collection(): Collection
    {
        return $this->rows;
    }

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return [
            'Craftsman',
            'Reference No',
            'Product Name',
            'Design Nickname',
            'Design Code',
            'Order Type',
            'Weight (g)',
            'Size',
            'Qty',
            // 'Design Orders',
            'Design Orders',
            // 'Length',
            // 'WO Count',

            // 'Date',
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<int, mixed>
     */
    public function map(mixed $row): array
    {
        return [
            $row['craftsman_name'] ?? 'Unassigned',
            $row['reference_numbers'] ?? '-',
            $row['product_names'] ?? '-',
            $row['display_design_nicknames'] ?? ($row['design_nicknames'] ?? '-'),
            $row['design_code'] ?? 'No Design Code',
            $this->resolveOrderType($row),

            ($row['target_weight_raw'] ?? null) !== null ? (float) $row['target_weight_raw'] : ($row['target_weight'] ?? '-'),
            $row['size'] ?? '-',
            (int) ($row['total_quantity'] ?? 0),
            // $row['display_design_order_count'] ?? null,
            $row['display_design_total_quantity'] ?? null,
            // $row['length'] ?? '-',
            // (int) ($row['order_count'] ?? 0),

            // $row['date_display'] ?? '-',
        ];
    }

    /**
     * Resolve the Order Type value, appending "ESO" when any reference contains "ESO".
     *
     * @param  array<string, mixed>  $row
     */
    private function resolveOrderType(array $row): string
    {
        $orderType = trim((string) ($row['order_type'] ?? ''));
        $references = trim((string) ($row['reference_numbers'] ?? ''));
        if ($references === '' && isset($row['ref_list']) && is_array($row['ref_list'])) {
            $references = implode(', ', $row['ref_list']);
        }

        if (stripos($references, 'ESO') === false) {
            return (string) ($row['order_type'] ?? 'No Order Type');
        }

        if ($orderType === '' || $orderType === '-') {
            return 'ESO';
        }

        $types = array_values(array_filter(
            array_map('trim', explode(',', $orderType)),
            fn (string $type): bool => $type !== ''
        ));

        foreach ($types as $type) {
            if (strcasecmp($type, 'ESO') === 0) {
                return implode(', ', $types);
            }
        }

        $types[] = 'ESO';

        return implode(', ', $types);
    }

    /**
     * @return array<string, string>
     */
    public function columnFormats(): array
    {
        return [
            'A' => NumberFormat::FORMAT_TEXT,
            'B' => NumberFormat::FORMAT_TEXT,
            'C' => NumberFormat::FORMAT_TEXT,
            'D' => NumberFormat::FORMAT_TEXT,
            'E' => NumberFormat::FORMAT_TEXT,
            'F' => NumberFormat::FORMAT_TEXT,
            'G' => '#,##0.000',
            'H' => NumberFormat::FORMAT_GENERAL,
            'I' => NumberFormat::FORMAT_NUMBER,
            'J' => NumberFormat::FORMAT_TEXT,
            // 'J' => NumberFormat::FORMAT_TEXT,
            // 'K' => NumberFormat::FORMAT_NUMBER,
            // 'L' => NumberFormat::FORMAT_NUMBER,
            // 'M' => NumberFormat::FORMAT_TEXT,
        ];
    }

    /**
     * @return array<int|string, array<string, mixed>>|null
     */
    public function styles(Worksheet $sheet): ?array
    {
        return [
            1 => [
                'font' => [
                    'bold' => true,
                    'color' => ['rgb' => '0F172A'],
                    'size' => 11,
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'E2E8F0'],
                ],
                'alignment' => [
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ],
        ];
    }
}
