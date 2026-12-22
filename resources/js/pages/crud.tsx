import { Field, Page, Paginated, Pager, Panel, selectClass, Table, taka } from '@/components/nk';
import { Button } from '@/components/ui/button';
import { router, useForm } from '@inertiajs/react';
import { FormEvent, useState } from 'react';

type Value = string | number | boolean;
interface Column { key: string; label: string; type?: 'money' | 'test' }
interface FieldDef {
    name: string;
    label: string;
    type: 'text' | 'number' | 'money' | 'date' | 'password' | 'select' | 'checkbox';
    options?: { value: string; label: string }[];
    default?: Value;
}
interface Row { id: number; cells: Record<string, string | number | boolean | null>; values: Record<string, Value> }
interface Props { title: string; base: string; columns: Column[]; fields: FieldDef[]; rows: Paginated<Row> }

export default function Crud(props: Props) {
    // Inertia keeps the component between list pages, so the key resets the form.
    return <CrudPage key={props.base} {...props} />;
}

function CrudPage({ title, base, columns, fields, rows }: Props) {
    const blank = () => Object.fromEntries(fields.map((f) => [f.name, f.default ?? (f.type === 'checkbox' ? false : '')])) as Record<string, Value>;
    const [editing, setEditing] = useState<number | null>(null);
    const { data, setData, post, put, processing, errors, clearErrors } = useForm<Record<string, Value>>(blank());

    const open = (row: Row | null) => {
        setEditing(row?.id ?? null);
        clearErrors();
        setData(row ? { ...row.values } : blank());
    };

    const submit = (e: FormEvent) => {
        e.preventDefault();
        const options = { preserveScroll: true, onSuccess: () => open(null) };
        if (editing) put(`${base}/${editing}`, options);
        else post(base, options);
    };

    const cell = (row: Row, column: Column) => {
        const value = row.cells[column.key];
        if (column.type === 'money') return taka(value as number);
        if (column.type === 'test') {
            return value ? (
                <Button size="sm" variant="outline" onClick={() => router.post(`${base}/${row.id}/test`, {}, { preserveScroll: true })}>
                    পরীক্ষা করুন
                </Button>
            ) : '—';
        }
        return value ?? '—';
    };

    return (
        <Page title={title}>
            <Panel title={editing ? 'সম্পাদনা' : 'নতুন যোগ করুন'}>
                <form onSubmit={submit} className="grid items-end gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    {fields.map((f) =>
                        f.type === 'checkbox' ? (
                            <label key={f.name} className="flex h-9 items-center gap-2 text-sm">
                                <input type="checkbox" checked={Boolean(data[f.name])} onChange={(e) => setData(f.name, e.target.checked)} />
                                {f.label}
                            </label>
                        ) : (
                            <Field
                                key={f.name}
                                id={f.name}
                                label={f.label}
                                error={errors[f.name]}
                                type={f.type === 'money' || f.type === 'text' ? 'text' : f.type}
                                inputMode={f.type === 'money' ? 'decimal' : undefined}
                                autoComplete={f.type === 'password' ? 'new-password' : 'off'}
                                value={String(data[f.name] ?? '')}
                                onChange={(e) => setData(f.name, e.target.value)}
                            >
                                {f.type === 'select' ? (
                                    <select id={f.name} className={selectClass} value={String(data[f.name] ?? '')} onChange={(e) => setData(f.name, e.target.value)}>
                                        <option value="">বেছে নিন</option>
                                        {f.options?.map((o) => (
                                            <option key={o.value} value={o.value}>
                                                {o.label}
                                            </option>
                                        ))}
                                    </select>
                                ) : undefined}
                            </Field>
                        ),
                    )}
                    <div className="flex gap-2">
                        <Button disabled={processing}>{editing ? 'সংরক্ষণ' : 'যোগ করুন'}</Button>
                        {editing && (
                            <Button type="button" variant="ghost" onClick={() => open(null)}>
                                বাতিল
                            </Button>
                        )}
                    </div>
                </form>
            </Panel>
            <Panel>
                <Table
                    head={[...columns.map((c) => c.label), '']}
                    rows={rows.data.map((row) => [
                        ...columns.map((c) => cell(row, c)),
                        <div className="flex justify-end gap-1">
                            <Button size="sm" variant="ghost" onClick={() => open(row)}>
                                সম্পাদনা
                            </Button>
                            <Button
                                size="sm"
                                variant="ghost"
                                className="text-destructive"
                                onClick={() => confirm('মুছে ফেলবেন?') && router.delete(`${base}/${row.id}`, { preserveScroll: true })}
                            >
                                মুছুন
                            </Button>
                        </div>,
                    ])}
                />
                <Pager page={rows} />
            </Panel>
        </Page>
    );
}
