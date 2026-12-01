<?php

namespace App\Http\Requests\Moderation;

use App\Enums\ReportReason;
use Illuminate\Validation\Rule;

/** Reportar (#223): con uno de los motivos */
class StoreReportRequest extends ReportRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['reason' => ['required', Rule::enum(ReportReason::class)]];
    }

    public function reason(): ReportReason
    {
        return ReportReason::from((string) $this->validated('reason'));
    }
}
