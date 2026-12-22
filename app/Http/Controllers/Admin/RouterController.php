<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\CrudController;
use App\Models\Router;
use App\Rules\RouterAddress;
use App\Services\RouterFactory;
use App\Support\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\Rule;
use Throwable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class RouterController extends CrudController
{
    protected string $title = "রাউটার";
    protected string $base = "/admin/routers";

    protected function query(): Builder { return Router::query(); }

    protected function columns(): array
    {
        return [["key" => "name", "label" => "নাম"], ["key" => "mode", "label" => "মোড"], ["key" => "host", "label" => "VPN IP"],
            ["key" => "test", "label" => "সংযোগ", "type" => "test"]];
    }

    protected function row(Model $record): array
    {
        return ["name" => $record->name, "host" => $record->host, "test" => $record->mode === "mikrotik",
            "mode" => $record->mode === "mikrotik" ? "MikroTik (অটো)" : "ম্যানুয়াল"];
    }

    protected function fields(): array
    {
        return [
            ["name" => "name", "label" => "রাউটারের নাম", "type" => "text"],
            ["name" => "mode", "label" => "মোড", "type" => "select",
                "options" => $this->options(["manual" => "ম্যানুয়াল", "mikrotik" => "MikroTik (অটো)"])],
            ["name" => "host", "label" => "VPN বা পাবলিক IP (MikroTik হলে)", "type" => "text"],
            ["name" => "port", "label" => "API পোর্ট (খালি = ডিফল্ট)", "type" => "number"],
            ["name" => "username", "label" => "API ইউজার", "type" => "text"],
            ["name" => "password", "label" => "API পাসওয়ার্ড (খালি = আগেরটা)", "type" => "password"],
            ["name" => "use_tls", "label" => "api-ssl ব্যবহার", "type" => "checkbox"],
        ];
    }

    protected function rules(Request $request, ?Model $record): array
    {
        return [
            "name" => ["required", "string", "max:100",
                Rule::unique("routers")->where("company_id", app(Tenant::class)->id())->ignore($record)],
            "mode" => ["required", Rule::in(["manual", "mikrotik"])],
            "host" => ["nullable", "required_if:mode,mikrotik", new RouterAddress],
            "port" => ["nullable", "integer", "between:1,65535"],
            "username" => ["nullable", "required_if:mode,mikrotik", "string", "max:100"],
            "password" => ["nullable", "string", "max:200"],
            "use_tls" => ["boolean"],
        ];
    }

    public function test(RouterFactory $factory, int $id): RedirectResponse
    {
        try {
            $factory->connect(Router::findOrFail($id));
        } catch (Throwable $e) {
            return back()->with("error", "সংযোগ হয়নি: ".$e->getMessage());
        }

        return back()->with("success", "রাউটারে সংযোগ ও লগইন সফল।");
    }
}
