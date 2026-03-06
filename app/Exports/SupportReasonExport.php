<?php

namespace App\Exports;

use App\Model\SupportReason;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class SupportReasonExport implements FromCollection, WithHeadings, WithMapping
{
    protected $request;

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    public function collection()
    {
        $branch_id = session()->get('admin_branch_id') ?? 1;
        $query = SupportReason::where('branch_id', $branch_id)->orderBy('id', 'desc');

        if ($this->request->has('search') && $this->request->search) {
            $key = explode(' ', $this->request->search);
            $query->where(function ($q) use ($key) {
                foreach ($key as $value) {
                    $q->where('reason_title', 'like', "%{$value}%")
                      ->orWhere('status', 'like', "%{$value}%");
                }
            });
        }

        return $query->get();
    }

    public function headings(): array
    {
        return [
            'ID',
            'Reason Title',
            'Reason Type',
            'Status',
            'Created At',
            'Updated At',
        ];
    }

    public function map($supportReason): array
    {
        return [
            $supportReason->id,
            $supportReason->reason_title,
            $supportReason->reason_type,
            $supportReason->status == 1 ? 'Active' : 'Inactive',
            $supportReason->created_at->format('Y-m-d H:i:s'),
            $supportReason->updated_at->format('Y-m-d H:i:s'),
        ];
    }
}
