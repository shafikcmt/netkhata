<?php

namespace App\Http\Controllers\Super;

use App\Http\Controllers\CrudController;
use App\Models\Plan;
use App\Support\Money;
use Illuminate\Validation\Rule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class PlanController extends CrudController
{
    protected string $title = "সাবস্ক্রিপশন প্ল্যান";
    protected string $base = "/super/plans";

    protected function query(): Builder { return Plan::query()->withCount("companies"); }

    protected function columns(): array
    {
        return [["key" => "name", "label" => "নাম"], ["key" => "max_customers", "label" => "সর্বোচ্চ কাস্টমার"],
            ["key" => "monthly_fee", "label" => "মাসিক ফি", "type" => "money"], ["key" => "companies_count", "label" => "কোম্পানি"]];
    }

    protected function fields(): array
    {
        return [["name" => "name", "label" => "প্ল্যানের নাম", "type" => "text"],
            ["name" => "max_customers", "label" => "সর্বোচ্চ কাস্টমার (খালি = সীমাহীন)", "type" => "number"],
            ["name" => "monthly_fee", "label" => "মাসিক ফি (টাকা)", "type" => "money"]];
    }

    protected function rules(Request $request, ?Model $record): array
    {
        return ["name" => ["required", "string", "max:100", Rule::unique("plans")->ignore($record)],
            "max_customers" => ["nullable", "integer", "min:1"], "monthly_fee" => Money::RULE];
    }

    protected function deleteBlocker(Model $record): ?string
    {
        return $record->companies()->exists() ? "এই প্ল্যানে কোম্পানি আছে।" : null;
    }
}
