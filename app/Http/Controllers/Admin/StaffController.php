<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\CrudController;
use App\Domain\Access\Role;
use App\Models\User;
use App\Models\Zone;
use App\Support\Tenant;
use Illuminate\Validation\Rule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class StaffController extends CrudController
{
    protected string $title = "কালেক্টর / স্টাফ";
    protected string $base = "/admin/staff";

    protected function query(): Builder
    {
        return User::query()->with("zone")->where("company_id", app(Tenant::class)->id())->where("role", Role::Collector);
    }

    protected function columns(): array
    {
        return [["key" => "name", "label" => "নাম"], ["key" => "phone", "label" => "ফোন"],
            ["key" => "zone", "label" => "জোন"], ["key" => "state", "label" => "অবস্থা"]];
    }

    protected function row(Model $record): array
    {
        return ["name" => $record->name, "phone" => $record->phone,
            "zone" => Zone::find($record->zone_id)?->name, "state" => $record->active ? "সক্রিয়" : "বন্ধ"];
    }

    protected function fields(): array
    {
        return [
            ["name" => "name", "label" => "নাম", "type" => "text"],
            ["name" => "phone", "label" => "মোবাইল নম্বর", "type" => "text"],
            ["name" => "zone_id", "label" => "জোন", "type" => "select", "options" => $this->options(Zone::pluck("name", "id"))],
            ["name" => "password", "label" => "পাসওয়ার্ড (খালি = আগেরটা)", "type" => "password"],
            ["name" => "active", "label" => "সক্রিয়", "type" => "checkbox", "default" => true],
        ];
    }

    protected function rules(Request $request, ?Model $record): array
    {
        $company = app(Tenant::class)->id();

        return [
            "name" => ["required", "string", "max:100"],
            "phone" => ["required", "regex:/\\A01\\d{9}\\z/", Rule::unique("users")->where("company_id", $company)->ignore($record)],
            "zone_id" => ["required", Rule::exists("zones", "id")->where("company_id", $company)],
            "password" => [$record ? "nullable" : "required", "string", "min:8"],
            "active" => ["boolean"],
        ];
    }

    protected function prepare(array $data, ?Model $record): array
    {
        return $record ? $data : $data + ["company_id" => app(Tenant::class)->id(), "role" => Role::Collector];
    }

    protected function deleteBlocker(Model $record): ?string
    {
        return "স্টাফ মোছা হয় না। \"সক্রিয়\" টিক তুলে দিলে সে আর ঢুকতে পারবে না।";
    }
}
