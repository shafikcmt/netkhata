<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\CrudController;
use App\Models\Package;
use App\Support\Money;
use App\Support\Tenant;
use Illuminate\Validation\Rule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class PackageController extends CrudController
{
    protected string $title = "প্যাকেজ";
    protected string $base = "/admin/packages";

    protected function query(): Builder { return Package::query()->withCount("customers"); }

    protected function columns(): array
    {
        return [["key" => "name", "label" => "নাম"], ["key" => "speed_mbps", "label" => "স্পিড (Mbps)"],
            ["key" => "price", "label" => "মাসিক বিল", "type" => "money"], ["key" => "customers_count", "label" => "কাস্টমার"]];
    }

    protected function fields(): array
    {
        return [["name" => "name", "label" => "প্যাকেজের নাম", "type" => "text"],
            ["name" => "speed_mbps", "label" => "স্পিড (Mbps)", "type" => "number"],
            ["name" => "price", "label" => "মাসিক বিল (টাকা)", "type" => "money"]];
    }

    protected function rules(Request $request, ?Model $record): array
    {
        return [
            "name" => ["required", "string", "max:100",
                Rule::unique("packages")->where("company_id", app(Tenant::class)->id())->ignore($record)],
            "speed_mbps" => ["required", "integer", "min:1", "max:100000"],
            "price" => Money::RULE,
        ];
    }

    protected function deleteBlocker(Model $record): ?string
    {
        return $record->customers()->exists() ? "এই প্যাকেজে কাস্টমার আছে, তাই মোছা যাবে না।" : null;
    }
}
