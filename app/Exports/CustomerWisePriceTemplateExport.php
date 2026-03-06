<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use App\CPU\Helpers;

class CustomerWisePriceTemplateExport implements FromArray, WithHeadings, WithStyles
{
    protected $country_code;
    protected $headings;

    public function __construct()
    {
        $this->country_code = Helpers::get_business_settings('country_code') ?? 'IN';

        $this->headings = [
            "Branch Name (*50)",
            "Customer Type (*30)",
            "Customer Code (*50)",
            "Product Code (*15)",
            "Product Name (*50)",
            
        ];
        
        $this->headings[] = "Cost Price (*99999.99)";
        // Add MRP ONLY for India
        if ($this->country_code === 'IN') {
            $this->headings[] = "MRP (*99999.99)";
        }

        // Always included
        $this->headings[] = "Sale Price (*99999.99)";
        $this->headings[] = "Customer Sale Price (*99999.99)";
    }


    /* -----------------------------------------
        HEADINGS
    ----------------------------------------- */
    public function headings(): array
    {
        return $this->headings;
    }


    /* -----------------------------------------
        EMPTY ROWS
    ----------------------------------------- */
    public function array(): array
    {
        return [];
    }


    /* -----------------------------------------
        STYLES
    ----------------------------------------- */
    public function styles(Worksheet $sheet)
    {
        $lastColumnIndex = count($this->headings);       // total columns
        $lastColumnLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($lastColumnIndex);

        $headerRange = 'A1:' . $lastColumnLetter . '1';

        // Bold header
        $sheet->getStyle($headerRange)
              ->getFont()
              ->setBold(true);

        // Background color
        $sheet->getStyle($headerRange)
              ->getFill()
              ->setFillType(Fill::FILL_SOLID)
              ->getStartColor()
              ->setARGB('BDD7EE'); // Light Blue

        // Auto column width
        for ($col = 1; $col <= $lastColumnIndex; $col++) {
            $columnLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($col);
            $sheet->getColumnDimension($columnLetter)->setAutoSize(true);
        }

        return [];
    }
}
