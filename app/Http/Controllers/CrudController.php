<?php

namespace App\Http\Controllers;

use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * List, add, edit and delete for the simple records. One React page draws all of them.
 * Field types: text, number, money, date, password, select, checkbox.
 */
abstract class CrudController extends Controller
{
    protected string $title;

    protected string $base; // URL of the list

    abstract protected function query(): Builder;

    /** @return array<int, array{key:string, label:string, type?:string}> */
    abstract protected function columns(): array;

    /** @return array<int, array<string, mixed>> */
    abstract protected function fields(): array;

    abstract protected function rules(Request $request, ?Model $record): array;

    protected function row(Model $record): array
    {
        return $record->toArray();
    }

    protected function prepare(array $data, ?Model $record): array
    {
        return $data;
    }

    protected function deleteBlocker(Model $record): ?string
    {
        return null;
    }

    public function index(): Response
    {
        $records = $this->query()->latest('id')->paginate(25)->withQueryString();

        return Inertia::render('crud', [
            'title' => $this->title,
            'base' => $this->base,
            'columns' => $this->columns(),
            'fields' => $this->fields(),
            'rows' => $records->through(function (Model $record) {
                $values = [];
                foreach ($this->fields() as $field) {
                    $value = $record->getAttribute($field['name']);
                    $values[$field['name']] = match (true) {
                        $field['type'] === 'password' => '',
                        $field['type'] === 'money' => $value === null ? '' : sprintf('%d.%02d', intdiv($value, 100), $value % 100),
                        $value instanceof \DateTimeInterface => $value->format('Y-m-d'),
                        $value instanceof \BackedEnum => $value->value,
                        default => $value ?? '',
                    };
                }

                return ['id' => $record->getKey(), 'cells' => $this->row($record), 'values' => $values];
            }),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->query()->getModel()->newInstance()->forceFill($this->data($request, null))->save();

        return back()->with('success', 'যোগ করা হয়েছে।');
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $record = $this->query()->findOrFail($id);
        $record->forceFill($this->data($request, $record))->save();

        return back()->with('success', 'সংরক্ষণ করা হয়েছে।');
    }

    public function destroy(int $id): RedirectResponse
    {
        $record = $this->query()->findOrFail($id);
        if ($message = $this->deleteBlocker($record)) {
            return back()->with('error', $message);
        }
        $record->delete();

        return back()->with('success', 'মুছে ফেলা হয়েছে।');
    }

    private function data(Request $request, ?Model $record): array
    {
        // Only validated keys are saved, so forceFill cannot be used to set other columns.
        $data = $request->validate($this->rules($request, $record));
        foreach ($this->fields() as $field) {
            $name = $field['name'];
            if ($field['type'] === 'money' && isset($data[$name])) {
                $data[$name] = Money::toPaisa($data[$name]);
            }
            if ($field['type'] === 'password' && empty($data[$name])) {
                unset($data[$name]); // blank keeps the old one
            }
        }

        return $this->prepare($data, $record);
    }

    /** @param iterable<int|string, string> $options */
    protected function options(iterable $options): array
    {
        $list = [];
        foreach ($options as $value => $label) {
            $list[] = ['value' => (string) $value, 'label' => $label];
        }

        return $list;
    }
}
