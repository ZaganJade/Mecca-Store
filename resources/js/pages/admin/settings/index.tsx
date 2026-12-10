import { Head, Link, useForm, usePage } from '@inertiajs/react';
import type { FormEvent, ReactNode } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AdminLayout from '@/layouts/admin-layout';
import { cn } from '@/lib/utils';
import type { SettingField, SettingGroup } from '@/types/administration';

type FormValue = string | Record<string, string>;

function textOf(value: unknown): string {
    if (typeof value === 'string') {
        return value;
    }

    if (typeof value === 'number' || typeof value === 'boolean') {
        return String(value);
    }

    return '';
}

function formText(value: FormValue): string {
    return typeof value === 'string' ? value : '';
}

function initialValue(field: SettingField): FormValue {
    switch (field.type) {
        case 'list':
            return Array.isArray(field.value) ? field.value.join('\n') : '';
        case 'keyed_int': {
            const values = (field.value ?? {}) as Record<string, number>;
            return Object.fromEntries(
                field.keys.map((key) => [
                    key.key,
                    String(values[key.key] ?? ''),
                ]),
            );
        }
        case 'json':
            return JSON.stringify(field.value ?? [], null, 2);
        default:
            return field.value === null || field.value === undefined
                ? ''
                : textOf(field.value);
    }
}

function initialValues(groups: SettingGroup[]): Record<string, FormValue> {
    return Object.fromEntries(
        groups.flatMap((group) =>
            group.fields.map((field) => [field.key, initialValue(field)]),
        ),
    );
}

function digitsOnly(value: string): string {
    return value.replace(/\D/g, '');
}

function SettingInput({
    field,
    value,
    error,
    onChange,
}: {
    field: SettingField;
    value: FormValue;
    error?: string;
    onChange: (value: FormValue) => void;
}) {
    const id = `setting-${field.key.replaceAll('.', '-')}`;
    const wide = field.type === 'list' || field.type === 'json';
    const helper = field.help && (
        <p className="text-xs text-muted-foreground">{field.help}</p>
    );

    const label = (
        <Label htmlFor={id}>
            {field.label}
            {field.unit && (
                <span className="font-normal text-muted-foreground">
                    {' '}
                    ({field.unit})
                </span>
            )}
        </Label>
    );

    if (field.type === 'list') {
        return (
            <div className={cn('grid gap-1.5', wide && 'md:col-span-2')}>
                {label}
                <textarea
                    id={id}
                    rows={4}
                    className="w-full rounded-md border bg-background px-3 py-2 text-sm focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    value={formText(value)}
                    onChange={(event) => onChange(event.target.value)}
                />
                {helper}
                <InputError message={error} />
            </div>
        );
    }

    if (field.type === 'json') {
        return (
            <div className="grid gap-1.5 md:col-span-2">
                {label}
                <textarea
                    id={id}
                    rows={6}
                    spellCheck={false}
                    className="w-full rounded-md border bg-background px-3 py-2 font-mono text-xs focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    value={formText(value)}
                    onChange={(event) => onChange(event.target.value)}
                />
                {helper}
                <InputError message={error} />
            </div>
        );
    }

    if (field.type === 'keyed_int') {
        const keyed = value !== null && typeof value === 'object' ? value : {};

        return (
            <div className="grid gap-1.5">
                <span className="text-sm font-medium">{field.label}</span>
                <div className="grid gap-2 sm:grid-cols-2">
                    {field.keys.map((key) => (
                        <div key={key.key} className="grid gap-1">
                            <Label htmlFor={`${id}-${key.key}`}>
                                {key.label}
                            </Label>
                            <Input
                                id={`${id}-${key.key}`}
                                inputMode="numeric"
                                value={String(keyed[key.key] ?? '')}
                                onChange={(event) =>
                                    onChange({
                                        ...keyed,
                                        [key.key]: digitsOnly(
                                            event.target.value,
                                        ),
                                    })
                                }
                            />
                        </div>
                    ))}
                </div>
                {helper}
                <InputError message={error} />
            </div>
        );
    }

    return (
        <div className="grid gap-1.5">
            {label}
            <Input
                id={id}
                inputMode={field.type === 'text' ? undefined : 'numeric'}
                min={field.type === 'text' ? undefined : (field.min ?? 0)}
                max={
                    field.type === 'text' ? undefined : (field.max ?? undefined)
                }
                value={formText(value)}
                onChange={(event) =>
                    onChange(
                        field.type === 'text'
                            ? event.target.value
                            : digitsOnly(event.target.value),
                    )
                }
            />
            {helper}
            <InputError message={error} />
        </div>
    );
}

export default function SettingsPage({ groups }: { groups: SettingGroup[] }) {
    const { props } = usePage<{ flash?: { status?: string | null } }>();
    const form = useForm<{ values: Record<string, FormValue> }>({
        values: initialValues(groups),
    });
    const errors = form.errors as Record<string, string | undefined>;

    const setValue = (key: string, value: FormValue) => {
        form.setData('values', { ...form.data.values, [key]: value });
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.patch('/admin/settings', { preserveScroll: true });
    };

    return (
        <>
            <Head title="Pengaturan toko" />

            <form onSubmit={submit} className="space-y-4">
                <div className="flex flex-col gap-2 md:flex-row md:items-end md:justify-between">
                    <div>
                        <h1 className="text-2xl font-medium md:text-3xl">
                            Pengaturan toko
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Nilai seed adalah fixture pengembangan, bukan nilai
                            produksi. Setiap perubahan dicatat di{' '}
                            <Link
                                href="/admin/activity-log"
                                className="font-medium underline"
                            >
                                activity log
                            </Link>
                            .
                        </p>
                    </div>
                    <Button type="submit" disabled={form.processing}>
                        Simpan pengaturan
                    </Button>
                </div>

                {props.flash?.status && (
                    <p
                        role="status"
                        className="rounded-md border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm text-emerald-800"
                    >
                        {props.flash.status}
                    </p>
                )}

                {form.errors.values && (
                    <p
                        role="alert"
                        className="rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-800"
                    >
                        {form.errors.values}
                    </p>
                )}

                {groups.map((group) => (
                    <section
                        key={group.key}
                        aria-label={group.label}
                        className="rounded-2xl border bg-card p-4 shadow-card"
                    >
                        <h2 className="text-sm font-semibold">{group.label}</h2>
                        <div className="mt-3 grid gap-4 md:grid-cols-2">
                            {group.fields.map((field) => (
                                <SettingInput
                                    key={field.key}
                                    field={field}
                                    value={form.data.values[field.key]}
                                    error={errors[field.key]}
                                    onChange={(value) =>
                                        setValue(field.key, value)
                                    }
                                />
                            ))}
                        </div>
                    </section>
                ))}

                <div className="flex items-center justify-between gap-2">
                    <p className="text-xs text-muted-foreground">
                        Level agen dikelola di{' '}
                        <Link
                            href="/admin/agent-levels"
                            className="font-medium underline"
                        >
                            halaman Level Agen
                        </Link>
                        .
                    </p>
                    <Button type="submit" disabled={form.processing}>
                        Simpan pengaturan
                    </Button>
                </div>
            </form>
        </>
    );
}

SettingsPage.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
