<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\CrudController;
use App\Models\Zone;
use App\Support\Tenant;
use Illuminate\Validation\Rule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class ZoneController extends CrudController
{
    protected string $title = "জোন / এলাকা";
    protected string $base = "/admin/zones";

    protected function query(): Builder { return Zone::query()->withCount("customers"); }

    protected function columns(): array
    {
        return [["key" => "name", "label" => "নাম"], ["key" => "customers_count", "label" => "কাস্টমার"]];
    }

    protected function fields(): array { return [["name" => "name", "label" => "জোনের নাম", "type" => "text"]]; }

    protected function rules(Request $request, ?Model $record): array
    {
        return ["name" => ["required", "string", "max:100",
            Rule::unique("zones")->where("company_id", app(Tenant::class)->id())->ignore($record)]];
    }
}
